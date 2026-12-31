<?php

use App\Enums\TeamRole;
use App\Livewire\Employees;
use App\Livewire\SystemSettings;
use App\Livewire\Teams;
use App\Livewire\UserAccess;
use App\Models\ScholarshipRuleSet;
use App\Models\Team;
use App\Models\User;
use App\Services\NavigationService;
use App\Support\SystemSettings as SystemSettingsStore;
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
        'scholarship_position' => 'scholar_head',
    ]);

    assignTestPrimaryRole($admin, 'scholarship_head');

    return $admin->fresh();
}

test('the admin menu exposes operational modules without technical settings', function (): void {
    $admin = restrictedAdminAccessUser();

    $menu = collect(app(NavigationService::class)->menuFor($admin));

    expect($menu->pluck('heading')->all())
        ->toContain(
            'Overview',
            'People & Access',
            'Attendance & Duty',
            'Fellowship & Compliance',
            'Scholarship Workflow',
            'System Setup & Audit',
        );

    expect($menu->flatMap(fn (array $group): array => $group['items'])
        ->pluck('label')->all())
        ->toContain(
            'Dashboard',
            'Scholars',
            'Teams',
            'Departments',
            'Gratis Duty',
            'Fellowship',
            'Attendance Terminals',
            'Attendance Logs',
            'Devotion',
            'Community Service',
            'Updating',
            'Renewal',
            'Vouchers',
            'Academic Year & Semester',
            'Staff & Employees',
        )
        ->not->toContain('System Settings', 'Activity Logs', 'Roles & Permissions', 'User Access', 'Roles', 'Permissions');

    $this->actingAs($admin)
        ->get(route('teams'))
        ->assertOk();

    $this->actingAs($admin)->get(route('departments'))->assertOk();
    $this->actingAs($admin)->get(route('user-management'))->assertOk();
    $this->actingAs($admin)
        ->get(route('system-settings'))
        ->assertOk()
        ->assertSee('Scholarship Requirement Rules')
        ->assertDontSee('Application & Interface Configuration')
        ->assertDontSee('Attendance Integrations')
        ->assertDontSee('Updating Periods');

    foreach (['administrators', 'user-access', 'roles', 'permissions'] as $routeName) {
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

test('admin can update scholarship requirement rules without changing global system settings', function (): void {
    $admin = restrictedAdminAccessUser();
    $initialName = SystemSettingsStore::string('app.name', (string) config('app.name', 'Laravel'));

    Livewire::actingAs($admin)
        ->test(SystemSettings::class)
        ->set('applicationName', 'Tampered App Name')
        ->set('gratisRequiredHours', 30)
        ->call('save')
        ->assertHasNoErrors();

    expect(ScholarshipRuleSet::current()->gratis_required_hours)->toBe(30)
        ->and(SystemSettingsStore::string('app.name', (string) config('app.name', 'Laravel')))->toBe($initialName);
});

test('admin in user management cannot see or promote superadmins', function (): void {
    $admin = restrictedAdminAccessUser();
    $superAdmin = User::factory()->create([
        'name' => 'Hidden Superadmin',
        'email' => 'hidden-superadmin@example.test',
        'user_code' => 'SA-HIDDEN-01',
    ]);
    $superAdmin->assignRole('superadmin');

    $pastor = User::factory()->create([
        'name' => 'Visible Pastor',
        'email' => 'visible-pastor@example.test',
        'user_code' => 'PAS-VISIBLE-01',
    ]);
    $pastor->assignRole('pastor');

    Livewire::actingAs($admin)
        ->test(UserAccess::class, ['embedded' => true])
        ->assertSee($pastor->name)
        ->assertDontSee($superAdmin->name)
        ->call('promoteToSuperAdmin', $pastor->id)
        ->assertForbidden();
});
