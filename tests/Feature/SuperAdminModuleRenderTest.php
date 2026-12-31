<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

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

test('superadmin can load canonical combined management modules', function (string $routeName, string $expectedText) {
    $superAdmin = createPerfTestSuperAdmin(fake()->unique()->numerify('SAD-####'));

    $this->actingAs($superAdmin)
        ->get(route($routeName))
        ->assertOk()
        ->assertSee($expectedText);
})->with([
    ['administrators', 'Administrator Accounts'],
    ['user-access', 'Access Assignment Matrix'],
    ['teams', 'Teams'],
    ['academic-year-semester', 'Academic Terms'],
    ['system-settings', 'System Settings'],
    ['roles-permissions', 'Roles & Permissions'],
    ['user-management', 'Staff & Employees'],
    ['attendance-terminals', 'Attendance Terminals'],
    ['attendance-logs', 'Attendance Log Entries'],
]);

test('legacy module urls redirect to their canonical management page', function (string $routeName, string $target): void {
    $superAdmin = createPerfTestSuperAdmin(fake()->unique()->numerify('SAD-####'));

    $this->actingAs($superAdmin)
        ->get(route($routeName))
        ->assertRedirect($target);
})->with([
    ['roles', '/roles-permissions'],
    ['permissions', '/roles-permissions'],
    ['department-terminal-access', '/departments'],
]);
