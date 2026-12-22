<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Events\UpdatingApproved;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Livewire\ScholarshipPeriods;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use App\Services\ScholarshipApplicationReadinessService;
use App\Services\ScholarshipApplicationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function autoApprovalScenario(bool $autoApprove, bool $hasPolicy = true): array
{
    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');
    $student = User::factory()->create();
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 10,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
        'configuration' => $hasPolicy ? ['approval_policy' => 'confirmed'] : [],
    ], $admin->id);
    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
        'auto_approve_updating' => $autoApprove,
    ]);

    return compact('admin', 'student', 'term', 'rules', 'cycle');
}

function completeAutoApprovalEvidence(User $student, AcademicTerm $term, User $verifier): void
{
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-AUTO-'.str_pad((string) $student->id, 5, '0', STR_PAD_LEFT),
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 10,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Auto approval fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
    ]);
    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDays(2)->toDateString(),
        'attended' => true,
        'verified_by' => $verifier->id,
        'verified_at' => now(),
    ]);
    DevotionVerification::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'source' => 'cell_leader',
    ]);
    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $verifier->id,
        'verified_at' => now(),
        'gwa' => 2.00,
    ]);
}

test('cycle auto approval defaults off and a positioned admin can change it with an audit record', function (): void {
    ['admin' => $admin, 'cycle' => $cycle] = autoApprovalScenario(false);

    expect($cycle->fresh()->auto_approve_updating)->toBeFalse();

    Livewire::actingAs($admin)
        ->test(ScholarshipPeriods::class)
        ->call('toggleCycleAutoApproval', $cycle->id)
        ->assertHasNoErrors();

    expect($cycle->fresh()->auto_approve_updating)->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'scholarship_cycle_auto_approval_enabled',
        'target_id' => $cycle->id,
    ]);
});

test('new Updating cycles created without explicit flag default auto approval to enabled', function (): void {
    ['admin' => $admin, 'term' => $term] = autoApprovalScenario(false);

    $cycle = app(ScholarshipApplicationService::class)->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
        'opens_at' => now('Asia/Manila')->toDateTimeString(),
        'closes_at' => now('Asia/Manila')->addDays(6)->toDateTimeString(),
    ], $admin);

    expect($cycle->auto_approve_updating)->toBeTrue()
        ->and($cycle->auto_approve_renewal)->toBeFalse();
});

test('unpositioned admins and unrelated roles cannot change cycle auto approval', function (string $role): void {
    ['cycle' => $cycle] = autoApprovalScenario(false);
    $actor = User::factory()->create();
    assignTestPrimaryRole($actor, $role);
    $this->actingAs($actor);

    expect(fn () => (new ScholarshipPeriods)->toggleCycleAutoApproval($cycle->id))
        ->toThrow(HttpException::class);

    expect($cycle->fresh()->auto_approve_updating)->toBeFalse();
})->with(['admin', 'employee', 'student']);

test('fully compliant Updating submissions auto approve only when the cycle toggle is enabled', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = autoApprovalScenario(true);
    completeAutoApprovalEvidence($student, $term, $admin);
    Event::fake([UpdatingApproved::class]);

    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);

    expect($application->status)->toBe('approved')
        ->and($application->approval_source)->toBe('system_auto')
        ->and($application->reviewed_by)->toBeNull()
        ->and($application->attempts()->first()->decision_source)->toBe('system_auto');

    $audit = DB::table('audit_logs')->where('action', 'updating_approved')->latest('id')->first();
    expect($audit?->user_id)->toBeNull()
        ->and(json_decode((string) $audit?->context, true)['actor_type'] ?? null)->toBe('system');
    Event::assertDispatchedTimes(UpdatingApproved::class, 1);
});

test('auto approval stays off for incomplete evidence and missing policy blocks with an explicit warning', function (): void {
    ['admin' => $admin, 'student' => $student, 'cycle' => $cycle] = autoApprovalScenario(true, false);

    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    $readiness = app(ScholarshipApplicationReadinessService::class)->evaluate($application);

    expect($application->status)->toBe('pending_review')
        ->and($application->approval_source)->toBeNull()
        ->and($readiness['is_ready'])->toBeFalse()
        ->and(collect($readiness['blocking_reasons'])->contains(
            fn (string $reason): bool => str_contains($reason, 'policy reference is missing'),
        ))->toBeTrue();

    Livewire::actingAs($admin)
        ->test(UpdatingApprovalQueue::class)
        ->assertSee('Policy reference missing. Approval is blocked until a referenced policy is published.');
});

test('cycle editor warns the admin when the policy reference is blank', function (): void {
    ['admin' => $admin] = autoApprovalScenario(false);

    Livewire::actingAs($admin)
        ->test(ScholarshipPeriods::class)
        ->call('openRuleModal')
        ->assertSee('No policy reference is set. Applications using this rule version cannot be approved');
});

test('auto approved applications have a dedicated filter and renewal cycles cannot enable auto approval', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = autoApprovalScenario(true);
    completeAutoApprovalEvidence($student, $term, $admin);
    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);

    Livewire::actingAs($admin)
        ->test(UpdatingApprovalQueue::class)
        ->set('applicationFilter', 'auto_approved')
        ->assertSee($student->name)
        ->assertSee('Auto-approved by system');

    $renewal = app(ScholarshipApplicationService::class)->createCycle([
        'academic_term_id' => $term->id,
        'purpose' => ScholarshipApplicationPurpose::Renewal->value,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
        'auto_approve_updating' => true,
    ], $admin);

    expect($application->approval_source)->toBe('system_auto')
        ->and($renewal->fresh()->auto_approve_updating)->toBeFalse();
});

test('terminal time-out credits verified gratis hours, reports missing duty assignment, and auto-approves pending Updating', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = autoApprovalScenario(true);
    assignTestPrimaryRole($student, 'student');
    $student->forceFill(['user_code' => 'STU-AUTO-100', 'status' => 'active'])->save();

    // Missing duty assignment reports a clear skip message instead of silent no-op.
    $terminal = app(\App\Services\AttendanceTerminalService::class);
    $this->travelTo(now()->setTime(9, 0));
    $terminal->recordByEntry('STU-AUTO-100', $admin->id, true);
    $this->travelTo(now()->setTime(11, 0));
    $skippedOut = $terminal->recordByEntry('STU-AUTO-100', $admin->id, true);
    expect($skippedOut['message'])->toContain('No active duty assignment')
        ->and($skippedOut['gratis_hours_credited'])->toBe(0.0);

    // Fulfill all requirements except 2 gratis hours, submit Updating (stays pending).
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-TERM-100',
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 8,
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Terminal trigger fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);
    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDays(2)->toDateString(),
        'attended' => true,
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);
    DevotionVerification::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'status' => 'verified',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'source' => 'cell_leader',
    ]);
    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'gwa' => 2.00,
    ]);

    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    expect($application->fresh()->status)->toBe('pending_review');

    // Next day TIME IN + TIME OUT credits 2 verified gratis hrs and auto-approves Updating immediately.
    $this->travelTo(now()->addDay()->setTime(9, 0));
    $terminal->recordByEntry('STU-AUTO-100', $admin->id, true);
    $this->travelTo(now()->setTime(11, 0));
    $creditedOut = $terminal->recordByEntry('STU-AUTO-100', $admin->id, true);

    expect($creditedOut['gratis_hours_credited'])->toBe(2.0)
        ->and($creditedOut['message'])->toContain('Credited 2 gratis hr(s) (auto-verified)')
        ->and($application->fresh()->status)->toBe('approved')
        ->and($application->fresh()->approval_source)->toBe('system_auto');
});

test('direct caregroup QR scan auto-verifies and immediately auto-approves pending Updating', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = autoApprovalScenario(true);
    assignTestPrimaryRole($student, 'student');
    $student->forceFill(['user_code' => 'STU-CARE-200', 'status' => 'active'])->save();

    $leader = User::factory()->create();
    assignTestPrimaryRole($leader, 'cell_group_leader');

    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-CARE-200',
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 10,
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Caregroup trigger fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);
    DevotionVerification::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'status' => 'verified',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'source' => 'cell_leader',
    ]);
    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'verified',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'gwa' => 2.00,
    ]);

    $application = app(ScholarshipApplicationService::class)->submitUpdating($student, $cycle);
    expect($application->fresh()->status)->toBe('pending_review');

    $attendance = app(\App\Services\ScholarshipAttendanceService::class)->recordCaregroupDirect('STU-CARE-200', $leader);

    expect($attendance->verified_at)->not->toBeNull()
        ->and($attendance->verified_by)->toBe($leader->id)
        ->and($application->fresh()->status)->toBe('approved')
        ->and($application->fresh()->approval_source)->toBe('system_auto');
});

test('verifying the last requirement auto-submits and auto-approves Updating without manual student submit', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = autoApprovalScenario(true);
    assignTestPrimaryRole($student, 'student');
    $student->forceFill(['status' => 'active'])->save();

    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-AUTOSUB-100',
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 10,
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Auto-submit fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);
    FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);
    CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDays(2)->toDateString(),
        'attended' => true,
        'verified_by' => $admin->id,
        'verified_at' => now(),
    ]);
    DevotionVerification::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'status' => 'verified',
        'verified_by' => $admin->id,
        'verified_at' => now(),
        'source' => 'cell_leader',
    ]);
    $slip = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'pending',
        'gwa' => 2.00,
    ]);

    expect(\App\Models\UpdatingApplication::query()->where('user_id', $student->id)->where('scholarship_cycle_id', $cycle->id)->exists())->toBeFalse();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\ReviewQueues\GradeSlipQueue::class)
        ->call('openReview', $slip->id)
        ->call('approve');

    $application = \App\Models\UpdatingApplication::query()
        ->where('user_id', $student->id)
        ->where('scholarship_cycle_id', $cycle->id)
        ->first();

    expect($application)->not->toBeNull()
        ->and($application->status)->toBe('approved')
        ->and($application->approval_source)->toBe('system_auto');
});

test('automation sweep auto-submits compliant scholars but never overrides a human rejection', function (): void {
    ['admin' => $admin, 'student' => $student, 'term' => $term, 'cycle' => $cycle] = autoApprovalScenario(true);
    assignTestPrimaryRole($student, 'student');
    $student->forceFill(['status' => 'active'])->save();
    completeAutoApprovalEvidence($student, $term, $admin);

    $rejectedStudent = User::factory()->create();
    assignTestPrimaryRole($rejectedStudent, 'student');
    $rejectedStudent->forceFill(['status' => 'active'])->save();
    $rejectedStudent->academicTerms()->attach($term->id);
    completeAutoApprovalEvidence($rejectedStudent, $term, $admin);

    $rejectedApp = app(ScholarshipApplicationService::class)->submitUpdating($rejectedStudent, $cycle);
    $rejectedApp->forceFill([
        'status' => 'rejected',
        'approval_source' => 'manual',
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ])->save();

    $result = app(\App\Services\ScholarshipAutomationService::class)->sweep();

    expect($result['updating']['approved'])->toBe(1)
        ->and(\App\Models\UpdatingApplication::query()->where('user_id', $student->id)->where('scholarship_cycle_id', $cycle->id)->value('status'))->toBe('approved')
        ->and($rejectedApp->fresh()->status)->toBe('rejected');
});
