<?php

use App\Http\Middleware\EnsureOnboardingComplete;
use App\Livewire\OnboardingFlow;
use App\Mail\EmailOtp as EmailOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Laravel\Fortify\Features;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

// ── Route-based tests ──

test('unauthenticated user is redirected from onboarding to login', function () {
    $response = $this->get(route('onboarding'));

    $response->assertRedirect(route('login'));
});

test('user who completed onboarding is redirected from onboarding away', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->get(route('onboarding'))
        ->assertRedirect();
});

test('user who needs onboarding sees the onboarding page', function () {
    $user = User::factory()->needsOnboarding()->create();

    $response = actingAs($user)->get(route('onboarding'));

    $response->assertOk();
    $response->assertSee('Step 1: Password Decision');
});

test('incomplete users can send Livewire updates through the onboarding middleware', function () {
    $user = User::factory()->needsOnboarding()->create();
    $request = Request::create(EndpointResolver::updatePath(), 'POST');
    $request->setUserResolver(fn () => $user);

    $response = app(EnsureOnboardingComplete::class)->handle(
        $request,
        fn () => response('livewire request reached the application'),
    );

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toBe('livewire request reached the application');
});

test('incomplete users are still redirected from ordinary protected paths', function () {
    $user = User::factory()->needsOnboarding()->create();
    $request = Request::create('/dashboard', 'GET');
    $request->setUserResolver(fn () => $user);

    $response = app(EnsureOnboardingComplete::class)->handle(
        $request,
        fn () => response('protected page reached'),
    );

    expect($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))->toBe(route('onboarding'));
});

test('user with verified email and needs onboarding completes onboarding immediately', function () {
    $user = User::factory()->needsOnboarding()->create([
        'email_verified_at' => now(),
    ]);

    $response = actingAs($user)->get(route('onboarding'));

    $response->assertRedirect();
    expect($user->fresh()->onboarding_completed_at)->not->toBeNull();
});

test('new employee accounts still require onboarding', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->needsOnboarding()->create();
    $user->assignRole('employee');

    expect($user->fresh()->needsOnboarding())->toBeTrue();

    actingAs($user)
        ->get(route('onboarding'))
        ->assertOk()
        ->assertSee('Step 1: Password Decision');
});

test('the employee onboarding backfill exempts existing employee accounts only', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->needsOnboarding()->create();
    $user->assignRole('employee');

    $migration = require database_path('migrations/2026_11_08_120000_backfill_existing_employee_onboarding.php');
    $migration->up();

    expect($user->fresh()->needsOnboarding())->toBeFalse()
        ->and($user->fresh()->onboarding_completed_at)->not->toBeNull();
});

// ── Livewire component tests (password choice) ──

test('mount renders password choice cards', function () {
    $user = User::factory()->needsOnboarding()->create();

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->assertSet('step', 'password')
        ->assertSee('Step 1: Password Decision')
        ->assertSee('Retain Current Password')
        ->assertSee('Change Password');
});

test('onboarding buttons omit decorative icons', function () {
    $view = file_get_contents(resource_path('views/livewire/onboarding-flow.blade.php'));
    preg_match_all('/<flux:button\\b[^>]*>/s', $view, $matches);

    expect($matches[0])->not->toBeEmpty();

    foreach ($matches[0] as $buttonTag) {
        expect($buttonTag)->not->toContain('icon=');
    }

    expect($view)->not->toContain('viewable');
});

test('onboarding provides a logout escape hatch', function () {
    $view = file_get_contents(resource_path('views/livewire/onboarding-flow.blade.php'));

    expect($view)
        ->toContain('method="POST" action="{{ route(\'logout\') }}"')
        ->toContain('@csrf')
        ->toContain("{{ __('Log out') }}");
});

test('authenticated users can log out from onboarding', function () {
    $user = User::factory()->needsOnboarding()->create();

    actingAs($user);

    $this->post(route('logout'))
        ->assertRedirect();

    expect(auth()->check())->toBeFalse();
});

test('chooseRetain advances to email step', function () {
    $user = User::factory()->needsOnboarding()->create();

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->call('chooseRetain')
        ->assertSet('step', 'email')
        ->assertSet('passwordChoice', 'retain');
});

test('chooseChange reveals inline change form', function () {
    $user = User::factory()->needsOnboarding()->create();

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->call('chooseChange')
        ->assertSet('step', 'password')
        ->assertSet('passwordChoice', 'change');
});

test('savePasswordDecision validates current password and advances', function () {
    $user = User::factory()->needsOnboarding()->create([
        'password' => 'current-password',
    ]);

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'change')
        ->set('currentPassword', 'current-password')
        ->set('newPassword', 'new-password-123')
        ->set('newPasswordConfirmation', 'new-password-123')
        ->call('savePasswordDecision')
        ->assertSet('step', 'email')
        ->assertHasNoErrors();

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

test('onboarding password change rotates the remember token and clears lockout state', function () {
    $user = User::factory()->needsOnboarding()->create([
        'password' => 'current-password',
        'remember_token' => 'old-token',
        'failed_login_attempts' => 4,
        'locked_until' => now()->addMinutes(10),
    ]);

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'change')
        ->set('currentPassword', 'current-password')
        ->set('newPassword', 'new-password-123')
        ->set('newPasswordConfirmation', 'new-password-123')
        ->call('savePasswordDecision')
        ->assertSet('step', 'email')
        ->assertHasNoErrors();

    $freshUser = $user->fresh();

    expect($freshUser->remember_token)->not->toBe('old-token')
        ->and($freshUser->failed_login_attempts)->toBe(0)
        ->and($freshUser->locked_until)->toBeNull();
});

test('savePasswordDecision rejects wrong current password', function () {
    $user = User::factory()->needsOnboarding()->create([
        'password' => 'current-password',
    ]);

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'change')
        ->set('currentPassword', 'wrong-password')
        ->set('newPassword', 'new-password-123')
        ->set('newPasswordConfirmation', 'new-password-123')
        ->call('savePasswordDecision')
        ->assertHasErrors('currentPassword')
        ->assertSet('step', 'password');
});

test('savePasswordDecision rejects too short new password', function () {
    $user = User::factory()->needsOnboarding()->create([
        'password' => 'current-password',
    ]);

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'change')
        ->set('currentPassword', 'current-password')
        ->set('newPassword', 'short')
        ->set('newPasswordConfirmation', 'short')
        ->call('savePasswordDecision')
        ->assertHasErrors('newPassword')
        ->assertSet('step', 'password');
});

// ── Email step ──

test('submitEmail saves email and sends OTP', function () {
    Mail::fake();

    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', $email)
        ->call('submitEmail')
        ->assertSet('step', 'verify')
        ->assertHasNoErrors();

    expect($user->fresh()->email)->toBe($email);

    Mail::assertSent(EmailOtpMail::class);
});

test('submitEmail rejects duplicate email', function () {
    User::factory()->create(['email' => 'existing@school.edu.ph']);

    $user = User::factory()->needsOnboarding()->create();

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', 'existing@school.edu.ph')
        ->call('submitEmail')
        ->assertHasErrors('email')
        ->assertSet('step', 'email');
});

// ── OTP verification ──

test('verifyOtp with correct code marks email as verified', function () {
    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    $component = Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', $email)
        ->call('submitEmail');

    $emailOtp = EmailOtp::where('user_id', $user->id)->first();

    $component
        ->set('otp', $emailOtp->otp)
        ->call('verifyOtp');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    expect($user->fresh()->onboarding_completed_at)->not->toBeNull();
});

test('otp code is never saved as user email', function () {
    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    $component = Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', $email)
        ->call('submitEmail');

    $emailOtp = EmailOtp::where('user_id', $user->id)->first();

    $component
        ->set('otp', $emailOtp->otp)
        ->call('verifyOtp');

    $freshUser = $user->fresh();
    expect($freshUser->email)->toBe($email);
    expect($freshUser->email)->not->toBe($emailOtp->otp);
    expect(filter_var($freshUser->email, FILTER_VALIDATE_EMAIL))->not->toBeFalse();
});

test('verifyOtp rejects incorrect code', function () {
    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    $component = Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', $email)
        ->call('submitEmail');

    $component
        ->set('otp', '000000')
        ->call('verifyOtp')
        ->assertHasErrors('otp');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('verifyOtp rejects expired code', function () {
    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    $component = Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', $email)
        ->call('submitEmail');

    $emailOtp = EmailOtp::where('user_id', $user->id)->first();
    $emailOtp->update(['expires_at' => now()->subMinute()]);

    $component
        ->set('otp', $emailOtp->otp)
        ->call('verifyOtp')
        ->assertHasErrors('otp');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('resendOtp sends another OTP email', function () {
    Mail::fake();

    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    $component = Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', $email)
        ->call('submitEmail');

    Mail::assertSent(EmailOtpMail::class, 1);

    // Immediate resend is rate-limited for 60 seconds (matches GRC-e-Queueing).
    $component->call('resendOtp');
    Mail::assertSent(EmailOtpMail::class, 1);

    $this->travel(61)->seconds();

    $component->call('resendOtp');

    Mail::assertSent(EmailOtpMail::class, 2);
});

// ── Password decision for retain flow ──

test('only protected superadmin is exempt from onboarding', function () {
    \Spatie\Permission\Models\Role::findOrCreate('superadmin', 'web');
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    \Spatie\Permission\Models\Role::findOrCreate('student', 'web');

    $protectedSuperAdmin = User::factory()->needsOnboarding()->create([
        'user_code' => 'GRC-SA-0001',
    ]);
    $protectedSuperAdmin->assignRole('superadmin');

    $admin = User::factory()->needsOnboarding()->create();
    $admin->assignRole('admin');

    $student = User::factory()->needsOnboarding()->create();
    $student->assignRole('student');

    expect($protectedSuperAdmin->fresh()->needsOnboarding())->toBeFalse()
        ->and($admin->fresh()->needsOnboarding())->toBeTrue()
        ->and($student->fresh()->needsOnboarding())->toBeTrue();
});

test('retain flow skips password change and goes to email step', function () {
    $user = User::factory()->needsOnboarding()->create();

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->assertSet('step', 'email');

    expect($user->fresh()->password)->toBe($user->password);
});
