<?php

use App\Livewire\AcademicYearSemester;
use App\Livewire\AttendanceReviewTable;
use App\Livewire\AttendanceTerminals;
use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Livewire\ScholarshipAttendanceTerminal;
use App\Livewire\ScholarshipScholars;
use App\Livewire\ScholarshipVouchers;
use App\Livewire\Teams;
use App\Livewire\UserAccess;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\Department;
use App\Models\DevotionNotebook;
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
use App\Models\ScholarshipScannerAssignment;
use App\Models\ScholarshipVoucher;
use App\Models\ScholarshipVoucherIssue;
use App\Models\StudentDutyAssignment;
use App\Models\Team;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\ImportTemplateService;
use App\Services\RoleUserImportService;
use App\Services\ScholarshipAttendanceService;
use App\Services\UserQrCodeService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createSuperAdminForBulk(): User
{
    $user = User::factory()->create([
        'user_code' => 'GRC-SA-0001',
        'email' => 'superadmin@grc-attendance.local',
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $user->assignRole('superadmin');

    return $user->fresh();
}

it('allows superadmin to bulk approve renewal requests', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $student = User::factory()->create(['user_code' => '2025-01-00011', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $student->assignRole('student');

    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::createPublished($term->id, 'renewal', [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
        'configuration' => ['approval_policy' => 'confirmed'],
    ], $superAdmin->id);

    $window = RenewalWindow::query()->create([
        'academic_term_id' => $term->id,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
        'created_by' => $superAdmin->id,
    ]);

    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'pending_review',
        'submitted_at' => now(),
        'selected_renewal_date' => now()->addDays(2)->toDateString(),
        'rule_snapshot' => $rules->snapshot(),
        'compliance_snapshot' => [
            'purpose' => 'renewal',
            'term_id' => $term->id,
            'rule_set' => $rules->snapshot(),
            'evaluated_at' => now()->toIso8601String(),
            'policy_pending' => false,
            'requirements_complete' => true,
            'requirements' => [],
        ],
    ]);

    $assignment = StudentDutyAssignment::query()->create(['student_id' => $student->id, 'academic_term_id' => $term->id, 'duty_type' => 'advance_duty', 'paper_reference' => 'ADV-BULK-001', 'assigned_by' => $superAdmin->id]);
    GratisHour::query()->create(['user_id' => $student->id, 'academic_term_id' => $term->id, 'student_duty_assignment_id' => $assignment->id, 'hours' => 60, 'verified_by' => $superAdmin->id, 'verified_at' => now(), 'duty_type' => $assignment->hourEntryType()]);
    foreach (range(1, 4) as $i) {
        $schedule = FellowshipSchedule::query()->create(['academic_term_id' => $term->id, 'title' => "F {$i}", 'scheduled_date' => now()->subDays($i)->toDateString(), 'created_by' => $superAdmin->id]);
        FellowshipAttendance::query()->create(['user_id' => $student->id, 'fellowship_schedule_id' => $schedule->id, 'attended' => true, 'verified_by' => $superAdmin->id, 'verified_at' => now()]);
    }
    foreach (range(1, 8) as $i) {
        CaregroupAttendance::query()->create(['user_id' => $student->id, 'academic_term_id' => $term->id, 'meeting_date' => now()->subDays($i)->toDateString(), 'attended' => true, 'verified_by' => $superAdmin->id, 'verified_at' => now()]);
    }
    foreach (range(1, 4) as $m) {
        DevotionVerification::query()->create(['user_id' => $student->id, 'academic_term_id' => $term->id, 'month_number' => $m, 'verified_by' => $superAdmin->id, 'verified_at' => now()]);
    }
    GradeSlipSubmission::query()->create(['user_id' => $student->id, 'academic_term_id' => $term->id, 'submission_date' => now()->toDateString(), 'file_path' => 'grade-slips/a.pdf', 'gwa' => 1.50, 'status' => 'verified', 'verified_by' => $superAdmin->id, 'verified_at' => now()]);
    RenewalDocument::query()->create(['renewal_request_id' => $request->id, 'type' => 'old_cor', 'original_name' => 'cor.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1024, 'checksum' => hash('sha256', 'cor'), 'provider' => 'filesystem', 'provider_key' => 'renewal/cor.pdf', 'status' => 'verified', 'submitted_by' => $student->id, 'reviewed_by' => $superAdmin->id, 'reviewed_at' => now()]);
    RenewalDocument::query()->create(['renewal_request_id' => $request->id, 'type' => 'gradeslip', 'original_name' => 'gs.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1024, 'checksum' => hash('sha256', 'gs'), 'provider' => 'filesystem', 'provider_key' => 'renewal/gs.pdf', 'status' => 'verified', 'submitted_by' => $student->id, 'reviewed_by' => $superAdmin->id, 'reviewed_at' => now()]);

    Livewire::actingAs($superAdmin)
        ->test(RenewalApprovalQueue::class)
        ->set('selectedItemIds', [$request->id])
        ->call('bulkApprove')
        ->assertHasNoErrors()
        ->assertSet('bulkResult.skipped', [])
        ->assertSet('bulkResult.approved.0.id', $request->id);

    expect($request->fresh()->status)->toBe('approved')
        ->and(ScholarshipVoucher::query()->where('renewal_request_id', $request->id)->exists())->toBeTrue();
});

it('supports bulk approve and bulk reject on devotion notebook queue', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $termId = AcademicTerm::activeId();
    $student = User::factory()->create(['user_code' => '2025-01-00012', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $student->assignRole('student');

    $d1 = DevotionNotebook::query()->create(['user_id' => $student->id, 'academic_term_id' => $termId, 'month_number' => 1, 'submission_date' => now()->toDateString(), 'status' => 'pending', 'file_path' => 'd1.pdf']);
    $d2 = DevotionNotebook::query()->create(['user_id' => $student->id, 'academic_term_id' => $termId, 'month_number' => 2, 'submission_date' => now()->toDateString(), 'status' => 'pending', 'file_path' => 'd2.pdf']);

    Livewire::actingAs($superAdmin)
        ->test(DevotionNotebookQueue::class)
        ->set('selectedItemIds', [$d1->id])
        ->call('bulkApproveSelected')
        ->assertHasNoErrors();

    expect($d1->fresh()->status)->toBe('approved');

    Livewire::actingAs($superAdmin)
        ->test(DevotionNotebookQueue::class)
        ->set('selectedItemIds', [$d2->id])
        ->call('confirmBulkReject')
        ->set('bulkRejectionReason', 'Incomplete entries')
        ->call('proceedBulkReject')
        ->assertHasNoErrors();

    expect($d2->fresh()->status)->toBe('rejected')
        ->and($d2->fresh()->rejection_reason)->toBe('Incomplete entries');
});

it('supports bulk status and delete in user access while protecting primary superadmin', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $u1 = User::factory()->create(['user_code' => 'GRC1226-010', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $u1->assignRole('pastor');
    $u2 = User::factory()->create(['user_code' => 'GRC1226-011', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $u2->assignRole('cell_group_leader');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->set('selectedUserIds', [$superAdmin->id, $u1->id, $u2->id])
        ->call('bulkSetUserStatus', 'inactive')
        ->assertHasNoErrors();

    expect($superAdmin->fresh()->status)->toBe('active')
        ->and($u1->fresh()->status)->toBe('inactive')
        ->and($u2->fresh()->status)->toBe('inactive');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->set('selectedUserIds', [$superAdmin->id, $u1->id])
        ->call('confirmDeleteSelectedUsers')
        ->call('proceedDeleteSelectedUsers')
        ->assertHasNoErrors();

    expect(User::query()->find($superAdmin->id))->not->toBeNull()
        ->and(User::query()->find($u1->id))->toBeNull();
});

it('shows the shared bulk action dropdown only after two user accounts are selected', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $u1 = User::factory()->create([
        'user_code' => 'GRC1226-012',
        'status' => 'inactive',
        'onboarding_completed_at' => now(),
    ]);
    $u1->assignRole('pastor');
    $u2 = User::factory()->create([
        'user_code' => 'GRC1226-013',
        'status' => 'inactive',
        'onboarding_completed_at' => now(),
    ]);
    $u2->assignRole('cell_group_leader');

    $component = Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->assertDontSee('Bulk action', false)
        ->set('selectedUserIds', [$u1->id])
        ->assertSee('Select at least one more user account to open bulk actions.', false)
        ->assertDontSee('Bulk action', false)
        ->set('selectedUserIds', [$u1->id, $u2->id]);

    $component
        ->assertSee('Bulk action', false)
        ->assertSee('Deselect all', false)
        ->assertSee('Activate', false)
        ->assertSee('Delete selected', false);
});

it('supports bulk status update and export in scholarship scholars', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $s1 = User::factory()->create(['user_code' => '2025-01-00021', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $s1->assignRole('student');

    Livewire::actingAs($superAdmin)
        ->test(ScholarshipScholars::class)
        ->set('selectedScholarIds', [$s1->id])
        ->call('bulkSetStatus', 'inactive')
        ->assertHasNoErrors();

    expect($s1->fresh()->status)->toBe('inactive');
});

it('supports bulk void on issued vouchers in scholarship vouchers', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $student = User::factory()->create(['user_code' => '2025-01-00031', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $student->assignRole('student');
    $term = AcademicTerm::active();
    $window = RenewalWindow::query()->create(['academic_term_id' => $term->id, 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'is_active' => true, 'created_by' => $superAdmin->id]);
    $rules = ScholarshipRuleSet::createPublished($term->id, 'renewal', ['gratis_required_hours' => 60, 'fellowship_required_count' => 4, 'caregroup_required_count' => 8, 'devotion_required_months' => 4, 'maximum_gwa' => 2.5], $superAdmin->id);
    $req = RenewalRequest::query()->create(['user_id' => $student->id, 'academic_term_id' => $term->id, 'renewal_window_id' => $window->id, 'scholarship_rule_set_id' => $rules->id, 'status' => 'approved']);
    $voucher = ScholarshipVoucher::query()->create([
        'renewal_request_id' => $req->id,
        'code_hash' => hash('sha256', 'VOUCHER-1'),
        'code_ciphertext' => 'VOUCHER-1',
        'status' => 'issued',
        'issued_at' => now(),
        'issued_by' => $superAdmin->id,
    ]);
    $issue = ScholarshipVoucherIssue::query()->create([
        'renewal_request_id' => $req->id,
        'legacy_voucher_id' => $voucher->id,
        'issue_number' => 1,
        'code_ciphertext' => 'VOUCHER-1',
        'code_hash' => hash('sha256', 'VOUCHER-1'),
        'code_reference' => 'UCHER-1',
        'status' => 'issued',
        'issued_at' => now(),
    ]);

    $vTest = Livewire::actingAs($superAdmin)->test(ScholarshipVouchers::class);
    $vTest->assertOk();
    $vTest->set('selectedVoucherIds', [$issue->id]);
    $vTest->call('confirmBulkVoid');
    $vTest->set('bulkVoidReason', 'Duplicate issuance');
    $vTest->call('proceedBulkVoid');
    $vTest->assertHasNoErrors();

    expect($issue->fresh()->status)->toBe('void')
        ->and($voucher->fresh()->status)->toBe('void');
});

it('supports bulk delete for inactive academic terms and non-system teams', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $activeTerm = AcademicTerm::active();
    $inactiveTerm = AcademicTerm::query()->create([
        'academic_year_start' => 2030,
        'academic_year_end' => 2031,
        'semester' => '1st Semester',
        'is_active' => false,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->set('selectedTermIds', [$activeTerm->id, $inactiveTerm->id])
        ->call('confirmDeleteSelectedTerms')
        ->call('proceedDeleteSelectedTerms')
        ->assertHasNoErrors();

    expect(AcademicTerm::query()->find($activeTerm->id))->not->toBeNull()
        ->and(AcademicTerm::query()->find($inactiveTerm->id))->toBeNull();

    $systemTeam = Team::query()->create(['name' => 'Super Admin Team', 'slug' => Team::SUPER_ADMIN_TEAM_SLUG]);
    $customTeam = Team::query()->create(['name' => 'Media Team', 'slug' => 'media-team']);

    Livewire::actingAs($superAdmin)
        ->test(Teams::class)
        ->set('selectPage', true)
        ->call('confirmDeleteSelectedTeams')
        ->call('proceedDeleteSelectedTeams')
        ->assertHasNoErrors();

    expect(Team::query()->find($systemTeam->id))->not->toBeNull()
        ->and(Team::query()->find($customTeam->id))->toBeNull();
});

it('supports bulk reject on updating and renewal queues', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $student = User::factory()->create(['user_code' => '2025-01-00041', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $student->assignRole('student');
    $term = AcademicTerm::active();

    $updatingRules = ScholarshipRuleSet::createPublished($term->id, 'updating_midterm', [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
    ], $superAdmin->id);
    $cycle = ScholarshipCycle::query()->create(['academic_term_id' => $term->id, 'purpose' => 'updating_midterm', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'is_active' => true]);
    $updating = UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $updatingRules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $updatingRules->snapshot(),
        'evaluation_snapshot' => ['purpose' => 'updating_midterm', 'term_id' => $term->id, 'rule_set' => $updatingRules->snapshot()],
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($superAdmin)
        ->test(UpdatingApprovalQueue::class)
        ->set('selectedItemIds', [$updating->id])
        ->call('confirmBulkReject')
        ->set('bulkRejectionReason', 'Missing requirements')
        ->call('proceedBulkReject')
        ->assertHasNoErrors();

    expect($updating->fresh()->status)->toBe('rejected');

    $renewalRules = ScholarshipRuleSet::createPublished($term->id, 'renewal', [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
    ], $superAdmin->id);
    $window = RenewalWindow::query()->create(['academic_term_id' => $term->id, 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'is_active' => true, 'created_by' => $superAdmin->id]);
    $renewal = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $renewalRules->id,
        'status' => 'pending_review',
        'rule_snapshot' => $renewalRules->snapshot(),
        'compliance_snapshot' => ['purpose' => 'renewal', 'term_id' => $term->id, 'rule_set' => $renewalRules->snapshot()],
        'submitted_at' => now(),
    ]);

    Livewire::actingAs($superAdmin)
        ->test(RenewalApprovalQueue::class)
        ->assertDontSee('Review Grade Slips')
        ->set('selectedItemIds', [$renewal->id])
        ->call('confirmBulkReject')
        ->set('bulkRejectionReason', 'Incomplete documents')
        ->call('proceedBulkReject')
        ->assertHasNoErrors();

    expect($renewal->fresh()->status)->toBe('rejected');
});

it('includes student id and auto-verifies fellowship attendance when checked in activity attendance modal', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $student = User::factory()->create(['user_code' => '2025-01-00055', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $student->assignRole('student');
    $term = AcademicTerm::active();
    $schedule = FellowshipSchedule::query()->create(['academic_term_id' => $term->id, 'title' => 'Youth Fellowship', 'scheduled_date' => now()->toDateString(), 'created_by' => $superAdmin->id]);

    $component = Livewire::actingAs($superAdmin)
        ->test(AttendanceReviewTable::class)
        ->call('openScheduleAttendance', $schedule->id)
        ->assertSee('2025-01-00055')
        ->call('toggleScheduleAttendance', $student->id)
        ->assertHasNoErrors();

    $record = FellowshipAttendance::query()
        ->where('user_id', $student->id)
        ->where('fellowship_schedule_id', $schedule->id)
        ->firstOrFail();

    expect((bool) $record->attended)->toBeTrue()
        ->and($record->verified_by)->toBe($superAdmin->id)
        ->and($record->verified_at)->not->toBeNull();
});

it('switches between academic terms, updating periods, and renewal windows tabs in academic year semester', function (): void {
    $superAdmin = createSuperAdminForBulk();

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->assertSet('activeTab', 'terms')
        ->call('setActiveTab', 'updating-periods')
        ->assertSet('activeTab', 'updating-periods')
        ->call('setActiveTab', 'renewal-windows')
        ->assertSet('activeTab', 'renewal-windows');
});

it('toggles between pending queue and renewal history in-page on renewal approval queue', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $student = User::factory()->create(['user_code' => '2025-01-00066', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $student->assignRole('student');
    $term = AcademicTerm::active();
    $rules = ScholarshipRuleSet::createPublished($term->id, 'renewal', [
        'gratis_required_hours' => 60,
        'fellowship_required_count' => 4,
        'caregroup_required_count' => 8,
        'devotion_required_months' => 4,
        'maximum_gwa' => 2.50,
    ], $superAdmin->id);
    $window = RenewalWindow::query()->create(['academic_term_id' => $term->id, 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'is_active' => true, 'created_by' => $superAdmin->id]);
    RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => $window->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'approved',
        'reviewed_by' => $superAdmin->id,
        'reviewed_at' => now(),
    ]);

    Livewire::actingAs($superAdmin)
        ->test(RenewalApprovalQueue::class)
        ->assertSet('viewMode', 'pending')
        ->assertDontSee('2025-01-00066')
        ->call('setViewMode', 'history')
        ->assertSet('viewMode', 'history')
        ->assertSee('2025-01-00066');
});

it('excludes student attendance rows when attendance review table is in schedulesOnly mode', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $student = User::factory()->create(['name' => 'Student Hidden Row', 'user_code' => '2025-01-00077', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $student->assignRole('student');
    $term = AcademicTerm::active();
    $schedule = FellowshipSchedule::query()->create(['academic_term_id' => $term->id, 'title' => 'Schedule Only Event', 'scheduled_date' => now()->toDateString(), 'created_by' => $superAdmin->id]);
    FellowshipAttendance::query()->create(['user_id' => $student->id, 'fellowship_schedule_id' => $schedule->id, 'attended' => true]);

    Livewire::actingAs($superAdmin)
        ->test(AttendanceReviewTable::class, ['schedulesOnly' => true])
        ->assertSee('Schedule Only Event')
        ->assertDontSee('Student Hidden Row');
});

it('renders unified staff terminal access table below launcher cards and assigns scanner', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $employee = User::factory()->create(['user_code' => 'GRC1226-099', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $employee->assignRole('employee');

    Livewire::actingAs($superAdmin)
        ->test(AttendanceTerminals::class)
        ->assertSee('Gratis Attendance Terminal')
        ->assertSee('Fellowship & Caregroup Attendance Terminal')
        ->assertSee('GRC1226-099')
        ->call('grantScannerArea', $employee->id, 'Fellowship')
        ->assertHasNoErrors();

    expect($employee->fresh()->can('scholarship.attendance.scan'))->toBeTrue();
    expect(ScholarshipScannerAssignment::query()
        ->where('user_id', $employee->id)
        ->where('area', 'Fellowship')
        ->exists())->toBeTrue();
});

it('creates weekly recurring caregroup schedules until end of semester and filters by partner church', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $term = AcademicTerm::active();
    $term->update(['ends_on' => now()->addWeeks(2)->toDateString()]);

    Livewire::actingAs($superAdmin)
        ->test(AttendanceReviewTable::class, ['schedulesOnly' => true])
        ->call('openScheduleForm')
        ->set('scheduleTitle', 'Caregroup Weekly')
        ->set('scheduleDate', now()->toDateString())
        ->set('scheduleStartTime', '18:00')
        ->set('scheduleEndTime', '19:30')
        ->set('scheduleChurch', 'Grace Partner Church')
        ->set('scheduleLocation', 'Main Sanctuary')
        ->set('repeatWeeklyUntilSemesterEnd', true)
        ->call('saveSchedule')
        ->assertHasNoErrors();

    expect(FellowshipSchedule::query()->where('church', 'Grace Partner Church')->where('location', 'Main Sanctuary')->count())->toBe(3);
});

it('shows a single import users button in user management and imports mixed roles from one file', function (): void {
    $superAdmin = createSuperAdminForBulk();

    $this->actingAs($superAdmin)
        ->get(route('user-management'))
        ->assertOk()
        ->assertSee('Import Users')
        ->assertDontSee('Import Cell Group Leaders')
        ->assertDontSee('Import Pastors')
        ->assertDontSee('Import Employees');

    $headers = app(ImportTemplateService::class)->templateHeaders('users');
    expect($headers)->toContain('role', 'church');

    $csv = implode("\n", [
        'first_name,last_name,user_code,role,church,status',
        'Juan,Dela Cruz,GRC1226-101,cell_group_leader,Grace Partner Church,active',
        'Maria,Santos,GRC1226-102,pastor,Hope Partner Church,active',
        'Pedro,Reyes,GRC1226-103,department_head,,active',
    ]);
    $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

    $summary = app(RoleUserImportService::class)->importUsers($file, 'cell_group_leader');

    expect($summary['created'])->toBe(3)
        ->and($summary['failed'])->toBe(0);

    expect(User::query()->where('user_code', 'GRC1226-101')->firstOrFail()->hasRole('cell_group_leader'))->toBeTrue()
        ->and(User::query()->where('user_code', 'GRC1226-101')->firstOrFail()->church)->toBe('Grace Partner Church')
        ->and(User::query()->where('user_code', 'GRC1226-102')->firstOrFail()->hasRole('pastor'))->toBeTrue()
        ->and(User::query()->where('user_code', 'GRC1226-103')->firstOrFail()->hasRole('department_head'))->toBeTrue();
});

it('updates split name, role, and Scholar department scholarship position in edit user account modal', function (): void {
    $superAdmin = createSuperAdminForBulk();
    $scholarDepartment = Department::query()->create([
        'name' => 'Scholar',
        'code' => 'SCHOLAR',
    ]);
    $user = User::factory()->create([
        'user_code' => 'GRC1226-150',
        'first_name' => 'Old',
        'last_name' => 'Name',
        'department_id' => $scholarDepartment->id,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $user->assignRole('pastor');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openAccountEditModal', $user->id)
        ->set('accountFirstName', 'Elena')
        ->set('accountMiddleName', 'Cruz')
        ->set('accountLastName', 'Ramos')
        ->set('accountRole', 'admin')
        ->set('accountDepartmentId', (string) $scholarDepartment->id)
        ->set('accountChurch', 'Grace Partner Church')
        ->set('accountScholarshipPosition', 'assistant')
        ->call('saveAccount')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->first_name)->toBe('Elena')
        ->and($user->middle_name)->toBe('Cruz')
        ->and($user->last_name)->toBe('Ramos')
        ->and($user->name)->toBe('Elena Cruz Ramos')
        ->and($user->department_id)->toBe($scholarDepartment->id)
        ->and($user->church)->toBeNull()
        ->and($user->hasRole('admin'))->toBeTrue()
        ->and($user->scholarshipPosition())->toBe('assistant');
});

it('records auto-verified weekly caregroup attendance directly for cell group leaders and enforces one scan per week', function (): void {
    $leader = User::factory()->create([
        'user_code' => 'GRC1226-088',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $leader->assignRole('cell_group_leader');

    $student = User::factory()->create([
        'user_code' => '2025-01-00088',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $student->assignRole('student');
    $student->academicTerms()->attach(AcademicTerm::activeId());

    $payload = app(UserQrCodeService::class)->makePayload($student);

    Livewire::actingAs($leader)
        ->test(ScholarshipAttendanceTerminal::class)
        ->assertSet('sessionId', 'caregroup-direct')
        ->set('qrPayload', $payload)
        ->call('scan')
        ->assertSet('messageType', 'success');

    $attendance = CaregroupAttendance::query()->where('user_id', $student->id)->firstOrFail();
    expect($attendance->attended)->toBeTrue()
        ->and($attendance->verified_by)->toBe($leader->id)
        ->and($attendance->verified_at)->not->toBeNull();

    expect(fn () => app(ScholarshipAttendanceService::class)->recordCaregroupDirect($payload, $leader))
        ->toThrow(ValidationException::class);
});
