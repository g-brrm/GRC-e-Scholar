<?php

use App\Enums\ScholarshipApplicationPurpose;
use App\Livewire\StudentDashboard;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipRuleSet;
use App\Models\ScholarshipVoucher;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function dashboardPresentationUser(string $role, string $code): User
{
    $user = User::factory()->create([
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('admin dashboard uses the shared queueing presentation shell', function (): void {
    $response = $this->actingAs(dashboardPresentationUser('admin', 'DASH-ADMIN'))
        ->get(route('dashboard.admin'));

    $response
        ->assertOk()
        ->assertSee('data-dashboard-shell="admin"', false)
        ->assertSee('dash-header', false)
        ->assertSee('data-flux-heading', false)
        ->assertSee('data-flux-card', false)
        ->assertSee('data-flux-separator', false)
        ->assertSee('Attendance Overview')
        ->assertDontSee('data-dashboard-shell="scholarship"', false);
});

test('admin dashboard exposes the agreed operations workspaces', function (): void {
    $response = $this->actingAs(dashboardPresentationUser('admin', 'DASH-ADMIN-WORKSPACES'))
        ->get(route('dashboard.admin'));

    $response
        ->assertOk()
        ->assertSee('Admin Operations')
        ->assertSee('Student Records')
        ->assertSee('Attendance Station')
        ->assertSee('Fellowship')
        ->assertSee('Reviews & Setup')
        ->assertSee(route('scholarship.scholars'))
        ->assertSee(route('scholarship.attendance.station'))
        ->assertSee(route('admin.fellowship-caregroup'));
});

test('dashboard workspace links stay permission-aware', function (): void {
    $limitedAdmin = dashboardPresentationUser('department_head', 'DASH-LIMITED-WORKSPACES');
    $limitedAdmin->syncRoles([]);
    $limitedAdmin->givePermissionTo('admin.panel.access');

    $this->actingAs($limitedAdmin)
        ->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('Admin Operations')
        ->assertDontSee(route('scholarship.scholars'))
        ->assertDontSee(route('admin.fellowship-caregroup'))
        ->assertDontSee(route('scholarship.attendance.station'));
});

test('attendance station workspace follows its scanner use permission', function (): void {
    $stationOperator = dashboardPresentationUser('department_head', 'DASH-STATION-WORKSPACE');
    $stationOperator->syncRoles([]);
    $stationOperator->givePermissionTo(['admin.panel.access', 'attendance.terminal.use']);
    $stationOperator = $stationOperator->fresh();

    expect($stationOperator->can('attendance.terminal.use'))->toBeTrue();
    expect(Gate::forUser($stationOperator)->any(['attendance_terminal.manage', 'attendance.terminal.use']))->toBeTrue();

    $response = $this->actingAs($stationOperator)
        ->get(route('dashboard.admin'));

    $response
        ->assertOk()
        ->assertSee('Attendance Station')
        ->assertSee(route('scholarship.attendance.station'));
});

test('superadmins see the reference scholarship dashboard composition', function (): void {
    $this->actingAs(dashboardPresentationUser('superadmin', 'DASH-SUPERADMIN-WORKSPACES'))
        ->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('data-dashboard-shell="scholarship"', false)
        ->assertSee('Scholarship Overview')
        ->assertSee('Scholarship Activity')
        ->assertSee('Quick Actions')
        ->assertSee('Upcoming Activities')
        ->assertDontSee('Attendance Trend');
});

test('employee dashboard uses the shared queueing presentation shell', function (): void {
    $response = $this->actingAs(dashboardPresentationUser('employee', 'DASH-EMPLOYEE'))
        ->get(route('employee.dashboard'));

    $response
        ->assertOk()
        ->assertSee('data-dashboard-shell="employee"', false)
        ->assertSee('dash-header', false)
        ->assertSee('data-flux-heading', false)
        ->assertSee('data-flux-card', false)
        ->assertSee('data-flux-separator', false)
        ->assertSee('Terminal Readiness');
});

test('student dashboard uses the shared queueing presentation shell', function (): void {
    $response = $this->actingAs(dashboardPresentationUser('student', 'DASH-STUDENT'))
        ->get(route('student.dashboard'));

    $response
        ->assertOk()
        ->assertSee('data-dashboard-shell="student"', false)
        ->assertSee('dash-header', false)
        ->assertSee('data-flux-heading', false)
        ->assertSee('data-flux-card', false)
        ->assertSee('data-flux-separator', false)
        ->assertSee('Compliance Overview')
        ->assertSee('data-student-next-actions', false)
        ->assertSee('data-student-action="updating"', false)
        ->assertSee('data-student-action="renewal"', false)
        ->assertSee('data-student-action="documents"', false)
        ->assertSee('data-student-action="qr"', false)
        ->assertSee('Planned shifts only; verified Gratis scans determine completed hours.')
        ->assertSee('My Duty Assignment')
        ->assertSee('Gratis Hours Entries')
        ->assertSee('data-responsive-table="scroll"', false)
        ->assertSee('data-attendance-snapshot', false)
        ->assertSee('!px-4 !pt-4', false)
        ->assertSee('px-4 pb-4 pt-3', false)
        ->assertSee('My Renewal Voucher');
});

test('employee dashboard prioritizes department scanning and duty work', function (): void {
    $employee = dashboardPresentationUser('employee', 'DASH-EMPLOYEE-WORK');

    $this->actingAs($employee)
        ->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSee('data-role-workspace="employee"', false)
        ->assertSee('Gratis scanner')
        ->assertSee('Session scanner')
        ->assertSee('Duty schedules')
        ->assertSee('My attendance')
        ->assertSee(route('scholarship.attendance.terminal'))
        ->assertSee(route('duty-schedules'))
        ->assertSee('Completed Gratis hours come from verified scans');
});

test('cell leader and pastor queues expose focused workspace actions', function (): void {
    $cellLeader = dashboardPresentationUser('cell_group_leader', 'DASH-CELL-LEADER');

    $this->actingAs($cellLeader)
        ->get(route('admin.queues.caregroup-attendance'))
        ->assertOk()
        ->assertSee('data-role-workspace="cell-leader"', false)
        ->assertSee('Open QR scanner')
        ->assertSee('Devotion verification')
        ->assertSee(route('scholarship.attendance.terminal'))
        ->assertSee(route('admin.queues.devotion-notebooks'));

    $pastor = dashboardPresentationUser('pastor', 'DASH-PASTOR');

    $this->actingAs($pastor)
        ->get(route('admin.queues.fellowship-attendance'))
        ->assertOk()
        ->assertSee('data-role-workspace="pastor"', false)
        ->assertSee('Open session scanner')
        ->assertSee('Renewal reviews')
        ->assertSee(route('scholarship.attendance.terminal'))
        ->assertSee(route('admin.queues.renewal-approvals'));
});

test('scholarship dashboard presents an actionable review center', function (): void {
    $head = dashboardPresentationUser('scholarship_head', 'DASH-SCHOLARSHIP-HEAD');

    $this->actingAs($head)
        ->get(route('scholarship.dashboard'))
        ->assertOk()
        ->assertSee('data-dashboard-action-center', false)
        ->assertSee('Updating applications')
        ->assertSee('Renewal requests')
        ->assertSee('Documents to verify')
        ->assertSee('Gratis exceptions')
        ->assertSee('Incomplete compliance')
        ->assertSee('data-action-card="updating"', false)
        ->assertSee('data-action-card="renewal"', false)
        ->assertSee('data-action-card="documents"', false)
        ->assertSee('data-action-card="gratis"', false)
        ->assertSee('data-action-card="compliance"', false)
        ->assertSee(route('admin.queues.updating-approvals'))
        ->assertSee(route('admin.queues.renewal-approvals'))
        ->assertSee(route('admin.queues.grade-slips'))
        ->assertSee(route('duty-schedules', ['panel' => 'attendance-records']))
        ->assertSee(route('scholarship.scholars'))
        ->assertSee('No review items need attention');
});

test('student dashboard uses the active term published rule targets', function (): void {
    $student = dashboardPresentationUser('student', 'DASH-STUDENT-RULES');
    $termId = AcademicTerm::activeId();

    ScholarshipRuleSet::createPublished($termId, ScholarshipApplicationPurpose::Renewal->value, [
        'gratis_required_hours' => 72,
        'fellowship_required_count' => 6,
        'caregroup_required_count' => 9,
        'devotion_required_months' => 5,
        'maximum_gwa' => 2.25,
    ]);

    Livewire::actingAs($student)
        ->test(StudentDashboard::class)
        ->assertSet('gratisRequiredHours', 72)
        ->assertSet('fellowshipRequiredCount', 6)
        ->assertSet('caregroupRequiredCount', 9)
        ->assertSet('devotionRequiredMonths', 5)
        ->assertSet('maximumGwa', 2.25);

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('72 required hours')
        ->assertSee('6 required attendances')
        ->assertSee('9 required attendances')
        ->assertSee('5 required months')
        ->assertSee('GWA ≤ 2.25');
});

test('student dashboard shows the voucher for an approved renewal', function (): void {
    $student = dashboardPresentationUser('student', 'DASH-STUDENT-VOUCHER');
    $term = AcademicTerm::active();
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'renewal_window_id' => RenewalWindow::query()->create([
            'academic_term_id' => $term->id,
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
            'is_active' => true,
        ])->id,
        'status' => 'approved',
        'submitted_at' => now(),
        'reviewed_at' => now(),
    ]);
    $voucher = ScholarshipVoucher::query()->create([
        'renewal_request_id' => $request->id,
        'code_hash' => hash('sha256', 'GRC-DASHBOARD-1234'),
        'code_ciphertext' => 'GRC-DASHBOARD-1234',
        'status' => 'issued',
        'issued_at' => now(),
    ]);

    Livewire::actingAs($student)
        ->test(StudentDashboard::class)
        ->assertSet('approvedVoucherCode', 'GRC-DASHBOARD-1234')
        ->assertSet('approvedVoucherStatus', 'issued')
        ->assertSee('Renewal voucher issued')
        ->assertSee('GRC-DASHBOARD-1234');

    expect($voucher->fresh()->renewal_request_id)->toBe($request->id);
});

test('admin dashboard shows live scholarship automation summary for authorized admins', function (): void {
    $admin = dashboardPresentationUser('scholarship_head', 'DASH-SCHOLARSHIP-SUMMARY');

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Dashboard::class)
        ->assertSee('data-admin-scholarship-summary', false)
        ->assertSee('Scholarship &amp; Automation', false)
        ->assertSee('Updating auto-pilot on')
        ->assertSee('Operations Workspaces')
        ->assertSee('Updating auto-approved')
        ->assertSee('Pending Renewals')
        ->assertSee('Manual');
});

test('scholarship dashboard counts rejected grade slips and devotions and shows updating activity once', function (): void {
    $head = dashboardPresentationUser('scholarship_head', 'DASH-HEAD-METRICS');
    $student = dashboardPresentationUser('student', 'DASH-STUD-METRICS');
    $term = AcademicTerm::active();
    $student->academicTerms()->attach($term->id);

    $cycle = \App\Models\ScholarshipCycle::query()->create([
        'academic_term_id' => $term->id,
        'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDays(5),
        'is_active' => true,
        'auto_approve_updating' => true,
    ]);
    $rules = ScholarshipRuleSet::createPublished($term->id, ScholarshipApplicationPurpose::UpdatingMidterm->value, [
        'gratis_required_hours' => 10,
        'fellowship_required_count' => 1,
        'caregroup_required_count' => 1,
        'devotion_required_months' => 1,
        'maximum_gwa' => 2.50,
    ], $head->id);

    \App\Models\UpdatingApplication::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'scholarship_cycle_id' => $cycle->id,
        'scholarship_rule_set_id' => $rules->id,
        'status' => 'approved',
        'approval_source' => 'system_auto',
        'rule_snapshot' => $rules->snapshot(),
        'evaluation_snapshot' => [
            'evaluated_at' => now()->toIso8601String(),
            'purpose' => ScholarshipApplicationPurpose::UpdatingMidterm->value,
            'term_id' => $term->id,
            'requirements_complete' => true,
            'requirements' => [],
        ],
        'submitted_at' => now(),
        'reviewed_at' => now(),
    ]);
    \App\Models\GradeSlipSubmission::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'submission_date' => now()->toDateString(),
        'status' => 'rejected',
        'gwa' => 2.00,
    ]);
    \App\Models\DevotionNotebook::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => $term->id,
        'month_number' => 1,
        'submission_date' => now()->toDateString(),
        'status' => 'rejected',
    ]);

    Livewire::actingAs($head)
        ->test(\App\Livewire\ScholarshipDashboard::class)
        ->assertSet('autoApprovedCount', 1)
        ->assertSet('rejectedDocsCount', 2)
        ->assertSee('Updating auto-approved')
        ->assertSee('Auto-approved')
        ->assertSee(route('admin.queues.updating-approvals', ['applicationFilter' => 'auto_approved']))
        ->assertSee(route('admin.queues.grade-slips'))
        ->assertSee(route('admin.queues.devotion-notebooks'))
        ->assertSee(route('duty-schedules', ['panel' => 'attendance-records']))
        ->assertDontSee('No scholarship activity yet.');
});

test('updating approval queue respects applicationFilter URL parameter', function (): void {
    $head = dashboardPresentationUser('scholarship_head', 'DASH-URL-FILTER');

    Livewire::actingAs($head)
        ->withQueryParams(['applicationFilter' => 'auto_approved'])
        ->test(\App\Livewire\ReviewQueues\UpdatingApprovalQueue::class)
        ->assertSet('applicationFilter', 'auto_approved');

    Livewire::actingAs($head)
        ->withQueryParams(['applicationFilter' => 'not_valid'])
        ->test(\App\Livewire\ReviewQueues\UpdatingApprovalQueue::class)
        ->assertSet('applicationFilter', 'pending');
});
