<?php

use App\Livewire\AdminDevotionNotebooks;
use App\Livewire\AdminGradeSlips;
use App\Livewire\AdminGratisHours;
use App\Livewire\FellowshipSchedules;
use App\Livewire\RenewalRequests;
use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\StudentRenewal;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\User;
use App\Services\StudentComplianceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function validationHardeningAdmin(): User
{
    $admin = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($admin, 'scholarship_head');

    return $admin->fresh();
}

function validationHardeningTerm(): AcademicTerm
{
    return AcademicTerm::query()->create([
        'academic_year_start' => 2030,
        'academic_year_end' => 2031,
        'semester' => '1st Semester',
        'is_active' => true,
    ]);
}

test('student renewal reports a validation error when no renewal window is open', function (): void {
    $term = validationHardeningTerm();
    $student = User::factory()->create();
    $student->assignRole('student');

    $compliance = Mockery::mock(StudentComplianceService::class);
    $compliance->shouldReceive('renewalChecklist')->andReturn([]);
    $compliance->shouldReceive('currentRuleSet')->andReturn(ScholarshipRuleSet::current());
    $compliance->shouldReceive('maximumGwa')->with(null)->andReturn(4.0);
    $compliance->shouldReceive('isEligibleForRenewal')->andReturnTrue();
    app()->instance(StudentComplianceService::class, $compliance);

    Livewire::actingAs($student)
        ->test(StudentRenewal::class)
        ->set('selectedRenewalDate', '2030-09-01')
        ->call('submitRenewal')
        ->assertHasErrors('renewalWindow');

    expect(RenewalRequest::query()->where('academic_term_id', $term->id)->count())->toBe(0);
});

test('gratis hours only accept student accounts', function (): void {
    validationHardeningTerm();
    $admin = validationHardeningAdmin();
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    Livewire::actingAs($admin)
        ->test(AdminGratisHours::class)
        ->set('userId', (string) $employee->id)
        ->set('hours', '2.5')
        ->set('description', 'Invalid employee assignment')
        ->call('save')
        ->assertHasErrors('userId');

    expect(GratisHour::query()->count())->toBe(0);
});

test('fellowship attendance only accepts student accounts', function (): void {
    $term = validationHardeningTerm();
    $admin = validationHardeningAdmin();
    $employee = User::factory()->create();
    $employee->assignRole('employee');
    $schedule = FellowshipSchedule::query()->create([
        'academic_term_id' => $term->id,
        'title' => 'Validation Fellowship',
        'scheduled_date' => '2030-09-01',
        'location' => 'Validation Hall',
    ]);

    Livewire::actingAs($admin)
        ->test(FellowshipSchedules::class)
        ->call('toggleAttendance', $employee->id, $schedule->id)
        ->assertHasErrors('userId');

    expect($schedule->attendances()->count())->toBe(0);
});

test('grade slip verification rejects notes longer than the backend limit', function (): void {
    $term = validationHardeningTerm();
    $admin = validationHardeningAdmin();
    $student = User::factory()->create();
    $student->assignRole('student');
    $submission = GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => '2030-09-01',
        'file_path' => 'grade-slips/test.pdf',
        'status' => 'pending',
        'gwa' => 2.0,
    ]);

    Livewire::actingAs($admin)
        ->test(AdminGradeSlips::class)
        ->call('openReviewModal', $submission->id)
        ->set('notes', str_repeat('x', 1001))
        ->call('verifySubmission')
        ->assertHasErrors('notes');

    expect($submission->fresh()->status)->toBe('pending');
});

test('grade slip verification requires a selected pending record', function (): void {
    $admin = validationHardeningAdmin();

    Livewire::actingAs($admin)
        ->test(AdminGradeSlips::class)
        ->call('verifySubmission')
        ->assertHasErrors('reviewingSubmissionId');
});

test('grade slip records render without an active academic term', function (): void {
    $admin = validationHardeningAdmin();
    AcademicTerm::query()->update(['is_active' => false]);

    Livewire::actingAs($admin)
        ->test(AdminGradeSlips::class)
        ->assertSee('No active term');
});

test('devotion notebook rejection rejects reasons longer than the backend limit', function (): void {
    $term = validationHardeningTerm();
    $admin = validationHardeningAdmin();
    $student = User::factory()->create();
    $student->assignRole('student');
    $notebook = DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => '2030-09-01',
        'file_path' => 'devotion-notebooks/test.pdf',
        'status' => 'pending',
    ]);

    Livewire::actingAs($admin)
        ->test(AdminDevotionNotebooks::class)
        ->call('openReviewModal', $student->id)
        ->set('rejectionReason', str_repeat('x', 1001))
        ->call('rejectMonth', $notebook->id)
        ->assertHasErrors('rejectionReason');

    expect($notebook->fresh()->status)->toBe('pending');
});

test('review queue actions require a selected pending record', function (): void {
    $admin = validationHardeningAdmin();

    Livewire::actingAs($admin)
        ->test(GradeSlipQueue::class)
        ->call('approve')
        ->assertHasErrors('reviewingItemId');
});

test('renewal rejection rejects notes longer than the backend limit', function (): void {
    $term = validationHardeningTerm();
    $admin = validationHardeningAdmin();
    $student = User::factory()->create();
    $student->assignRole('student');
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
        'status' => 'submitted',
    ]);

    Livewire::actingAs($admin)
        ->test(RenewalRequests::class)
        ->call('openReviewModal', $request->id)
        ->set('notes', str_repeat('x', 1001))
        ->call('rejectRequest')
        ->assertHasErrors('notes');

    expect($request->fresh()->status)->toBe('submitted');
});
