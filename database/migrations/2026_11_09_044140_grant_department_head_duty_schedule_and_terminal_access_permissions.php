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
        $now = now();
        $permissionNames = [
            'attendance.terminal.use',
            'duty.schedules.manage.department',
        ];

        foreach ($permissionNames as $permissionName) {
            DB::table($tableNames['permissions'])->insertOrIgnore([
                'name' => $permissionName,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $departmentHeadId = DB::table($tableNames['roles'])
            ->where('guard_name', 'web')
            ->where('name', 'department_head')
            ->value('id');

        if ($departmentHeadId !== null) {
            $permissionIds = DB::table($tableNames['permissions'])
                ->where('guard_name', 'web')
                ->whereIn('name', $permissionNames)
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {
                DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $departmentHeadId,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $departmentHeadId = DB::table($tableNames['roles'])
            ->where('guard_name', 'web')
            ->where('name', 'department_head')
            ->value('id');

        if ($departmentHeadId !== null) {
            $permissionIds = DB::table($tableNames['permissions'])
                ->where('guard_name', 'web')
                ->whereIn('name', ['attendance.terminal.use', 'duty.schedules.manage.department'])
                ->pluck('id');

            DB::table($tableNames['role_has_permissions'])
                ->where('role_id', $departmentHeadId)
                ->whereIn('permission_id', $permissionIds)
                ->delete();
        }

        DB::table($tableNames['permissions'])
            ->where('guard_name', 'web')
            ->where('name', 'duty.schedules.manage.department')
            ->whereNotExists(function ($query) use ($tableNames): void {
                $query->selectRaw('1')
                    ->from($tableNames['role_has_permissions'])
                    ->whereColumn('permission_id', $tableNames['permissions'].'.id');
            })
            ->whereNotExists(function ($query) use ($tableNames): void {
                $query->selectRaw('1')
                    ->from($tableNames['model_has_permissions'])
                    ->whereColumn('permission_id', $tableNames['permissions'].'.id');
            })
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
