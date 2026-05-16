<?php

namespace App\Livewire;

use App\Livewire\UserManagement\ManagedRoleUsers;
use Livewire\Attributes\Title;

#[Title('Students')]
class Students extends ManagedRoleUsers
{
    protected function roleName(): string
    {
        return 'student';
    }

    protected function titleLabel(): string
    {
        return 'Students';
    }

    protected function routeName(): string
    {
        return 'students';
    }

    protected function requiredPermission(): string
    {
        return 'users.students.manage';
    }
}
