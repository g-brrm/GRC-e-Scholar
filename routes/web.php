<?php

use App\Http\Controllers\AttendanceLogPrintController;
use App\Http\Controllers\Portal\DashboardRedirectController;
use App\Http\Controllers\UserQrCodeController;
use App\Livewire\AcademicYearSemester;
use App\Livewire\Administrators;
use App\Livewire\AttendanceLogs;
use App\Livewire\AttendanceTerminal;
use App\Livewire\Dashboard;
use App\Livewire\Departments;
use App\Livewire\DepartmentTerminalAccess;
use App\Livewire\EmployeeAttendance;
use App\Livewire\EmployeeDashboard;
use App\Livewire\Employees;
use App\Livewire\Permissions;
use App\Livewire\Roles;
use App\Livewire\StudentAttendance;
use App\Livewire\StudentDashboard;
use App\Livewire\Students;
use App\Livewire\SystemSettings;
use App\Livewire\UserAccess;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('profile/qr-code', [UserQrCodeController::class, 'mine'])
        ->name('profile.qr-code');
    Route::get('users/{user}/qr-code', [UserQrCodeController::class, 'show'])
        ->name('users.qr.show');
    Route::get('users/{user}/qr-code/download', [UserQrCodeController::class, 'download'])
        ->name('users.qr.download');

    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::livewire('admin-dashboard', Dashboard::class)
        ->middleware('permission:admin.panel.access')
        ->name('dashboard.admin');
    Route::livewire('system-settings', SystemSettings::class)
        ->middleware('permission:system_settings.manage')
        ->name('system-settings');
    Route::livewire('academic-year-semester', AcademicYearSemester::class)
        ->middleware('permission:academic_terms.manage')
        ->name('academic-year-semester');
    Route::livewire('departments', Departments::class)
        ->middleware('permission:departments.manage')
        ->name('departments');
    Route::livewire('administrators', Administrators::class)
        ->middleware('permission:users.admins.manage')
        ->name('administrators');
    Route::livewire('user-access', UserAccess::class)
        ->middleware('permission:user_access.manage')
        ->name('user-access');
    Route::livewire('roles', Roles::class)
        ->middleware('permission:roles.manage')
        ->name('roles');
    Route::livewire('permissions', Permissions::class)
        ->middleware('permission:permissions.manage')
        ->name('permissions');
    Route::livewire('students', Students::class)
        ->middleware('permission:users.students.manage')
        ->name('students');
    Route::livewire('employees', Employees::class)
        ->middleware('permission:users.employees.manage')
        ->name('employees');
    Route::livewire('department-terminal-access', DepartmentTerminalAccess::class)
        ->middleware('permission:attendance.terminal.assign.department')
        ->name('department-terminal-access');
    Route::livewire('attendance-terminal', AttendanceTerminal::class)
        ->middleware('permission:attendance_terminal.manage')
        ->name('attendance-terminal');
    Route::livewire('attendance-logs', AttendanceLogs::class)
        ->middleware('permission:attendance_logs.manage|attendance.logs.view.all|attendance.logs.view.department')
        ->name('attendance-logs');
    Route::get('attendance-logs/print', AttendanceLogPrintController::class)
        ->middleware('permission:attendance_logs.manage|attendance.logs.view.all|attendance.logs.view.department')
        ->name('attendance-logs.print');

    Route::livewire('employee/dashboard', EmployeeDashboard::class)
        ->middleware(['role:employee', 'permission:portal.employee.access'])
        ->name('employee.dashboard');
    Route::livewire('employee/attendance', EmployeeAttendance::class)
        ->middleware(['role:employee', 'permission:portal.employee.access'])
        ->name('employee.attendance');
    Route::livewire('student/dashboard', StudentDashboard::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.dashboard');
    Route::livewire('student/attendance', StudentAttendance::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.attendance');
});

require __DIR__.'/settings.php';
