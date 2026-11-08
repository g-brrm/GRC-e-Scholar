<?php

use App\Livewire\RenewalWindows;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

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

test('superadmin can access technical and scholarship administration modules', function () {
    $superAdmin = createModuleAccessUser('Access SuperAdmin', 'ACC-0001', 'superadmin');

    $technicalRoutes = [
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

    foreach ($technicalRoutes as $routeName) {
        $this->actingAs($superAdmin)
            ->get(route($routeName))
            ->assertOk();
    }

    $scholarshipRoutes = [
        'scholarship.scholars',
        'scholarship.scanners',
        'scholarship.attendance.terminal',
        'admin.scholarship-attendance-sessions',
        'duty-schedules',
        'admin.renewal-windows',
        'admin.renewal-requests',
        'scholarship.vouchers',
        'admin.scholarship-periods',
        'admin.fellowship-schedules',
        'admin.gratis-hours',
        'admin.devotion-notebooks',
        'admin.grade-slips',
        'admin.caregroup-attendance',
        'admin.queues.fellowship-attendance',
        'admin.queues.caregroup-attendance',
        'admin.queues.devotion-notebooks',
        'admin.queues.grade-slips',
        'admin.queues.advance-duty',
        'admin.queues.beadle-credits',
        'admin.queues.renewal-approvals',
        'admin.queues.updating-approvals',
    ];

    foreach ($scholarshipRoutes as $routeName) {
        $this->actingAs($superAdmin)
            ->get(route($routeName))
            ->assertOk();
    }
});

test('superadmin Livewire actions can open scholarship operations', function (): void {
    $superAdmin = createModuleAccessUser('Livewire SuperAdmin', 'ACC-0005', 'superadmin');

    Livewire::actingAs($superAdmin)
        ->test(RenewalWindows::class)
        ->assertStatus(200);
});

test('superadmin effective permissions include scholarship operations without a second role', function (): void {
    $superAdmin = createModuleAccessUser('Stale Permission SuperAdmin', 'ACC-0006', 'superadmin');

    $superAdmin->givePermissionTo([
        'renewal.requests.approve',
        'vouchers.manage',
        'scholarship.documents.review',
    ]);
    $superAdmin->refresh();

    expect($superAdmin->can('renewal.requests.approve'))->toBeTrue()
        ->and($superAdmin->can('vouchers.manage'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('renewal.requests.approve'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('scholarship.documents.review'))->toBeTrue()
        ->and($superAdmin->roles)->toHaveCount(1)
        ->and($superAdmin->hasRole('superadmin'))->toBeTrue()
        ->and($superAdmin->hasRole('admin'))->toBeFalse();

    $this->actingAs($superAdmin)
        ->get(route('admin.renewal-requests'))
        ->assertOk();
});

test('non superadmin cannot access protected superadmin modules', function () {
    $admin = createModuleAccessUser('Access Admin', 'ACC-0002', 'admin');
    $departmentHead = createModuleAccessUser('Access Department Head', 'ACC-0003', 'department_head');
    $employee = createModuleAccessUser('Access Employee', 'ACC-0004', 'employee');

    $adminAccessibleRoutes = [
        'academic-year-semester',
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

    $this->actingAs($employee)
        ->get(route('attendance-logs'))
        ->assertForbidden();
});
