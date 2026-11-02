<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Livewire\Administrators;
use App\Livewire\UserAccess;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\LoginSecurityService;
use App\Support\UserPasswordGenerator;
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

test('generated temporary passwords are high entropy and do not use public identity data', function () {
    $password = UserPasswordGenerator::generate('Santos', 'GRC-0726-001');

    expect(strlen($password))->toBeGreaterThanOrEqual(16)
        ->and($password)->not->toContain('Santos')
        ->and($password)->not->toContain('GRC-0726-001');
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
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertHasErrors('selectedRoles');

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
            'password' => '',
            'passwordConfirmation' => '',
        ])
        ->assertHasErrors('selectedRoles');

    expect($activeSuperAdmin->fresh()->hasRole('superadmin'))->toBeTrue();
});

test('user access cannot remove the last active superadmin role', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $activeSuperAdmin = User::factory()->create([
        'user_code' => 'SAD-LOCK-05',
        'status' => 'active',
    ]);
    $activeSuperAdmin->assignRole('superadmin');

    $inactiveSuperAdmin = User::factory()->create([
        'user_code' => 'SAD-LOCK-06',
        'status' => 'inactive',
    ]);
    $inactiveSuperAdmin->assignRole('superadmin');

    $adminRole = Role::query()->where('name', 'admin')->firstOrFail();

    Livewire::actingAs($activeSuperAdmin)
        ->test(UserAccess::class)
        ->call('openEditModal', $activeSuperAdmin->id)
        ->set('selectedRoles', [$adminRole->id])
        ->set('selectedPermissions', [])
        ->call('saveAccess')
        ->assertHasErrors('selectedRoles');

    expect($activeSuperAdmin->fresh()->hasRole('superadmin'))->toBeTrue();
});
