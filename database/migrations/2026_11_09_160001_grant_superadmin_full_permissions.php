<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $superAdminRoleId = DB::table($tableNames['roles'])
            ->where('guard_name', 'web')
            ->where('name', 'superadmin')
            ->value('id');

        if ($superAdminRoleId === null) {
            return;
        }

        $permissionIds = DB::table($tableNames['permissions'])
            ->where('guard_name', 'web')
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $superAdminRoleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permission grants are intentionally retained so existing accounts are not downgraded.
    }
};
