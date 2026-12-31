<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    assignTestPrimaryRole($user, 'scholarship_head');

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response
        ->assertRedirect(route('scholarship.dashboard'));

    $this->get(route('scholarship.dashboard'))
        ->assertOk()
        ->assertSee('Scholarship Overview')
        ->assertSee('Needs attention');
});

test('authenticated users without dashboard access receive forbidden response', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertForbidden();
});

test('dashboard access reflects a role permission granted after the permission cache was populated', function (): void {
    $role = Role::query()->where('name', 'student')->firstOrFail();
    $permission = Permission::query()->where('name', 'portal.student.access')->firstOrFail();

    DB::table('role_has_permissions')
        ->where('role_id', $role->getKey())
        ->where('permission_id', $permission->getKey())
        ->delete();

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create([
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $user->assignRole($role);

    expect($user->hasEffectivePermission('portal.student.access'))->toBeFalse();

    DB::table('role_has_permissions')->insert([
        'role_id' => $role->getKey(),
        'permission_id' => $permission->getKey(),
    ]);

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('student.dashboard'));
});

test('guests are redirected to login from academic year and semester page', function () {
    $response = $this->get(route('academic-year-semester'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the academic year and semester page', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user);

    $response = $this->get(route('academic-year-semester'));
    $response
        ->assertOk()
        ->assertSee('Academic Terms');
});

test('academic term admins are kept on the terms tab without renewal window access', function () {
    $user = User::factory()->create();
    $user->assignRole('admin');

    $this->actingAs($user);

    $this->get(route('academic-year-semester', ['tab' => 'updating-periods']))
        ->assertOk()
        ->assertSee('Academic Terms')
        ->assertDontSee('Updating Periods &amp; Rules', false);
});
