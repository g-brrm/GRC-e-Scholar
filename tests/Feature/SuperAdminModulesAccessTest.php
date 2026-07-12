<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createModuleAccessUser(string $fullName, string $userCode, string $role): User
{
    [$firstName, $lastName] = array_pad(explode(' ', $fullName, 2), 2, 'User');

    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'name' => $fullName,
        'user_code' => $userCode,
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    $user->assignRole($role);

    return $user;
}

test('superadmin can access all superadmin modules', function () {
    $superAdmin = createModuleAccessUser('Access SuperAdmin', 'ACC-0001', 'superadmin');

    $protectedRoutes = [
        'system-settings',
        'academic-year-semester',
        'departments',
        'administrators',
        'user-access',
        'roles',
        'permissions',
        'students',
        'employees',
        'cell-group-leaders',
        'pastors',
        'department-terminal-access',
        'attendance-terminal',
        'attendance-logs',
    ];

    foreach ($protectedRoutes as $routeName) {
        $this->actingAs($superAdmin)
            ->get(route($routeName))
            ->assertOk();
    }
});

test('non superadmin cannot access protected superadmin modules', function () {
    $admin = createModuleAccessUser('Access Admin', 'ACC-0002', 'admin');
    $departmentHead = createModuleAccessUser('Access Department Head', 'ACC-0003', 'department_head');
    $employee = createModuleAccessUser('Access Employee', 'ACC-0004', 'employee');

    $adminAccessibleRoutes = [
        'academic-year-semester',
        'departments',
        'administrators',
        'students',
        'employees',
        'cell-group-leaders',
        'pastors',
        'department-terminal-access',
        'attendance-terminal',
        'attendance-logs',
    ];

    foreach ($adminAccessibleRoutes as $routeName) {
        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertOk();
    }

    $superAdminOnlyRoutes = [
        'system-settings',
        'user-access',
        'roles',
        'permissions',
    ];

    foreach ($superAdminOnlyRoutes as $routeName) {
        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertForbidden();
    }

    $departmentHeadAccessibleRoutes = [
        'department-terminal-access',
        'attendance-logs',
    ];

    foreach ($departmentHeadAccessibleRoutes as $routeName) {
        $this->actingAs($departmentHead)
            ->get(route($routeName))
            ->assertOk();
    }

    $departmentHeadForbiddenRoutes = [
        'system-settings',
        'academic-year-semester',
        'departments',
        'administrators',
        'user-access',
        'roles',
        'permissions',
        'students',
        'employees',
        'cell-group-leaders',
        'pastors',
        'attendance-terminal',
    ];

    foreach ($departmentHeadForbiddenRoutes as $routeName) {
        $this->actingAs($departmentHead)
            ->get(route($routeName))
            ->assertForbidden();
    }

    $protectedRoutes = [
        'system-settings',
        'academic-year-semester',
        'departments',
        'administrators',
        'user-access',
        'roles',
        'permissions',
        'students',
        'employees',
        'cell-group-leaders',
        'pastors',
        'department-terminal-access',
        'attendance-terminal',
    ];

    foreach ($protectedRoutes as $routeName) {
        $this->actingAs($employee)
            ->get(route($routeName))
            ->assertForbidden();
    }

    $employeeAccessibleRoutes = [
        'attendance-logs',
    ];

    foreach ($employeeAccessibleRoutes as $routeName) {
        $this->actingAs($employee)
            ->get(route($routeName))
            ->assertOk();
    }
});
