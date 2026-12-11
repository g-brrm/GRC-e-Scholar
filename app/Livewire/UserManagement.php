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
        $nonStudentUsers = User::query()
            ->whereDoesntHave('roles', fn ($roleQuery) => $roleQuery->where('name', 'student'));

        return view('livewire.user-management', [
            'totalUsers' => (clone $nonStudentUsers)->count(),
            'activeUsers' => (clone $nonStudentUsers)->where('status', 'active')->count(),
            'inactiveUsers' => (clone $nonStudentUsers)->where('status', 'inactive')->count(),
        ]);
    }
}
