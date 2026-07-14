<?php

namespace App\Livewire;

use App\Livewire\UserManagement\ManagedRoleUsers;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Employees are not term-bound — non-superadmins see all employees
     * regardless of academic term. Superadmins retain the term filter.
     */
    protected function applyAcademicTermScope(Builder $query): Builder
    {
        if (! auth()->user()?->hasRole('superadmin')) {
            return $query;
        }

        return parent::applyAcademicTermScope($query);
    }
}
