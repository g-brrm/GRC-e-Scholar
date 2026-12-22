<?php

namespace App\Services;

use App\Contracts\ScholarshipAiTriageClient;
use App\Enums\ScholarshipApplicationPurpose;
use App\Models\RenewalRequest;
use App\Models\UpdatingApplication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ScholarshipAiTriageService
{
    public const INPUT_SCHEMA_VERSION = 'v1';

    public function __construct(
        private readonly ScholarshipAiTriageClient $client,
        private readonly ScholarshipApplicationReadinessService $readiness,
        private readonly SecurityAuditService $audit,
    ) {}

    /**
     * Run bounded, non-mutating AI triage for pending scholarship applications.
     *
     * @return array{status: 'completed'|'disabled', scanned: int, reviewed: int, skipped_ready: int, skipped_existing: int, stale: int, failed: int}
     */
    public function run(int $limit, bool $force = false): array
    {
        $result = [
            'status' => 'completed',
            'scanned' => 0,
            'reviewed' => 0,
            'skipped_ready' => 0,
            'skipped_existing' => 0,
            'stale' => 0,
            'failed' => 0,
        ];

        if (! (bool) config('services.groq.enabled', false)) {
            return [...$result, 'status' => 'disabled'];
        }

        $remaining = min(
            max(1, $limit),
            max(1, (int) config('services.groq.batch_limit', 50)),
        );

        $remaining = $this->triagePending(
            UpdatingApplication::class,
            $remaining,
            $force,
            $result,
        );

        if ($remaining > 0) {
            $this->triagePending(
                RenewalRequest::class,
                $remaining,
                $force,
                $result,
            );
        }

        return $result;
    }

    /**
     * @param  class-string<UpdatingApplication|RenewalRequest>  $modelClass
     * @param  array{status: 'completed'|'disabled', scanned: int, reviewed: int, skipped_ready: int, skipped_existing: int, stale: int, failed: int}  $result
     */
    private function triagePending(
        string $modelClass,
        int $remaining,
        bool $force,
        array &$result,
    ): int {
        $relations = $modelClass === UpdatingApplication::class
            ? ['user', 'academicTerm', 'scholarshipRuleSet', 'scholarshipCycle']
            : ['user', 'academicTerm', 'scholarshipRuleSet', 'scholarshipCycle', 'renewalDocuments', 'renewalWindow'];

        /** @var Builder<UpdatingApplication|RenewalRequest> $query */
        $query = $modelClass::query()
            ->whereIn('status', ['submitted', 'pending_review'])
            ->with($relations)
            ->orderBy('id');

        $scanned = 0;
        $scanLimit = max(50, (int) config('services.groq.scan_limit', 500));

        $query->chunkById(50, function (Collection $applications) use (&$remaining, &$scanned, $scanLimit, $force, &$result): bool {
            foreach ($applications as $application) {
                if ($remaining <= 0 || $scanned >= $scanLimit) {
                    return false;
                }

                $scanned++;

                if ($this->triageApplication($application, $force, $result)) {
                    $remaining--;
                }
            }

            return $remaining > 0 && $scanned < $scanLimit;
        });

        return $remaining;
    }

    /**
     * @param  UpdatingApplication|RenewalRequest  $application
     * @param  array{status: 'completed'|'disabled', scanned: int, reviewed: int, skipped_ready: int, skipped_existing: int, stale: int, failed: int}  $result
     */
    private function triageApplication(Model $application, bool $force, array &$result): bool
    {
        $result['scanned']++;
        $readiness = $this->readiness->evaluate($application);

        if ($readiness['is_ready']) {
            $result['skipped_ready']++;

            return false;
        }

        $payload = $this->sanitizedPayload($application, $readiness);
        $inputHash = $this->inputHash($payload);
        $existing = $application->aiReviews()
            ->where('input_hash', $inputHash)
            ->where('status', 'completed')
            ->exists();

        if ($existing && ! $force) {
            $result['skipped_existing']++;

            return false;
        }

        try {
            $assessment = $this->client->review($payload);
            $current = $this->freshPendingApplication($application);

            if ($current === null || $this->inputHash(
                $this->sanitizedPayload($current, $this->readiness->evaluate($current)),
            ) !== $inputHash) {
                $result['stale']++;

                return true;
            }

            $review = $current->aiReviews()->updateOrCreate(
                ['input_hash' => $inputHash],
                [
                    'status' => 'completed',
                    'recommendation' => $assessment->recommendation,
                    'confidence' => $assessment->confidence,
                    'reasons' => $assessment->reasons,
                    'summary' => $assessment->summary,
                    'provider' => $assessment->provider,
                    'model' => $assessment->model,
                    'schema_version' => self::INPUT_SCHEMA_VERSION,
                    'response_payload' => $assessment->responsePayload,
                    'error_message' => null,
                    'reviewed_at' => now(),
                ],
            );

            $this->audit->record(
                'scholarship',
                'scholarship_ai_triage_completed',
                null,
                $current,
                [
                    'review_id' => $review->id,
                    'recommendation' => $assessment->recommendation,
                    'confidence' => $assessment->confidence,
                    'provider' => $assessment->provider,
                    'model' => $assessment->model,
                    'schema_version' => self::INPUT_SCHEMA_VERSION,
                    'input_hash' => $inputHash,
                ],
            );

            $result['reviewed']++;

            return true;
        } catch (Throwable $exception) {
            $result['failed']++;
            $this->recordFailure($application, $inputHash, $exception);

            return true;
        }
    }

    /**
     * @param  UpdatingApplication|RenewalRequest  $application
     * @return array<string, mixed>
     */
    private function sanitizedPayload(Model $application, array $readiness): array
    {
        $requirements = collect($readiness['requirements'] ?? [])
            ->map(fn (array $requirement): array => [
                'key' => (string) ($requirement['key'] ?? 'unknown'),
                'status' => (string) ($requirement['status'] ?? 'unknown'),
                'is_complete' => (bool) ($requirement['isComplete'] ?? $requirement['is_complete'] ?? false),
                'label' => Str::limit((string) ($requirement['label'] ?? 'Requirement'), 160, ''),
            ])
            ->values()
            ->all();

        return [
            'schema_version' => self::INPUT_SCHEMA_VERSION,
            'application_type' => $application instanceof RenewalRequest ? 'renewal' : 'updating',
            'purpose' => $application instanceof RenewalRequest
                ? ScholarshipApplicationPurpose::Renewal->value
                : (string) ($application->scholarshipCycle?->purpose ?? 'unknown'),
            'term_id' => (int) $application->academic_term_id,
            'status' => (string) $application->status,
            'readiness_state' => (string) ($readiness['state'] ?? 'unknown'),
            'rule_version' => $readiness['rule_version'] ?? null,
            'snapshot_integrity' => (string) ($readiness['snapshot_integrity'] ?? 'unknown'),
            'requirements' => $requirements,
            'blocking_reasons' => collect($readiness['blocking_reasons'] ?? [])
                ->filter(fn (mixed $reason): bool => is_string($reason) && trim($reason) !== '')
                ->map(fn (string $reason): string => Str::limit(trim($reason), 240, ''))
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function inputHash(array $payload): string
    {
        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function freshPendingApplication(Model $application): UpdatingApplication|RenewalRequest|null
    {
        $relations = $application instanceof UpdatingApplication
            ? ['user', 'academicTerm', 'scholarshipRuleSet', 'scholarshipCycle']
            : ['user', 'academicTerm', 'scholarshipRuleSet', 'scholarshipCycle', 'renewalDocuments', 'renewalWindow'];

        $fresh = $application->newQuery()->with($relations)->whereKey($application->getKey())->first();

        return $fresh instanceof UpdatingApplication || $fresh instanceof RenewalRequest
            ? ($fresh->status === 'submitted' || $fresh->status === 'pending_review' ? $fresh : null)
            : null;
    }

    /**
     * @param  UpdatingApplication|RenewalRequest  $application
     */
    private function recordFailure(Model $application, string $inputHash, Throwable $exception): void
    {
        try {
            $application->aiReviews()->updateOrCreate(
                ['input_hash' => $inputHash],
                [
                    'status' => 'failed',
                    'recommendation' => null,
                    'confidence' => null,
                    'reasons' => null,
                    'summary' => null,
                    'provider' => 'groq',
                    'model' => (string) config('services.groq.model', 'unknown'),
                    'schema_version' => self::INPUT_SCHEMA_VERSION,
                    'response_payload' => null,
                    'error_message' => 'The AI provider did not return a usable review.',
                    'reviewed_at' => now(),
                ],
            );
        } catch (Throwable $persistenceException) {
            Log::warning('Scholarship AI triage failure could not be persisted.', [
                'reviewable_type' => $application->getMorphClass(),
                'reviewable_id' => $application->getKey(),
                'exception' => $persistenceException::class,
            ]);
        }

        Log::warning('Scholarship AI triage failed closed.', [
            'reviewable_type' => $application->getMorphClass(),
            'reviewable_id' => $application->getKey(),
            'exception' => $exception::class,
        ]);
    }
}
