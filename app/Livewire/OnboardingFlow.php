<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

class OnboardingFlow extends Component
{
    // ── Step tracking ──
    /** Which step the user is on: 'password', 'email', 'otp', 'complete' */
    public string $step = 'password';

    // ── Password step ──
    public string $passwordChoice = ''; // 'retain' | 'change'

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    // ── Email step ──
    public string $email = '';

    // ── OTP step ──
    public string $otp = '';

    public int $otpExpiresAt = 0; // unix timestamp

    public bool $otpSent = false;

    public string $otpErrorMessage = '';

    public int $resendCooldown = 0;

    // ── Completion ──
    public string $statusMessage = '';

    public function mount(): void
    {
        $user = $this->user();
        if ($user === null || ! $user->password_decision_required) {
            // Already onboarded, redirect
            $this->redirectToDashboard($user);

            return;
        }

        // Pre-fill email if user already has one
        if (! empty($user->email)) {
            $this->email = $user->email;
        }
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
        $this->step = 'email';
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

        // Send OTP to the email
        $this->sendOtp();
        $this->step = 'otp';
    }

    public function backToEmail(): void
    {
        $this->step = 'email';
        $this->otp = '';
        $this->otpErrorMessage = '';
    }

    // ── Step 3: OTP Verification ──

    public function verifyOtp(): void
    {
        $this->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->user();

        /** @var OtpService $otpService */
        $otpService = app(OtpService::class);

        $result = $otpService->verifyOtp($user, $this->email, $this->otp);

        if (! $result['success']) {
            $this->otpErrorMessage = $result['message'];

            return;
        }

        $this->otpErrorMessage = '';

        // ── Onboarding complete: apply all changes ──
        $this->completeOnboarding($user);
    }

    public function resendOtp(): void
    {
        $this->sendOtp();
    }

    // ── Internal Helpers ──

    private function user(): ?User
    {
        /** @var User|null $user */
        return Auth::user();
    }

    private function sendOtp(): void
    {
        $user = $this->user();

        /** @var OtpService $otpService */
        $otpService = app(OtpService::class);

        try {
            $result = $otpService->sendOtp($user, $this->email);
            $this->otpSent = true;
            $this->otpExpiresAt = strtotime($result['expires_at']);
            $this->otpErrorMessage = '';
            $this->otp = '';
            $this->resendCooldown = OtpService::RESEND_COOLDOWN_SECONDS;
        } catch (\RuntimeException $e) {
            $this->otpErrorMessage = $e->getMessage();
        }
    }

    private function completeOnboarding(User $user): void
    {
        // 1. Handle password decision
        if ($this->passwordChoice === 'change') {
            $validated = $this->validateOnly('newPassword', [
                'newPassword' => ['required', 'string', 'min:8', 'confirmed:newPasswordConfirmation'],
                'newPasswordConfirmation' => ['required'],
            ]);
            $user->password = Hash::make($this->newPassword);
        }

        // 2. Update email
        $user->email = $this->email;

        // 3. Mark onboarding complete
        $user->email_verified_at = now();
        $user->password_decision_required = false;
        $user->password_decision_made_at = now();
        $user->save();

        // 4. Redirect to appropriate dashboard
        $this->redirectToDashboard($user);
    }

    private function redirectToDashboard(?User $user): never
    {
        if ($user === null) {
            redirect()->intended(route('dashboard', absolute: false));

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
