<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Superadmin is the technical owner of every module, including the attendance
 * terminals. Permissions created after the original grant migration never
 * reached the role, so this repairs the grant for every permission that exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');

        $superAdminRoleId = DB::table($tables['roles'])
            ->where('guard_name', 'web')
            ->where('name', 'superadmin')
            ->value('id');

        if ($superAdminRoleId === null) {
            return;
        }

        $permissionIds = DB::table($tables['permissions'])
            ->where('guard_name', 'web')
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            DB::table($tables['role_has_permissions'])->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $superAdminRoleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Grants are intentionally retained so existing accounts are not downgraded.
    }
};
