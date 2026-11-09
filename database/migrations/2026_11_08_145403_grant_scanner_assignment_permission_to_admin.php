<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $adminRoleId = DB::table($tableNames['roles'])
            ->where('name', 'admin')
            ->where('guard_name', 'web')
            ->value('id');
        $permissionId = DB::table($tableNames['permissions'])
            ->where('name', 'scholarship.scanners.manage')
            ->where('guard_name', 'web')
            ->value('id');

        if ($adminRoleId === null || $permissionId === null) {
            return;
        }

        DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
            'permission_id' => $permissionId,
            'role_id' => $adminRoleId,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $adminRoleId = DB::table($tableNames['roles'])
            ->where('name', 'admin')
            ->where('guard_name', 'web')
            ->value('id');
        $permissionId = DB::table($tableNames['permissions'])
            ->where('name', 'scholarship.scanners.manage')
            ->where('guard_name', 'web')
            ->value('id');

        if ($adminRoleId === null || $permissionId === null) {
            return;
        }

        DB::table($tableNames['role_has_permissions'])
            ->where('role_id', $adminRoleId)
            ->where('permission_id', $permissionId)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
