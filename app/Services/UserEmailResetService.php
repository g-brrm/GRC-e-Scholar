<?php

namespace App\Services;

use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserEmailResetService
{
    public function reset(User $target, User $actor): void
    {
        if ($target->isProtectedSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'The protected superadmin email cannot be reset here.',
            ]);
        }

        DB::transaction(function () use ($target): void {
            $target->forceFill([
                'email' => null,
                'email_verified_at' => null,
                'onboarding_completed_at' => null,
            ])->save();

            EmailOtp::query()
                ->where('user_id', $target->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $target->getAuthIdentifier())
                    ->delete();
            }
        });

        app(SecurityAuditService::class)->record(
            'user_management',
            'email_reset',
            $actor,
            $target,
        );
    }
}
