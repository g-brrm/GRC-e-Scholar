<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');

        throw_if(empty($tableNames), 'Error: permission table configuration not loaded. Run [php artisan config:clear] and try again.');

        // 1. Index on role_has_permissions.role_id for "find all permissions for role" queries
        if (Schema::hasTable($tableNames['role_has_permissions']) && ! Schema::hasIndex($tableNames['role_has_permissions'], 'role_has_permissions_role_id_index')) {
            Schema::table($tableNames['role_has_permissions'], function (Blueprint $table): void {
                $table->index('role_id', 'role_has_permissions_role_id_index');
            });
        }

        // Note: model_has_permissions and model_has_roles already have composite indexes on
        // (model_morph_key, model_type) which cover model_id-only queries via MySQL's leftmost prefix rule.
        // No additional single-column indexes are needed for those tables.

        // 2. Index on permissions.name for faster group-based queries (PermissionMatrix group lookups)
        if (Schema::hasTable($tableNames['permissions']) && ! Schema::hasIndex($tableNames['permissions'], 'permissions_name_index')) {
            Schema::table($tableNames['permissions'], function (Blueprint $table): void {
                $table->index('name', 'permissions_name_index');
            });
        }
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');

        throw_if(empty($tableNames), 'Error: permission table configuration not loaded. Run [php artisan config:clear] and try again.');

        // Note: role_has_permissions_role_id_index may be used by the foreign key
        // constraint on role_id. MySQL may prevent dropping it without also dropping
        // the FK first. We catch the exception to keep the migration reversible —
        // keeping a performance index is harmless.
        if (Schema::hasTable($tableNames['role_has_permissions'])) {
            try {
                Schema::table($tableNames['role_has_permissions'], function (Blueprint $table): void {
                    $table->dropIndex('role_has_permissions_role_id_index');
                });
            } catch (Throwable) {
                // Index is used by FK constraint — safe to leave it in place
            }
        }

        if (Schema::hasTable($tableNames['permissions']) && Schema::hasIndex($tableNames['permissions'], 'permissions_name_index')) {
            Schema::table($tableNames['permissions'], function (Blueprint $table): void {
                $table->dropIndex('permissions_name_index');
            });
        }
    }
};
