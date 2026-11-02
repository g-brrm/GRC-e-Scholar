<?php

use App\Enums\TeamRole;
use App\Livewire\Teams;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DefaultSuperAdminSeeder;
use Database\Seeders\InitializeSuperAdminTeamSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function teamManagementAdminUser(string $code = 'TEAM-ADMIN'): User
{
    $user = User::factory()->create([
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    $user->assignRole('admin');

    return $user->fresh();
}

test('the default super admin is assigned to the reference team', function (): void {
    $this->seed(DefaultSuperAdminSeeder::class);

    $superAdmin = User::query()
        ->where('email', 'superadmin@grc-attendance.local')
        ->firstOrFail();
    $team = Team::query()->where('slug', 'super-admin-team')->firstOrFail();

    expect($superAdmin->current_team_id)->toBe($team->id)
        ->and($superAdmin->teams()->whereKey($team->id)->exists())->toBeTrue()
        ->and($team->name)->toBe('Super Admin Team');
});

test('an existing super admin is assigned without replacing their profile', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Ian Gabriel Tongol',
        'user_code' => 'GRC-SA-LEGACY',
    ]);
    $superAdmin->assignRole('superadmin');

    $this->seed(InitializeSuperAdminTeamSeeder::class);

    expect($superAdmin->fresh()->name)->toBe('Ian Gabriel Tongol')
        ->and($superAdmin->fresh()->currentTeam?->name)->toBe('Super Admin Team');
});

test('team management renders the queueing table contract', function (): void {
    $admin = teamManagementAdminUser();
    $team = Team::factory()->create();
    $team->members()->attach($admin->id, ['role' => TeamRole::Owner]);

    $response = $this->actingAs($admin)
        ->get(route('teams'));

    $response
        ->assertOk()
        ->assertSee('data-team-management', false)
        ->assertSee('Team Management')
        ->assertSee('data-flux-table', false)
        ->assertSee('admin-user-cell', false)
        ->assertSee('Actions');
});

test('admin can create a team and becomes its owner', function (): void {
    $admin = teamManagementAdminUser('TEAM-CREATOR');

    Livewire::actingAs($admin)
        ->test(Teams::class)
        ->set('teamName', 'Scholar Operations')
        ->call('createTeam')
        ->assertHasNoErrors();

    $team = Team::query()->where('name', 'Scholar Operations')->firstOrFail();
    $membership = $team->members()->whereKey($admin->id)->firstOrFail()->pivot;

    expect($admin->fresh()->current_team_id)->toBe($team->id)
        ->and($membership->role)->toBe(TeamRole::Owner);
});

test('team owner can add and remove a member', function (): void {
    $owner = teamManagementAdminUser('TEAM-OWNER');
    $member = User::factory()->create(['user_code' => 'TEAM-MEMBER']);

    Livewire::actingAs($owner)
        ->test(Teams::class)
        ->set('teamName', 'Attendance Operations')
        ->call('createTeam')
        ->assertHasNoErrors();

    $team = Team::query()->where('name', 'Attendance Operations')->firstOrFail();

    Livewire::actingAs($owner)
        ->test(Teams::class)
        ->call('manageMembers', $team->id)
        ->set('memberId', (string) $member->id)
        ->call('addMember')
        ->assertHasNoErrors()
        ->call('removeMember', $member->id)
        ->assertHasNoErrors();

    expect($team->fresh()->members()->whereKey($member->id)->exists())->toBeFalse();
});
