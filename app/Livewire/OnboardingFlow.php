<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;

class OnboardingFlow extends Component
{
    // ── Step tracking ──
    /** Which step the user is on: 'password', 'email', 'verify', 'complete' */
    public string $step = 'password';

    // ── Password step ──
    public string $passwordChoice = ''; // 'retain' | 'change'

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    // ── Email step ──
    public string $email = '';

    // ── Verify step ──
    public bool $verificationSent = false;

    public string $verifyMessage = '';

    // ── Completion ──
    public string $statusMessage = '';

    public function mount(): void
    {
        $user = $this->user();
        if ($user === null || ! $user->password_decision_required) {
            $this->redirectToDashboard($user);

            return;
        }

        // If email already verified but onboarding not completed, complete it
        if ($user->hasVerifiedEmail()) {
            $this->completeOnboarding($user);

            return;
        }

        // Email field intentionally left blank — user must type their own email
        $this->email = '';
    }

    public function render()
    {
        return view('livewire.onboarding-flow')
            ->layout('layouts.app');
    }

    // ── Step 1: Password Choice ──

    public function chooseRetain(): void
    {
        $this->passwordChoice = 'retain';
        $this->step = 'email';
    }

    public function chooseChange(): void
    {
        $this->passwordChoice = 'change';
        // Stay on step 'password' — reveal the inline change form
    }

    public function savePasswordDecision(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8', 'confirmed:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required'],
        ]);

        $user = $this->user();

        // Verify current password
        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'Current password is incorrect.');

            return;
        }

        // Save the new password immediately
        $user->password = Hash::make($this->newPassword);
        $user->save();

        $this->step = 'email';
    }

    public function backToPasswordChoice(): void
    {
        $this->passwordChoice = '';
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
    }

    // ── Step 2: Email Input ──

    public function submitEmail(): void
    {
        $this->validate([
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
        ]);

        $user = $this->user();

        // Save the email immediately so the verification notification uses it
        $user->email = $this->email;
        $user->save();

        // Send Laravel's built-in email verification notification
        $user->sendEmailVerificationNotification();

        $this->verificationSent = true;
        $this->verifyMessage = '';
        $this->step = 'verify';
    }

    public function backToEmail(): void
    {
        $this->step = 'email';
        $this->verifyMessage = '';
    }

    // ── Step 3: Verify (polling-based) ──

    /**
     * Called by wire:poll to check if the user has verified their email.
     */
    public function checkVerification(): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        if ($user->hasVerifiedEmail()) {
            $this->completeOnboarding($user);
        }
    }

    /**
     * Resend the verification email (rate-limited: max 3 per 60 seconds).
     */
    public function resendVerification(): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        if ($user->hasVerifiedEmail()) {
            $this->completeOnboarding($user);

            return;
        }

        $rateLimitKey = 'resend-verification:'.$user->id;
        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->verifyMessage = "Please wait {$seconds} seconds before requesting another email.";

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        $user->sendEmailVerificationNotification();

        $this->verifyMessage = 'Verification email resent! Please check your inbox.';
    }

    // ── Internal Helpers ──

    private function user(): ?User
    {
        /** @var User|null $user */
        return Auth::user();
    }

    private function completeOnboarding(User $user): void
    {
        // 1. Handle password decision (if not already saved in savePasswordDecision)
        if ($this->passwordChoice === 'change' && ! empty($this->newPassword)) {
            $user->password = Hash::make($this->newPassword);
        }

        // 2. Ensure email is set (already saved in submitEmail, but safeguard)
        // Only assign if the component has a non-empty value to prevent
        // overwriting the user's existing email with empty string (H2 fix)
        if (! empty($this->email)) {
            $user->email = $this->email;
        }

        // 3. Mark email as verified if not already
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        // 4. Mark onboarding complete
        $user->password_decision_required = false;
        $user->password_decision_made_at = now();
        $user->save();

        // 5. Re-authenticate the user so the session reflects email_verified_at
        // and password_decision_required. Without this, the 'verified' middleware
        // on dashboard routes sees the stale session user and redirects to /email/verify.
        Auth::login($user);

        // 6. Redirect to appropriate dashboard
        $this->redirectToDashboard($user);
    }

    private function redirectToDashboard(?User $user): void
    {
        if ($user === null) {
            $this->redirect(route('dashboard', absolute: false));

            return;
        }

        if ($user->hasRole('student') && $user->can('portal.student.access')) {
            $this->redirect(route('student.dashboard', absolute: false));
        } elseif ($user->hasRole('employee') && $user->can('portal.employee.access')) {
            $this->redirect(route('employee.dashboard', absolute: false));
        } elseif (
            $user->can('admin.panel.access')
            || $user->hasAnyRole(['superadmin', 'admin', 'department_head'])
        ) {
            $this->redirect(route('dashboard.admin', absolute: false));
        } else {
            $this->redirect(route('dashboard', absolute: false));
        }
    }
}
