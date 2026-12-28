<?php

use App\Livewire\AttendanceLogs;
use App\Livewire\AttendanceTerminal;
use App\Livewire\DepartmentTerminalAccess;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\ScholarshipScannerAssignment;
use App\Models\User;
use App\Services\AttendanceTerminalService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createAttendanceModuleSuperAdmin(): User
{
    $user = User::factory()->create([
        'first_name' => 'Attendance',
        'last_name' => 'Admin',
        'name' => 'Attendance Admin',
        'user_code' => 'ATT-0001',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    $user->assignRole('superadmin');

    return $user;
}

test('attendance logs date range shortcuts and clear filters work', function () {
    $superAdmin = createAttendanceModuleSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(AttendanceLogs::class)
        ->set('search', 'sample')
        ->set('departmentFilter', '2')
        ->set('typeFilter', 'SA')
        ->set('statusFilter', 'present')
        ->set('termScope', 'all')
        ->set('fromDate', '2026-01-01')
        ->set('toDate', '2026-01-31')
        ->call('setDateRange', 'today')
        ->assertSet('fromDate', now()->toDateString())
        ->assertSet('toDate', now()->toDateString())
        ->call('setDateRange', '7days')
        ->assertSet('fromDate', now()->subDays(6)->toDateString())
        ->assertSet('toDate', now()->toDateString())
        ->call('setDateRange', '30days')
        ->assertSet('fromDate', now()->subDays(29)->toDateString())
        ->assertSet('toDate', now()->toDateString())
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('departmentFilter', 'all')
        ->assertSet('typeFilter', 'all')
        ->assertSet('statusFilter', 'all')
        ->assertSet('termScope', 'active')
        ->assertSet('fromDate', '')
        ->assertSet('toDate', '');
});

test('attendance logs expose manual date fields only for a custom range', function (): void {
    $view = file_get_contents(resource_path('views/livewire/attendance-logs.blade.php'));

    expect($view)
        ->toContain('<option value="custom">Custom range</option>')
        ->toContain('@if ($datePreset === \'custom\' || $fromDate !== \'\' || $toDate !== \'\')')
        ->toContain('aria-label="Start date"')
        ->toContain('aria-label="End date"');
});

test('department-head scan surface fills the mobile content area only for department heads', function (): void {
    $department = Department::query()->create(['name' => 'Scan Layout Department']);
    $departmentHead = User::factory()->create([
        'first_name' => 'Scan',
        'last_name' => 'Head',
        'name' => 'Scan Head',
        'user_code' => 'SCAN-DH-001',
        'status' => 'active',
        'department_id' => $department->id,
        'email_verified_at' => now(),
    ]);
    $departmentHead->assignRole('department_head');

    $departmentHeadView = Livewire::actingAs($departmentHead)
        ->test(AttendanceTerminal::class)
        ->assertStatus(200)
        ->html();

    $superAdminView = Livewire::actingAs(createAttendanceModuleSuperAdmin())
        ->test(AttendanceTerminal::class)
        ->assertStatus(200)
        ->html();

    $view = file_get_contents(resource_path('views/livewire/attendance-terminal.blade.php'));

    expect($departmentHeadView)
        ->toContain('class="attendance-terminal-page min-h-screen bg-[var(--terminal-background)] text-[var(--terminal-text)] -mx-4 sm:mx-0"');

    expect($superAdminView)
        ->not->toContain('-mx-4 sm:mx-0');

    expect($view)
        ->toContain('sm:max-w-[340px]')
        ->toContain('lg:max-w-[420px]')
        ->not->toContain('max-width: 340px;');
});

test('attendance logs show scanner type and filter by assigned area', function (): void {
    $superAdmin = createAttendanceModuleSuperAdmin();
    $termId = AcademicTerm::activeId();

    $saScanner = User::factory()->create(['name' => 'SA Scanner', 'user_code' => 'SCAN-SA']);
    $saScanner->assignRole('employee');
    ScholarshipScannerAssignment::query()->create(['user_id' => $saScanner->id, 'area' => 'SA']);

    $housekeepingScanner = User::factory()->create(['name' => 'Housekeeping Scanner', 'user_code' => 'SCAN-HK']);
    $housekeepingScanner->assignRole('employee');
    ScholarshipScannerAssignment::query()->create(['user_id' => $housekeepingScanner->id, 'area' => 'Housekeeping']);

    $saStudent = User::factory()->create(['name' => 'SA Student', 'user_code' => 'STU-SA']);
    $saStudent->assignRole('student');
    $housekeepingStudent = User::factory()->create(['name' => 'Housekeeping Student', 'user_code' => 'STU-HK']);
    $housekeepingStudent->assignRole('student');

    foreach ([
        [$saStudent, $saScanner, $saScanner->id],
        [$housekeepingStudent, $housekeepingScanner, null],
    ] as [$student, $scanner, $scannerUserId]) {
        AttendanceLog::query()->create([
            'user_id' => $student->id,
            'academic_term_id' => $termId,
            'log_date' => now()->toDateString(),
            'time_in' => now()->startOfDay()->addHours(8),
            'recorded_by' => $scanner->id,
            'scanner_user_id' => $scannerUserId,
            'method' => 'qr_scan',
        ]);
    }

    Livewire::actingAs($superAdmin)
        ->test(AttendanceLogs::class)
        ->assertSee('Type')
        ->assertSee('SA')
        ->assertSee('Housekeeping')
        ->assertSee('SA Student')
        ->assertSee('Housekeeping Student')
        ->set('typeFilter', 'SA')
        ->assertSee('SA Student')
        ->assertDontSee('Housekeeping Student')
        ->set('typeFilter', 'Housekeeping')
        ->assertSee('Housekeeping Student')
        ->assertDontSee('SA Student');

    $this->actingAs($superAdmin)
        ->get(route('attendance-logs.print', ['type' => 'SA', 'term' => 'active']))
        ->assertOk()
        ->assertSee('Type:')
        ->assertSee('SA Student')
        ->assertDontSee('Housekeeping Student');
});

test('gratis terminal recent activity preserves employee subjects while superadmin can open the terminal', function (): void {
    $superAdmin = createAttendanceModuleSuperAdmin();
    $student = User::factory()->create(['name' => 'Terminal Student', 'user_code' => 'TERM-STU']);
    $student->assignRole('student');
    $employee = User::factory()->create(['name' => 'Terminal Employee Subject', 'user_code' => 'TERM-EMP']);
    $employee->assignRole('employee');

    foreach ([$student, $employee] as $attendee) {
        AttendanceLog::query()->create([
            'user_id' => $attendee->id,
            'academic_term_id' => AcademicTerm::activeId(),
            'log_date' => now()->toDateString(),
            'time_in' => now()->startOfDay()->addHours(8),
            'recorded_by' => $superAdmin->id,
            'method' => 'manual_id_entry',
        ]);
    }

    $actions = app(AttendanceTerminalService::class)->recentActionsPaginated($superAdmin->id);

    expect($actions->total())->toBe(2)
        ->and($actions->getCollection()->pluck('name')->all())->toContain('Terminal Student', 'Terminal Employee Subject');

    Livewire::actingAs($superAdmin)
        ->test(AttendanceTerminal::class)
        ->assertStatus(200)
        ->assertSee('Attendance Terminal');
});

test('attendance logs identify attendance owners as student ids', function (): void {
    $superAdmin = createAttendanceModuleSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(AttendanceLogs::class)
        ->assertSee('Student ID')
        ->assertDontSee('Employee ID');

    $printView = file_get_contents(resource_path('views/exports/attendance-logs-print.blade.php'));
    $attendanceLogsClass = file_get_contents(app_path('Livewire/AttendanceLogs.php'));

    expect($printView)
        ->toContain('<th>Student ID</th>')
        ->not->toContain('<th>Employee ID</th>');

    expect($attendanceLogsClass)
        ->toContain("'Student ID'")
        ->not->toContain("'User Code'");
});

test('attendance logs auto-corrects invalid custom date range', function () {
    $superAdmin = createAttendanceModuleSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(AttendanceLogs::class)
        ->set('fromDate', '2026-04-20')
        ->set('toDate', '2026-04-01')
        ->assertSet('fromDate', '2026-04-01')
        ->assertSet('toDate', '2026-04-20')
        ->assertSee('Date range was auto-corrected because From Date was after To Date.');
});

test('department terminal access filters and notice controls work', function () {
    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');

    Livewire::actingAs($admin)
        ->test(DepartmentTerminalAccess::class)
        ->set('search', 'employee')
        ->set('statusFilter', 'inactive')
        ->set('departmentFilter', '3')
        ->set('accessFilter', 'granted')
        ->set('notice', 'Sample notice')
        ->call('dismissNotice')
        ->assertSet('notice', null)
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('statusFilter', 'all')
        ->assertSet('departmentFilter', 'all')
        ->assertSet('accessFilter', 'all');
});

test('department terminal access refuses inactive employee delegation', function () {
    $admin = User::factory()->create();
    assignTestPrimaryRole($admin, 'scholarship_head');

    $department = Department::query()->create([
        'name' => 'Phase 5 Department',
    ]);

    $employee = User::factory()->create([
        'first_name' => 'Inactive',
        'last_name' => 'Employee',
        'name' => 'Inactive Employee',
        'user_code' => 'EMP-9901',
        'status' => 'inactive',
        'department_id' => $department->id,
        'email_verified_at' => now(),
    ]);
    $employee->assignRole('employee');

    Livewire::actingAs($admin)
        ->test(DepartmentTerminalAccess::class)
        ->call('grantAccess', $employee->id)
        ->assertSet('noticeType', 'danger')
        ->assertSee('Inactive employee accounts cannot be granted terminal access.');

    expect($employee->fresh()?->hasDirectPermission('attendance.terminal.use'))->toBeFalse();
});

test('department head only sees own department attendance logs', function () {
    $departmentA = Department::query()->create(['name' => 'Department A']);
    $departmentB = Department::query()->create(['name' => 'Department B']);

    $departmentHead = User::factory()->create([
        'first_name' => 'Head',
        'last_name' => 'A',
        'name' => 'Head A',
        'user_code' => 'DH-1001',
        'status' => 'active',
        'department_id' => $departmentA->id,
        'email_verified_at' => now(),
    ]);
    $departmentHead->assignRole('department_head');

    $studentA = User::factory()->create([
        'first_name' => 'Scholar',
        'last_name' => 'A',
        'name' => 'Scholar A',
        'user_code' => 'SCH-A01',
        'status' => 'active',
        'department_id' => $departmentB->id,
        'email_verified_at' => now(),
    ]);
    $studentA->assignRole('student');

    $employeeB = User::factory()->create([
        'first_name' => 'Employee',
        'last_name' => 'B',
        'name' => 'Employee B',
        'user_code' => 'EMP-B01',
        'status' => 'active',
        'department_id' => $departmentA->id,
        'email_verified_at' => now(),
    ]);
    $employeeB->assignRole('employee');

    \App\Models\EmployeeDutySchedule::query()->create([
        'employee_id' => $departmentHead->id,
        'student_id' => $studentA->id,
        'department_id' => $departmentA->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'starts_at' => now()->startOfDay()->addHours(8),
        'ends_at' => now()->startOfDay()->addHours(12),
        'status' => 'scheduled',
        'created_by' => $departmentHead->id,
    ]);

    AttendanceLog::query()->create([
        'user_id' => $studentA->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'log_date' => now()->toDateString(),
        'time_in' => now()->startOfDay()->addHours(8),
        'time_out' => now()->startOfDay()->addHours(17),
        'status' => 'on_time',
        'recorded_by' => $departmentHead->id,
        'method' => 'manual_entry',
    ]);

    AttendanceLog::query()->create([
        'user_id' => $employeeB->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'log_date' => now()->toDateString(),
        'time_in' => now()->startOfDay()->addHours(8),
        'time_out' => now()->startOfDay()->addHours(17),
        'status' => 'on_time',
        'recorded_by' => $departmentHead->id,
        'method' => 'manual_entry',
    ]);

    Livewire::actingAs($departmentHead)
        ->test(AttendanceLogs::class)
        ->assertSee('Scholar A')
        ->assertDontSee('Employee B');
});

test('department head cannot manage terminal delegates', function () {
    $departmentA = Department::query()->create(['name' => 'Department C']);

    $departmentHead = User::factory()->create([
        'first_name' => 'Head',
        'last_name' => 'C',
        'name' => 'Head C',
        'user_code' => 'DH-1002',
        'status' => 'active',
        'department_id' => $departmentA->id,
        'email_verified_at' => now(),
    ]);
    $departmentHead->assignRole('department_head');

    Livewire::actingAs($departmentHead)
        ->test(DepartmentTerminalAccess::class)
        ->assertForbidden();
});
