<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $now = now();

        DB::table($tableNames['permissions'])->insertOrIgnore([
            'name' => 'attendance.station.use',
            'guard_name' => 'web',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table($tableNames['roles'])->insertOrIgnore([
            'name' => 'attendance_station',
            'guard_name' => 'web',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $permissionId = DB::table($tableNames['permissions'])
            ->where('name', 'attendance.station.use')
            ->where('guard_name', 'web')
            ->value('id');
        $roleId = DB::table($tableNames['roles'])
            ->where('name', 'attendance_station')
            ->where('guard_name', 'web')
            ->value('id');

        if ($permissionId !== null && $roleId !== null) {
            DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $roleId = DB::table($tableNames['roles'])
            ->where('name', 'attendance_station')
            ->where('guard_name', 'web')
            ->value('id');

        if ($roleId !== null) {
            $hasAssignedUsers = DB::table($tableNames['model_has_roles'])
                ->where('role_id', $roleId)
                ->exists();

            if (! $hasAssignedUsers) {
                DB::table($tableNames['role_has_permissions'])
                    ->where('role_id', $roleId)
                    ->delete();
                DB::table($tableNames['roles'])
                    ->where('id', $roleId)
                    ->delete();
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
