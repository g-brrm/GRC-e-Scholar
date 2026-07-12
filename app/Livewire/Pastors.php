<?php

namespace App\Livewire;

use App\Livewire\UserManagement\ManagedRoleUsers;
use Livewire\Attributes\Title;

#[Title('Pastors')]
class Pastors extends ManagedRoleUsers
{
    protected function roleName(): string
    {
        return 'pastor';
    }

    protected function titleLabel(): string
    {
        return 'Pastors';
    }

    protected function routeName(): string
    {
        return 'pastors';
    }

    protected function requiredPermission(): string
    {
        return 'users.pastors.manage';
    }
}
