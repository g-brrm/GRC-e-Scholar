<?php

use App\Livewire\GlobalSearch;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createGlobalSearchSuperAdmin(): User
{
    $user = User::factory()->create([
        'name' => 'Search Admin',
        'user_code' => 'SEARCH-ADMIN',
    ]);

    $user->assignRole('superadmin');

    return $user;
}

test('sidebar places the search and toggle controls beside the logo', function (): void {
    $superAdmin = createGlobalSearchSuperAdmin();

    $this->actingAs($superAdmin)
        ->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('data-test="sidebar-global-search"', false)
        ->assertSee('data-test="admin-sidebar-toggle"', false)
        ->assertSee('x-persist="admin-shell"', false)
        ->assertSee('data-shell="admin"', false)
        ->assertSee('data-content-area', false)
        ->assertSee('data-sidebar-current-paths=', false)
        ->assertDontSee('data-attendance-sidebar-scroll', false)
        ->assertDontSee('wire:navigate:scroll', false)
        ->assertDontSee('x-persist="attendance-shell"', false)
        ->assertDontSee('attendance-sidebar-scroll-top', false);
});

test('global search returns every authorized navigation module for superadmins', function (): void {
    $superAdmin = createGlobalSearchSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(GlobalSearch::class)
        ->call('toggle')
        ->set('query', 'fellowship')
        ->assertSee('Fellowship', false)
        ->set('query', 'roles')
        ->assertSee('Roles')
        ->set('query', 'advance duty')
        ->assertSee('No matching modules found.')
        ->assertDontSee('Advance Duty Queue')
        ->set('query', 'system settings')
        ->assertSee('No matching modules found.')
        ->assertDontSee('System Settings')
        ->assertDontSee('Activity Logs');
});

test('global search does not expose modules outside the user navigation', function (): void {
    $employee = User::factory()->create([
        'name' => 'Search Employee',
        'user_code' => 'SEARCH-EMPLOYEE',
    ]);

    $employee->assignRole('employee');

    Livewire::actingAs($employee)
        ->test(GlobalSearch::class)
        ->call('toggle')
        ->set('query', 'roles')
        ->assertSee('No matching modules found.')
        ->assertDontSee('Roles');
});
