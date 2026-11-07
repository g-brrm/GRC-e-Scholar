<?php

use App\Enums\TeamRole;
use App\Livewire\Employees;
use App\Livewire\Teams;
use App\Models\Team;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function restrictedAdminAccessUser(): User
{
    $admin = User::factory()->create([
        'first_name' => 'Sean',
        'middle_name' => 'Lian M',
        'last_name' => 'Maristela',
        'name' => 'Sean Lian M Maristela',
        'user_code' => 'GRC-ADM-SEAN-0001',
        'status' => 'active',
    ]);

    $admin->assignRole('admin');

    return $admin->fresh();
}

test('the admin menu keeps operations, teams, and system settings only', function (): void {
    $admin = restrictedAdminAccessUser();

    $menu = collect(app(NavigationService::class)->menuFor($admin));
    $administration = $menu->firstWhere('heading', 'Administration');
    $systemSettings = $menu->firstWhere('heading', 'System Settings');
    $administrationLabels = collect($administration['items'] ?? [])->pluck('label')->all();
    $systemSettingsLabels = collect($systemSettings['items'] ?? [])->pluck('label')->all();

    expect($administrationLabels)
        ->toEqual(['Teams'])
        ->and($systemSettingsLabels)->toContain('System Settings')
        ->and($administrationLabels)->not->toContain('Departments', 'Administrators', 'User Access', 'Roles', 'Permissions');

    $this->actingAs($admin)
        ->get(route('teams'))
        ->assertOk();

    foreach (['departments', 'administrators', 'user-access', 'roles', 'permissions'] as $routeName) {
        $this->actingAs($admin)
            ->get(route($routeName))
            ->assertForbidden();
    }
});

test('admin cannot see the superadmin team or superadmin members', function (): void {
    $admin = restrictedAdminAccessUser();
    $superAdmin = User::factory()->create([
        'name' => 'Protected Superadmin',
        'email' => 'protected-superadmin@example.test',
        'user_code' => 'SUPERADMIN-HIDDEN',
    ]);
    $superAdmin->assignRole('superadmin');

    $adminTeam = Team::factory()->create(['name' => 'Admin Operations']);
    $adminTeam->members()->attach($admin->id, ['role' => TeamRole::Owner->value]);
    $adminTeam->members()->attach($superAdmin->id, ['role' => TeamRole::Member->value]);

    $superAdminTeam = Team::factory()->create([
        'name' => 'Super Admin Team',
        'slug' => Team::SUPER_ADMIN_TEAM_SLUG,
        'is_personal' => true,
    ]);
    $superAdminTeam->members()->attach($superAdmin->id, ['role' => TeamRole::Owner->value]);

    Livewire::actingAs($admin)
        ->test(Teams::class)
        ->assertDontSee($superAdminTeam->name)
        ->call('manageMembers', $adminTeam->id)
        ->assertDontSee($superAdmin->name)
        ->assertDontSee($superAdmin->email)
        ->set('memberId', (string) $superAdmin->id)
        ->call('addMember')
        ->assertForbidden();

    Livewire::actingAs($admin)
        ->test(Teams::class)
        ->call('manageMembers', $adminTeam->id)
        ->call('updateMemberRole', $superAdmin->id, TeamRole::Member->value)
        ->assertForbidden();

    Livewire::actingAs($admin)
        ->test(Teams::class)
        ->call('manageMembers', $adminTeam->id)
        ->call('removeMember', $superAdmin->id)
        ->assertForbidden();

    Livewire::actingAs($admin)
        ->test(Teams::class)
        ->call('manageMembers', $superAdminTeam->id)
        ->assertForbidden();
});

test('admin employee lists exclude users with the superadmin role', function (): void {
    $admin = restrictedAdminAccessUser();
    $superAdmin = User::factory()->create([
        'name' => 'Protected Employee Superadmin',
        'email' => 'protected-employee-superadmin@example.test',
        'user_code' => 'EMP-SUPERADMIN-HIDDEN',
    ]);
    $superAdmin->assignRole(['superadmin', 'employee']);

    $employee = User::factory()->create([
        'name' => 'Visible Employee',
        'email' => 'visible-employee@example.test',
        'user_code' => 'EMP-VISIBLE',
    ]);
    $employee->assignRole('employee');

    Livewire::actingAs($admin)
        ->test(Employees::class)
        ->assertSee($employee->name)
        ->assertDontSee($superAdmin->name)
        ->assertDontSee($superAdmin->email);
});
