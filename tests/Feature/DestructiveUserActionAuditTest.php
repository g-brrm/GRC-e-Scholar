<?php

use App\Livewire\Students;
use App\Livewire\UserAccess;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('user access renders the single-delete confirmation and cancellation clears pending state', function (): void {
    $actor = User::factory()->create([
        'user_code' => 'AUDIT-SA-001',
        'status' => 'active',
    ]);
    $actor->assignRole('superadmin');

    $target = User::factory()->create([
        'name' => 'Delete Me',
        'user_code' => 'AUDIT-EMP-001',
        'status' => 'active',
    ]);
    $target->assignRole('employee');

    Livewire::actingAs($actor)
        ->test(UserAccess::class)
        ->call('confirmDeleteUser', $target->id)
        ->assertSet('showDeleteUserModal', true)
        ->assertSet('pendingDeleteUserId', $target->id)
        ->assertSee('Delete User Account')
        ->assertSee('This action cannot be undone.')
        ->call('cancelDeleteUser')
        ->assertSet('showDeleteUserModal', false)
        ->assertSet('pendingDeleteUserId', null)
        ->assertDontSee('Delete User Account');
});

test('user access confirmed single deletion hard-deletes the account and records the audit event', function (): void {
    $actor = User::factory()->create([
        'user_code' => 'AUDIT-SA-002',
        'status' => 'active',
    ]);
    $actor->assignRole('superadmin');

    $target = User::factory()->create([
        'name' => 'Delete Me',
        'user_code' => 'AUDIT-EMP-002',
        'status' => 'active',
    ]);
    $target->assignRole('employee');

    Livewire::actingAs($actor)
        ->test(UserAccess::class)
        ->call('confirmDeleteUser', $target->id)
        ->call('proceedDeleteUser')
        ->assertSet('showDeleteUserModal', false)
        ->assertSet('pendingDeleteUserId', null);

    $this->assertDatabaseMissing('users', ['id' => $target->id]);
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'admin',
        'action' => 'user_account_deleted',
        'user_id' => $actor->id,
        'target_id' => $target->id,
    ]);
});

test('user access renders and executes bulk deletion only after confirmation', function (): void {
    $actor = User::factory()->create([
        'user_code' => 'AUDIT-SA-003',
        'status' => 'active',
    ]);
    $actor->assignRole('superadmin');

    $first = User::factory()->create(['user_code' => 'AUDIT-EMP-003', 'status' => 'active']);
    $first->assignRole('employee');
    $second = User::factory()->create(['user_code' => 'AUDIT-EMP-004', 'status' => 'active']);
    $second->assignRole('pastor');

    Livewire::actingAs($actor)
        ->test(UserAccess::class)
        ->set('selectedUserIds', [$first->id, $second->id])
        ->call('confirmDeleteSelectedUsers')
        ->assertSet('showDeleteSelectedUsersModal', true)
        ->assertSee('Delete Selected User Accounts')
        ->assertSee('2 selected user account(s)')
        ->call('proceedDeleteSelectedUsers')
        ->assertSet('showDeleteSelectedUsersModal', false);

    $this->assertDatabaseMissing('users', ['id' => $first->id]);
    $this->assertDatabaseMissing('users', ['id' => $second->id]);
});

test('managed-role deletion opens its confirmation and hard-deletes the selected record', function (): void {
    $actor = User::factory()->create([
        'user_code' => 'AUDIT-SA-004',
        'status' => 'active',
    ]);
    $actor->assignRole('superadmin');

    $target = User::factory()->create([
        'name' => 'Managed Student',
        'user_code' => 'AUDIT-STU-001',
        'status' => 'active',
    ]);
    $target->assignRole('student');

    Livewire::actingAs($actor)
        ->test(Students::class)
        ->call('confirmDeleteUser', $target->id)
        ->assertSet('showDeleteUserModal', true)
        ->assertSee('Delete Student')
        ->call('proceedDeleteUser')
        ->assertSet('showDeleteUserModal', false)
        ->assertSet('pendingDeleteUserId', null);

    $this->assertDatabaseMissing('users', ['id' => $target->id]);
});

test('shared confirmation modal call sites bind the server show state', function (): void {
    $paths = [
        'livewire/academic-year-semester.blade.php',
        'livewire/departments.blade.php',
        'livewire/scholarship-periods.blade.php',
        'livewire/teams.blade.php',
        'livewire/user-access.blade.php',
    ];

    foreach ($paths as $path) {
        $source = file_get_contents(resource_path("views/{$path}"));

        expect($source)
            ->not->toContain('show-entangle=')
            ->toContain(':show="$');
    }
});
