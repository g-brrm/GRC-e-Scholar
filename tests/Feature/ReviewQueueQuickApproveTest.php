<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\ReviewQueues\AdvanceDutyQueue;
use App\Livewire\ReviewQueues\CaregroupAttendanceQueue;
use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Livewire\ReviewQueues\FellowshipAttendanceQueue;
use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\DevotionVerification;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyAssignment;
use App\Models\UpdatingApplication;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function quickApproveUser(string $role, string $codePrefix = 'QA'): User
{
    $user = User::factory()->create([
        'user_code' => $codePrefix.'-'.uniqid(),
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('authorized staff can quickApprove a pending GradeSlipQueue item', function (): void {
    $staff = quickApproveUser('scholarship_assistant', 'QA-GS-STAFF');
    $student = quickApproveUser('student', 'QA-GS-STUDENT');
    $term = AcademicTerm::active();

    $submission = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/quick-approve.pdf',
        'status' => 'pending',
        'gwa' => 1.75,
    ]);

    Livewire::actingAs($staff)
        ->test(GradeSlipQueue::class)
        ->call('quickApprove', $submission->id)
        ->assertHasNoErrors();

    expect($submission->fresh())
        ->status->toBe('verified')
        ->verified_by->toBe($staff->id)
        ->verified_at->not->toBeNull();
});

test('authorized staff can quickApprove a pending FellowshipAttendanceQueue item', function (): void {
    $staff = quickApproveUser('scholarship_assistant', 'QA-FA-STAFF');
    $student = quickApproveUser('student', 'QA-FA-STUDENT');
    $term = AcademicTerm::active();

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Quick Approve Fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);

    $attendance = FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
    ]);

    Livewire::actingAs($staff)
        ->test(FellowshipAttendanceQueue::class)
        ->call('quickApprove', $attendance->id)
        ->assertHasNoErrors();

    expect($attendance->fresh())
        ->verified_by->toBe($staff->id)
        ->verified_at->not->toBeNull();
});

test('authorized staff can quickApprove a pending CaregroupAttendanceQueue item', function (): void {
    $staff = quickApproveUser('scholarship_assistant', 'QA-CA-STAFF');
    $student = quickApproveUser('student', 'QA-CA-STUDENT');
    $term = AcademicTerm::active();

    $attendance = CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDay()->toDateString(),
        'attended' => true,
    ]);

    Livewire::actingAs($staff)
        ->test(CaregroupAttendanceQueue::class)
        ->call('quickApprove', $attendance->id)
        ->assertHasNoErrors();

    expect($attendance->fresh())
        ->verified_by->toBe($staff->id)
        ->verified_at->not->toBeNull();
});

test('authorized staff can quickApprove a pending AdvanceDutyQueue item', function (): void {
    $staff = quickApproveUser('scholarship_head', 'QA-AD-STAFF');
    $student = quickApproveUser('student', 'QA-AD-STUDENT');
    $term = AcademicTerm::active();

    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-QA-001',
    ]);

    $entry = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 10,
        'duty_type' => $assignment->hourEntryType(),
    ]);

    Livewire::actingAs($staff)
        ->test(AdvanceDutyQueue::class)
        ->call('quickApprove', $entry->id)
        ->assertHasNoErrors();

    expect($entry->fresh())
        ->verified_by->toBe($staff->id)
        ->verified_at->not->toBeNull();
});

test('authorized staff can quickApprove a pending UpdatingApprovalQueue item', function (): void {
    $staff = quickApproveUser('scholarship_assistant', 'QA-UP-STAFF');
    $student = quickApproveUser('student', 'QA-UP-STUDENT');
    $term = AcademicTerm::active();
    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;

    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $staff->id);

    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-QA-UP-001',
    ]);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 60,
        'verified_by' => $staff->id,
        'verified_at' => now(),
        'duty_type' => $assignment->hourEntryType(),
    ]);

    foreach (range(1, 4) as $index) {
        $schedule = FellowshipSchedule::query()->create([
            'academic_term_id' => $term->id,
            'title' => 'QA Updating Fellowship '.$index,
            'scheduled_date' => now()->subDays($index)->toDateString(),
        ]);

        FellowshipAttendance::query()->create([
            'user_id' => $student->id,
            'fellowship_schedule_id' => $schedule->id,
            'attended' => true,
            'verified_by' => $staff->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 8) as $index) {
        CaregroupAttendance::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'meeting_date' => now()->subDays($index + 10)->toDateString(),
            'attended' => true,
            'verified_by' => $staff->id,
            'verified_at' => now(),
        ]);
    }

    foreach (range(1, 4) as $month) {
        DevotionVerification::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'month_number' => $month,
            'status' => 'verified',
            'verified_by' => $staff->id,
            'verified_at' => now(),
            'source' => 'cell_leader',
        ]);
    }

    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/qa-updating.pdf',
        'status' => 'verified',
        'verified_by' => $staff->id,
        'verified_at' => now(),
        'gwa' => 2.00,
    ]);

    $application = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => [
            'purpose' => $purpose,
            'term_id' => $term->id,
            'rule_set' => $rules->snapshot(),
            'evaluated_at' => now()->toIso8601String(),
            'policy_pending' => false,
            'requirements_complete' => true,
            'requirements' => [],
        ],
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($staff)
        ->test(UpdatingApprovalQueue::class)
        ->call('quickApprove', $application->id)
        ->assertHasNoErrors();

    expect($application->fresh())
        ->status->toBe('approved')
        ->reviewed_by->toBe($staff->id)
        ->reviewed_at->not->toBeNull();
});

test('quickApprove returns 403 when user lacks approvePermissions', function (): void {
    $staff = quickApproveUser('scholarship_head', 'QA-UNAUTH-STAFF');
    $student = quickApproveUser('student', 'QA-UNAUTH-STUDENT');
    $unauthorized = quickApproveUser('employee', 'QA-UNAUTH-USER');
    $term = AcademicTerm::active();

    $submission = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/unauth.pdf',
        'status' => 'pending',
        'gwa' => 1.75,
    ]);

    Livewire::actingAs($unauthorized)
        ->test(GradeSlipQueue::class)
        ->assertForbidden();

    // User with review permission only cannot call quickApprove on UpdatingApprovalQueue
    $reviewOnly = quickApproveUser('employee', 'QA-REVIEW-ONLY');
    $reviewOnly->givePermissionTo('scholarship.applications.review');

    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $staff->id);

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
        'evaluation_snapshot' => [
            'purpose' => $purpose,
            'term_id' => $term->id,
            'rule_set' => $rules->snapshot(),
        ],
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($reviewOnly)
        ->test(UpdatingApprovalQueue::class)
        ->call('quickApprove', $application->id)
        ->assertForbidden();

    expect($submission->fresh()->status)->toBe('pending')
        ->and($application->fresh()->status)->toBe('pending_review');
});

test('all 6 review queue views render quickApprove and openReview inside action dropdown menu on pending rows for authorized users', function (): void {
    $staff = quickApproveUser('scholarship_head', 'QA-VIEW-STAFF');
    $student = quickApproveUser('student', 'QA-VIEW-STUDENT');
    $term = AcademicTerm::active();

    $gradeSlip = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/view-test.pdf',
        'status' => 'pending',
        'gwa' => 1.75,
    ]);

    $devotion = DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'status' => 'pending',
    ]);

    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'View Test Fellowship',
        'scheduled_date' => now()->subDay()->toDateString(),
    ]);

    $fellowship = FellowshipAttendance::query()->create([
        'user_id' => $student->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
    ]);

    $caregroup = CaregroupAttendance::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDay()->toDateString(),
        'attended' => true,
    ]);

    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-VIEW-001',
    ]);

    $advanceDuty = GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 10,
        'duty_type' => $assignment->hourEntryType(),
    ]);

    $purpose = ScholarshipApplicationPurpose::UpdatingMidterm->value;
    $rules = ScholarshipRuleSet::createPublished($term->id, $purpose, [
        'gratis_required_hours' => 10,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $staff->id);

    $readyStudent = quickApproveUser('student', 'QA-VIEW-READY-STUDENT');

    $readyAssignment = StudentDutyAssignment::query()->create([
        'student_id' => $readyStudent->id,
        'academic_term_id' => $term->id,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-VIEW-READY-001',
    ]);

    GratisHour::query()->create([
        'user_id' => $readyStudent->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $readyAssignment->id,
        'hours' => 10,
        'verified_by' => $staff->id,
        'verified_at' => now(),
        'duty_type' => $readyAssignment->hourEntryType(),
    ]);

    FellowshipAttendance::query()->create([
        'user_id' => $readyStudent->id,
        'fellowship_schedule_id' => $schedule->id,
        'attended' => true,
        'verified_by' => $staff->id,
        'verified_at' => now(),
    ]);

    CaregroupAttendance::query()->create([
        'user_id' => $readyStudent->id,
        'academic_term_id' => $term->id,
        'meeting_date' => now()->subDay()->toDateString(),
        'attended' => true,
        'verified_by' => $staff->id,
        'verified_at' => now(),
    ]);

    DevotionVerification::query()->create([
        'user_id' => $readyStudent->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'status' => 'verified',
        'verified_by' => $staff->id,
        'verified_at' => now(),
        'source' => 'cell_leader',
    ]);

    $verifiedGradeSlip = GradeSlipSubmission::query()->create([
        'user_id' => $readyStudent->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/view-ready.pdf',
        'status' => 'verified',
        'verified_by' => $staff->id,
        'verified_at' => now(),
        'gwa' => 1.75,
    ]);

    $cycle = ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => $purpose,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    $updating = UpdatingApplication::query()->create([
        'user_id' => $readyStudent->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => [
            'purpose' => $purpose,
            'term_id' => $term->id,
            'rule_set' => $rules->snapshot(),
            'evaluated_at' => now()->toIso8601String(),
            'policy_pending' => false,
            'requirements_complete' => true,
            'requirements' => [],
        ],
        'submitted_at' => now(),
    ]);

    $expectations = [
        [GradeSlipQueue::class, $gradeSlip->id],
        [DevotionNotebookQueue::class, $devotion->id],
        [FellowshipAttendanceQueue::class, $fellowship->id],
        [CaregroupAttendanceQueue::class, $caregroup->id],
        [AdvanceDutyQueue::class, $advanceDuty->id],
        [UpdatingApprovalQueue::class, $updating->id],
    ];

    foreach ($expectations as [$componentClass, $itemId]) {
        $html = Livewire::actingAs($staff)
            ->test($componentClass)
            ->html();

        $quickApprovePos = strpos($html, 'wire:click="quickApprove('.$itemId.')"');
        $openReviewPos = strpos($html, 'wire:click="openReview('.$itemId.')"');
        $menuPos = strpos($html, 'data-flux-menu');

        expect($menuPos)->not->toBeFalse()
            ->and($quickApprovePos)->not->toBeFalse()
            ->and($openReviewPos)->not->toBeFalse()
            ->and($quickApprovePos)->toBeGreaterThan($menuPos)
            ->and($openReviewPos)->toBeGreaterThan($menuPos)
            ->and($html)->toContain('data-flux-menu-item');

        preg_match('/<td[^>]*data-col="actions"[^>]*>(.*?)<\/td>/s', $html, $actionsCellMatch);
        expect($actionsCellMatch)->not->toBeEmpty();
        $actionsCellHtml = $actionsCellMatch[1];

        $dropdownStartPos = strpos($actionsCellHtml, '<ui-dropdown');
        $dropdownEndPos = strrpos($actionsCellHtml, '</ui-dropdown>');

        expect($dropdownStartPos)->not->toBeFalse()
            ->and($dropdownEndPos)->not->toBeFalse();

        $beforeDropdown = substr($actionsCellHtml, 0, $dropdownStartPos);
        $afterDropdown = substr($actionsCellHtml, $dropdownEndPos + strlen('</ui-dropdown>'));

        expect($beforeDropdown)->not->toContain('<button')
            ->and($beforeDropdown)->not->toContain('data-flux-button')
            ->and($afterDropdown)->not->toContain('<button')
            ->and($afterDropdown)->not->toContain('data-flux-button')
            ->and($actionsCellHtml)->toContain('data-flux-dropdown')
            ->and($actionsCellHtml)->toContain('data-flux-menu');
    }

    // User without approve permission should not see quickApprove button on UpdatingApprovalQueue
    $reviewOnly = quickApproveUser('employee', 'QA-VIEW-REVIEW-ONLY');
    $reviewOnly->givePermissionTo('scholarship.applications.review');

    $reviewOnlyHtml = Livewire::actingAs($reviewOnly)
        ->test(UpdatingApprovalQueue::class)
        ->html();

    expect($reviewOnlyHtml)
        ->not->toContain('wire:click="quickApprove(')
        ->toContain('wire:click="openReview('.$updating->id.')"');

    // Non-pending filter in GradeSlipQueue should not render quickApprove
    $verifiedHtml = Livewire::actingAs($staff)
        ->test(GradeSlipQueue::class)
        ->set('statusFilter', 'verified')
        ->html();

    expect($verifiedHtml)
        ->not->toContain('wire:click="quickApprove('.$verifiedGradeSlip->id.')"');
});
