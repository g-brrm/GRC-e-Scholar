<?php

use App\Livewire\Departments;
use App\Models\Department;
use App\Models\User;
use App\Services\DepartmentDirectory;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('department module shows one canonical row for legacy department names', function (): void {
    $admin = User::factory()->create([
        'scholarship_position' => 'scholar_head',
    ]);
    $admin->assignRole('admin');

    Department::query()->create(['name' => 'IT', 'code' => 'IT']);
    Department::query()->create(['name' => 'IT Office']);

    Livewire::actingAs($admin)
        ->test(Departments::class)
        ->assertSee('IT')
        ->assertDontSee('IT Office');
});

test('department directory keeps legacy assignments in the canonical department', function (): void {
    $canonical = Department::query()->create(['name' => 'IT', 'code' => 'IT']);
    $legacy = Department::query()->create(['name' => 'IT Office']);
    User::factory()->create(['department_id' => $legacy->id]);

    $directory = app(DepartmentDirectory::class);
    $group = $directory->departments()->sole();

    expect($directory->options())->toBe([$canonical->id => 'IT'])
        ->and($directory->canonicalDepartmentIdFor($legacy->id))->toBe($canonical->id)
        ->and($directory->departmentIdsFor($canonical->id))->toContain($legacy->id)
        ->and($group->users_count)->toBe(1);
});

test('department seeder reuses a legacy alias instead of creating another department', function (): void {
    $legacy = Department::query()->create(['name' => 'IT Office']);

    $this->seed(DepartmentSeeder::class);

    expect(Department::query()->where('code', 'IT')->count())->toBe(1)
        ->and(Department::query()->where('code', 'IT')->value('id'))->toBe($legacy->id)
        ->and(Department::query()->findOrFail($legacy->id)->name)->toBe('IT');
});

test('department editor rejects creating a second legacy label for an existing department', function (): void {
    $admin = User::factory()->create([
        'scholarship_position' => 'scholar_head',
    ]);
    $admin->assignRole('admin');
    Department::query()->create(['name' => 'IT', 'code' => 'IT']);

    Livewire::actingAs($admin)
        ->test(Departments::class)
        ->call('openCreateModal')
        ->set('departmentName', 'IT Office')
        ->call('saveDepartment')
        ->assertHasErrors('departmentName');

    expect(Department::query()->count())->toBe(1);
});
