<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Grant pastors the explicitly scoped Fellowship management capabilities.
     */
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $pastorRoleId = DB::table($tableNames['roles'])
            ->where('name', 'pastor')
            ->where('guard_name', 'web')
            ->value('id');

        if ($pastorRoleId === null) {
            return;
        }

        $permissionIds = DB::table($tableNames['permissions'])
            ->where('guard_name', 'web')
            ->whereIn('name', [
                'fellowship.schedules.manage',
                'scholarship.scanners.manage',
            ])
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $pastorRoleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Permission changes are intentionally retained when rolling back because account edits may depend on them.
     */
    public function down(): void
    {
        // Intentionally not reversed.
    }
};
