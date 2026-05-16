<?php

namespace App\Livewire;

use App\Livewire\UserManagement\ManagedRoleUsers;
use Livewire\Attributes\Title;

#[Title('Employees')]
class Employees extends ManagedRoleUsers
{
    protected function roleName(): string
    {
        return 'employee';
    }

    protected function titleLabel(): string
    {
        return 'Employees';
    }

    protected function routeName(): string
    {
        return 'employees';
    }

    protected function requiredPermission(): string
    {
        return 'users.employees.manage';
    }
}
