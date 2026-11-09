<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\StudentDutyAssignments;
use App\Livewire\StudentGratisHours;
use App\Livewire\StudentNotificationBell;
use App\Livewire\StudentRenewal;
use App\Livewire\StudentVouchers;
use App\Models\AcademicTerm;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\StudentDutyAssignment;
use App\Models\StudentDutyBatch;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\StudentComplianceService;
use App\Services\StudentDutyAssignmentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function studentPortalWorkflowUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user->fresh();
}

function studentPortalWorkflowVoucher(RenewalRequest $request, string $code): ScholarshipVoucher
{
    return ScholarshipVoucher::query()->create([
        'renewal_request_id' => $request->id,
        'code_hash' => hash('sha256', $code),
        'code_ciphertext' => $code,
        'status' => 'issued',
        'issued_at' => now(),
    ]);
}

test('duty assignment keeps each scholar on one track and counts only linked entries', function (): void {
    $operator = studentPortalWorkflowUser('scholarship_assistant');
    $student = studentPortalWorkflowUser('student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(StudentDutyAssignmentService::class);
    $batch = $service->saveBatch($term, 1, '2026-08-01', '2026-09-30', $operator);

    $service->saveBatch($term, 2, '2026-10-01', '2026-12-01', $operator);

    $regularAssignment = $service->assign($student, $term, 'regular_duty', $batch, null, null, null, null, $operator);
    $advanceAssignment = $service->assign($student, $term, 'advance_duty', null, 'ADV-2026-014', null, null, null, $operator);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $advanceAssignment->id,
        'hours' => 6.5,
        'verified_by' => $operator->id,
        'verified_at' => now(),
        'duty_type' => 'advance_duty',
    ]);

    foreach (['regular_duty', 'beadle_credit'] as $historicalType) {
        GratisHour::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $term->id,
            'hours' => 20,
            'verified_by' => $operator->id,
            'verified_at' => now(),
            'duty_type' => $historicalType,
        ]);
    }

    $breakdown = app(StudentComplianceService::class)->gratisHourBreakdown($student, $term->id);

    expect($advanceAssignment->id)->toBe($regularAssignment->id)
        ->and($advanceAssignment->duty_type)->toBe('advance_duty')
        ->and(StudentDutyAssignment::query()->where('student_id', $student->id)->where('academic_term_id', $term->id)->count())->toBe(1)
        ->and($student->notifications()->count())->toBe(2)
        ->and($breakdown['assignment']->duty_type)->toBe('advance_duty')
        ->and($breakdown['totalHours'])->toBe(6.5)
        ->and($breakdown['verifiedHours'])->toBe(6.5)
        ->and($breakdown['regularDuty']['hours'])->toBe(0.0)
        ->and($breakdown['beadleCredits']['hours'])->toBe(0.0);

    expect(fn (): StudentDutyAssignment => $service->assign(
        $student,
        $term,
        'beadle',
        null,
        null,
        null,
        null,
        null,
        $operator,
    ))->toThrow(ValidationException::class);
});

test('scholarship assistants can configure batches and assign a beadle from the duty page', function (): void {
    $operator = studentPortalWorkflowUser('scholarship_assistant');
    $student = studentPortalWorkflowUser('student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    Livewire::actingAs($operator)
        ->test(StudentDutyAssignments::class)
        ->assertSee('Regular duty batches')
        ->set('batchDates.1.starts_on', '2026-08-01')
        ->set('batchDates.1.ends_on', '2026-09-30')
        ->set('batchDates.2.starts_on', '2026-10-01')
        ->set('batchDates.2.ends_on', '2026-12-01')
        ->call('saveBatches')
        ->assertHasNoErrors()
        ->call('openAssignmentModal', $student->id)
        ->set('dutyType', 'beadle')
        ->call('saveAssignment')
        ->assertHasNoErrors();

    expect(StudentDutyBatch::query()->where('academic_term_id', $term->id)->count())->toBe(2)
        ->and(StudentDutyAssignment::query()
            ->where('student_id', $student->id)
            ->where('academic_term_id', $term->id)
            ->value('duty_type'))->toBe('beadle');
});

test('beadle assignment counts beadle credits as the only active duty type', function (): void {
    $operator = studentPortalWorkflowUser('scholarship_head');
    $student = studentPortalWorkflowUser('student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $assignment = app(StudentDutyAssignmentService::class)->assign(
        $student,
        $term,
        'beadle',
        null,
        null,
        null,
        null,
        null,
        $operator,
    );
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 2,
        'verified_by' => $operator->id,
        'verified_at' => now(),
        'duty_type' => 'beadle_credit',
    ]);

    $breakdown = app(StudentComplianceService::class)->gratisHourBreakdown($student, $term->id);

    expect($assignment->duty_type)->toBe('beadle')
        ->and($assignment->hourEntryType())->toBe('beadle_credit')
        ->and($breakdown['totalHours'])->toBe(2.0)
        ->and($breakdown['beadleCredits']['verifiedHours'])->toBe(2.0)
        ->and($breakdown['regularDuty']['hours'])->toBe(0.0)
        ->and($breakdown['advanceDuty']['hours'])->toBe(0.0);
});

test('the student Gratis table uses the attendance-style scroll layout and marks historical rows', function (): void {
    $operator = studentPortalWorkflowUser('scholarship_assistant');
    $student = studentPortalWorkflowUser('student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $assignment = app(StudentDutyAssignmentService::class)->assign(
        $student,
        $term,
        'advance_duty',
        null,
        'ADV-2026-014',
        null,
        null,
        null,
        $operator,
    );

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 4,
        'verified_by' => $operator->id,
        'verified_at' => now(),
        'duty_type' => 'advance_duty',
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'hours' => 10,
        'duty_type' => 'regular_duty',
    ]);

    Livewire::actingAs($student)
        ->test(StudentGratisHours::class)
        ->assertSee('Assigned Duty')
        ->assertSee('Advance Duty')
        ->assertSee('Paper reference: ADV-2026-014')
        ->assertSee('Historical · not counted')
        ->assertSee('data-responsive-table="scroll"', false);
});

test('saving both regular duty batches rolls back if one has verified duty hours', function (): void {
    $operator = studentPortalWorkflowUser('scholarship_assistant');
    $student = studentPortalWorkflowUser('student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);
    $service = app(StudentDutyAssignmentService::class);
    $batchOne = $service->saveBatch($term, 1, '2026-01-01', '2026-01-31', $operator);
    $batchTwo = $service->saveBatch($term, 2, '2026-02-01', '2026-02-28', $operator);
    $assignment = $service->assign($student, $term, 'regular_duty', $batchTwo, null, null, null, null, $operator);

    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 1,
        'verified_by' => $operator->id,
        'verified_at' => now(),
        'duty_type' => 'regular_duty',
    ]);

    expect(fn (): array => $service->saveBatches($term, [
        1 => ['starts_on' => '2026-03-01', 'ends_on' => '2026-03-31'],
        2 => ['starts_on' => '2026-04-01', 'ends_on' => '2026-04-30'],
    ], $operator))->toThrow(ValidationException::class);

    expect($batchOne->fresh()->starts_on->toDateString())->toBe('2026-01-01');
});

test('an open renewal schedule lets a student start a draft before document verification', function (): void {
    $operator = studentPortalWorkflowUser('scholarship_assistant');
    $student = studentPortalWorkflowUser('student');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::Renewal->value, [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $operator->id);

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);

    Livewire::actingAs($student)
        ->test(StudentRenewal::class)
        ->assertSee('Renewal applications are open')
        ->assertSee('Apply for Renewal')
        ->call('startRenewal')
        ->assertSee('Renewal Application Draft')
        ->call('submitRenewal')
        ->assertHasErrors('eligibility');

    expect(RenewalRequest::query()
        ->where('user_id', $student->id)
        ->where('academic_term_id', $term->id)
        ->where('renewal_window_id', $window->id)
        ->value('status'))->toBe('draft');

    $closedStudent = studentPortalWorkflowUser('student');
    $closedStudent->academicTerms()->attach($term->id);
    $window->update(['closes_at' => now()->subMinute()]);

    Livewire::actingAs($closedStudent)
        ->test(StudentRenewal::class)
        ->assertSee('Renewal Schedule')
        ->assertSee('Closed')
        ->assertDontSee('Apply for Renewal');
});

test('students see only approved vouchers issued to their own renewal requests', function (): void {
    $student = studentPortalWorkflowUser('student');
    $otherStudent = studentPortalWorkflowUser('student');
    $pendingStudent = studentPortalWorkflowUser('student');
    $term = AcademicTerm::active();
    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
    ]);

    $approvedRequest = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
    ]);
    $pendingRequest = RenewalRequest::query()->create([
        'user_id' => $pendingStudent->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'pending_review',
    ]);
    $otherRequest = RenewalRequest::query()->create([
        'user_id' => $otherStudent->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'status' => 'approved',
    ]);

    studentPortalWorkflowVoucher($approvedRequest, 'GRC-OWN-2026-001');
    studentPortalWorkflowVoucher($pendingRequest, 'GRC-PENDING-2026-002');
    studentPortalWorkflowVoucher($otherRequest, 'GRC-OTHER-2026-003');

    Livewire::actingAs($student)
        ->test(StudentVouchers::class)
        ->assertSee('GRC-OWN-2026-001')
        ->assertDontSee('GRC-PENDING-2026-002')
        ->assertDontSee('GRC-OTHER-2026-003');
});

test('the notification bell shows database updates and marks them read', function (): void {
    $student = studentPortalWorkflowUser('student');
    $student->notify(new StudentPortalNotification(
        title: 'Renewal approved',
        message: 'Your voucher is ready to view.',
        url: route('student.vouchers'),
        icon: 'ticket',
    ));
    $notification = $student->notifications()->firstOrFail();

    Livewire::actingAs($student)
        ->test(StudentNotificationBell::class)
        ->assertSee('Renewal approved')
        ->assertSee('1 unread')
        ->call('markAsRead', $notification->id)
        ->assertSee('0 unread');

    expect($notification->fresh()->read_at)->not->toBeNull();
});
