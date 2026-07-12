<?php

namespace App\Livewire;

use App\Livewire\UserManagement\ManagedRoleUsers;
use Livewire\Attributes\Title;

#[Title('Cell Group Leaders')]
class CellGroupLeaders extends ManagedRoleUsers
{
    protected function roleName(): string
    {
        return 'cell_group_leader';
    }

    protected function titleLabel(): string
    {
        return 'Cell Group Leaders';
    }

    protected function routeName(): string
    {
        return 'cell-group-leaders';
    }

    protected function requiredPermission(): string
    {
        return 'users.cell_group_leaders.manage';
    }
}
