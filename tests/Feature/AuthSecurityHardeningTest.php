<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Livewire\Administrators;
use App\Livewire\UserAccess;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\LoginSecurityService;
use App\Support\UserPasswordGenerator;
use Database\Seeders\DefaultSuperAdminSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('login accepts a normalized user code', function () {
    $user = User::factory()->create([
        'user_code' => 'GRC-0726 001',
        'password' => 'password',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => ' grc0726001 ',
        'password' => 'password',
    ]);

    $response->assertRedirect(config('fortify.home'));
    $this->assertAuthenticatedAs($user);
});
test('ambiguous normalized user codes are denied instead of selecting an arbitrary account', function () {
    User::factory()->create([
        'user_code' => 'GRC-0726-002',
        'password' => 'password',
    ]);
    User::factory()->create([
        'user_code' => 'grc0726002',
        'password' => 'password',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'GRC 0726 002',
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'auth',
        'action' => 'login_denied_ambiguous_identifier',
    ]);
});

test('inactive users cannot log in with valid credentials', function () {
    $user = User::factory()->create([
        'status' => 'inactive',
        'password' => 'password',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'auth',
        'action' => 'login_denied_inactive',
        'target_id' => (string) $user->id,
    ]);
});

test('an inactive authenticated session is terminated before protected pages load', function () {
    $user = User::factory()->create([
        'status' => 'inactive',
    ]);

    $response = $this->actingAs($user)->get(route('profile.edit'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

test('repeated invalid credentials lock the account and record the event', function () {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $security = app(LoginSecurityService::class);

    for ($attempt = 1; $attempt <= config('security.login.max_attempts'); $attempt++) {
        $security->recordFailedAttempt($user, '127.0.0.1');
    }

    $lockedUser = $user->fresh();

    expect($lockedUser->failed_login_attempts)->toBe(config('security.login.max_attempts'))
        ->and($lockedUser->locked_until)->not->toBeNull()
        ->and($security->isLocked($lockedUser))->toBeTrue();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'auth',
        'action' => 'login_denied_locked',
        'target_id' => (string) $user->id,
    ]);
});

test('successful login clears failed attempts and stores login metadata', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'failed_login_attempts' => 2,
        'locked_until' => null,
        'last_login_ip' => '192.0.2.1',
        'last_login_at' => now()->subDay(),
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(config('fortify.home'));

    $freshUser = $user->fresh();

    expect($freshUser->failed_login_attempts)->toBe(0)
        ->and($freshUser->locked_until)->toBeNull()
        ->and($freshUser->last_login_ip)->toBe('127.0.0.1')
        ->and($freshUser->last_login_at)->not->toBeNull();
});

test('password reset rotates the remember token and clears login lockout state', function () {
    $user = User::factory()->create([
        'remember_token' => 'old-token',
        'failed_login_attempts' => 4,
        'locked_until' => now()->addMinutes(10),
    ]);

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $freshUser = $user->fresh();

    expect(Hash::check('new-password', $freshUser->password))->toBeTrue()
        ->and($freshUser->remember_token)->not->toBe('old-token')
        ->and($freshUser->failed_login_attempts)->toBe(0)
        ->and($freshUser->locked_until)->toBeNull();
});

test('superadmin can reset an administrator password with a generated temporary password', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::factory()->create([
        'user_code' => 'SAD-RESET-01',
        'password' => 'superadmin-password',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $administrator = User::factory()->create([
        'last_name' => 'Dela Cruz',
        'user_code' => 'GRC-100',
        'password' => 'old-administrator-password',
        'status' => 'active',
    ]);
    $administrator->assignRole('admin');

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->assertSee('Reset Password')
        ->assertSee('DelacruzGRC100')
        ->call('confirmResetAdministratorPassword', $administrator->id)
        ->assertSet('showResetAdministratorPasswordModal', true)
        ->call('proceedResetAdministratorPassword')
        ->assertSee('Temporary Password')
        ->assertSet('showGeneratedPasswordModal', true)
        ->assertSet('generatedPassword', 'DelacruzGRC100')
        ->assertSet('showResetAdministratorPasswordModal', false)
        ->call('closeGeneratedPasswordModal')
        ->assertSet('showGeneratedPasswordModal', false);

    expect(Hash::check('old-administrator-password', $administrator->fresh()->password))->toBeFalse();

    expect(Hash::check('DelacruzGRC100', $administrator->fresh()->password))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'user_management',
        'action' => 'password_reset',
        'user_id' => $superAdmin->id,
        'target_id' => $administrator->id,
    ]);
});

test('superadmin can reset a user password from user access with the generated temporary password', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::factory()->create([
        'user_code' => 'SAD-RESET-02',
        'password' => 'superadmin-password',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $user = User::factory()->create([
        'last_name' => 'Dela Cruz',
        'user_code' => 'GRC-101',
        'password' => 'old-user-password',
        'status' => 'active',
    ]);
    $user->assignRole('employee');

    Livewire::actingAs($superAdmin)
        ->test(UserAccess::class)
        ->assertSee('Reset Password')
        ->call('confirmResetUserPassword', $user->id)
        ->assertSet('showResetUserPasswordModal', true)
        ->call('proceedResetUserPassword')
        ->assertSee('Temporary Password')
        ->assertSet('showGeneratedPasswordModal', true)
        ->assertSet('generatedPassword', 'DelacruzGRC101')
        ->assertSet('showResetUserPasswordModal', false)
        ->call('closeGeneratedPasswordModal')
        ->assertSet('showGeneratedPasswordModal', false);

    expect(Hash::check('old-user-password', $user->fresh()->password))->toBeFalse()
        ->and(Hash::check('DelacruzGRC101', $user->fresh()->password))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'user_management',
        'action' => 'password_reset',
        'user_id' => $superAdmin->id,
        'target_id' => $user->id,
    ]);
});

test('superadmin can reset an administrator email for re-onboarding', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::factory()->create([
        'user_code' => 'SAD-EMAIL-01',
        'password' => 'superadmin-password',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');

    $administrator = User::factory()->create([
        'email' => 'administrator@example.test',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
        'user_code' => 'GRC-EMAIL-100',
        'status' => 'active',
    ]);
    $administrator->assignRole('admin');

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->assertSee('Reset Email')
        ->call('confirmResetAdministratorEmail', $administrator->id)
        ->assertSet('showResetAdministratorEmailModal', true)
        ->call('proceedResetAdministratorEmail')
        ->assertHasNoErrors()
        ->assertSet('showResetAdministratorEmailModal', false);

    expect($administrator->fresh()->email)->toBeNull()
        ->and($administrator->fresh()->email_verified_at)->toBeNull()
        ->and($administrator->fresh()->onboarding_completed_at)->toBeNull();
});

test('default passwords follow the queueing system format when identity fields exist', function (): void {
    expect(UserPasswordGenerator::generate('Tongol', 'GRC100'))->toBe('TongolGRC100')
        ->and(UserPasswordGenerator::generate('Dela Cruz', 'GRC-100'))->toBe('DelacruzGRC100')
        ->and(UserPasswordGenerator::generate('Li', 'E1'))->toBe('LiE100000000');
});

test('default password generation falls back to a high entropy password when identity fields are missing', function (): void {
    $password = UserPasswordGenerator::generate('Santos', null);

    expect(strlen($password))->toBeGreaterThanOrEqual(16)
        ->and($password)->not->toContain('Santos');
});

test('the default super admin seeder does not reset an existing password', function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);

    $existing = User::factory()->create([
        'email' => 'superadmin@grc-attendance.local',
        'password' => 'office-managed-password',
    ]);

    $this->seed(DefaultSuperAdminSeeder::class);

    expect(Hash::check('office-managed-password', $existing->fresh()->password))->toBeTrue();
});

test('authentication failures never write a password or otp to the audit log', function () {
    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $audit = AuditLog::query()
        ->where('module', 'auth')
        ->where('action', 'login_failed')
        ->latest('id')
        ->firstOrFail();

    expect($audit->context)->not->toHaveKey('password')
        ->and($audit->context)->not->toHaveKey('otp');
});

test('onboarding otp values are encrypted at rest and readable only through the model', function () {
    $user = User::factory()->needsOnboarding()->create();
    $emailOtp = EmailOtp::generateFor($user, 'student@school.edu.ph');
    $storedOtp = DB::table('email_otps')->where('id', $emailOtp->id)->value('otp');

    expect($storedOtp)->not->toBe($emailOtp->otp)
        ->and(EmailOtp::query()->findOrFail($emailOtp->id)->otp)->toBe($emailOtp->otp);
});

test('the last superadmin role cannot be removed through user management', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::factory()->create([
        'user_code' => 'SAD-LOCK-01',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');
    $adminRole = Role::query()->where('name', 'admin')->firstOrFail();

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->call('saveAdministratorPayload', [
            'id' => $superAdmin->id,
            'firstName' => 'Protected',
            'middleName' => '',
            'lastName' => 'Admin',
            'email' => $superAdmin->email,
            'userCode' => 'SAD-LOCK-01',
            'departmentId' => '',
            'status' => 'active',
            'selectedRoles' => [(string) $adminRole->id],
            'scholarshipPosition' => 'scholar_head',
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertHasErrors('selectedRole');

    expect($superAdmin->fresh()->hasRole('superadmin'))->toBeTrue();
});

test('the last superadmin cannot be deactivated through user management', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $superAdmin = User::factory()->create([
        'user_code' => 'SAD-LOCK-02',
        'status' => 'active',
    ]);
    $superAdmin->assignRole('superadmin');
    $superAdminRole = Role::query()->where('name', 'superadmin')->firstOrFail();

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->call('saveAdministratorPayload', [
            'id' => $superAdmin->id,
            'firstName' => 'Protected',
            'middleName' => '',
            'lastName' => 'Admin',
            'email' => $superAdmin->email,
            'userCode' => 'SAD-LOCK-02',
            'departmentId' => '',
            'status' => 'inactive',
            'selectedRoles' => [(string) $superAdminRole->id],
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertHasErrors('status');

    expect($superAdmin->fresh()->status)->toBe('active');
});

test('the last active superadmin cannot be removed when another superadmin is inactive', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $activeSuperAdmin = User::factory()->create([
        'user_code' => 'SAD-LOCK-03',
        'status' => 'active',
    ]);
    $activeSuperAdmin->assignRole('superadmin');

    $inactiveSuperAdmin = User::factory()->create([
        'user_code' => 'SAD-LOCK-04',
        'status' => 'inactive',
    ]);
    $inactiveSuperAdmin->assignRole('superadmin');

    $adminRole = Role::query()->where('name', 'admin')->firstOrFail();

    Livewire::actingAs($activeSuperAdmin)
        ->test(Administrators::class)
        ->call('saveAdministratorPayload', [
            'id' => $activeSuperAdmin->id,
            'firstName' => 'Protected',
            'middleName' => '',
            'lastName' => 'Admin',
            'email' => $activeSuperAdmin->email,
            'userCode' => 'SAD-LOCK-03',
            'departmentId' => '',
            'status' => 'active',
            'selectedRoles' => [(string) $adminRole->id],
            'scholarshipPosition' => 'scholar_head',
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertHasErrors('selectedRole');

    expect($activeSuperAdmin->fresh()->hasRole('superadmin'))->toBeTrue();
});
