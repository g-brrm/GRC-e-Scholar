<?php

use App\Livewire\ScholarshipDashboard;
use App\Livewire\ScholarshipScannerAssignments;
use App\Livewire\ScholarshipScholars;
use App\Livewire\Students;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipScannerAssignment;
use App\Models\StudentDutyAssignment;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function scholarshipWorkspaceUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes + [
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

function scholarshipWorkspaceStudent(array $attributes = []): User
{
    $student = scholarshipWorkspaceUser('student', $attributes);
    $student->academicTerms()->syncWithoutDetaching([AcademicTerm::activeId()]);

    return $student->fresh();
}

test('scholarship staff can browse all scholars through the restricted records module', function (): void {
    $head = scholarshipWorkspaceUser('scholarship_head');
    $assistant = scholarshipWorkspaceUser('scholarship_assistant');
    $firstScholar = scholarshipWorkspaceStudent(['name' => 'First Scholar', 'user_code' => 'SCH-001']);
    $secondScholar = scholarshipWorkspaceStudent(['name' => 'Second Scholar', 'user_code' => 'SCH-002']);

    foreach ([$head, $assistant] as $staff) {
        $this->actingAs($staff)
            ->get(route('scholarship.scholars'))
            ->assertOk()
            ->assertSee($firstScholar->name)
            ->assertSee($secondScholar->name)
            ->assertDontSee('confirmResetScholarPassword');
    }
});

test('scholarship head can reset a scholar password from student management', function (): void {
    $head = scholarshipWorkspaceUser('scholarship_head');
    $scholar = scholarshipWorkspaceStudent([
        'last_name' => 'Dela Cruz',
        'user_code' => 'GRC-102',
        'password' => 'old-scholar-password',
    ]);

    Livewire::actingAs($head)
        ->test(Students::class)
        ->assertSee('Reset Password')
        ->call('confirmResetUserPassword', $scholar->id)
        ->assertSet('showResetUserPasswordModal', true)
        ->call('proceedResetUserPassword')
        ->assertSee('Temporary Password')
        ->assertSet('showGeneratedPasswordModal', true)
        ->assertSet('generatedPassword', 'DelacruzGRC102')
        ->assertSet('showResetUserPasswordModal', false)
        ->call('closeGeneratedPasswordModal')
        ->assertSet('showGeneratedPasswordModal', false);

    expect(Hash::check('old-scholar-password', $scholar->fresh()->password))->toBeFalse()
        ->and(Hash::check('DelacruzGRC102', $scholar->fresh()->password))->toBeTrue();
});

test('superadmin can access student account management without resetting a password on page load', function (): void {
    $superAdmin = scholarshipWorkspaceUser('superadmin');
    $scholar = scholarshipWorkspaceStudent([
        'last_name' => 'Dela Cruz',
        'user_code' => 'GRC-103',
        'password' => 'unchanged-scholar-password',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('students'))
        ->assertOk()
        ->assertSee('Students');

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->call('confirmResetUserPassword', $scholar->id)
        ->assertSet('showResetUserPasswordModal', true);

    expect(Hash::check('unchanged-scholar-password', $scholar->fresh()->password))->toBeTrue();
});

test('scholar information modal shows every section at once', function (): void {
    $head = scholarshipWorkspaceUser('scholarship_head');
    $scholar = scholarshipWorkspaceStudent(['year_level' => '2nd Year']);

    Livewire::actingAs($head)
        ->test(ScholarshipScholars::class)
        ->call('openViewScholarModal', $scholar->id)
        ->assertSet('showViewScholarModal', true)
        ->assertSee([
            'Personal Information',
            'Academic and Scholarship',
            'Church and Fellowship',
            'Gratis records',
            'Fellowship attendance',
            'Caregroup attendance',
            'Devotion notebooks',
            'Grade slips',
            'Updating applications',
            'Renewal and vouchers',
        ])
        ->call('closeViewScholarModal')
        ->assertSet('showViewScholarModal', false);
});

test('scholarship staff can update scholarship fields without account controls', function (): void {
    $head = scholarshipWorkspaceUser('scholarship_head');
    $scholar = scholarshipWorkspaceStudent([
        'email' => 'scholar@example.test',
        'year_level' => '1st Year',
        'scholarship_type' => 'Institutional',
    ]);
    scholarshipWorkspaceStudent([
        'year_level' => '2nd Year',
        'scholarship_type' => 'MLALAF',
    ]);

    Livewire::actingAs($head)
        ->test(ScholarshipScholars::class)
        ->call('openEditModal', $scholar->id)
        ->set('yearLevel', '2nd Year')
        ->set('scholarshipType', 'MLALAF')
        ->call('saveScholar')
        ->assertHasNoErrors();

    expect($scholar->fresh()->year_level)->toBe('2nd Year')
        ->and($scholar->fresh()->scholarship_type)->toBe('MLALAF')
        ->and($scholar->fresh()->email)->toBe('scholar@example.test');
});

test('scholar edit modal validates an existing student ID as required', function (): void {
    $head = scholarshipWorkspaceUser('scholarship_head');
    $scholar = scholarshipWorkspaceStudent(['user_code' => 'SCH-EDIT-001']);

    Livewire::actingAs($head)
        ->test(ScholarshipScholars::class)
        ->call('openEditModal', $scholar->id)
        ->assertSet('studentIdRequired', true)
        ->set('studentId', '')
        ->call('saveScholar')
        ->assertHasErrors(['studentId' => 'required']);
});

test('scholars community service modals validate required hours and reason', function (): void {
    $manager = scholarshipWorkspaceUser('scholarship_head');
    $scholar = scholarshipWorkspaceStudent(['user_code' => 'SCH-CS-001']);

    Livewire::actingAs($manager)
        ->test(ScholarshipScholars::class)
        ->call('openCommunityServiceModal', $scholar->id)
        ->set('communityServiceHours', '')
        ->set('communityServiceReason', '')
        ->call('saveCommunityService')
        ->assertHasErrors([
            'communityServiceHours' => 'required',
            'communityServiceReason' => 'required',
        ]);
});

test('scholarship dashboard shows current term pending work counts', function (): void {
    $head = scholarshipWorkspaceUser('scholarship_head');
    $student = scholarshipWorkspaceStudent();
    $termId = AcademicTerm::activeId();

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $termId,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);

    RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'renewal_window_id' => $window->id,
        'status' => 'submitted',
    ]);
    GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'submission_date' => now()->toDateString(),
        'file_path' => 'grade-slips/test.pdf',
        'status' => 'pending',
        'gwa' => 2.25,
    ]);
    DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'file_path' => 'devotion-notebooks/test.pdf',
        'status' => 'pending',
    ]);
    $assignment = StudentDutyAssignment::query()->create([
        'student_id' => $student->id,
        'academic_term_id' => $termId,
        'duty_type' => 'advance_duty',
        'paper_reference' => 'ADV-WORKSPACE-001',
    ]);
    GratisHour::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $termId,
        'student_duty_assignment_id' => $assignment->id,
        'hours' => 4,
        'description' => 'Pending record',
        'verified_at' => null,
        'duty_type' => 'advance_duty',
    ]);

    Livewire::actingAs($head)
        ->test(ScholarshipDashboard::class)
        ->assertSee('>4<', false)
        ->assertSee('Total Scholars')
        ->assertSee('Active Scholars')
        ->assertSee('Scholarship Overview')
        ->assertSee('Recent Activities')
        ->assertSee('Quick Actions')
        ->assertSee('Scholarship activity line chart', false)
        ->assertSee('dash-chart-svg', false)
        ->assertSee('dash-chart-area', false)
        ->assertSee('dash-chart-line', false)
        ->assertSee('dash-chart-labels', false)
        ->assertSee('Upcoming Activities')
        ->assertSee('scholarship-dash-right', false)
        ->assertSee('scholarship-upcoming-card', false)
        ->assertSee('data-dashboard-shell="scholarship"', false);
});

test('admin head and assistant can assign and revoke active employee scanners', function (): void {
    $head = scholarshipWorkspaceUser('scholarship_head');
    $assistant = scholarshipWorkspaceUser('scholarship_assistant');
    $assistantEmployee = scholarshipWorkspaceUser('employee', ['name' => 'Assistant Scanner']);
    $activeEmployee = scholarshipWorkspaceUser('employee', ['name' => 'Active Scanner']);
    $inactiveEmployee = scholarshipWorkspaceUser('employee', [
        'name' => 'Inactive Scanner',
        'status' => 'inactive',
    ]);

    $this->actingAs($assistant)
        ->get(route('scholarship.scanners'))
        ->assertRedirect('/admin/fellowship-caregroup#attendance-records');

    Livewire::actingAs($assistant)
        ->test(ScholarshipScannerAssignments::class)
        ->set('assignmentArea', 'SA')
        ->call('assignScanner', $assistantEmployee->id)
        ->assertHasNoErrors();

    expect(ScholarshipScannerAssignment::query()
        ->where('user_id', $assistantEmployee->id)
        ->where('area', 'SA')
        ->where('assigned_by', $assistant->id)
        ->exists())->toBeTrue();

    Livewire::actingAs($assistant)
        ->test(ScholarshipScannerAssignments::class)
        ->call('revokeScanner', $assistantEmployee->id, 'SA');

    expect(ScholarshipScannerAssignment::query()
        ->where('user_id', $assistantEmployee->id)
        ->where('area', 'SA')
        ->exists())->toBeFalse();

    Livewire::actingAs($head)
        ->test(ScholarshipScannerAssignments::class)
        ->set('assignmentArea', 'SA')
        ->call('assignScanner', $activeEmployee->id)
        ->assertHasNoErrors();

    expect(ScholarshipScannerAssignment::query()
        ->where('user_id', $activeEmployee->id)
        ->where('area', 'SA')
        ->where('assigned_by', $head->id)
        ->exists())->toBeTrue()
        ->and($activeEmployee->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeTrue();

    Livewire::actingAs($head)
        ->test(ScholarshipScannerAssignments::class)
        ->set('assignmentArea', 'Housekeeping')
        ->call('assignScanner', $activeEmployee->id);

    Livewire::actingAs($head)
        ->test(ScholarshipScannerAssignments::class)
        ->set('assignmentArea', 'Housekeeping')
        ->call('assignScanner', $inactiveEmployee->id)
        ->assertHasErrors('scanner');

    Livewire::actingAs($head)
        ->test(ScholarshipScannerAssignments::class)
        ->call('revokeScanner', $activeEmployee->id, 'SA');

    expect(ScholarshipScannerAssignment::query()
        ->where('user_id', $activeEmployee->id)
        ->where('area', 'SA')
        ->exists())->toBeFalse()
        ->and($activeEmployee->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeTrue();

    Livewire::actingAs($head)
        ->test(ScholarshipScannerAssignments::class)
        ->call('revokeScanner', $activeEmployee->id, 'Housekeeping');

    expect($activeEmployee->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeFalse();
});
