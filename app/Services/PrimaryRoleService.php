<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class PrimaryRoleService
{
    /**
     * @var array<int, string>
     */
    public const PRIMARY_ROLES = [
        'superadmin',
        'admin',
        'department_head',
        'cell_group_leader',
        'pastor',
        'employee',
        'attendance_station',
        'student',
    ];

    public function replace(User $user, string $roleName, string $field = 'selectedRole'): void
    {
        $this->assertRoleExists($roleName, $field);
        $this->assertUnambiguous($user, $field);

        $user->syncRoles([$roleName]);
    }

    public function ensureAssigned(User $user, string $roleName, string $field = 'role'): void
    {
        $this->assertRoleExists($roleName, $field);

        $roles = $user->roles()->pluck('name')->all();

        if ($roles === []) {
            $user->syncRoles([$roleName]);

            return;
        }

        if (count($roles) > 1) {
            $this->throwAmbiguous($field);
        }

        if ($roles[0] !== $roleName) {
            throw ValidationException::withMessages([
                $field => "This account already has the {$roles[0]} primary role. Change it explicitly in User Access before importing it here.",
            ]);
        }
    }

    public function assertUnambiguous(User $user, string $field = 'selectedRole'): void
    {
        if ($user->hasAmbiguousPrimaryRoles()) {
            $this->throwAmbiguous($field);
        }
    }

    private function assertRoleExists(string $roleName, string $field): void
    {
        if (! in_array($roleName, self::PRIMARY_ROLES, true)
            || ! Role::query()->where('name', $roleName)->where('guard_name', 'web')->exists()) {
            throw ValidationException::withMessages([
                $field => 'Select one valid primary system role.',
            ]);
        }
    }

    private function throwAmbiguous(string $field): never
    {
        throw ValidationException::withMessages([
            $field => 'This account has legacy multiple-role assignments. Resolve them explicitly before changing its primary role.',
        ]);
    }
}
