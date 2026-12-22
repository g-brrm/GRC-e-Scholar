<?php

use App\Livewire\UserAccess;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('renders unified add user button, color-tagged roles, and omits qr, direct permissions, and updated columns', function () {
    $superAdmin = User::factory()->create([
        'user_code' => 'GRC-SA-0001',
        'email' => 'superadmin@grc-attendance.local',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $superAdmin->assignRole('superadmin');

    $employee = User::factory()->create([
        'user_code' => 'GRC1226-001',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $employee->assignRole('pastor');

    $this->actingAs($superAdmin)
        ->get(route('user-management'))
        ->assertOk()
        ->assertSee('Add User')
        ->assertDontSee('New Administrator')
        ->assertDontSee('Add Employee');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class, ['embedded' => true])
        ->assertSee('Protected')
        ->assertDontSee('wire:click="openAccountEditModal('.$superAdmin->id.')"', false)
        ->assertDontSee('Edit Access')
        ->assertDontSee('wire:click="confirmResetUserPassword('.$superAdmin->id.')"', false)
        ->assertDontSee('wire:click="confirmResetUserEmail('.$superAdmin->id.')"', false)
        ->assertSee('Reset Email')
        ->assertDontSee('Direct Permissions')
        ->assertDontSee('>Updated<', false)
        ->assertDontSee('QR Code');
});

it('removes per-user access editing in favor of role presets', function (): void {
    $superAdmin = User::factory()->create([
        'user_code' => 'GRC-SA-0002',
        'email' => 'preset-admin@grc-attendance.local',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $superAdmin->assignRole('superadmin');

    $staff = User::factory()->create([
        'user_code' => 'GRC1226-004',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $staff->assignRole('pastor');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class, ['embedded' => true])
        ->assertDontSee('Edit Access')
        ->assertDontSee('Edit User Access')
        ->assertDontSee('Save Access')
        ->assertDontSee('wire:click="openEditModal('.$staff->id.')"', false);
});

it('includes employee accounts in the Staff and Employees directory', function (): void {
    $superAdmin = User::factory()->create([
        'user_code' => 'GRC-SA-0004',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $superAdmin->assignRole('superadmin');

    $employee = User::factory()->create([
        'name' => 'Redencio Balanay',
        'user_code' => 'GRC-EMP-RED',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $employee->assignRole('employee');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class, ['embedded' => true])
        ->assertSee($employee->name)
        ->assertSee($employee->user_code);
});

it('shows role-specific account fields in the edit user modal', function (): void {
    $superAdmin = User::factory()->create([
        'user_code' => 'GRC-SA-0003',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $superAdmin->assignRole('superadmin');

    $scholarDepartment = Department::query()->create([
        'name' => 'Scholar',
        'code' => 'SCHOLAR',
    ]);

    $pastor = User::factory()->create([
        'user_code' => 'GRC1226-005',
        'department_id' => $scholarDepartment->id,
        'church' => 'Existing Church',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $pastor->assignRole('pastor');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openAccountEditModal', $pastor->id)
        ->assertSee('wire:model="accountChurch"', false)
        ->assertDontSee('wire:model.live="accountDepartmentId"', false)
        ->assertDontSee('Scholarship Position');

    $cellGroupLeader = User::factory()->create([
        'user_code' => 'GRC1226-009',
        'department_id' => $scholarDepartment->id,
        'church' => 'Existing Leader Church',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $cellGroupLeader->assignRole('cell_group_leader');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openAccountEditModal', $cellGroupLeader->id)
        ->assertSee('wire:model="accountChurch"', false)
        ->assertDontSee('wire:model.live="accountDepartmentId"', false)
        ->assertDontSee('Scholarship Position');

    $admin = User::factory()->create([
        'user_code' => 'GRC1226-006',
        'department_id' => $scholarDepartment->id,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $admin->assignRole('admin');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openAccountEditModal', $admin->id)
        ->assertSee('wire:model.live="accountDepartmentId"', false)
        ->assertSee('Scholarship Position')
        ->assertDontSee('wire:model="accountChurch"', false);
});

it('clears account fields that do not match the selected role or Scholar department', function (): void {
    $superAdmin = User::factory()->create([
        'user_code' => 'GRC-SA-0004',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $superAdmin->assignRole('superadmin');

    $scholarDepartment = Department::query()->create([
        'name' => 'Scholar',
        'code' => 'SCHOLAR',
    ]);
    $registrarDepartment = Department::query()->create([
        'name' => 'Registrar',
        'code' => 'REGISTRAR',
    ]);

    $pastor = User::factory()->create([
        'user_code' => 'GRC1226-007',
        'department_id' => $scholarDepartment->id,
        'church' => 'Existing Church',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $pastor->assignRole('pastor');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openAccountEditModal', $pastor->id)
        ->set('accountChurch', 'Updated Church')
        ->call('saveAccount')
        ->assertHasNoErrors();

    expect($pastor->fresh()->department_id)->toBeNull()
        ->and($pastor->fresh()->church)->toBe('Updated Church');

    $admin = User::factory()->create([
        'user_code' => 'GRC1226-008',
        'department_id' => $registrarDepartment->id,
        'church' => 'Should Be Cleared',
        'scholarship_position' => 'assistant',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $admin->assignRole('admin');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openAccountEditModal', $admin->id)
        ->set('accountScholarshipPosition', 'scholar_head')
        ->call('saveAccount')
        ->assertHasNoErrors();

    expect($admin->fresh()->church)->toBeNull()
        ->and($admin->fresh()->scholarship_position)->toBeNull();
});

it('protects the primary superadmin from deletion, demotion, deactivation, and email reset', function () {
    $protected = User::factory()->create([
        'user_code' => 'GRC-SA-0001',
        'email' => 'superadmin@grc-attendance.local',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $protected->assignRole('superadmin');

    $promoted = User::factory()->create([
        'user_code' => 'GRC1226-002',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $promoted->assignRole('superadmin');

    Livewire::actingAs($promoted)
        ->test(UserAccess::class)
        ->call('confirmResetUserPassword', $protected->id)
        ->assertHasErrors('user')
        ->call('openAccountEditModal', $protected->id)
        ->assertHasErrors('user')
        ->call('demoteSuperAdmin', $protected->id)
        ->assertHasErrors('user')
        ->call('confirmResetUserEmail', $protected->id)
        ->assertHasErrors('user')
        ->set('accountUserId', $protected->id)
        ->call('saveAccount')
        ->assertHasErrors('user')
        ->set('pendingResetUserPasswordId', $protected->id)
        ->call('proceedResetUserPassword')
        ->assertHasErrors('user');

    Livewire::actingAs($promoted)
        ->test(UserAccess::class)
        ->call('confirmDeleteUser', $protected->id)
        ->assertForbidden();

    expect($protected->fresh()->hasRole('superadmin'))->toBeTrue()
        ->and($protected->fresh()->status)->toBe('active')
        ->and($protected->fresh()->email)->toBe('superadmin@grc-attendance.local');
});

it('allows promoting up to two additional superadmins and demoting them', function () {
    $protected = User::factory()->create([
        'user_code' => 'GRC-SA-0001',
        'email' => 'superadmin@grc-attendance.local',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $protected->assignRole('superadmin');

    $staff1 = User::factory()->create(['user_code' => 'GRC1226-001', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $staff1->assignRole('admin');

    $staff2 = User::factory()->create(['user_code' => 'GRC1226-002', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $staff2->assignRole('cell_group_leader');

    $staff3 = User::factory()->create(['user_code' => 'GRC1226-003', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $staff3->assignRole('pastor');

    Livewire::actingAs($protected)
        ->test(UserAccess::class)
        ->call('promoteToSuperAdmin', $staff1->id)
        ->assertHasNoErrors()
        ->call('promoteToSuperAdmin', $staff2->id)
        ->assertHasNoErrors()
        ->call('promoteToSuperAdmin', $staff3->id)
        ->assertHasErrors('user');

    expect($staff1->fresh()->hasRole('superadmin'))->toBeTrue()
        ->and($staff2->fresh()->hasRole('superadmin'))->toBeTrue()
        ->and($staff3->fresh()->hasRole('superadmin'))->toBeFalse();

    Livewire::actingAs($protected)
        ->test(UserAccess::class)
        ->call('demoteSuperAdmin', $staff2->id)
        ->assertHasNoErrors();

    expect($staff2->fresh()->hasRole('admin'))->toBeTrue()
        ->and($staff2->fresh()->hasRole('superadmin'))->toBeFalse();
});

it('creates users with queueing employee id format and resets user email for re-onboarding', function () {
    $superAdmin = User::factory()->create([
        'user_code' => 'GRC-SA-0001',
        'email' => 'superadmin@grc-attendance.local',
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $superAdmin->assignRole('superadmin');

    $expectedPrefix = 'GRC'.now()->format('my').'-';

    $component = Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openCreateUserModal');

    expect($component->get('createCode'))->toStartWith($expectedPrefix);

    $component
        ->set('createFirstName', 'Juan')
        ->set('createLastName', 'Dela Cruz')
        ->set('createCode', 'INVALID-123')
        ->set('createRole', 'admin')
        ->call('createUser')
        ->assertHasErrors('createCode');

    $component
        ->set('createCode', $expectedPrefix.'001')
        ->set('createEmail', 'juan@grc.local')
        ->set('createRole', 'admin')
        ->call('createUser')
        ->assertHasNoErrors();

    $created = User::query()->where('user_code', $expectedPrefix.'001')->firstOrFail();
    expect($created->hasRole('admin'))->toBeTrue()
        ->and($created->email)->toBe('juan@grc.local');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('confirmResetUserEmail', $created->id)
        ->call('proceedResetUserEmail')
        ->assertHasNoErrors();

    $created->refresh();
    expect($created->email)->toBeNull()
        ->and($created->email_verified_at)->toBeNull()
        ->and($created->onboarding_completed_at)->toBeNull();
});
