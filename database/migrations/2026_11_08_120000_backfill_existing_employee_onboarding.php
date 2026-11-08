<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mark only employee accounts that already exist as onboarding-complete.
     *
     * New employee records continue to use the normal onboarding flow because
     * this is a one-time compatibility backfill, not a role exemption.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles') || ! Schema::hasTable('model_has_roles')) {
            return;
        }

        $roleIds = DB::table('roles')
            ->where('guard_name', 'web')
            ->where('name', 'employee')
            ->pluck('id');

        if ($roleIds->isEmpty()) {
            return;
        }

        $employeeIds = DB::table('model_has_roles')
            ->where('model_type', User::class)
            ->whereIn('role_id', $roleIds)
            ->pluck('model_id');

        if ($employeeIds->isEmpty()) {
            return;
        }

        DB::table('users')
            ->whereNull('onboarding_completed_at')
            ->whereIn('id', $employeeIds)
            ->update(['onboarding_completed_at' => now()]);
    }

    public function down(): void
    {
        // Do not clear timestamps that may have been set by the user later.
    }
};
