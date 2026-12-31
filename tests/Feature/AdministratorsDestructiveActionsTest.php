<?php

use App\Livewire\Administrators;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\UserPasswordGenerator;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function makeAdministratorsDestructiveAuditUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'user_code' => 'ADM-AUDIT-'.uniqid(),
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ], $attributes));
    $user->assignRole($role);

    return $user->fresh();
}

test('administrators single delete opens and cancels without mutation', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'name' => 'Administrator Target',
        'user_code' => 'ADM-AUDIT-TARGET',
    ]);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmDeleteAdministrator', $target->id)
        ->assertSet('showDeleteAdministratorModal', true)
        ->assertSet('pendingDeleteAdministratorId', $target->id)
        ->call('cancelDeleteAdministrator')
        ->assertSet('showDeleteAdministratorModal', false)
        ->assertSet('pendingDeleteAdministratorId', null);

    $this->assertDatabaseHas('users', ['id' => $target->id]);
});

test('administrators confirmed single delete removes the account and records the audit event', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'name' => 'Administrator Delete Target',
        'user_code' => 'ADM-AUDIT-DELETE',
    ]);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmDeleteAdministrator', $target->id)
        ->call('proceedDeleteAdministrator')
        ->assertSet('showDeleteAdministratorModal', false)
        ->assertSet('pendingDeleteAdministratorId', null);

    $this->assertDatabaseMissing('users', ['id' => $target->id]);
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'user_management',
        'action' => 'user_deleted',
        'user_id' => $actor->id,
        'target_id' => $target->id,
    ]);
});

test('administrators password reset confirmation clears state after the service flow', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'last_name' => 'Dela Cruz',
        'user_code' => 'GRC100',
        'password' => 'old-administrator-password',
    ]);

    $temporaryPassword = UserPasswordGenerator::generate($target->last_name, $target->user_code);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmResetAdministratorPassword', $target->id)
        ->assertSet('showResetAdministratorPasswordModal', true)
        ->assertSet('pendingResetAdministratorPasswordId', $target->id)
        ->call('proceedResetAdministratorPassword')
        ->assertSet('showResetAdministratorPasswordModal', false)
        ->assertSet('pendingResetAdministratorPasswordId', null)
        ->assertSet('showGeneratedPasswordModal', true)
        ->assertSet('generatedPassword', $temporaryPassword);

    expect(Hash::check($temporaryPassword, $target->fresh()->password))->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'user_management',
        'action' => 'password_reset',
        'user_id' => $actor->id,
        'target_id' => $target->id,
    ]);
});

test('administrators password reset cancellation clears state without mutation', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'last_name' => 'Password Cancel',
        'user_code' => 'ADM-PASSWORD-CANCEL',
        'password' => 'old-administrator-password',
    ]);
    $originalPassword = $target->password;
    $auditCount = AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'password_reset')
        ->where('user_id', $actor->id)
        ->count();

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmResetAdministratorPassword', $target->id)
        ->assertSet('showResetAdministratorPasswordModal', true)
        ->assertSet('pendingResetAdministratorPasswordId', $target->id)
        ->call('cancelResetAdministratorPassword')
        ->assertSet('showResetAdministratorPasswordModal', false)
        ->assertSet('pendingResetAdministratorPasswordId', null);

    expect($target->fresh()->password)->toBe($originalPassword);
    expect(AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'password_reset')
        ->where('user_id', $actor->id)
        ->count())->toBe($auditCount);
});

test('administrators email reset confirmation clears state and resets re-onboarding fields', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'email' => 'administrator-reset@example.test',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmResetAdministratorEmail', $target->id)
        ->assertSet('showResetAdministratorEmailModal', true)
        ->assertSet('pendingResetAdministratorEmailId', $target->id)
        ->call('proceedResetAdministratorEmail')
        ->assertSet('showResetAdministratorEmailModal', false)
        ->assertSet('pendingResetAdministratorEmailId', null);

    $target->refresh();
    expect($target->email)->toBeNull()
        ->and($target->email_verified_at)->toBeNull()
        ->and($target->onboarding_completed_at)->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'user_management',
        'action' => 'email_reset',
        'user_id' => $actor->id,
        'target_id' => $target->id,
    ]);
});

test('administrators email reset cancellation clears state without mutation', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'email' => 'administrator-cancel@example.test',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);
    $originalState = [
        'email' => $target->email,
        'email_verified_at' => $target->email_verified_at,
        'onboarding_completed_at' => $target->onboarding_completed_at,
    ];
    $auditCount = AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'email_reset')
        ->where('user_id', $actor->id)
        ->count();

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmResetAdministratorEmail', $target->id)
        ->assertSet('showResetAdministratorEmailModal', true)
        ->assertSet('pendingResetAdministratorEmailId', $target->id)
        ->call('cancelResetAdministratorEmail')
        ->assertSet('showResetAdministratorEmailModal', false)
        ->assertSet('pendingResetAdministratorEmailId', null);

    $target->refresh();
    expect([
        'email' => $target->email,
        'email_verified_at' => $target->email_verified_at,
        'onboarding_completed_at' => $target->onboarding_completed_at,
    ])->toEqual($originalState);
    expect(AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'email_reset')
        ->where('user_id', $actor->id)
        ->count())->toBe($auditCount);
});

test('administrators refuses self deletion before opening confirmation', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmDeleteAdministrator', $actor->id)
        ->assertHasErrors('administrator')
        ->assertSet('showDeleteAdministratorModal', false)
        ->assertSet('pendingDeleteAdministratorId', null);
});

test('administrators refuses protected superadmin deletion before opening confirmation', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $protected = makeAdministratorsDestructiveAuditUser('superadmin', [
        'email' => 'superadmin@grc-attendance.local',
        'user_code' => 'GRC-SA-0001',
    ]);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmDeleteAdministrator', $protected->id)
        ->assertHasErrors('administrator')
        ->assertSet('showDeleteAdministratorModal', false)
        ->assertSet('pendingDeleteAdministratorId', null);
});

test('administrators refuses promoted superadmin deletion before opening confirmation', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $promoted = makeAdministratorsDestructiveAuditUser('superadmin', [
        'email' => 'promoted-admin@example.test',
        'user_code' => 'ADM-PROMOTED-SA',
    ]);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmDeleteAdministrator', $promoted->id)
        ->assertHasErrors('administrator')
        ->assertSet('showDeleteAdministratorModal', false)
        ->assertSet('pendingDeleteAdministratorId', null);
});

test('administrators bulk delete confirms, deletes eligible accounts, preserves protected accounts, and records context', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $eligible = makeAdministratorsDestructiveAuditUser('admin', [
        'name' => 'Bulk Delete Eligible',
        'user_code' => 'ADM-BULK-DELETE',
    ]);
    $protected = makeAdministratorsDestructiveAuditUser('superadmin', [
        'email' => 'superadmin@grc-attendance.local',
        'user_code' => 'GRC-SA-0001',
    ]);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$eligible->id, $protected->id, $actor->id])
        ->call('confirmDeleteSelectedAdministrators')
        ->assertSet('showDeleteSelectedAdministratorsModal', true)
        ->call('proceedDeleteSelectedAdministrators')
        ->assertSet('showDeleteSelectedAdministratorsModal', false)
        ->assertSet('selectedAdministratorIds', []);

    $this->assertDatabaseMissing('users', ['id' => $eligible->id]);
    $this->assertDatabaseHas('users', ['id' => $protected->id]);
    $this->assertDatabaseHas('users', ['id' => $actor->id]);

    $audit = AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'users_bulk_deleted')
        ->where('user_id', $actor->id)
        ->latest('id')
        ->firstOrFail();

    expect($audit->context['user_ids'])->toBe([$eligible->id]);
});

test('administrators bulk delete cancellation leaves selected accounts intact', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'name' => 'Bulk Delete Cancel Target',
        'user_code' => 'ADM-BULK-CANCEL',
    ]);
    $auditCount = AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'users_bulk_deleted')
        ->where('user_id', $actor->id)
        ->count();

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$target->id])
        ->call('confirmDeleteSelectedAdministrators')
        ->assertSet('showDeleteSelectedAdministratorsModal', true)
        ->call('cancelDeleteSelectedAdministrators')
        ->assertSet('showDeleteSelectedAdministratorsModal', false)
        ->assertSet('selectedAdministratorIds', [$target->id]);

    $this->assertDatabaseHas('users', ['id' => $target->id]);
    expect(AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'users_bulk_deleted')
        ->where('user_id', $actor->id)
        ->count())->toBe($auditCount);
});

test('administrators bulk deactivation confirms, updates eligible accounts, and skips protected accounts', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $eligible = makeAdministratorsDestructiveAuditUser('admin', [
        'name' => 'Bulk Deactivate Eligible',
        'user_code' => 'ADM-BULK-DEACTIVATE',
        'status' => 'active',
    ]);
    $protected = makeAdministratorsDestructiveAuditUser('superadmin', [
        'email' => 'superadmin@grc-attendance.local',
        'user_code' => 'GRC-SA-0001',
        'status' => 'active',
    ]);

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$eligible->id, $protected->id, $actor->id])
        ->call('confirmBulkDeactivateAdministrators')
        ->assertSet('showBulkDeactivateAdministratorsModal', true)
        ->call('proceedBulkDeactivateAdministrators')
        ->assertSet('showBulkDeactivateAdministratorsModal', false)
        ->assertSet('selectedAdministratorIds', []);

    expect($eligible->fresh()->status)->toBe('inactive')
        ->and($protected->fresh()->status)->toBe('active')
        ->and($actor->fresh()->status)->toBe('active');

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'user_management',
        'action' => 'user_bulk_status_updated',
        'user_id' => $actor->id,
        'target_id' => $eligible->id,
    ]);

    expect(AuditLog::query()
        ->where('action', 'user_bulk_status_updated')
        ->where('target_id', $protected->id)
        ->exists())->toBeFalse();
});

test('administrators bulk deactivation cancellation clears modal without mutation', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');
    $target = makeAdministratorsDestructiveAuditUser('admin', [
        'name' => 'Bulk Deactivate Cancel Target',
        'user_code' => 'ADM-BULK-DEACTIVATE-CANCEL',
        'status' => 'active',
    ]);
    $auditCount = AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'user_bulk_status_updated')
        ->where('user_id', $actor->id)
        ->count();

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->set('selectedAdministratorIds', [$target->id])
        ->call('confirmBulkDeactivateAdministrators')
        ->assertSet('showBulkDeactivateAdministratorsModal', true)
        ->call('cancelBulkDeactivateAdministrators')
        ->assertSet('showBulkDeactivateAdministratorsModal', false)
        ->assertSet('selectedAdministratorIds', [$target->id]);

    expect($target->fresh()->status)->toBe('active');
    expect(AuditLog::query()
        ->where('module', 'user_management')
        ->where('action', 'user_bulk_status_updated')
        ->where('user_id', $actor->id)
        ->count())->toBe($auditCount);
});

test('administrators bulk actions with no selection do not open a modal', function (): void {
    $actor = makeAdministratorsDestructiveAuditUser('superadmin');

    Livewire::actingAs($actor)
        ->test(Administrators::class)
        ->call('confirmDeleteSelectedAdministrators')
        ->assertSet('showDeleteSelectedAdministratorsModal', false)
        ->call('confirmBulkDeactivateAdministrators')
        ->assertHasErrors('bulk')
        ->assertSet('showBulkDeactivateAdministratorsModal', false);
});

test('administrators denies component access without user management permission', function (): void {
    $employee = makeAdministratorsDestructiveAuditUser('employee');

    Livewire::actingAs($employee)
        ->test(Administrators::class)
        ->assertForbidden();
});
