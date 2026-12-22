<?php

use App\Livewire\AttendanceTerminals;
use App\Livewire\Reports;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('scopes AttendanceTerminals list and mutations to the department_head own department', function (): void {
    $deptA = Department::query()->create(['name' => 'Alpha Office', 'code' => 'ALPHA']);
    $deptB = Department::query()->create(['name' => 'Beta Office', 'code' => 'BETA']);

    $headA = User::factory()->create([
        'name' => 'Head Alpha',
        'department_id' => $deptA->id,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $headA->assignRole('department_head');

    $staffA = User::factory()->create([
        'name' => 'Staff Alpha',
        'department_id' => $deptA->id,
        'status' => 'active',
    ]);
    $staffA->assignRole('employee');

    $staffB = User::factory()->create([
        'name' => 'Staff Beta',
        'department_id' => $deptB->id,
        'status' => 'active',
    ]);
    $staffB->assignRole('employee');
    $staffB->givePermissionTo('attendance.terminal.use');

    $this->actingAs($headA);

    Livewire::test(AttendanceTerminals::class)
        ->assertSee('Staff Alpha')
        ->assertDontSee('Staff Beta')
        ->call('grantGratisAccess', $staffA->id)
        ->assertOk();

    expect($staffA->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeTrue();

    Livewire::test(AttendanceTerminals::class)
        ->call('grantGratisAccess', $staffB->id)
        ->assertForbidden();

    Livewire::test(AttendanceTerminals::class)
        ->call('revokeGratisAccess', $staffB->id)
        ->assertForbidden();

    expect($staffB->fresh()->hasDirectPermission('attendance.terminal.use'))->toBeTrue();
});

it('fails closed when a department_head has no assigned department in AttendanceTerminals and Reports', function (): void {
    $dept = Department::query()->create(['name' => 'Gamma Office', 'code' => 'GAMMA']);

    $orphanHead = User::factory()->create([
        'name' => 'Orphan Head',
        'department_id' => null,
        'status' => 'active',
        'onboarding_completed_at' => now(),
    ]);
    $orphanHead->assignRole('department_head');

    $staff = User::factory()->create([
        'name' => 'Gamma Staff',
        'department_id' => $dept->id,
        'status' => 'active',
    ]);
    $staff->assignRole('employee');

    $scholar = User::factory()->create([
        'name' => 'Gamma Scholar',
        'department_id' => $dept->id,
        'status' => 'active',
    ]);
    $scholar->assignRole('student');

    $this->actingAs($orphanHead);

    Livewire::test(AttendanceTerminals::class)
        ->assertDontSee('Gamma Staff');

    Livewire::test(Reports::class)
        ->assertDontSee('Gamma Scholar')
        ->assertDontSee('Gamma Office');
});

it('grants audit.logs.view to superadmin but not admin', function (): void {
    $superadminRole = Role::findByName('superadmin', 'web');
    $adminRole = Role::findByName('admin', 'web');

    expect($superadminRole->hasPermissionTo('audit.logs.view'))->toBeTrue();
    expect($adminRole->hasPermissionTo('audit.logs.view'))->toBeFalse();
});
