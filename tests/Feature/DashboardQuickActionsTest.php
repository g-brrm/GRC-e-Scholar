<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createDashboardUser(string $name, string $userCode): User
{
    return User::factory()->create([
        'first_name' => explode(' ', $name)[0],
        'last_name' => explode(' ', $name)[1] ?? 'User',
        'name' => $name,
        'user_code' => $userCode,
        'status' => 'active',
        'email_verified_at' => now(),
    ]);
}

test('superadmin dashboard route redirects to the admin dashboard', function () {
    $superAdmin = createDashboardUser('Dashboard SuperAdmin', 'DBS-0001');
    $superAdmin->assignRole('superadmin');

    $response = $this->actingAs($superAdmin)->get(route('dashboard'));

    $response->assertRedirect(route('dashboard.admin'));
});

test('employee dashboard route redirects to the employee dashboard', function () {
    $employee = createDashboardUser('Dashboard Employee', 'DBE-0001');
    $employee->assignRole('employee');

    $response = $this->actingAs($employee)->get(route('dashboard'));

    $response->assertRedirect(route('employee.dashboard'));
});
