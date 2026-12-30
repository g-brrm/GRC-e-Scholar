<?php

namespace App\Livewire;

use App\Mail\EmailOtp as EmailOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

class OnboardingFlow extends Component
{
    // ── Step tracking ──
    #[Url(as: 'step', except: 'password')]
    public string $step = 'password';

    // ── Password step ──
    public string $passwordChoice = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    // ── Email step ──
    public string $email = '';

    // ── Verify step ──
    public string $otp = '';

    public string $verifyMessage = '';

    // ── Completion ──
    public string $statusMessage = '';

    public function mount(): void
    {
        $user = $this->user();
        if ($user === null || ! $user->needsOnboarding()) {
            $this->redirectToDashboard($user);

            return;
        }

        if ($user->hasVerifiedEmail()) {
            $this->completeOnboarding($user);

            return;
        }

        if (! in_array($this->step, ['password', 'email', 'verify'], true)) {
            $this->step = 'password';
        }

        $this->email = $this->step === 'verify' && filled($user->email)
            ? Str::lower(trim((string) $user->email))
            : '';
    }

    public function render()
    {
        return view('livewire.onboarding-flow')
            ->layout('layouts.auth');
    }

    // ── Step 1: Password Choice ──

    public function chooseRetain(): void
    {
        $this->passwordChoice = 'retain';
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->step = 'email';
    }

    public function chooseChange(): void
    {
        $this->passwordChoice = 'change';
    }

    public function savePasswordDecision(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => array_merge(
                ['required', 'string', Password::default()],
                ['different:currentPassword', 'same:newPasswordConfirmation'],
            ),
            'newPasswordConfirmation' => ['required'],
        ]);

        $user = $this->user();

        if ($user === null) {
            $this->redirect(route('login', absolute: false));

            return;
        }

        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'Current password is incorrect.');

            return;
        }

        $user->forceFill([
            'password' => Hash::make($this->newPassword),
            'remember_token' => Str::random(60),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        if (config('session.driver') === 'database' && request()->hasSession()) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getAuthIdentifier())
                ->where('id', '!=', session()->getId())
                ->delete();
        }

        app(SecurityAuditService::class)->record('auth', 'onboarding_password_changed', $user, $user);

        $this->step = 'email';
    }

    public function backToPasswordChoice(): void
    {
        $this->step = 'password';
        $this->passwordChoice = '';
        $this->currentPassword = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
    }

    // ── Step 2: Email Input ──

    public function submitEmail(): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'email' => [
                'required',
                'email:filter',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
        ]);

        $user = $this->user();

        if ($user === null) {
            $this->redirect(route('login', absolute: false));

            return;
        }

        $user->email = $this->email;
        $user->save();

        if (! $this->sendOtp()) {
            return;
        }

        $this->verifyMessage = '';
        $this->step = 'verify';
    }

    public function backToEmail(): void
    {
        $this->step = 'email';
        $this->otp = '';
        $this->verifyMessage = '';
    }

    // ── Step 3: OTP Verification ──

    public function verifyOtp(): void
    {
        $this->validate([
            'otp' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/'],
        ]);

        $user = $this->user();

        if ($user === null) {
            $this->redirect(route('login', absolute: false));

            return;
        }

        $emailOtp = EmailOtp::where('user_id', $user->id)
            ->where('email', $this->email)
            ->whereNull('used_at')
            ->latest()
            ->first();

        if ($emailOtp === null) {
            $this->addError('otp', 'No verification code was sent. Please request a new one.');

            return;
        }

        if ($emailOtp->isExpired()) {
            $this->addError('otp', 'This code has expired. Please request a new one.');

            return;
        }

        if ($emailOtp->hasExceededMaxAttempts()) {
            $emailOtp->markAsUsed();
            $this->addError('otp', 'Too many incorrect attempts. Please request a new code.');

            return;
        }

        if (! hash_equals((string) $emailOtp->otp, (string) $this->otp)) {
            $emailOtp->incrementAttempts();

            if ($emailOtp->hasExceededMaxAttempts()) {
                $emailOtp->markAsUsed();
                $this->addError('otp', 'Too many incorrect attempts. Please request a new code.');

                return;
            }

            $remaining = max(0, (int) config('security.otp.max_attempts', 3) - $emailOtp->attempts);
            $this->addError('otp', "Incorrect code. {$remaining} attempt(s) remaining.");

            return;
        }

        $emailOtp->markAsUsed();
        $user->markEmailAsVerified();

        $this->completeOnboarding($user, $emailOtp->email);
    }

    public function resendOtp(): void
    {
        $user = $this->user();

        if ($user === null) {
            return;
        }

        if ($user->hasVerifiedEmail()) {
            $this->completeOnboarding($user);

            return;
        }

        if (! $this->sendOtp()) {
            return;
        }

        $this->otp = '';
        $this->verifyMessage = 'A new verification code has been sent to your email.';
    }

    // ── Internal Helpers ──

    private function sendOtp(): bool
    {
        $user = $this->user();

        if ($user === null || blank($user->email)) {
            $this->addError('email', 'A valid email address is required before sending a code.');

            return false;
        }

        $rateLimitKey = 'onboarding-otp:'.$user->id;
        $maxAttempts = max(1, (int) config('security.otp.resend_attempts', 3));
        $decaySeconds = max(1, (int) config('security.otp.resend_decay_seconds', 60));

        if (RateLimiter::tooManyAttempts($rateLimitKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->verifyMessage = "Please wait {$seconds} seconds before requesting another code.";

            return false;
        }

        RateLimiter::hit($rateLimitKey, $decaySeconds);

        $emailOtp = EmailOtp::generateFor($user, $user->email);

        try {
            Mail::to($user->email)->send(new EmailOtpMail($emailOtp));
        } catch (Throwable $exception) {
            $emailOtp->delete();
            report($exception);
            $this->addError('email', 'The verification email could not be sent. Please try again.');

            return false;
        }

        return true;
    }

    private function user(): ?User
    {
        return Auth::user();
    }

    private function completeOnboarding(User $user, ?string $verifiedEmail = null): void
    {
        $emailToSave = $verifiedEmail ?? $this->email;
        if (! empty($emailToSave) && filter_var($emailToSave, FILTER_VALIDATE_EMAIL)) {
            $user->email = $emailToSave;
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $user->onboarding_completed_at = now();
        $user->password_decision_required = false;
        $user->password_decision_made_at = now();
        $user->save();
        app(SecurityAuditService::class)->record(
            'auth',
            'onboarding_completed',
            $user,
            $user,
            ['email_verified' => true],
        );

        Auth::login($user);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        $this->redirectToDashboard($user);
    }

    private function redirectToDashboard(?User $user): void
    {
        if ($user === null) {
            $this->redirect(route('dashboard', absolute: false));

            return;
        }

        if ($user->isAttendanceStation()) {
            $this->redirect(route('scholarship.attendance.station', absolute: false));
        } elseif ($user->hasRole('student') && $user->can('portal.student.access')) {
            $this->redirect(route('student.dashboard', absolute: false));
        } elseif ($user->hasRole('employee') && $user->can('portal.employee.access')) {
            $this->redirect(route('employee.dashboard', absolute: false));
        } elseif ($user->isScholarshipOperator() && $user->can('scholarship.dashboard.access')) {
            $this->redirect(route('scholarship.dashboard', absolute: false));
        } elseif ($user->primaryRoleName() === 'department_head') {
            $this->redirect(route('department_head.dashboard', absolute: false));
        } elseif ($user->primaryRoleName() === 'cell_group_leader') {
            $this->redirect(route('cell_leader.dashboard', absolute: false));
        } elseif (
            $user->can('admin.panel.access')
            || $user->hasAnyRole(['superadmin', 'admin'])
        ) {
            $this->redirect(route('dashboard.admin', absolute: false));
        } else {
            $this->redirect(route('dashboard', absolute: false));
        }
    }
}
