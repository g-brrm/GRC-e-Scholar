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
        $roleNames = DB::table($tableNames['roles'])
            ->where('guard_name', 'web')
            ->whereIn('name', ['admin'])
            ->pluck('id', 'name');
        $adminRoleId = $roleNames->get('admin');

        if ($adminRoleId === null) {
            return;
        }

        $permissionNames = [
            'scholarship.dashboard.access',
            'scholarship.scholars.view',
            'scholarship.scholars.update',
            'scholarship.documents.review',
            'scholarship.attendance.sessions.manage',
            'renewal.window.manage',
            'renewal.window.view',
            'renewal.requests.review',
            'renewal.requests.approve',
            'scholarship.applications.review',
            'scholarship.applications.approve',
            'requirements.verify.group',
            'vouchers.manage',
            'departments.manage',
            'academic_terms.manage',
        ];
        $permissions = DB::table($tableNames['permissions'])
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->pluck('id');

        foreach ($permissions as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->insertOrIgnore([
                'permission_id' => $permissionId,
                'role_id' => $adminRoleId,
            ]);
        }

        DB::table($tableNames['role_has_permissions'])
            ->where('role_id', $adminRoleId)
            ->whereIn('permission_id', DB::table($tableNames['permissions'])
                ->where('guard_name', 'web')
                ->whereIn('name', [
                    'system_settings.manage',
                    'roles.manage',
                    'permissions.manage',
                    'user_access.manage',
                    'users.admins.manage',
                ])
                ->pluck('id'))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Permission changes are intentionally not reversed; later account edits may depend on them.
    }
};
