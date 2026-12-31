<?php

use App\Livewire\Administrators;
use App\Livewire\UserAccess;
use App\Models\RenewalRequest;
use App\Models\User;
use App\Services\BulkPermissionService;
use App\Services\ScholarshipVoucherService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function architectureUser(string $role, ?string $position = null): User
{
    $user = User::factory()->create([
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'scholarship_position' => $position,
    ]);

    $user->assignRole($role);

    return $user->fresh();
}

test('admin position determines final authority while superadmins retain authorized module access', function (): void {
    $head = architectureUser('admin', 'scholar_head');
    $assistant = architectureUser('admin', 'assistant');
    $plainAdmin = architectureUser('admin');
    $superAdmin = architectureUser('superadmin');

    expect($head->primaryRoleName())->toBe('admin')
        ->and($head->isScholarshipHead())->toBeTrue()
        ->and($head->isScholarshipAssistant())->toBeFalse()
        ->and($assistant->isScholarshipHead())->toBeFalse()
        ->and($assistant->isScholarshipAssistant())->toBeTrue()
        ->and($plainAdmin->isScholarshipOperator())->toBeFalse()
        ->and($plainAdmin->can('renewal.requests.review'))->toBeFalse()
        ->and($plainAdmin->can('renewal.requests.approve'))->toBeFalse()
        ->and($plainAdmin->can('vouchers.manage'))->toBeFalse()
        ->and($head->can('renewal.requests.approve'))->toBeTrue()
        ->and($head->can('vouchers.manage'))->toBeTrue()
        ->and($head->canFinalizeRenewal())->toBeTrue()
        ->and($head->canManageVoucherLifecycle())->toBeTrue()
        ->and($assistant->can('renewal.requests.approve'))->toBeFalse()
        ->and($assistant->can('vouchers.manage'))->toBeTrue()
        ->and($assistant->canFinalizeRenewal())->toBeFalse()
        ->and($assistant->canManageVoucherLifecycle())->toBeFalse()
        ->and($superAdmin->isScholarshipHead())->toBeFalse()
        ->and($superAdmin->isScholarshipOperator())->toBeFalse()
        ->and($superAdmin->hasEffectivePermission('scholarship.dashboard.access'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('scholarship.documents.review'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('scholarship.applications.approve'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('renewal.requests.approve'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('system_settings.manage'))->toBeTrue();
});

test('administrator form rejects multiple primary roles and stores one admin position', function (): void {
    $superAdmin = architectureUser('superadmin');
    $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
    $departmentHeadRole = Role::query()->where('name', 'department_head')->firstOrFail();

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->call('saveAdministratorPayload', [
            'firstName' => 'Single',
            'middleName' => '',
            'lastName' => 'Role',
            'email' => 'single-role@example.test',
            'userCode' => 'SINGLE-ROLE-001',
            'departmentId' => '',
            'status' => 'active',
            'selectedRoles' => [$adminRole->id, $departmentHeadRole->id],
            'scholarshipPosition' => 'assistant',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ])
        ->assertHasErrors('selectedRole');

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->call('saveAdministratorPayload', [
            'firstName' => 'Single',
            'middleName' => '',
            'lastName' => 'Role',
            'email' => 'single-role@example.test',
            'userCode' => 'SINGLE-ROLE-001',
            'departmentId' => '',
            'status' => 'active',
            'selectedRoles' => [$adminRole->id],
            'scholarshipPosition' => 'assistant',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ]);

    $created = User::query()->where('user_code', 'SINGLE-ROLE-001')->firstOrFail()->fresh();

    expect($created->roles)->toHaveCount(1)
        ->and($created->primaryRoleName())->toBe('admin')
        ->and($created->scholarship_position)->toBe('assistant');
});

test('administrator form shows the position control only for Admin and clears it when the role changes', function (): void {
    $superAdmin = architectureUser('superadmin');
    $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
    $superAdminRole = Role::query()->where('name', 'superadmin')->firstOrFail();

    $component = Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->call('openCreateModal');

    expect($component->html())
        ->toContain('wire:model.live="selectedRole"')
        ->toContain('x-show="String(selectedRole) ===');

    $component
        ->set('selectedRole', (string) $adminRole->id)
        ->set('scholarshipPosition', 'scholar_head')
        ->set('selectedRole', (string) $superAdminRole->id)
        ->assertSet('scholarshipPosition', '');
});

test('user access can save account details and record the audit event', function (): void {
    $superAdmin = architectureUser('superadmin');
    $admin = architectureUser('admin');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openAccountEditModal', $admin->id)
        ->set('accountFirstName', 'Updated')
        ->set('accountMiddleName', '')
        ->set('accountLastName', 'Student')
        ->set('accountEmail', 'updated-student@example.test')
        ->set('accountCode', 'UPDATED-STUDENT-001')
        ->set('accountStatus', 'active')
        ->call('saveAccount');

    expect($admin->fresh()->name)->toBe('Updated Student');

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'admin',
        'action' => 'user_account_updated',
        'user_id' => $superAdmin->id,
        'target_id' => $admin->id,
    ]);
});

test('user access can delete an account and record the audit event', function (): void {
    $superAdmin = architectureUser('superadmin');
    $employee = architectureUser('employee');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('confirmDeleteUser', $employee->id)
        ->call('proceedDeleteUser');

    expect(User::query()->find($employee->id))->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'admin',
        'action' => 'user_account_deleted',
        'user_id' => $superAdmin->id,
        'target_id' => $employee->id,
    ]);
});

test('bulk role assignment rejects multiple or conflicting primary roles', function (): void {
    $student = architectureUser('student');
    $roleIds = Role::query()->whereIn('name', ['student', 'employee'])->pluck('id')->all();

    expect(fn () => app(BulkPermissionService::class)->assignBulkUserRoles($student->id, $roleIds))
        ->toThrow(ValidationException::class);

    $employeeRoleId = Role::query()->where('name', 'employee')->value('id');

    expect(fn () => app(BulkPermissionService::class)->assignBulkUserRoles($student->id, [(int) $employeeRoleId]))
        ->toThrow(ValidationException::class);

    expect($student->fresh()->roles)->toHaveCount(1)
        ->and($student->fresh()->hasRole('student'))->toBeTrue();
});

test('superadmin and positioned admins have voucher issuance permission while unpositioned admin and other roles are blocked', function (): void {
    $head = architectureUser('admin', 'scholar_head');
    $assistant = architectureUser('admin', 'assistant');
    $superAdmin = architectureUser('superadmin');
    $plainAdmin = architectureUser('admin');
    $pastor = architectureUser('pastor');

    expect($head->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($assistant->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($superAdmin->hasEffectivePermission('vouchers.manage'))->toBeTrue()
        ->and($plainAdmin->hasEffectivePermission('vouchers.manage'))->toBeFalse()
        ->and(fn () => app(ScholarshipVoucherService::class)->issueFor(new RenewalRequest, $plainAdmin))
        ->toThrow(HttpException::class)
        ->and(fn () => app(ScholarshipVoucherService::class)->issueFor(new RenewalRequest, $pastor))
        ->toThrow(HttpException::class);
});

test('legacy scholarship roles cannot grant scholarship authority', function (): void {
    Role::findOrCreate('scholarship_head', 'web');
    Role::findOrCreate('scholarship_assistant', 'web');
    $legacyHead = architectureUser('scholarship_head');
    $legacyAssistant = architectureUser('scholarship_assistant');

    expect($legacyHead->isScholarshipHead())->toBeFalse()
        ->and($legacyHead->isScholarshipAssistant())->toBeFalse()
        ->and($legacyAssistant->isScholarshipHead())->toBeFalse()
        ->and($legacyAssistant->isScholarshipAssistant())->toBeFalse()
        ->and($legacyHead->isScholarshipOperator())->toBeFalse()
        ->and($legacyAssistant->isScholarshipOperator())->toBeFalse()
        ->and($legacyHead->can('scholarship.applications.review'))->toBeFalse()
        ->and($legacyAssistant->can('renewal.requests.approve'))->toBeFalse();
});

test('multiple primary role assignments fail closed across role and permission checks', function (): void {
    $student = architectureUser('student');
    $student->assignRole('employee');
    $student = $student->fresh();

    expect($student->hasAmbiguousPrimaryRoles())->toBeTrue()
        ->and($student->primaryRoleName())->toBeNull()
        ->and($student->hasRole('student'))->toBeFalse()
        ->and($student->hasRole('employee'))->toBeFalse()
        ->and($student->can('portal.student.access'))->toBeFalse()
        ->and($student->can('portal.employee.access'))->toBeFalse();

    $this->actingAs($student)->get(route('student.dashboard'))->assertForbidden();
});
