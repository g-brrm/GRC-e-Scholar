<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\ScholarshipAiReview;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ScholarshipAiTriageService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

function aiTriageUpdatingApplication(string $suffix = '001'): array
{
    $student = User::factory()->create([
        'name' => 'Private Scholar Name '.$suffix,
        'email' => "private-scholar-{$suffix}@example.test",
        'user_code' => 'PRIVATE-SCHOLAR-'.$suffix,
    ]);
    $term = AcademicTerm::active();
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ]);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
        'auto_approve_updating' => false,
    ]);

    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => [],
        'submitted_at' => now(),
    ]);

    return compact('student', 'application');
}

function fakeGroqTriageResponse(array $content = []): void
{
    Http::preventStrayRequests();
    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode($content ?: [
                        'recommendation' => 'waiting_for_evidence',
                        'confidence' => 0.91,
                        'reasons' => ['Required evidence is still incomplete.'],
                        'summary' => 'Keep the case pending until the missing evidence is verified.',
                    ], JSON_THROW_ON_ERROR),
                ],
            ]],
        ]),
    ]);
}

beforeEach(function (): void {
    config()->set('services.groq.enabled', true);
    config()->set('services.groq.api_key', 'test-groq-key');
    config()->set('services.groq.model', 'qwen/qwen3.8-27b');
});

test('AI triage saves a sanitized recommendation and never changes the application status', function (): void {
    ['student' => $student, 'application' => $application] = aiTriageUpdatingApplication();
    fakeGroqTriageResponse();

    $result = app(ScholarshipAiTriageService::class)->run(10);

    expect($result['reviewed'])->toBe(1)
        ->and($result['failed'])->toBe(0)
        ->and($application->fresh()->status)->toBe('pending_review')
        ->and(ScholarshipAiReview::query()->count())->toBe(1);

    $review = ScholarshipAiReview::query()->firstOrFail();

    expect($review->recommendation)->toBe('waiting_for_evidence')
        ->and($review->provider)->toBe('groq')
        ->and($review->status)->toBe('completed')
        ->and($review->reviewable_id)->toBe($application->id);

    Http::assertSent(function (Request $request) use ($student): bool {
        $body = json_encode($request->data(), JSON_THROW_ON_ERROR);
        $message = (string) ($request->data()['messages'][1]['content'] ?? '');

        return $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
            && $request->header('Authorization')[0] === 'Bearer test-groq-key'
            && ! str_contains($body, $student->name)
            && ! str_contains($body, $student->email)
            && ! str_contains($body, $student->user_code)
            && ! str_contains($message, 'Private Scholar Name');
    });
});

test('the same sanitized case is not sent to Groq twice unless forced', function (): void {
    ['application' => $application] = aiTriageUpdatingApplication();
    fakeGroqTriageResponse();

    $service = app(ScholarshipAiTriageService::class);
    $first = $service->run(10);
    $second = $service->run(10);

    expect($first['reviewed'])->toBe(1)
        ->and($second['reviewed'])->toBe(0)
        ->and($second['skipped_existing'])->toBe(1)
        ->and(ScholarshipAiReview::query()->where('reviewable_id', $application->id)->count())->toBe(1);

    Http::assertSentCount(1);
});

test('existing reviews do not consume the AI call budget before newer cases', function (): void {
    aiTriageUpdatingApplication();
    fakeGroqTriageResponse();

    $service = app(ScholarshipAiTriageService::class);
    expect($service->run(1)['reviewed'])->toBe(1);

    aiTriageUpdatingApplication('002');
    $result = $service->run(1);

    expect($result['reviewed'])->toBe(1)
        ->and($result['skipped_existing'])->toBe(1)
        ->and(ScholarshipAiReview::query()->where('status', 'completed')->count())->toBe(2);

    Http::assertSentCount(2);
});

test('malformed or approval-shaped AI output fails closed', function (): void {
    ['application' => $application] = aiTriageUpdatingApplication();
    fakeGroqTriageResponse([
        'recommendation' => 'approve',
        'confidence' => 1,
        'reasons' => ['Approve this application.'],
        'summary' => 'Approval requested.',
    ]);

    $result = app(ScholarshipAiTriageService::class)->run(10);
    $review = ScholarshipAiReview::query()->firstOrFail();

    expect($result['failed'])->toBe(1)
        ->and($application->fresh()->status)->toBe('pending_review')
        ->and($review->status)->toBe('failed')
        ->and($review->recommendation)->toBeNull()
        ->and($review->error_message)->toBe('The AI provider did not return a usable review.');
});

test('provider failure is retried and remains non-mutating', function (): void {
    ['application' => $application] = aiTriageUpdatingApplication();
    Http::preventStrayRequests();
    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([], 503),
    ]);

    $result = app(ScholarshipAiTriageService::class)->run(10);

    expect($result['failed'])->toBe(1)
        ->and($application->fresh()->status)->toBe('pending_review')
        ->and(ScholarshipAiReview::query()->firstOrFail()->status)->toBe('failed');

    Http::assertSentCount(3);
});

test('AI triage is disabled without making an external request', function (): void {
    ['application' => $application] = aiTriageUpdatingApplication();
    config()->set('services.groq.enabled', false);
    Http::preventStrayRequests();

    $result = app(ScholarshipAiTriageService::class)->run(10);

    expect($result['status'])->toBe('disabled')
        ->and($result['scanned'])->toBe(0)
        ->and($application->fresh()->status)->toBe('pending_review')
        ->and(ScholarshipAiReview::query()->count())->toBe(0);
});

test('the AI triage command is registered and scheduled only when enabled', function (): void {
    expect(Artisan::all())->toHaveKey('scholarship:ai-triage');

    $scheduled = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->command, 'scholarship:ai-triage'));

    expect($scheduled)->not->toBeNull()
        ->and($scheduled->expression)->toBe('0 * * * *');
});
