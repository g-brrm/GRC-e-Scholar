<?php

use App\Http\Controllers\AttendanceLogPrintController;
use App\Http\Controllers\Portal\DashboardRedirectController;
use App\Http\Controllers\ScholarshipDocumentController;
use App\Http\Controllers\UserQrCodeController;
use App\Livewire\AcademicYearSemester;
use App\Livewire\AdminCaregroupAttendance;
use App\Livewire\AdminDevotionNotebooks;
use App\Livewire\AdminGradeSlips;
use App\Livewire\AdminGratisHours;
use App\Livewire\Administrators;
use App\Livewire\AttendanceLogs;
use App\Livewire\AttendanceTerminal;
use App\Livewire\CellGroupLeaders;
use App\Livewire\Dashboard;
use App\Livewire\Departments;
use App\Livewire\DepartmentTerminalAccess;
use App\Livewire\DutySchedules;
use App\Livewire\EmployeeAttendance;
use App\Livewire\EmployeeDashboard;
use App\Livewire\Employees;
use App\Livewire\FellowshipCaregroup;
use App\Livewire\FellowshipSchedules;
use App\Livewire\OnboardingFlow;
use App\Livewire\Pastors;
use App\Livewire\Permissions;
use App\Livewire\RenewalRequests;
use App\Livewire\RenewalWindows;
use App\Livewire\ReviewQueues\AdvanceDutyQueue;
use App\Livewire\ReviewQueues\CaregroupAttendanceQueue;
use App\Livewire\ReviewQueues\DevotionNotebookQueue;
use App\Livewire\ReviewQueues\FellowshipAttendanceQueue;
use App\Livewire\ReviewQueues\GradeSlipQueue;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Livewire\Roles;
use App\Livewire\ScholarshipAttendanceSessions;
use App\Livewire\ScholarshipAttendanceTerminal;
use App\Livewire\ScholarshipDashboard;
use App\Livewire\ScholarshipPeriods;
use App\Livewire\ScholarshipScannerAssignments;
use App\Livewire\ScholarshipScholars;
use App\Livewire\ScholarshipVouchers;
use App\Livewire\StudentAttendance;
use App\Livewire\StudentCaregroup;
use App\Livewire\StudentDashboard;
use App\Livewire\StudentDevotionNotebook;
use App\Livewire\StudentDutyAssignments;
use App\Livewire\StudentFellowships;
use App\Livewire\StudentGradeSlip;
use App\Livewire\StudentGratisHours;
use App\Livewire\StudentQrCode;
use App\Livewire\StudentRenewal;
use App\Livewire\Students;
use App\Livewire\StudentUpdating;
use App\Livewire\StudentVouchers;
use App\Livewire\SystemSettings;
use App\Livewire\Teams;
use App\Livewire\UserAccess;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::livewire('onboarding', OnboardingFlow::class)->name('onboarding');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('profile/qr-code', [UserQrCodeController::class, 'mine'])
        ->name('profile.qr-code');
    Route::get('users/{user}/qr-code', [UserQrCodeController::class, 'show'])
        ->name('users.qr.show');
    Route::get('users/{user}/qr-code/download', [UserQrCodeController::class, 'download'])
        ->name('users.qr.download');
    Route::get('scholarship/documents/{type}/{document}', [ScholarshipDocumentController::class, 'show'])
        ->whereIn('type', ['grade-slip', 'devotion-notebook', 'renewal-document'])
        ->name('scholarship.documents.file');

    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');
    Route::livewire('admin-dashboard', Dashboard::class)
        ->middleware('role_or_permission:superadmin|admin|department_head|admin.panel.access')
        ->name('dashboard.admin');
    Route::group([], function (): void {
        Route::livewire('scholarship-dashboard', ScholarshipDashboard::class)
            ->middleware('permission:scholarship.dashboard.access')
            ->name('scholarship.dashboard');
        Route::livewire('scholarship/scholars', ScholarshipScholars::class)
            ->middleware('permission:scholarship.scholars.view')
            ->name('scholarship.scholars');
        Route::livewire('scholarship/scanners', ScholarshipScannerAssignments::class)
            ->middleware('permission:scholarship.scanners.manage')
            ->name('scholarship.scanners');
        Route::livewire('scholarship/attendance-terminal', ScholarshipAttendanceTerminal::class)
            ->middleware('permission:scholarship.attendance.scan')
            ->name('scholarship.attendance.terminal');
        Route::livewire('admin/scholarship-attendance-sessions', ScholarshipAttendanceSessions::class)
            ->middleware('permission:scholarship.attendance.sessions.manage')
            ->name('admin.scholarship-attendance-sessions');
    });
    Route::livewire('system-settings', SystemSettings::class)
        ->middleware('role_or_permission:superadmin|system_settings.manage')
        ->name('system-settings');
    Route::livewire('academic-year-semester', AcademicYearSemester::class)
        ->middleware('role_or_permission:superadmin|academic_terms.manage')
        ->name('academic-year-semester');
    Route::livewire('departments', Departments::class)
        ->middleware('permission:departments.manage')
        ->name('departments');
    Route::livewire('teams', Teams::class)
        ->middleware('permission:teams.manage')
        ->name('teams');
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
    Route::livewire('cell-group-leaders', CellGroupLeaders::class)
        ->middleware('permission:users.cell_group_leaders.manage')
        ->name('cell-group-leaders');
    Route::livewire('pastors', Pastors::class)
        ->middleware('permission:users.pastors.manage')
        ->name('pastors');
    Route::livewire('department-terminal-access', DepartmentTerminalAccess::class)
        ->middleware('permission:attendance.terminal.assign.department')
        ->name('department-terminal-access');
    Route::livewire('attendance-terminal', AttendanceTerminal::class)
        ->middleware('role_or_permission:superadmin|admin|attendance_terminal.manage|attendance.terminal.use')
        ->name('attendance-terminal');
    Route::livewire('scholarship/attendance-station', AttendanceTerminal::class)
        ->middleware('role_or_permission:superadmin|admin|attendance_terminal.manage|attendance.terminal.use')
        ->name('scholarship.attendance.station');
    Route::livewire('attendance-logs', AttendanceLogs::class)
        ->middleware('permission:attendance_logs.manage|attendance.logs.view.all|attendance.logs.view.department')
        ->name('attendance-logs');
    Route::group([], function (): void {
        Route::livewire('duty-schedules', DutySchedules::class)
            ->middleware('permission:renewal.window.manage|portal.employee.access|duty.schedules.manage.department')
            ->name('duty-schedules');
        Route::livewire('duty-assignments', StudentDutyAssignments::class)
            ->middleware('permission:duty.schedules.manage.department|renewal.window.manage')
            ->name('duty-assignments');
    });
    Route::get('attendance-logs/print', AttendanceLogPrintController::class)
        ->middleware('permission:attendance_logs.manage|attendance.logs.view.all|attendance.logs.view.department')
        ->name('attendance-logs.print');

    Route::group([], function (): void {
        // === Renewal Management ===
        Route::livewire('admin/renewal-windows', RenewalWindows::class)
            ->middleware('permission:renewal.window.view|renewal.window.manage')
            ->name('admin.renewal-windows');
        Route::livewire('admin/renewal-requests', RenewalRequests::class)
            ->middleware('permission:renewal.requests.review|renewal.requests.approve')
            ->name('admin.renewal-requests');
        Route::livewire('scholarship/vouchers', ScholarshipVouchers::class)
            ->middleware('permission:renewal.requests.review|renewal.requests.approve')
            ->name('scholarship.vouchers');
        Route::livewire('admin/scholarship-periods', ScholarshipPeriods::class)
            ->middleware('permission:renewal.window.manage')
            ->name('admin.scholarship-periods');

        // === Scholarship Compliance Admin ===
        Route::livewire('admin/fellowship-caregroup', FellowshipCaregroup::class)
            ->middleware('permission:fellowship.structure.manage')
            ->name('admin.fellowship-caregroup');
        Route::livewire('admin/fellowship-schedules', FellowshipSchedules::class)
            ->middleware('permission:fellowship.schedules.manage')
            ->name('admin.fellowship-schedules');
        Route::livewire('admin/gratis-hours', AdminGratisHours::class)
            ->middleware('permission:gratis.hours.manage|gratis.hours.verify')
            ->name('admin.gratis-hours');
        Route::livewire('admin/devotion-notebooks', AdminDevotionNotebooks::class)
            ->middleware('permission:devotion.notebooks.review')
            ->name('admin.devotion-notebooks');
        Route::livewire('admin/grade-slips', AdminGradeSlips::class)
            ->middleware('permission:grade.slips.verify')
            ->name('admin.grade-slips');
        Route::livewire('admin/caregroup-attendance', AdminCaregroupAttendance::class)
            ->middleware('permission:caregroup.attendance.verify')
            ->name('admin.caregroup-attendance');

        // === Review Queues ===
        Route::livewire('admin/queues/fellowship-attendance', FellowshipAttendanceQueue::class)
            ->middleware('permission:requirements.verify.group|requirements.verify.pastoral|fellowship.attendance.manage')
            ->name('admin.queues.fellowship-attendance');
        Route::livewire('admin/queues/caregroup-attendance', CaregroupAttendanceQueue::class)
            ->middleware('permission:caregroup.attendance.verify')
            ->name('admin.queues.caregroup-attendance');
        Route::livewire('admin/queues/devotion-notebooks', DevotionNotebookQueue::class)
            ->middleware('permission:devotion.notebooks.review')
            ->name('admin.queues.devotion-notebooks');
        Route::livewire('admin/queues/grade-slips', GradeSlipQueue::class)
            ->middleware('permission:grade.slips.verify')
            ->name('admin.queues.grade-slips');
        Route::livewire('admin/queues/advance-duty', AdvanceDutyQueue::class)
            ->middleware('permission:duty.advance.approve')
            ->name('admin.queues.advance-duty');
        Route::livewire('admin/queues/renewal-approvals', RenewalApprovalQueue::class)
            ->middleware('permission:renewal.requests.review|renewal.requests.approve')
            ->name('admin.queues.renewal-approvals');
        Route::livewire('admin/queues/updating-approvals', UpdatingApprovalQueue::class)
            ->middleware('permission:scholarship.applications.review|scholarship.applications.approve')
            ->name('admin.queues.updating-approvals');
    });

    Route::livewire('employee/dashboard', EmployeeDashboard::class)
        ->middleware(['role:employee', 'permission:portal.employee.access'])
        ->name('employee.dashboard');
    Route::livewire('employee/attendance', EmployeeAttendance::class)
        ->middleware(['role:employee', 'permission:portal.employee.access'])
        ->name('employee.attendance');
    Route::livewire('student/dashboard', StudentDashboard::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.dashboard');
    Route::livewire('student/qr-code', StudentQrCode::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.qr-code');
    Route::livewire('student/attendance', StudentAttendance::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.attendance');
    Route::livewire('student/fellowships', StudentFellowships::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.fellowships');
    Route::livewire('student/gratis-hours', StudentGratisHours::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.gratis-hours');
    Route::livewire('student/renewal', StudentRenewal::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.renewal');
    Route::livewire('student/vouchers', StudentVouchers::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.vouchers');
    Route::livewire('student/updating', StudentUpdating::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.updating');
    Route::livewire('student/caregroup', StudentCaregroup::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.caregroup');
    Route::livewire('student/devotion-notebook', StudentDevotionNotebook::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.devotion-notebook');
    Route::livewire('student/grade-slip', StudentGradeSlip::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('student.grade-slip');

    Route::livewire('portal/employee', EmployeeDashboard::class)
        ->middleware(['role:employee', 'permission:portal.employee.access'])
        ->name('portal.employee.dashboard');
    Route::livewire('portal/employee/attendance', EmployeeAttendance::class)
        ->middleware(['role:employee', 'permission:portal.employee.access'])
        ->name('portal.employee.attendance');
    Route::livewire('portal/student', StudentDashboard::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('portal.student.dashboard');
    Route::livewire('portal/student/attendance', StudentAttendance::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('portal.student.attendance');
    Route::livewire('portal/student/caregroup', StudentCaregroup::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('portal.student.caregroup');
    Route::livewire('portal/student/devotion-notebook', StudentDevotionNotebook::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('portal.student.devotion-notebook');
    Route::livewire('portal/student/grade-slip', StudentGradeSlip::class)
        ->middleware(['role:student', 'permission:portal.student.access'])
        ->name('portal.student.grade-slip');
});

require __DIR__.'/settings.php';
