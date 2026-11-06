<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class SecurityAuditService
{
    /**
     * Record a security event without allowing audit storage failures to break authentication.
     *
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $module,
        string $action,
        ?User $actor = null,
        ?Model $target = null,
        array $context = [],
    ): void {
        try {
            $this->recordRequired($module, $action, $actor, $target, $context);
        } catch (Throwable $exception) {
            Log::warning('Security audit event could not be persisted.', [
                'action' => $action,
                'exception' => $exception::class,
            ]);
        }
    }

    /**
     * Persist a required security event and let storage failures abort the caller's transaction.
     *
     * @param  array<string, mixed>  $context
     */
    public function recordRequired(
        string $module,
        string $action,
        ?User $actor = null,
        ?Model $target = null,
        array $context = [],
    ): void {
        AuditLog::query()->create([
            'user_id' => $actor?->getKey(),
            'module' => $module,
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
            'context' => $context,
            'ip_address' => app()->bound('request') ? request()->ip() : null,
            'user_agent' => app()->bound('request') ? request()->userAgent() : null,
            'created_at' => now(),
        ]);
    }
}
