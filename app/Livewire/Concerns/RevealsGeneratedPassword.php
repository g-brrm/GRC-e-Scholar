<?php

namespace App\Livewire\Concerns;

/**
 * One-time temporary password reveal shared by every component that can
 * generate a password (user management, administrators, user access,
 * scholarship scholars).
 *
 * The matching markup lives in `resources/views/components/temp-password-modal.blade.php`
 * and is copied from the queueing system's super-admin user modal.
 */
trait RevealsGeneratedPassword
{
    public bool $showGeneratedPasswordModal = false;

    public string $generatedPassword = '';

    protected function revealGeneratedPassword(string $password): void
    {
        $this->generatedPassword = $password;

        // Requires ExclusiveModalState so the confirmation modal closes first.
        $this->showOnlyModal('showGeneratedPasswordModal');
    }

    public function closeGeneratedPasswordModal(): void
    {
        $this->showGeneratedPasswordModal = false;
        $this->generatedPassword = '';
    }
}
