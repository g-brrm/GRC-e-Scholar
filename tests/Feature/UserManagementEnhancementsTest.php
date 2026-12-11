<?php

use App\Livewire\UserAccess;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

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
    $employee->assignRole('employee');

    $this->actingAs($superAdmin)
        ->get(route('user-management'))
        ->assertOk()
        ->assertSee('Add User')
        ->assertDontSee('New Administrator')
        ->assertDontSee('Add Employee');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class, ['embedded' => true])
        ->assertSee('Protected')
        ->assertSee('Reset Email')
        ->assertDontSee('Direct Permissions')
        ->assertDontSee('>Updated<', false)
        ->assertDontSee('QR Code');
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

    $adminRole = Role::query()->where('name', 'admin')->firstOrFail();

    Livewire::actingAs($promoted)
        ->test(UserAccess::class)
        ->call('demoteSuperAdmin', $protected->id)
        ->assertHasErrors('user')
        ->call('confirmResetUserEmail', $protected->id)
        ->assertHasErrors('user')
        ->call('openAccountEditModal', $protected->id)
        ->set('accountStatus', 'inactive')
        ->call('saveAccount')
        ->assertHasErrors('accountStatus')
        ->call('openEditModal', $protected->id)
        ->set('selectedRoles', [$adminRole->id])
        ->call('saveAccess')
        ->assertHasErrors('selectedRoles');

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
    $staff2->assignRole('employee');

    $staff3 = User::factory()->create(['user_code' => 'GRC1226-003', 'status' => 'active', 'onboarding_completed_at' => now()]);
    $staff3->assignRole('employee');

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
        ->set('createRole', 'employee')
        ->call('createUser')
        ->assertHasErrors('createCode');

    $component
        ->set('createCode', $expectedPrefix.'001')
        ->set('createEmail', 'juan@grc.local')
        ->set('createRole', 'employee')
        ->call('createUser')
        ->assertHasNoErrors();

    $created = User::query()->where('user_code', $expectedPrefix.'001')->firstOrFail();
    expect($created->hasRole('employee'))->toBeTrue()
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
