<?php

namespace App\Services;

use App\Models\User;
use App\Support\UserPasswordGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserPasswordResetService
{
    public function reset(User $target, User $actor): string
    {
        $temporaryPassword = $target->hasAnyRole(['cell_group_leader', 'pastor'])
            ? UserPasswordGenerator::generateForEmailOnlyRole((string) $target->last_name)
            : UserPasswordGenerator::generate($target->last_name, $target->user_code);

        DB::transaction(function () use ($target, $temporaryPassword): void {
            $target->forceFill([
                'password' => Hash::make($temporaryPassword),
                'remember_token' => Str::random(60),
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $target->getAuthIdentifier())
                    ->delete();
            }
        });

        app(SecurityAuditService::class)->record(
            'user_management',
            'password_reset',
            $actor,
            $target,
        );

        return $temporaryPassword;
    }
}
