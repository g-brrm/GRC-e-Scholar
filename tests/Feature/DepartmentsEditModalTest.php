<?php

use App\Livewire\Departments;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createAdminHeadForDepartments(): User
{
    $user = User::factory()->create([
        'first_name' => 'Dept',
        'last_name' => 'SuperAdmin',
        'name' => 'Dept SuperAdmin',
        'user_code' => 'DEP-SAD-01',
        'status' => 'active',
        'scholarship_position' => 'scholar_head',
    ]);

    $user->assignRole('admin');

    return $user;
}

test('department edit modal loads existing department values', function (): void {
    $adminHead = createAdminHeadForDepartments();

    $departmentHead = User::factory()->create([
        'first_name' => 'Head',
        'last_name' => 'User',
        'name' => 'Head User',
        'user_code' => 'DEP-HEAD-01',
        'status' => 'active',
    ]);
    $departmentHead->assignRole('department_head');

    $department = Department::query()->create([
        'name' => 'Guidance',
        'code' => 'GUID',
        'description' => 'Guidance Office',
        'head_user_id' => $departmentHead->id,
    ]);

    Livewire::actingAs($adminHead)
        ->test(Departments::class)
        ->call('openEditModal', $department->id)
        ->assertSet('showDepartmentModal', true)
        ->assertSet('isEditing', true)
        ->assertSet('editingDepartmentId', $department->id)
        ->assertSet('departmentName', 'Guidance')
        ->assertSet('departmentCode', 'GUID')
        ->assertSet('departmentDescription', 'Guidance Office')
        ->assertSet('headUserId', $departmentHead->id)
        ->assertSee('Edit Department');
});

test('departments page opens edit modal through edit query parameter', function (): void {
    $adminHead = createAdminHeadForDepartments();

    $department = Department::query()->create([
        'name' => 'Registrar',
        'code' => 'REG',
        'description' => 'Registrar Office',
    ]);

    $response = $this->actingAs($adminHead)->get(route('departments', ['edit' => $department->id]));

    $response
        ->assertOk()
        ->assertSee('Edit Department')
        ->assertSee('Update Department')
        ->assertSee('Registrar');
});

test('department edit saves updated values to database', function (): void {
    $adminHead = createAdminHeadForDepartments();

    $department = Department::query()->create([
        'name' => 'Cashier',
        'code' => 'CASH',
        'description' => 'Cashier Office',
    ]);

    $component = Livewire::actingAs($adminHead)
        ->test(Departments::class)
        ->call('openEditModal', $department->id)
        ->set('departmentName', 'Cashier and Treasury');

    $component
        ->call('saveDepartment')
        ->assertSet('showDepartmentModal', false)
        ->assertSet('isEditing', false)
        ->assertSet('editingDepartmentId', null)
        ->assertRedirect(route('departments'));

    $department->refresh();

    expect($department->name)->toBe('Cashier and Treasury');
});

test('department instant modal payload saves updated values', function (): void {
    $adminHead = createAdminHeadForDepartments();

    $department = Department::query()->create([
        'name' => 'Clinic',
        'code' => 'CLINIC',
        'description' => 'Clinic Office',
    ]);

    Livewire::actingAs($adminHead)
        ->test(Departments::class)
        ->call('saveDepartmentPayload', [
            'id' => $department->id,
            'name' => 'Clinic Services',
            'code' => 'CLINIC',
            'description' => 'Clinic Office',
            'headUserId' => null,
        ])
        ->assertRedirect(route('departments'));

    $department->refresh();

    expect($department->name)->toBe('Clinic Services');
});
