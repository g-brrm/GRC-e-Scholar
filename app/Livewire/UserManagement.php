<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Staff & Employees')]
class UserManagement extends Component
{
    use EnsuresSuperAdminAccess;

    public function mount(): void
    {
        $this->ensureAnyPermissionAccess([
            'users.admins.manage',
            'users.employees.manage',
            'user_access.manage',
        ]);
    }

    public function render(): View
    {
        $nonStudentUsers = User::query()
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn ($roleQuery) => $roleQuery->whereIn('name', ['student', 'employee']));

        return view('livewire.user-management', [
            'totalUsers' => (clone $nonStudentUsers)->count(),
            'activeUsers' => (clone $nonStudentUsers)->where('status', 'active')->count(),
            'inactiveUsers' => (clone $nonStudentUsers)->where('status', 'inactive')->count(),
        ]);
    }
}
