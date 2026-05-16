<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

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

test('superadmin does not see module quick actions on dashboard', function () {
    $superAdmin = createDashboardUser('Dashboard SuperAdmin', 'DBS-0001');
    $superAdmin->assignRole('superadmin');

    $response = $this->actingAs($superAdmin)->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertDontSee('Module Quick Actions');
});

test('non superadmin does not see module quick actions on dashboard', function () {
    $employee = createDashboardUser('Dashboard Employee', 'DBE-0001');
    $employee->assignRole('employee');

    $response = $this->actingAs($employee)->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertDontSee('Module Quick Actions');
});
