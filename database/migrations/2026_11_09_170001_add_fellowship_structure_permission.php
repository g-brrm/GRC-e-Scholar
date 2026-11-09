<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Permission::findOrCreate('fellowship.structure.manage', 'web');

        $tableNames = config('permission.table_names');
        $permissionId = DB::table($tableNames['permissions'])
            ->where('name', 'fellowship.structure.manage')
            ->where('guard_name', 'web')
            ->value('id');

        if ($permissionId === null) {
            return;
        }

        $roleIds = DB::table($tableNames['roles'])
            ->where('guard_name', 'web')
            ->whereIn('name', ['admin', 'superadmin'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permission grants stay in place so existing account access is not downgraded.
    }
};
