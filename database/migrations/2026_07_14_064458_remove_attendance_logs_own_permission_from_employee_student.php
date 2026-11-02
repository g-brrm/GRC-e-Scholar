<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'attendance.logs.view.own')
            ->first()?->id;

        if ($permissionId === null) {
            return;
        }

        DB::table('role_has_permissions')
            ->whereIn('role_id', [
                DB::table('roles')->where('name', 'employee')->first()?->id,
                DB::table('roles')->where('name', 'student')->first()?->id,
            ])
            ->where('permission_id', $permissionId)
            ->delete();
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'attendance.logs.view.own')
            ->first()?->id;

        $employeeRoleId = DB::table('roles')->where('name', 'employee')->first()?->id;
        $studentRoleId = DB::table('roles')->where('name', 'student')->first()?->id;

        if ($permissionId === null || ($employeeRoleId === null && $studentRoleId === null)) {
            return;
        }

        $roleIds = array_filter([$employeeRoleId, $studentRoleId]);

        $existing = DB::table('role_has_permissions')
            ->whereIn('role_id', $roleIds)
            ->where('permission_id', $permissionId)
            ->pluck('role_id')
            ->toArray();

        foreach ($roleIds as $roleId) {
            if (! in_array($roleId, $existing, true)) {
                DB::table('role_has_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }
};
