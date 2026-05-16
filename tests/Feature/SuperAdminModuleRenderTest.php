<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createPerfTestSuperAdmin(string $userCode): User
{
    $superAdmin = User::factory()->create([
        'first_name' => 'Super',
        'last_name' => 'Admin',
        'name' => 'Super Admin',
        'user_code' => $userCode,
        'status' => 'active',
    ]);

    $superAdmin->assignRole('superadmin');

    return $superAdmin;
}

test('superadmin can load optimized modules', function (string $routeName, string $expectedText) {
    $superAdmin = createPerfTestSuperAdmin(fake()->unique()->numerify('SAD-####'));

    $this->actingAs($superAdmin)
        ->get(route($routeName))
        ->assertOk()
        ->assertSee($expectedText);
})->with([
    ['administrators', 'Administrator Accounts'],
    ['user-access', 'Access Assignment Matrix'],
    ['departments', 'Department List'],
    ['roles', 'Role List'],
    ['permissions', 'Permission List'],
    ['department-terminal-access', 'Employee Delegates'],
    ['attendance-logs', 'Attendance Log Entries'],
    ['attendance-terminal', 'Scan Student or Employee ID'],
]);
