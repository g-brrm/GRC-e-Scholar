<?php

namespace Database\Seeders;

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
            'employee',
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
            'attendance.terminal.use',
            'attendance.terminal.assign.department',
            'portal.student.access',
            'portal.employee.access',
            'users.students.manage',
            'users.employees.manage',
            'users.admins.manage',
            'departments.manage',
            'roles.manage',
            'permissions.manage',
            'user_access.manage',
            'academic_terms.manage',
            'system_settings.manage',
            'attendance_terminal.manage',
            'attendance_logs.manage',
        ];

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $matrix = [
            'superadmin' => $permissions,
            'admin' => [
                'admin.panel.access',
                'profile.manage.self',
                'qr.view.self',
                'qr.view.all',
                'attendance.logs.view.all',
                'attendance.terminal.use',
                'attendance.terminal.assign.department',
                'users.students.manage',
                'users.employees.manage',
                'users.admins.manage',
                'departments.manage',
                'academic_terms.manage',
                'attendance_terminal.manage',
                'attendance_logs.manage',
            ],
            'department_head' => [
                'admin.panel.access',
                'profile.manage.self',
                'qr.view.self',
                'qr.view.department',
                'attendance.logs.view.department',
                'attendance.terminal.use',
                'attendance.terminal.assign.department',
            ],
            'employee' => [
                'profile.manage.self',
                'qr.view.self',
                'attendance.logs.view.own',
                'portal.employee.access',
            ],
            'student' => [
                'profile.manage.self',
                'qr.view.self',
                'attendance.logs.view.own',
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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
