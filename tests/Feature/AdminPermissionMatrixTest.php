<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('admin role has operations permissions and cannot manage security matrix modules', function (): void {
    $admin = User::factory()->create([
        'first_name' => 'Ops',
        'last_name' => 'Admin',
        'name' => 'Ops Admin',
        'user_code' => 'ADM-OPS-0001',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    assignTestPrimaryRole($admin, 'scholarship_head');
    $admin = $admin->fresh();

    $expectedPermissions = [
        'admin.panel.access',
        'profile.manage.self',
        'qr.view.self',
        'qr.view.all',
        'attendance.logs.view.all',
        'attendance.reports.view',
        'audit.logs.view',
        'attendance.terminal.use',
        'attendance.terminal.assign.department',
        'users.students.manage',
        'users.employees.manage',
        'users.cell_group_leaders.manage',
        'users.pastors.manage',
        'fellowship.structure.manage',
        'academic_terms.manage',
        'departments.manage',
        'attendance_terminal.manage',
        'attendance_logs.manage',
        'scholarship.dashboard.access',
        'scholarship.scholars.view',
        'scholarship.documents.review',
        'scholarship.scanners.manage',
    ];

    foreach ($expectedPermissions as $permission) {
        expect($admin?->can($permission))->toBeTrue();
    }

    $restrictedAdministrationPermissions = [
        'users.admins.manage',
        'roles.manage',
        'permissions.manage',
        'user_access.manage',
        'system_settings.manage',
    ];

    foreach ($restrictedAdministrationPermissions as $permission) {
        expect($admin?->can($permission))->toBeFalse();
    }
});
