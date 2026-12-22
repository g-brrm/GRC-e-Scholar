<?php

use App\Livewire\CellGroupLeaders;
use App\Livewire\Pastors;
use App\Livewire\UserAccess;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('cell group leaders and pastors can be created with email only and without employee id ui', function (string $component, string $email): void {
    $superAdmin = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($superAdmin, 'superadmin');

    Livewire::actingAs($superAdmin)
        ->test($component)
        ->assertDontSee('Employee ID')
        ->set('firstName', 'Juan')
        ->set('lastName', 'Dela Cruz')
        ->set('email', $email)
        ->set('status', 'active')
        ->call('saveUser')
        ->assertHasNoErrors();

    $created = User::query()->where('email', $email)->first();

    expect($created)->not->toBeNull()
        ->and($created->user_code)->toBeNull()
        ->and(Hash::check('DelacruzGRC'.now()->format('Y'), $created->password))->toBeTrue();
})->with([
    'cell group leader' => [CellGroupLeaders::class, 'leader.only@example.com'],
    'pastor' => [Pastors::class, 'pastor.only@example.com'],
]);

test('cell group leaders and pastors require email when creating', function (): void {
    $superAdmin = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($superAdmin, 'superadmin');

    Livewire::actingAs($superAdmin)
        ->test(CellGroupLeaders::class)
        ->set('firstName', 'No')
        ->set('lastName', 'Email')
        ->set('email', '')
        ->set('status', 'active')
        ->call('saveUser')
        ->assertHasErrors(['email' => 'required']);
});

test('user access add user modal switches to email-only for cell group leaders and pastors', function (string $role, string $email): void {
    $superAdmin = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($superAdmin, 'superadmin');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openCreateUserModal')
        ->set('createRole', $role)
        ->assertSet('createCode', '')
        ->assertSee('no Employee ID required')
        ->set('createFirstName', 'Maria')
        ->set('createLastName', 'Santos')
        ->set('createEmail', $email)
        ->set('createStatus', 'active')
        ->call('createUser')
        ->assertHasNoErrors();

    $created = User::query()->where('email', $email)->first();

    expect($created)->not->toBeNull()
        ->and($created->user_code)->toBeNull()
        ->and($created->hasRole($role))->toBeTrue()
        ->and(Hash::check('SantosGRC'.now()->format('Y'), $created->password))->toBeTrue();
})->with([
    'cell group leader' => ['cell_group_leader', 'ua.leader@example.com'],
    'pastor' => ['pastor', 'ua.pastor@example.com'],
]);

test('user access add user modal requires email for cell group leaders and regenerates code for other roles', function (): void {
    $superAdmin = User::factory()->create(['status' => 'active']);
    assignTestPrimaryRole($superAdmin, 'superadmin');

    $component = Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openCreateUserModal')
        ->set('createRole', 'cell_group_leader')
        ->assertSet('createCode', '')
        ->set('createFirstName', 'Missing')
        ->set('createLastName', 'Email')
        ->set('createEmail', '')
        ->set('createStatus', 'active')
        ->call('createUser')
        ->assertHasErrors(['createEmail' => 'required']);

    $component->set('createRole', 'admin');

    expect($component->get('createCode'))->not->toBe('');
});
