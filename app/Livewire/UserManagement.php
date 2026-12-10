<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('User Management')]
class UserManagement extends Component
{
    use EnsuresSuperAdminAccess;

    public function mount(): void
    {
        $this->ensureSuperAdminAccess();
    }

    public function render(): View
    {
        return view('livewire.user-management', [
            'totalUsers' => User::query()->count(),
            'activeUsers' => User::query()->where('status', 'active')->count(),
            'inactiveUsers' => User::query()->where('status', 'inactive')->count(),
        ]);
    }
}
