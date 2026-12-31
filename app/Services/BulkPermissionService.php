<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BulkPermissionService
{
    /**
     * Batch sync role permissions with single INSERT and single DELETE queries.
     *
     * Wrapped in a database transaction to ensure atomicity: if the INSERT succeeds
     * but cache clearing or DELETE fails, the entire operation rolls back.
     *
     * @param  array<int, int>  $permissionIds
     * @return array{attached: int, detached: int, total: int}
     */
    public function syncRolePermissions(int $roleId, array $permissionIds): array
    {
        return DB::transaction(function () use ($roleId, $permissionIds): array {
            $permissionIds = array_map('intval', $permissionIds);
            $roleName = Role::query()->whereKey($roleId)->value('name');

            if (in_array($roleName, ['scholarship_head', 'scholarship_assistant'], true)) {
                throw ValidationException::withMessages([
                    'selectedPermissions' => 'Legacy scholarship roles are retired and cannot receive permissions.',
                ]);
            }

            $permissionNames = Permission::query()->whereKey($permissionIds)->pluck('name')->all();

            $this->assertRolePermissionAssignmentAllowed($roleName, $permissionNames, 'selectedPermissions');

            $existingIds = DB::table('role_has_permissions')
                ->where('role_id', $roleId)
                ->pluck('permission_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $toAttach = array_values(array_diff($permissionIds, $existingIds));
            $toDetach = array_values(array_diff($existingIds, $permissionIds));

            $attached = 0;
            $detached = 0;

            if ($toAttach !== []) {
                $rows = collect($toAttach)
                    ->map(fn (int $permissionId): array => [
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ])
                    ->all();

                DB::table('role_has_permissions')->insertOrIgnore($rows);
                $attached = count($toAttach);
            }

            if ($toDetach !== []) {
                $detached = DB::table('role_has_permissions')
                    ->where('role_id', $roleId)
                    ->whereIn('permission_id', $toDetach)
                    ->delete();
            }

            $this->clearPermissionCache();

            return [
                'attached' => $attached,
                'detached' => $detached,
                'total' => count($permissionIds),
            ];
        });
    }

    /**
     * Batch INSERT IGNORE permissions into a role.
     *
     * @return int Number of newly attached permissions
     */
    public function assignBulkRolePermissions(int $roleId, array $permissionIds): int
    {
        $permissionIds = array_map('intval', $permissionIds);

        if ($permissionIds === []) {
            return 0;
        }

        $roleName = Role::query()->whereKey($roleId)->value('name');

        if (in_array($roleName, ['scholarship_head', 'scholarship_assistant'], true)) {
            throw ValidationException::withMessages([
                'permissions' => 'Legacy scholarship roles are retired and cannot receive permissions.',
            ]);
        }

        $permissionNames = Permission::query()->whereKey($permissionIds)->pluck('name')->all();

        $this->assertRolePermissionAssignmentAllowed($roleName, $permissionNames, 'permissions');

        $rows = collect($permissionIds)
            ->map(fn (int $permissionId): array => [
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ])
            ->all();

        $attached = DB::table('role_has_permissions')->insertOrIgnore($rows);
        $this->clearPermissionCache();

        return $attached;
    }

    /**
     * Batch DELETE permissions from a role.
     *
     * @return int Number of removed permissions
     */
    public function removeBulkRolePermissions(int $roleId, array $permissionIds): int
    {
        $permissionIds = array_map('intval', $permissionIds);

        if ($permissionIds === []) {
            return 0;
        }

        $removed = DB::table('role_has_permissions')
            ->where('role_id', $roleId)
            ->whereIn('permission_id', $permissionIds)
            ->delete();

        $this->clearPermissionCache();

        return $removed;
    }

    /**
     * Batch assign roles to a user.
     *
     * @return int Number of newly assigned roles
     */
    public function assignBulkUserRoles(int $userId, array $roleIds): int
    {
        $roleIds = array_values(array_unique(array_map('intval', $roleIds)));

        if ($roleIds === []) {
            return 0;
        }

        if (count($roleIds) !== 1) {
            throw ValidationException::withMessages([
                'roles' => 'A user can have only one primary system role.',
            ]);
        }

        $roleName = Role::query()->whereKey($roleIds[0])->value('name');

        if (! in_array($roleName, PrimaryRoleService::PRIMARY_ROLES, true)) {
            throw ValidationException::withMessages([
                'roles' => 'Select a valid primary system role.',
            ]);
        }

        $existingRoleIds = DB::table('model_has_roles')
            ->where('model_type', User::class)
            ->where('model_id', $userId)
            ->pluck('role_id')
            ->map(static fn (mixed $roleId): int => (int) $roleId)
            ->all();

        if (count($existingRoleIds) > 1 || ($existingRoleIds !== [] && $existingRoleIds[0] !== $roleIds[0])) {
            throw ValidationException::withMessages([
                'roles' => 'Resolve the user’s existing primary role before assigning another role.',
            ]);
        }

        $rows = collect($roleIds)
            ->map(fn (int $roleId): array => [
                'role_id' => $roleId,
                'model_type' => User::class,
                'model_id' => $userId,
            ])
            ->all();

        $assigned = DB::table('model_has_roles')->insertOrIgnore($rows);
        $this->clearPermissionCache();

        return $assigned;
    }

    /**
     * Batch remove roles from a user.
     *
     * @return int Number of removed roles
     */
    public function removeBulkUserRoles(int $userId, array $roleIds): int
    {
        $roleIds = array_map('intval', $roleIds);

        if ($roleIds === []) {
            return 0;
        }

        $removed = DB::table('model_has_roles')
            ->where('model_id', $userId)
            ->where('model_type', User::class)
            ->whereIn('role_id', $roleIds)
            ->delete();

        $this->clearPermissionCache();

        return $removed;
    }

    /**
     * Batch assign direct permissions to a user.
     *
     * @return int Number of newly assigned permissions
     */
    public function assignBulkUserDirectPermissions(int $userId, array $permissionIds): int
    {
        $permissionIds = array_map('intval', $permissionIds);

        if ($permissionIds === []) {
            return 0;
        }

        $user = User::query()->findOrFail($userId);
        $this->assertUserDirectPermissionAssignmentAllowed(
            $user,
            $permissionIds,
            $user->primaryRoleName(),
            $user->scholarshipPosition(),
        );

        $rows = collect($permissionIds)
            ->map(fn (int $permissionId): array => [
                'permission_id' => $permissionId,
                'model_type' => User::class,
                'model_id' => $userId,
            ])
            ->all();

        $assigned = DB::table('model_has_permissions')->insertOrIgnore($rows);
        $this->clearPermissionCache();

        return $assigned;
    }

    /** @param array<int, int> $permissionIds */
    public function assertUserDirectPermissionAssignmentAllowed(
        User $user,
        array $permissionIds,
        ?string $primaryRole,
        ?string $scholarshipPosition,
    ): void {
        $permissionNames = Permission::query()->whereKey($permissionIds)->pluck('name')->all();

        if ($primaryRole !== 'superadmin'
            && ($primaryRole !== 'admin' || $scholarshipPosition !== 'scholar_head')
            && array_intersect($permissionNames, User::ADMIN_HEAD_ONLY_PERMISSIONS) !== []) {
            throw ValidationException::withMessages([
                'selectedPermissions' => 'Final Renewal and voucher permissions are reserved for Admin Head.',
            ]);
        }

        if ($primaryRole !== 'superadmin'
            && ($primaryRole !== 'admin' || $scholarshipPosition === null)
            && collect($permissionNames)->contains(User::requiresAdminPosition(...))) {
            throw ValidationException::withMessages([
                'selectedPermissions' => 'Set an Admin Head or Assistant position before granting scholarship permissions.',
            ]);
        }
    }

    /** @param array<int, string> $permissionNames */
    private function assertRolePermissionAssignmentAllowed(
        ?string $roleName,
        array $permissionNames,
        string $errorKey,
    ): void {
        if (in_array($roleName, ['admin', 'superadmin'], true)) {
            return;
        }

        $hasRestrictedPermission = array_intersect($permissionNames, User::ADMIN_HEAD_ONLY_PERMISSIONS) !== []
            || collect($permissionNames)->contains(User::requiresAdminPosition(...));

        if (! $hasRestrictedPermission) {
            return;
        }

        throw ValidationException::withMessages([
            $errorKey => 'Position-required scholarship permissions are reserved for Admin and Super Admin roles.',
        ]);
    }

    /**
     * Batch remove direct permissions from a user.
     *
     * @return int Number of removed permissions
     */
    public function removeBulkUserDirectPermissions(int $userId, array $permissionIds): int
    {
        $permissionIds = array_map('intval', $permissionIds);

        if ($permissionIds === []) {
            return 0;
        }

        $removed = DB::table('model_has_permissions')
            ->where('model_id', $userId)
            ->where('model_type', User::class)
            ->whereIn('permission_id', $permissionIds)
            ->delete();

        $this->clearPermissionCache();

        return $removed;
    }

    /**
     * Clear Spatie's permission cache so fresh data is loaded.
     *
     * forgetCachedPermissions() has been available since Spatie Permission v3+.
     */
    private function clearPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
