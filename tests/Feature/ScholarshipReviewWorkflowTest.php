<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Events\RenewalApproved;
use App\Events\UpdatingApproved;
use App\Events\VoucherIssued;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ReviewQueueService;
use App\Services\ScholarshipReviewService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function reviewUser(string $role): User
{
    $user = User::factory()->create();
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function reviewRuleSet(User $publisher, string $purpose, array $overrides = []): ScholarshipRuleSet
{
    return ScholarshipRuleSet::createPublished(AcademicTerm::activeId(), $purpose, $overrides + [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $publisher->id);
}

function reviewSnapshot(ScholarshipRuleSet $rules, string $purpose, bool $complete = true, bool $policyPending = false): array
{
    return [
        'purpose' => $purpose,
        'term_id' => AcademicTerm::activeId(),
        'rule_set' => $rules->snapshot(),
        'evaluated_at' => now()->toIso8601String(),
        'policy_pending' => $policyPending,
        'requirements_complete' => $complete,
        'requirements' => [],
    ];
}

function completeReviewEvidence(User $student, AcademicTerm $term, User $verifier, ?RenewalRequest $request = null): void
{
    $assignment = StudentDutyAssignment::query()->firstOrCreate(
        ['student_id' => $student->id, 'academic_term_id' => $term->id],
        ['duty_type' => 'advance_duty', 'paper_reference' => 'ADV-REVIEW-001'],
    );

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $term->id,
            'title' => 'Review Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);

        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'meeting_date' => now()->subDays($index + 10)->toDateString(),
            'attended' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionVerification::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'month_number' => $month,
            'status' => 'verified',
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'source' => 'cell_leader',
        ]);
    }

    if ($request === null) {
        return;
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 2.50,
    ]);

    foreach (['old_cor', 'gradeslip'] as $type) {
        RenewalDocument::query()->create([
            'renewal_request_id' => $request->id,
            'type' => $type,
            'original_name' => $type.'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 100,
            'checksum' => hash('sha256', $type),
            'provider' => 'filesystem',
            'provider_key' => 'review/'.$type.'.pdf',
            'provider_metadata' => [],
            'status' => 'verified',
            'submitted_by' => $student->id,
            'reviewed_by' => $verifier->id,
            'reviewed_at' => now(),
        ]);
    }
}

test('Assistant can approve a complete Updating snapshot and stale approval cannot overwrite it', function (): void {
    $assistant = reviewUser('scholarship_assistant');
    $student = reviewUser('student');
    $term = AcademicTerm::active();
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = reviewRuleSet($assistant, $purpose);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => reviewSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);
    completeReviewEvidence($student, $term, $assistant);
    $submittedSnapshot = $application->evaluation_snapshot;
    DevotionVerification::query()->where('user_id', $student->id)->firstOrFail()->update([
        'status' => 'revoked',
    ]);
    Event::fake([UpdatingApproved::class]);

    expect(fn (): UpdatingApplication => app(ScholarshipReviewService::class)->approveUpdating($application, $assistant))
        ->toThrow(ValidationException::class);

    DevotionVerification::query()->where('user_id', $student->id)->firstOrFail()->update([
        'status' => 'verified',
    ]);

    $reviewed = app(ScholarshipReviewService::class)->approveUpdating($application, $assistant);

    expect($reviewed->status)->toBe('approved')
        ->and($reviewed->reviewed_by)->toBe($assistant->id)
        ->and($reviewed->evaluation_snapshot)->toBe($submittedSnapshot)
        ->and(fn (): UpdatingApplication => app(ScholarshipReviewService::class)->approveUpdating($application, $assistant))
        ->toThrow(ValidationException::class);

    Event::assertDispatchedTimes(UpdatingApproved::class, 1);
});

test('unresolved policy stays pending and Renewal approval uses its submitted rule snapshot', function (): void {
    $assistant = reviewUser('scholarship_assistant');
    $head = reviewUser('scholarship_head');
    $student = reviewUser('student');
    $term = AcademicTerm::active();
    $updatingPurpose = ScholarshipApplicationPurpose::UpdatingFinals->value;
    $pendingRules = reviewRuleSet($assistant, $updatingPurpose, ['configuration' => []]);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $updatingPurpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $pendingApplication = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $pendingRules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $pendingRules->snapshot(),
        'evaluation_snapshot' => reviewSnapshot($pendingRules, $updatingPurpose, true, true),
        'submitted_at' => now(),
    ]);

    expect(fn (): UpdatingApplication => app(ScholarshipReviewService::class)->approveUpdating($pendingApplication, $assistant))
        ->toThrow(ValidationException::class);

    $renewalPurpose = ScholarshipApplicationPurpose::Renewal->value;
    $oldRules = reviewRuleSet($head, $renewalPurpose);
    reviewRuleSet($head, $renewalPurpose, ['gratis_required_hours' => 99]);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $oldRules->id,
        'status' => 'submitted',
        'rule_snapshot' => $oldRules->snapshot(),
        'compliance_snapshot' => reviewSnapshot($oldRules, $renewalPurpose),
        'submitted_at' => now(),
    ]);
    completeReviewEvidence($student, $term, $head, $request);

    $unpositionedAdmin = User::factory()->create([
        'email' => 'plain-admin-review@grc-attendance.local',
        'user_code' => 'REV-PLAIN-001',
        'scholarship_position' => null,
        'status' => 'active',
    ]);
    $unpositionedAdmin->syncRoles(['admin']);

    expect(fn (): RenewalRequest => app(ScholarshipReviewService::class)->approveRenewal($request, $unpositionedAdmin))
        ->toThrow(HttpException::class);

    Event::fake([RenewalApproved::class, VoucherIssued::class]);
    $approved = app(ScholarshipReviewService::class)->approveRenewal($request, $assistant);

    expect($approved->status)->toBe('approved')
        ->and($approved->scholarship_rule_set_id)->toBe($oldRules->id)
        ->and($approved->rule_snapshot['version'])->toBe($oldRules->version)
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->count())->toBe(1);

    Event::assertDispatchedTimes(RenewalApproved::class, 1);
    Event::assertDispatchedTimes(VoucherIssued::class, 1);
});

test('Super Admin can finalize an eligible Renewal through the standard approval path', function (): void {
    $superAdmin = reviewUser('superadmin');
    $student = reviewUser('student');
    $term = AcademicTerm::active();
    $rules = reviewRuleSet($superAdmin, ScholarshipApplicationPurpose::Renewal->value);
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'submitted',
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => reviewSnapshot($rules, ScholarshipApplicationPurpose::Renewal->value),
        'submitted_at' => now(),
    ]);
    completeReviewEvidence($student, $term, $superAdmin, $request);

    $approved = app(ScholarshipReviewService::class)->approveRenewal($request, $superAdmin);

    expect($approved->status)->toBe('approved')
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->count())->toBe(1);
});

test('review rejection is centralized and requires a review-capable actor', function (): void {
    $assistant = reviewUser('scholarship_assistant');
    $student = reviewUser('student');
    $term = AcademicTerm::active();
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = reviewRuleSet($assistant, $purpose);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => reviewSnapshot($rules, $purpose),
        'submitted_at' => now(),
    ]);

    app(ScholarshipReviewService::class)->reject($application, $assistant, 'Needs official review.');

    expect($application->fresh()->status)->toBe('rejected')
        ->and($application->fresh()->review_notes)->toBe('Needs official review.');
});

test('draft renewals do not appear in the approval queue', function (): void {
    $student = reviewUser('student');
    $term = AcademicTerm::active();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $draft = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'draft',
    ]);

    expect(app(ReviewQueueService::class)->pendingRenewalRequests($term->id)->pluck('id'))
        ->not->toContain($draft->id);
});
