<?php

use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createEmployeePortalUser(string $name, string $userCode, string $email, string $password = 'Password!123'): User
{
    [$firstName, $lastName] = array_pad(explode(' ', $name, 2), 2, 'User');

    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'name' => $name,
        'user_code' => $userCode,
        'email' => $email,
        'status' => 'active',
        'email_verified_at' => now(),
        'password' => Hash::make($password),
    ]);

    $user->assignRole('employee');

    return $user;
}

function createStudentPortalUser(string $name, string $userCode, string $email, string $password = 'Password!123'): User
{
    [$firstName, $lastName] = array_pad(explode(' ', $name, 2), 2, 'User');

    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'name' => $name,
        'user_code' => $userCode,
        'email' => $email,
        'status' => 'active',
        'email_verified_at' => now(),
        'password' => Hash::make($password),
    ]);

    $user->assignRole('student');

    return $user;
}

test('employee can access starter dashboard and attendance pages', function (): void {
    $employee = createEmployeePortalUser('Portal Employee', 'EMP-1001', 'portal.employee@grc-attendance.local');

    AttendanceLog::query()->create([
        'user_id' => $employee->id,
        'academic_term_id' => null,
        'log_date' => now()->toDateString(),
        'time_in' => now()->startOfDay()->addHours(8),
        'time_out' => now()->startOfDay()->addHours(17),
        'status' => 'on_time',
        'recorded_by' => $employee->id,
        'method' => 'manual_entry',
    ]);

    $this->actingAs($employee)
        ->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSee('Employee Dashboard')
        ->assertSee('Today Status');

    $this->actingAs($employee)
        ->get(route('employee.attendance'))
        ->assertOk()
        ->assertSee('My Attendance')
        ->assertSee('Personal attendance history');
});

test('employee dashboard hides my qr and my attendance shortcut modules for scanner flow', function (): void {
    $employee = createEmployeePortalUser('Scanner Employee', 'EMP-1010', 'scanner.employee@grc-attendance.local');
    $employee->givePermissionTo('attendance.terminal.use');

    $this->actingAs($employee)
        ->get(route('employee.dashboard'))
        ->assertOk()
        ->assertDontSee('My QR Code')
        ->assertDontSee('My Attendance');
});

test('non employee user cannot access employee starter routes', function (): void {
    $admin = User::factory()->create([
        'first_name' => 'Portal',
        'last_name' => 'Admin',
        'name' => 'Portal Admin',
        'user_code' => 'ADM-2001',
        'email_verified_at' => now(),
        'status' => 'active',
    ]);
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('employee.dashboard'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('employee.attendance'))
        ->assertForbidden();
});

test('employee login redirects to employee starter dashboard', function (): void {
    $password = 'Password!123';
    $employee = createEmployeePortalUser('Portal Login Employee', 'EMP-1002', 'portal.login.employee@grc-attendance.local', $password);

    $response = $this->post(route('login.store'), [
        'email' => $employee->email,
        'password' => $password,
    ]);

    $response->assertRedirect(route('employee.dashboard', absolute: false));
});

test('employee visiting dashboard route is redirected to employee portal', function (): void {
    $employee = createEmployeePortalUser('Portal Dashboard Employee', 'EMP-1003', 'portal.dashboard.employee@grc-attendance.local');

    $this->actingAs($employee)
        ->get(route('dashboard'))
        ->assertRedirect(route('employee.dashboard'));
});

test('employee with terminal-use permission sees attendance terminal module in sidebar', function (): void {
    $employee = createEmployeePortalUser('Terminal Employee', 'EMP-1099', 'terminal.employee@grc-attendance.local');
    $employee->givePermissionTo('attendance.terminal.use');

    $this->actingAs($employee)
        ->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSee('Attendance Terminal')
        ->assertSee(route('attendance-terminal', absolute: false));
});

test('employee with own logs permission can open attendance logs and sees only own records', function (): void {
    $department = Department::query()->create([
        'name' => 'Logs Test Department',
    ]);

    $employee = createEmployeePortalUser('Logs Employee', 'EMP-1100', 'logs.employee@grc-attendance.local');
    $employee->department_id = $department->id;
    $employee->save();

    $otherEmployee = createEmployeePortalUser('Other Employee', 'EMP-1101', 'logs.other.employee@grc-attendance.local');
    $otherEmployee->department_id = $department->id;
    $otherEmployee->save();

    AttendanceLog::query()->create([
        'user_id' => $employee->id,
        'academic_term_id' => null,
        'log_date' => now()->toDateString(),
        'time_in' => now()->startOfDay()->addHours(8),
        'time_out' => now()->startOfDay()->addHours(17),
        'status' => 'on_time',
        'recorded_by' => $employee->id,
        'method' => 'manual_entry',
    ]);

    AttendanceLog::query()->create([
        'user_id' => $otherEmployee->id,
        'academic_term_id' => null,
        'log_date' => now()->toDateString(),
        'time_in' => now()->startOfDay()->addHours(8),
        'time_out' => now()->startOfDay()->addHours(17),
        'status' => 'on_time',
        'recorded_by' => $otherEmployee->id,
        'method' => 'manual_entry',
    ]);

    $this->actingAs($employee)
        ->get(route('attendance-logs'))
        ->assertOk()
        ->assertSee('Logs Employee')
        ->assertDontSee('Other Employee');
});

test('student can access starter dashboard and attendance pages', function (): void {
    $student = createStudentPortalUser('Portal Student', 'STU-1001', 'portal.student@grc-attendance.local');

    AttendanceLog::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => null,
        'log_date' => now()->toDateString(),
        'time_in' => now()->startOfDay()->addHours(8),
        'time_out' => now()->startOfDay()->addHours(16),
        'status' => 'on_time',
        'recorded_by' => $student->id,
        'method' => 'manual_entry',
    ]);

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Student Dashboard')
        ->assertSee('Today Status');

    $this->actingAs($student)
        ->get(route('student.attendance'))
        ->assertOk()
        ->assertSee('My Attendance')
        ->assertSee('Personal attendance history');
});

test('student visiting dashboard route is redirected to student portal', function (): void {
    $student = createStudentPortalUser('Portal Dashboard Student', 'STU-1002', 'portal.dashboard.student@grc-attendance.local');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertRedirect(route('student.dashboard'));
});
