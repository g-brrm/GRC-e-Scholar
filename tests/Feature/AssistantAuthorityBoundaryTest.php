<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\User;
use App\Services\ScholarshipReviewService;
use App\Services\ScholarshipVoucherService;
use App\Services\StudentComplianceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function assistantAuthorityUser(string $role, string $code, ?string $position = null): User
{
    $user = User::factory()->create([
        'name' => "Authority {$code}",
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'scholarship_position' => $position,
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

/**
 * @return array{request: RenewalRequest, student: User, head: User, assistant: User}
 */
function assistantAuthorityRenewalFixture(): array
{
    $head = assistantAuthorityUser('admin', 'AUTH-HEAD-001', 'scholar_head');
    $assistant = assistantAuthorityUser('admin', 'AUTH-ASST-001', 'assistant');
    $student = assistantAuthorityUser('student', 'AUTH-STUDENT-001');
    $term = AcademicTerm::active();

    $rules = ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::Renewal->value, [
        'gratis_required_hours' => 0,
        'fellowship_required_count' => 0,
        'caregroup_required_count' => 0,
        'devotion_required_months' => 0,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $head->id);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'purpose' => ScholarshipApplicationPurpose::Renewal->value,
        'opens_at' => $window->opens_at,
        'closes_at' => $window->closes_at,
        'is_active' => true,
        'created_by' => $head->id,
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Authority Fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
        'location' => 'Main Hall',
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $head->id,
        'verified_at' => now(),
    ]);
    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDay()->toDateString(),
        'attended' => true,
        'verified_by' => $head->id,
        'verified_at' => now(),
    ]);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => [],
        'submitted_at' => now(),
    ]);

    foreach (['old_cor', 'gradeslip'] as $type) {
        RenewalDocument::query()->create([
            'renewal_request_id' => $request->id,
            'type' => $type,
            'original_name' => "{$type}.pdf",
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'checksum' => hash('sha256', "authority-{$type}"),
            'provider' => 'filesystem',
            'provider_key' => "authority/{$type}.pdf",
            'provider_metadata' => [],
            'status' => 'verified',
            'submitted_by' => $student->id,
            'reviewed_by' => $head->id,
            'reviewed_at' => now(),
        ]);
    }

    $snapshot = app(StudentComplianceService::class)->evaluationSnapshot(
        $student,
        $term->id,
        ScholarshipApplicationPurpose::Renewal->value,
        $rules,
        $request->fresh(),
    );
    $request->forceFill(['compliance_snapshot' => $snapshot])->save();

    return [
        'request' => $request->fresh(),
        'student' => $student,
        'head' => $head,
        'assistant' => $assistant,
    ];
}

test('assistant cannot finalize a Renewal request through the service boundary', function (): void {
    $fixture = assistantAuthorityRenewalFixture();

    expect(fn (): RenewalRequest => app(ScholarshipReviewService::class)->approveRenewal(
        $fixture['request'],
        $fixture['assistant'],
    ))->toThrow(HttpException::class);

    expect($fixture['request']->fresh()->status)->toBe('pending_review');
});

test('assistant cannot issue or void a voucher through the service boundary', function (): void {
    $fixture = assistantAuthorityRenewalFixture();
    $review = app(ScholarshipReviewService::class);
    $review->approveRenewal($fixture['request'], $fixture['head']);
    $approved = $fixture['request']->fresh();
    $voucherService = app(ScholarshipVoucherService::class);

    expect(fn (): mixed => $voucherService->issueFor($approved, $fixture['assistant']))
        ->toThrow(HttpException::class);

    $voucher = $approved->scholarshipVoucher()->firstOrFail();

    expect(fn (): mixed => $voucherService->void($voucher, $fixture['assistant'], 'Assistant boundary test'))
        ->toThrow(HttpException::class);

    expect($voucher->fresh()->status)->toBe('issued');
});
