<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Title('Roles & Permissions')]
class RolesPermissions extends Component
{
    use EnsuresSuperAdminAccess;

    public function mount(): void
    {
        $this->ensureSuperAdminAccess();
    }

    public function render(): View
    {
        return view('livewire.roles-permissions', [
            'totalRoles' => Role::query()->count(),
            'totalPermissions' => Permission::query()->count(),
        ]);
    }
}
