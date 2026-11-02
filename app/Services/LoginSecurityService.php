<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoginSecurityService
{
    public function __construct(private readonly SecurityAuditService $audit) {}

    public function isLocked(User $user): bool
    {
        return $user->locked_until !== null && $user->locked_until->isFuture();
    }

    public function recordFailedAttempt(User $user, ?string $ipAddress = null): void
    {
        $result = DB::transaction(function () use ($user, $ipAddress): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $attempts = (int) $lockedUser->failed_login_attempts;

            if ($lockedUser->locked_until !== null && $lockedUser->locked_until->isPast()) {
                $attempts = 0;
            }

            $attempts++;
            $isLocked = $attempts >= $this->maxAttempts();

            $lockedUser->forceFill([
                'failed_login_attempts' => min($attempts, 255),
                'locked_until' => $isLocked ? now()->addMinutes($this->lockoutMinutes()) : null,
                'last_login_ip' => $ipAddress,
            ])->saveQuietly();

            return [$lockedUser->fresh(), $attempts, $isLocked];
        });

        /** @var User $lockedUser */
        [$lockedUser, $attempts, $isLocked] = $result;

        $this->audit->record('auth', 'login_failed', null, $lockedUser, [
            'attempts' => $attempts,
            'locked' => $isLocked,
        ]);

        if ($isLocked) {
            $this->audit->record('auth', 'login_locked', null, $lockedUser, [
                'lockout_minutes' => $this->lockoutMinutes(),
            ]);
        }
    }

    public function recordSuccessfulLogin(User $user, ?string $ipAddress = null): void
    {
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_ip' => $ipAddress,
            'last_login_at' => now(),
        ])->saveQuietly();

        $this->audit->record('auth', 'login_success', $user, $user);
    }

    public function recordDenied(User $user, string $reason): void
    {
        $this->audit->record('auth', 'login_denied_'.$reason, null, $user);
    }

    private function maxAttempts(): int
    {
        return max(1, (int) config('security.login.max_attempts', 5));
    }

    private function lockoutMinutes(): int
    {
        return max(1, (int) config('security.login.lockout_minutes', 15));
    }
}
