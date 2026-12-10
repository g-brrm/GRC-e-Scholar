<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');
        $roles = (string) ($tables['roles'] ?? 'roles');
        $permissions = (string) ($tables['permissions'] ?? 'permissions');
        $rolePermissions = (string) ($tables['role_has_permissions'] ?? 'role_has_permissions');

        $superAdminRoleId = DB::table($roles)
            ->where('guard_name', 'web')
            ->where('name', 'superadmin')
            ->value('id');

        if ($superAdminRoleId === null) {
            return;
        }

        $permissionIds = DB::table($permissions)
            ->where('guard_name', 'web')
            ->whereNotIn('name', User::ADMIN_HEAD_ONLY_PERMISSIONS)
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            DB::table($rolePermissions)->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $superAdminRoleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep role grants intact so rollback cannot remove established access.
    }
};
