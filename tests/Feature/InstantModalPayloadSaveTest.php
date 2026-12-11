<?php

use App\Livewire\AcademicYearSemester;
use App\Livewire\Administrators;
use App\Livewire\DepartmentTerminalAccess;
use App\Livewire\Employees;
use App\Livewire\Permissions as PermissionsComponent;
use App\Livewire\Roles as RolesComponent;
use App\Livewire\Students;
use App\Livewire\UserAccess;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('role and permission instant modal payloads save changes', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Payload Super Admin',
        'user_code' => 'PAY-SAD-01',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $permission = Permission::query()->firstOrCreate([
        'name' => 'payload.permission.original',
        'guard_name' => 'web',
    ]);

    $role = Role::query()->create([
        'name' => 'payload-role-original',
        'guard_name' => 'web',
    ]);

    Livewire::actingAs($superAdmin)
        ->test(RolesComponent::class)
        ->call('saveRolePayload', [
            'id' => $role->id,
            'name' => 'payload-role-updated',
            'guardName' => 'web',
            'selectedPermissions' => [(string) $permission->id],
        ])
        ->assertSet('showRoleModal', false);

    $role->refresh();

    expect($role->name)->toBe('payload-role-updated');
    expect($role->hasPermissionTo($permission->name))->toBeTrue();

    Livewire::actingAs($superAdmin)
        ->test(PermissionsComponent::class)
        ->call('savePermissionPayload', [
            'id' => $permission->id,
            'name' => 'payload.permission.updated',
            'guardName' => 'web',
        ])
        ->assertSet('showPermissionModal', false);

    expect($permission->refresh()->name)->toBe('payload.permission.updated');
});

test('academic term instant modal payload saves changes', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Term Super Admin',
        'user_code' => 'PAY-SAD-02',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $term = AcademicTerm::query()->create([
        'academic_year_start' => 2030,
        'academic_year_end' => 2031,
        'semester' => '1st Semester',
        'is_active' => false,
    ]);

    Livewire::actingAs($superAdmin)
        ->test(AcademicYearSemester::class)
        ->call('saveTermPayload', [
            'id' => $term->id,
            'academicYearStart' => 2030,
            'academicYearEnd' => 2031,
            'semester' => 'Summer',
            'startsOn' => '2031-04-01',
            'endsOn' => '2031-05-31',
            'setAsActive' => false,
        ])
        ->assertSet('showTermModal', false);

    $term->refresh();

    expect($term->semester)->toBe('Summer');
    expect($term->starts_on?->format('Y-m-d'))->toBe('2031-04-01');
});

test('administrator instant modal payload saves changes', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Admin Super Admin',
        'user_code' => 'PAY-SAD-03',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
    $department = Department::query()->create([
        'name' => 'Payload Admin Department',
        'code' => 'PAY-ADM',
    ]);

    $administrator = User::factory()->create([
        'first_name' => 'Original',
        'last_name' => 'Admin',
        'name' => 'Original Admin',
        'user_code' => 'PAY-ADM-01',
        'status' => 'active',
    ]);
    $administrator->assignRole('admin');

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->call('saveAdministratorPayload', [
            'id' => $administrator->id,
            'firstName' => 'Updated',
            'middleName' => '',
            'lastName' => 'Admin',
            'email' => 'updated-admin@example.test',
            'userCode' => 'PAY-ADM-01',
            'departmentId' => (string) $department->id,
            'status' => 'active',
            'selectedRoles' => [(string) $adminRole->id],
            'scholarshipPosition' => 'scholar_head',
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertHasNoErrors()
        ->assertSet('showAdminModal', false);

    $administrator->refresh();

    expect($administrator->first_name)->toBe('Updated');
    expect($administrator->department_id)->toBe($department->id);
});

test('admin head student instant modal payload saves changes', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Student Admin Head',
        'user_code' => 'PAY-ADM-04',
        'status' => 'active',
        'scholarship_position' => 'scholar_head',
    ]);
    $superAdmin->assignRole('admin');

    $term = AcademicTerm::query()->firstOrCreate([
        'academic_year_start' => 2032,
        'academic_year_end' => 2033,
        'semester' => '1st Semester',
    ], [
        'is_active' => false,
    ]);

    $department = Department::query()->create([
        'name' => 'Payload Student Department',
        'code' => 'PAY-STU',
    ]);

    $student = User::factory()->create([
        'first_name' => 'Original',
        'last_name' => 'Student',
        'name' => 'Original Student',
        'user_code' => 'PAY-STU-01',
        'status' => 'active',
    ]);
    $student->assignRole('student');

    Livewire::actingAs($superAdmin)
        ->test(Students::class)
        ->call('saveUserPayload', [
            'id' => $student->id,
            'firstName' => 'Updated',
            'middleName' => '',
            'lastName' => 'Student',
            'email' => 'updated-student@example.test',
            'userCode' => 'PAY-STU-01',
            'departmentId' => (string) $department->id,
            'addedAcademicTermId' => (string) $term->id,
            'status' => 'active',
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertSet('showUserModal', false);

    $student->refresh();

    expect($student->first_name)->toBe('Updated');
    expect($student->department_id)->toBe($department->id);
    expect($student->academicTerms()->whereKey($term->id)->exists())->toBeTrue();
});

test('employee instant modal payload saves department status and academic term changes', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Employee Super Admin',
        'user_code' => 'PAY-SAD-EMP',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $term = AcademicTerm::query()->firstOrCreate([
        'academic_year_start' => 2034,
        'academic_year_end' => 2035,
        'semester' => '2nd Semester',
    ], [
        'is_active' => false,
    ]);

    $department = Department::query()->create([
        'name' => 'Payload Employee Department',
        'code' => 'PAY-EMP',
    ]);

    $employee = User::factory()->create([
        'first_name' => 'Original',
        'last_name' => 'Employee',
        'name' => 'Original Employee',
        'email' => 'original-employee@example.test',
        'user_code' => 'PAY-EMP-02',
        'status' => 'active',
    ]);
    $employee->assignRole('employee');

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->call('saveUserPayload', [
            'id' => $employee->id,
            'firstName' => 'Updated',
            'middleName' => '',
            'lastName' => 'Employee',
            'email' => 'updated-employee@example.test',
            'userCode' => 'PAY-EMP-02',
            'departmentId' => (string) $department->id,
            'addedAcademicTermId' => (string) $term->id,
            'status' => 'inactive',
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertSet('showUserModal', false);

    $employee->refresh();

    expect($employee->first_name)->toBe('Updated');
    expect($employee->email)->toBe('updated-employee@example.test');
    expect($employee->department_id)->toBe($department->id);
    expect($employee->status)->toBe('inactive');
    expect($employee->academicTerms()->whereKey($term->id)->exists())->toBeTrue();
});

test('employee modal livewire-owned form state saves changes', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'State Super Admin',
        'user_code' => 'STATE-SAD-EMP',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $department = Department::query()->create([
        'name' => 'State Employee Department',
        'code' => 'STATE-EMP',
    ]);

    $employee = User::factory()->create([
        'first_name' => 'State',
        'last_name' => 'Employee',
        'name' => 'State Employee',
        'email' => 'state-employee@example.test',
        'user_code' => 'STATE-EMP-01',
        'status' => 'active',
    ]);
    $employee->assignRole('employee');

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->set('editingUserId', $employee->id)
        ->set('isEditing', true)
        ->set('firstName', 'State Updated')
        ->set('middleName', '')
        ->set('lastName', 'Employee')
        ->set('email', 'state-updated@example.test')
        ->set('userCode', 'STATE-EMP-01')
        ->set('departmentId', (string) $department->id)
        ->set('addedAcademicTermId', '')
        ->set('status', 'inactive')
        ->set('password', '')
        ->set('password_confirmation', '')
        ->call('saveUser')
        ->assertSet('showUserModal', false);

    $employee->refresh();

    expect($employee->first_name)->toBe('State Updated');
    expect($employee->email)->toBe('state-updated@example.test');
    expect($employee->department_id)->toBe($department->id);
    expect($employee->status)->toBe('inactive');
});

test('employee edit modal opens with existing values loaded', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Prefill Super Admin',
        'user_code' => 'PREFILL-SAD-EMP',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $department = Department::query()->create([
        'name' => 'Prefill Employee Department',
        'code' => 'PREFILL-EMP',
    ]);

    $term = AcademicTerm::query()->firstOrCreate([
        'academic_year_start' => 2036,
        'academic_year_end' => 2037,
        'semester' => '1st Semester',
    ], [
        'is_active' => false,
    ]);

    $employee = User::factory()->create([
        'first_name' => 'Prefill',
        'middle_name' => 'Middle',
        'last_name' => 'Employee',
        'name' => 'Prefill Middle Employee',
        'email' => 'prefill-employee@example.test',
        'user_code' => 'PREFILL-EMP-01',
        'department_id' => $department->id,
        'added_academic_term_id' => $term->id,
        'status' => 'inactive',
    ]);
    $employee->assignRole('employee');

    Livewire::actingAs($superAdmin)
        ->test(Employees::class)
        ->call('openEditModal', $employee->id)
        ->assertSet('showUserModal', true)
        ->assertSet('isEditing', true)
        ->assertSet('editingUserId', $employee->id)
        ->assertSet('firstName', 'Prefill')
        ->assertSet('middleName', 'Middle')
        ->assertSet('lastName', 'Employee')
        ->assertSet('email', 'prefill-employee@example.test')
        ->assertSet('userCode', 'PREFILL-EMP-01')
        ->assertSet('departmentId', (string) $department->id)
        ->assertSet('addedAcademicTermId', (string) $term->id)
        ->assertSet('status', 'inactive');
});

test('user access instant modal payload saves role and direct permission changes', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Access Super Admin',
        'user_code' => 'PAY-SAD-05',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $employeeRole = Role::query()->where('name', 'employee')->firstOrFail();
    $permission = Permission::query()->where('name', 'attendance.terminal.use')->firstOrFail();

    $employee = User::factory()->create([
        'name' => 'Payload Employee',
        'user_code' => 'PAY-EMP-01',
        'status' => 'active',
    ]);
    $employee->assignRole('student');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('saveAccessPayload', [
            'id' => $employee->id,
            'name' => $employee->name,
            'userCode' => $employee->user_code,
            'email' => $employee->email,
            'department' => '-',
            'status' => 'active',
            'selectedRoles' => [(string) $employeeRole->id],
            'selectedPermissions' => [(string) $permission->id],
        ])
        ->assertSet('showAccessModal', false);

    $employee->refresh();

    expect($employee->hasRole('employee'))->toBeTrue();
    expect($employee->hasDirectPermission($permission->name))->toBeTrue();
});

test('roles permission matrix supports group and global bulk selection helpers', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Matrix Super Admin',
        'user_code' => 'PAY-SAD-07',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $attendancePermissionIds = Permission::query()
        ->where('name', 'like', 'attendance.%')
        ->pluck('id')
        ->map(static fn (mixed $permissionId): int => (int) $permissionId)
        ->all();

    $allPermissionIds = Permission::query()
        ->pluck('id')
        ->map(static fn (mixed $permissionId): int => (int) $permissionId)
        ->all();

    $component = Livewire::actingAs($superAdmin)
        ->test(RolesComponent::class)
        ->call('selectPermissionGroup', 'attendance');

    expect(collect($component->get('selectedPermissions'))->sort()->values()->all())
        ->toBe(collect($attendancePermissionIds)->sort()->values()->all());

    $component->call('unselectPermissionGroup', 'attendance');

    expect($component->get('selectedPermissions'))->toBe([]);

    $component->call('selectAllPermissions');

    expect(collect($component->get('selectedPermissions'))->sort()->values()->all())
        ->toBe(collect($allPermissionIds)->sort()->values()->all());

    $component->call('unselectAllPermissions');

    expect($component->get('selectedPermissions'))->toBe([]);
});

test('user access role changes sync inherited permissions without creating direct duplicates', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Inherited Super Admin',
        'user_code' => 'PAY-SAD-08',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $employeeRole = Role::query()->where('name', 'employee')->firstOrFail();
    $portalEmployeePermission = Permission::query()->where('name', 'portal.employee.access')->firstOrFail();
    $attendanceOwnPermission = Permission::query()->where('name', 'attendance.logs.view.own')->firstOrFail();

    $user = User::factory()->create([
        'name' => 'Inherited Employee',
        'user_code' => 'PAY-EMP-02',
        'status' => 'active',
    ]);
    $user->assignRole('student');

    $component = Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openEditModal', $user->id)
        ->set('selectedRoles', [$employeeRole->id]);

    expect($component->get('inheritedPermissionIds'))->toContain($portalEmployeePermission->id);
    expect($component->get('inheritedPermissionIds'))->not->toContain($attendanceOwnPermission->id);
    expect($component->get('selectedPermissions'))->toBe([]);

    $component->call('selectDirectPermissionGroup', 'attendance');

    expect($component->get('selectedPermissions'))->toContain($attendanceOwnPermission->id);

    $component->call('clearDirectPermissionGroup', 'attendance');
    $component->call('saveAccess');

    $user->refresh();

    expect($user->hasRole('employee'))->toBeTrue();
    expect($user->can('portal.employee.access'))->toBeTrue();
    expect($user->hasDirectPermission('portal.employee.access'))->toBeFalse();
});

test('department terminal access confirmation payload grants and revokes immediately', function (): void {
    $superAdmin = User::factory()->create([
        'name' => 'Terminal Admin Head',
        'user_code' => 'PAY-ADM-06',
        'status' => 'active',
        'scholarship_position' => 'scholar_head',
    ]);
    $superAdmin->assignRole('admin');

    $department = Department::query()->create([
        'name' => 'Payload Terminal Department',
        'code' => 'PAY-TRM',
    ]);

    $employee = User::factory()->create([
        'name' => 'Payload Terminal Employee',
        'user_code' => 'PAY-TRM-01',
        'department_id' => $department->id,
        'status' => 'active',
    ]);
    $employee->assignRole('employee');

    Livewire::actingAs($superAdmin)
        ->test(DepartmentTerminalAccess::class)
        ->call('proceedAccessPayload', $employee->id, 'grant')
        ->assertSet('showAccessConfirmationModal', false);

    expect($employee->refresh()->hasDirectPermission('attendance.terminal.use'))->toBeTrue();

    Livewire::actingAs($superAdmin)
        ->test(DepartmentTerminalAccess::class)
        ->call('proceedAccessPayload', $employee->id, 'revoke')
        ->assertSet('showAccessConfirmationModal', false);

    expect($employee->refresh()->hasDirectPermission('attendance.terminal.use'))->toBeFalse();
});
