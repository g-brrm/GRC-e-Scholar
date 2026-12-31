<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'superadmin',
            'admin',
            'department_head',
            'cell_group_leader',
            'pastor',
            'employee',
            'attendance_station',
            'student',
        ];

        foreach ($roles as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        $permissions = [
            'admin.panel.access',
            'profile.manage.self',
            'qr.view.self',
            'qr.view.department',
            'qr.view.all',
            'attendance.logs.view.own',
            'attendance.logs.view.department',
            'attendance.logs.view.all',
            'attendance.reports.view',
            'audit.logs.view',
            'attendance.terminal.use',
            'attendance.station.use',
            'attendance.terminal.assign.department',
            'duty.schedules.manage.department',
            'portal.student.access',
            'portal.employee.access',
            'users.students.manage',
            'users.employees.manage',
            'users.cell_group_leaders.manage',
            'users.pastors.manage',
            'users.admins.manage',
            'departments.manage',
            'teams.manage',
            'roles.manage',
            'permissions.manage',
            'user_access.manage',
            'academic_terms.manage',
            'system_settings.manage',
            'scholarship.rules.manage',
            'attendance_terminal.manage',
            'attendance_logs.manage',
            'renewal.window.manage',
            'renewal.window.view',
            'renewal.requests.review',
            'renewal.requests.approve',
            'scholarship.applications.review',
            'scholarship.applications.approve',
            'requirements.update.own',
            'requirements.verify.group',
            'requirements.verify.pastoral',
            'vouchers.manage',
            'duty.advance.approve',
            'scholar.compliance.view.department',
            'renewal.requests.submit',
            'student.compliance.view',
            'student.fellowship.view',
            'student.gratis.view',
            'fellowship.schedules.manage',
            'fellowship.structure.manage',
            'fellowship.attendance.manage',
            'gratis.hours.manage',
            'gratis.hours.verify',
            'grade.slips.verify',
            'devotion.notebooks.review',
            'caregroup.attendance.verify',
            'scholarship.dashboard.access',
            'scholarship.scholars.view',
            'scholarship.scholars.update',
            'scholarship.documents.review',
            'scholarship.scanners.manage',
            'scholarship.attendance.sessions.manage',
            'scholarship.attendance.scan',
            'cell_leader_requests.submit',
        ];

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $superAdminPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereNotIn('name', User::ADMIN_HEAD_ONLY_PERMISSIONS)
            ->pluck('name')
            ->all();

        $adminOperationsPermissions = [
            'admin.panel.access',
            'profile.manage.self',
            'qr.view.self',
            'qr.view.all',
            'attendance.logs.view.all',
            'attendance.reports.view',
            'attendance.terminal.use',
            'attendance.terminal.assign.department',
            'users.students.manage',
            'users.employees.manage',
            'users.cell_group_leaders.manage',
            'users.pastors.manage',
            'teams.manage',
            'academic_terms.manage',
            'scholarship.rules.manage',
            'departments.manage',
            'attendance_terminal.manage',
            'attendance_logs.manage',
            'renewal.window.manage',
            'renewal.window.view',
            'renewal.requests.review',
            'renewal.requests.approve',
            'scholarship.applications.review',
            'scholarship.applications.approve',
            'requirements.update.own',
            'requirements.verify.group',
            'requirements.verify.pastoral',
            'vouchers.manage',
            'duty.advance.approve',
            'scholar.compliance.view.department',
            'renewal.requests.submit',
            'student.compliance.view',
            'student.fellowship.view',
            'student.gratis.view',
            'fellowship.schedules.manage',
            'fellowship.structure.manage',
            'fellowship.attendance.manage',
            'gratis.hours.manage',
            'gratis.hours.verify',
            'grade.slips.verify',
            'devotion.notebooks.review',
            'caregroup.attendance.verify',
            'scholarship.attendance.sessions.manage',
            'scholarship.attendance.scan',
            'scholarship.scanners.manage',
            'scholarship.dashboard.access',
            'scholarship.scholars.view',
            'scholarship.scholars.update',
            'scholarship.documents.review',
        ];

        $matrix = [
            'superadmin' => $superAdminPermissions,
            'admin' => $adminOperationsPermissions,
            'department_head' => [
                'admin.panel.access',
                'profile.manage.self',
                'qr.view.self',
                'qr.view.department',
                'attendance.logs.view.department',
                'attendance.terminal.use',
                'duty.schedules.manage.department',
            ],
            'cell_group_leader' => [
                'profile.manage.self',
                'qr.view.self',
                'requirements.verify.group',
                'scholar.compliance.view.department',
                'devotion.notebooks.review',
                'caregroup.attendance.verify',
                'scholarship.attendance.scan',
            ],
            'pastor' => [
                'profile.manage.self',
                'qr.view.self',
                'qr.view.department',
                'attendance.logs.view.department',
                'attendance.reports.view',
                'requirements.verify.pastoral',
                'scholar.compliance.view.department',
                'renewal.requests.review',
                'devotion.notebooks.review',
                'fellowship.schedules.manage',
                'scholarship.scanners.manage',
                'scholarship.attendance.scan',
                'cell_leader_requests.submit',
            ],
            'employee' => [
                'profile.manage.self',
                'qr.view.self',
                'portal.employee.access',
                'scholarship.attendance.scan',
            ],
            'attendance_station' => [
                'attendance.station.use',
            ],
            'student' => [
                'profile.manage.self',
                'qr.view.self',
                'portal.student.access',
            ],
        ];

        foreach ($matrix as $roleName => $rolePermissions) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if (! $role) {
                continue;
            }

            $role->syncPermissions($rolePermissions);
        }

        Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['scholarship_head', 'scholarship_assistant'])
            ->get()
            ->each(fn (Role $role) => $role->syncPermissions([]));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
