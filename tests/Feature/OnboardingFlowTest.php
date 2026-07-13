<?php

use App\Livewire\OnboardingFlow;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

// ── Route-based tests ──

test('unauthenticated user is redirected from onboarding to login', function () {
    $response = $this->get(route('onboarding'));

    $response->assertRedirect(route('login'));
});

test('user without password_decision_required is redirected from onboarding away', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->get(route('onboarding'))
        ->assertRedirect(); // should redirect to dashboard
});

test('user with password_decision_required sees the onboarding page', function () {
    $user = User::factory()->needsOnboarding()->create();

    $response = actingAs($user)->get(route('onboarding'));

    $response->assertOk();
    $response->assertSee('Welcome to GRC e-Scholar');
});

test('user with verified email and password_decision_required completes onboarding immediately', function () {
    $user = User::factory()->needsOnboarding()->create([
        'email_verified_at' => now(),
    ]);

    $response = actingAs($user)->get(route('onboarding'));

    // Should redirect to dashboard since email is already verified
    $response->assertRedirect();
    expect($user->fresh()->password_decision_required)->toBeFalse();
});

// ── Livewire component tests (password choice) ──

test('mount renders password choice cards', function () {
    $user = User::factory()->needsOnboarding()->create();

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->assertSet('step', 'password')
        ->assertSee('Choose your password')
        ->assertSee('Retain Password')
        ->assertSee('Change Password');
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
        ->assertSet('step', 'password') // same step, inline form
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

    // Verify the password was actually changed
    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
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

test('submitEmail saves email and sends verification notification', function () {
    Notification::fake();

    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain') // advances to 'email' step
        ->set('email', $email)
        ->call('submitEmail')
        ->assertSet('step', 'verify')
        ->assertSet('verificationSent', true)
        ->assertHasNoErrors();

    // Verify email was saved
    expect($user->fresh()->email)->toBe($email);

    // Verify verification notification was sent
    Notification::assertSentTo($user, VerifyEmail::class);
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
        ->assertSet('step', 'email'); // still on email step
});

// ── Resend verification ──

test('resendVerification sends another email', function () {
    Notification::fake();

    $user = User::factory()->needsOnboarding()->create();
    $email = 'student@school.edu.ph';

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->set('email', $email)
        ->call('submitEmail') // first send
        ->call('resendVerification') // resend
        ->assertSet('verifyMessage', 'Verification email resent! Please check your inbox.');

    // Should have sent 2 notifications total (first send + resend)
    Notification::assertSentTimes(VerifyEmail::class, 2);
});

// ── Check verification polling ──

test('checkVerification redirects to dashboard when email is verified', function () {
    $user = User::factory()->needsOnboarding()->create();

    $component = Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain');

    // Manually verify the email in the database (simulates user clicking link)
    $user->markEmailAsVerified();
    $user->save();

    // Now check verification
    $component->call('checkVerification');

    // After completeOnboarding, password_decision_made_at should be set
    expect($user->fresh()->password_decision_required)->toBeFalse();
    expect($user->fresh()->password_decision_made_at)->not->toBeNull();
});

// ── Password decision for retain flow ──

test('retain flow skips password change and goes to email step', function () {
    $user = User::factory()->needsOnboarding()->create();

    Livewire::actingAs($user)
        ->test(OnboardingFlow::class)
        ->set('passwordChoice', 'retain')
        ->call('chooseRetain')
        ->assertSet('step', 'email');

    // Password should remain unchanged
    expect($user->fresh()->password)->toBe($user->password);
});
