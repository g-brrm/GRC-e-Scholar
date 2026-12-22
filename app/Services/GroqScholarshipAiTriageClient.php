<?php

namespace App\Services;

use App\Contracts\ScholarshipAiTriageClient;
use App\Support\ScholarshipAiReviewResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GroqScholarshipAiTriageClient implements ScholarshipAiTriageClient
{
    private const RECOMMENDATIONS = [
        'waiting_for_evidence',
        'needs_manual_review',
        'possible_data_inconsistency',
    ];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private readonly array $config) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function review(array $payload): ScholarshipAiReviewResult
    {
        $apiKey = trim((string) ($this->config['api_key'] ?? ''));
        $model = trim((string) ($this->config['model'] ?? ''));

        if ($apiKey === '' || $model === '') {
            throw new RuntimeException('The Groq AI integration is not fully configured.');
        }

        $response = Http::baseUrl(rtrim((string) ($this->config['base_url'] ?? ''), '/'))
            ->acceptJson()
            ->asJson()
            ->withToken($apiKey)
            ->connectTimeout(max(1, (int) ($this->config['connect_timeout'] ?? 5)))
            ->timeout(max(1, (int) ($this->config['timeout'] ?? 20)))
            ->retry(
                [250, 1000],
                0,
                static function (Throwable $exception, PendingRequest $request, ?string $method): bool {
                    return $exception instanceof ConnectionException
                        || ($exception instanceof RequestException
                            && ($exception->response->status() === 429
                                || $exception->response->serverError()));
                },
                false,
            )
            ->post('/chat/completions', [
                'model' => $model,
                'temperature' => 0,
                'max_tokens' => max(100, (int) ($this->config['max_tokens'] ?? 300)),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => implode(' ', [
                            'You are a scholarship operations triage assistant.',
                            'Review only the sanitized checklist data provided.',
                            'Never approve, reject, verify, modify, or finalize an application.',
                            'Never invent missing facts and never request or infer personal data.',
                            'Return JSON only with exactly these fields:',
                            'recommendation (waiting_for_evidence, needs_manual_review, or possible_data_inconsistency),',
                            'confidence (number from 0 to 1),',
                            'reasons (array of 1 to 3 short strings),',
                            'summary (short string).',
                        ]),
                    ],
                    [
                        'role' => 'user',
                        'content' => json_encode(['case' => $payload], JSON_THROW_ON_ERROR),
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('The Groq AI request failed with HTTP '.$response->status().'.');
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('The Groq AI response did not contain structured content.');
        }

        try {
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new RuntimeException('The Groq AI response was not valid JSON.', 0, $exception);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('The Groq AI response was not a JSON object.');
        }

        return $this->normalize($decoded, $model);
    }

    /**
     * @param  array<string, mixed>  $decoded
     */
    private function normalize(array $decoded, string $model): ScholarshipAiReviewResult
    {
        $recommendation = $decoded['recommendation'] ?? null;

        if (! is_string($recommendation) || ! in_array($recommendation, self::RECOMMENDATIONS, true)) {
            throw new RuntimeException('The Groq AI returned an unsupported recommendation.');
        }

        $confidence = $decoded['confidence'] ?? null;

        if (! is_numeric($confidence) || (float) $confidence < 0 || (float) $confidence > 1) {
            throw new RuntimeException('The Groq AI returned an invalid confidence value.');
        }

        $reasons = collect(is_array($decoded['reasons'] ?? null) ? $decoded['reasons'] : [])
            ->filter(fn (mixed $reason): bool => is_string($reason) && trim($reason) !== '')
            ->map(fn (string $reason): string => Str::limit(trim($reason), 240, ''))
            ->take(3)
            ->values()
            ->all();

        if ($reasons === []) {
            throw new RuntimeException('The Groq AI returned no usable reasons.');
        }

        $summary = $decoded['summary'] ?? null;
        $summary = is_string($summary) && trim($summary) !== ''
            ? Str::limit(trim($summary), 500, '')
            : null;

        $responsePayload = [
            'recommendation' => $recommendation,
            'confidence' => (float) $confidence,
            'reasons' => $reasons,
            'summary' => $summary,
        ];

        return new ScholarshipAiReviewResult(
            provider: 'groq',
            model: $model,
            recommendation: $recommendation,
            confidence: (float) $confidence,
            reasons: $reasons,
            summary: $summary,
            responsePayload: $responsePayload,
        );
    }
}
