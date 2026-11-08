<?php

use App\Livewire\Administrators;
use App\Livewire\UserAccess;
use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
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

test('admin position determines scholarship authority while superadmins retain full authority', function (): void {
    $head = architectureUser('admin', 'scholar_head');
    $assistant = architectureUser('admin', 'assistant');
    $plainAdmin = architectureUser('admin');
    $superAdmin = architectureUser('superadmin');

    expect($head->primaryRoleName())->toBe('admin')
        ->and($head->isScholarshipHead())->toBeTrue()
        ->and($head->isScholarshipAssistant())->toBeFalse()
        ->and($assistant->isScholarshipHead())->toBeFalse()
        ->and($assistant->isScholarshipAssistant())->toBeTrue()
        ->and($plainAdmin->isScholarshipOperator())->toBeTrue()
        ->and($superAdmin->isScholarshipHead())->toBeFalse()
        ->and($superAdmin->isScholarshipOperator())->toBeFalse()
        ->and($superAdmin->hasEffectivePermission('scholarship.dashboard.access'))->toBeTrue()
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

test('user access rejects multiple role assignments instead of syncing them', function (): void {
    $superAdmin = architectureUser('superadmin');
    $student = architectureUser('student');
    $roleIds = Role::query()->whereIn('name', ['student', 'employee'])->pluck('id')->all();

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->call('openEditModal', $student->id)
        ->set('selectedRoles', $roleIds)
        ->set('selectedPermissions', [])
        ->call('saveAccess')
        ->assertHasErrors('selectedRoles');

    expect($student->fresh()->roles)->toHaveCount(1)
        ->and($student->fresh()->hasRole('student'))->toBeTrue();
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

test('scholar head and superadmin can issue a voucher while assistant cannot', function (): void {
    $head = architectureUser('admin', 'scholar_head');
    $assistant = architectureUser('admin', 'assistant');
    $superAdmin = architectureUser('superadmin');
    $student = architectureUser('student');
    $window = RenewalWindow::query()->create([
        'academic_term_id' => AcademicTerm::activeId(),
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
        'is_active' => true,
    ]);
    $request = RenewalRequest::query()->create([
        'user_id' => $student->id,
        'academic_term_id' => AcademicTerm::activeId(),
        'renewal_window_id' => $window->id,
        'status' => 'approved',
        'submitted_at' => now(),
        'reviewed_by' => $head->id,
        'reviewed_at' => now(),
    ]);

    $voucher = app(ScholarshipVoucherService::class)->issueFor($request, $head);

    expect($voucher->renewal_request_id)->toBe($request->id)
        ->and(fn () => app(ScholarshipVoucherService::class)->issueFor($request, $assistant))
        ->toThrow(HttpException::class)
        ->and(fn () => app(ScholarshipVoucherService::class)->issueFor($request, $superAdmin))
        ->not->toThrow(HttpException::class);
});

test('legacy scholarship roles remain readable during migration', function (): void {
    $legacyHead = architectureUser('scholarship_head');
    $legacyAssistant = architectureUser('scholarship_assistant');

    expect($legacyHead->isScholarshipHead())->toBeTrue()
        ->and($legacyHead->isScholarshipAssistant())->toBeFalse()
        ->and($legacyAssistant->isScholarshipHead())->toBeFalse()
        ->and($legacyAssistant->isScholarshipAssistant())->toBeTrue();
});
