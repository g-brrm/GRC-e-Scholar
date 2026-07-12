<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use App\Notifications\SendOtpEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class OtpService
{
    /**
     * Maximum attempts before an OTP is invalidated.
     */
    public const int MAX_ATTEMPTS = 5;

    /**
     * OTP expiry in minutes.
     */
    public const int EXPIRY_MINUTES = 10;

    /**
     * Minimum seconds between resend requests.
     */
    public const int RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Maximum resends within the expiry window.
     */
    public const int MAX_RESENDS = 5;

    /**
     * Send an OTP to the given user + email combination.
     *
     * If a pending (unverified, non-expired) OTP already exists for this
     * user+type, it is invalidated first.
     *
     * @return array{otp_code_id: int, expires_at: string}
     */
    public function sendOtp(User $user, string $email, string $type = 'email_verification'): array
    {
        // Rate limit: per-user, per-minute
        $rateLimitKey = "otp-send:{$user->id}";
        RateLimiter::hit($rateLimitKey, 60);

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            throw new \RuntimeException("Too many OTP requests. Please wait {$seconds} seconds.");
        }

        // Invalidate any existing unverified OTPs for this user+type
        OtpCode::query()
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->update(['expires_at' => now()]);

        // Generate a 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        $expiresAt = now()->addMinutes(self::EXPIRY_MINUTES);

        /** @var OtpCode $otpCode */
        $otpCode = OtpCode::query()->create([
            'user_id' => $user->id,
            'email' => $email,
            'code_hash' => Hash::make($otp),
            'type' => $type,
            'expires_at' => $expiresAt,
        ]);

        // Send the email
        $user->notify(new SendOtpEmail($otp, self::EXPIRY_MINUTES));

        return [
            'otp_code_id' => $otpCode->id,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * Verify an OTP for the given user + email + type.
     *
     * @return array{success: bool, message: string}
     */
    public function verifyOtp(User $user, string $email, string $otp, string $type = 'email_verification'): array
    {
        /** @var OtpCode|null $otpCode */
        $otpCode = OtpCode::query()
            ->where('user_id', $user->id)
            ->where('email', $email)
            ->where('type', $type)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if ($otpCode === null) {
            return [
                'success' => false,
                'message' => 'No valid OTP found. Please request a new code.',
            ];
        }

        // Check attempts
        if ($otpCode->attempts >= self::MAX_ATTEMPTS) {
            $otpCode->update(['expires_at' => now()]); // invalidate

            return [
                'success' => false,
                'message' => 'Too many failed attempts. Please request a new code.',
            ];
        }

        // Increment attempt counter
        $otpCode->increment('attempts');
        $otpCode->update(['last_attempt_at' => now()]);

        if (! Hash::check($otp, $otpCode->code_hash)) {
            return [
                'success' => false,
                'message' => 'Incorrect verification code. Please try again.',
            ];
        }

        // Mark as verified
        $otpCode->update(['verified_at' => now()]);

        return [
            'success' => true,
            'message' => 'Email verified successfully.',
        ];
    }

    /**
     * Check whether the user can resend an OTP (rate-limited).
     *
     * @return array{can_resend: bool, seconds_remaining: int}
     */
    public function canResend(User $user, string $type = 'email_verification'): array
    {
        /** @var OtpCode|null $latest */
        $latest = OtpCode::query()
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if ($latest === null) {
            return ['can_resend' => true, 'seconds_remaining' => 0];
        }

        if ($latest->resend_count >= self::MAX_RESENDS) {
            return [
                'can_resend' => false,
                'seconds_remaining' => 0,
                'message' => 'Maximum resend limit reached.',
            ];
        }

        $elapsed = $latest->resent_at !== null
            ? now()->diffInSeconds($latest->resent_at)
            : self::RESEND_COOLDOWN_SECONDS;

        if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
            return [
                'can_resend' => false,
                'seconds_remaining' => self::RESEND_COOLDOWN_SECONDS - $elapsed,
            ];
        }

        return ['can_resend' => true, 'seconds_remaining' => 0];
    }

    /**
     * Resend an OTP for the given user + email + type.
     */
    public function resendOtp(User $user, string $email, string $type = 'email_verification'): array
    {
        $canResend = $this->canResend($user, $type);

        if (! $canResend['can_resend']) {
            throw new \RuntimeException(
                $canResend['message']
                ?? "Please wait {$canResend['seconds_remaining']} seconds before requesting a new code."
            );
        }

        return $this->sendOtp($user, $email, $type);
    }
}
