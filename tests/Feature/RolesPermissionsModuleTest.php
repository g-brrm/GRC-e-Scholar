<?php

use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function rolesPermissionsModuleSuperAdmin(string $code): User
{
    $user = User::factory()->create([
        'first_name' => 'Access',
        'last_name' => 'Admin',
        'name' => 'Access Admin',
        'user_code' => $code,
    ]);
    $user->assignRole('superadmin');

    return $user;
}

test('superadmin sees the role and permission catalogs together on one page', function (): void {
    $superAdmin = rolesPermissionsModuleSuperAdmin('ACCESS-ADMIN-1');

    $this->actingAs($superAdmin)
        ->get(route('roles-permissions'))
        ->assertOk()
        ->assertSee('Roles &amp; Permissions', false)
        ->assertSee('Role List')
        ->assertSee('Permission List')
        ->assertDontSee('role="tablist"', false);
});

test('legacy role and permission routes redirect to the combined page', function (string $routeName): void {
    $superAdmin = rolesPermissionsModuleSuperAdmin('ACCESS-ADMIN-'.strtoupper($routeName));

    $response = $this->actingAs($superAdmin)
        ->get(route($routeName));

    $response->assertRedirect(route('roles-permissions'));
})->with(['roles', 'permissions']);

test('navigation exposes one roles and permissions entry', function (): void {
    $superAdmin = rolesPermissionsModuleSuperAdmin('ACCESS-ADMIN-NAV');

    $items = collect(app(NavigationService::class)->menuFor($superAdmin))
        ->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')
        ->all();

    expect($items)
        ->toContain('Roles & Permissions')
        ->not->toContain('Roles', 'Permissions');
});

test('non superadmins cannot open the combined access module', function (): void {
    $employee = User::factory()->create(['user_code' => 'ACCESS-EMPLOYEE']);
    $employee->assignRole('employee');

    $this->actingAs($employee)
        ->get(route('roles-permissions'))
        ->assertForbidden();
});
