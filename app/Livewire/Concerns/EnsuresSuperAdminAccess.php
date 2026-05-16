<?php

namespace App\Livewire\Concerns;

trait EnsuresSuperAdminAccess
{
    protected function ensureSuperAdminAccess(): void
    {
        abort_unless($this->isSuperAdmin(), 403);
    }

    protected function ensurePermissionAccess(string $permission): void
    {
        abort_unless($this->canAccessPermission($permission), 403);
    }

    protected function isSuperAdmin(): bool
    {
        return auth()->user()?->hasRole('superadmin') ?? false;
    }

    protected function canAccessPermission(string $permission): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return $this->isSuperAdmin() || $user->can($permission);
    }
}
