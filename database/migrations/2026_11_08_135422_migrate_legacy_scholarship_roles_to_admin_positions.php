<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $roles = DB::table('roles')
            ->where('guard_name', 'web')
            ->whereIn('name', ['admin', 'scholarship_head', 'scholarship_assistant'])
            ->pluck('id', 'name');

        $adminRoleId = $roles->get('admin');

        if ($adminRoleId === null) {
            return;
        }

        DB::transaction(function () use ($roles, $adminRoleId): void {
            foreach ([
                'scholarship_head' => 'scholar_head',
                'scholarship_assistant' => 'assistant',
            ] as $legacyRole => $position) {
                $legacyRoleId = $roles->get($legacyRole);

                if ($legacyRoleId === null) {
                    continue;
                }

                $userIds = DB::table('model_has_roles as current_roles')
                    ->where('current_roles.model_type', User::class)
                    ->where('current_roles.role_id', $legacyRoleId)
                    ->whereNotExists(function ($query): void {
                        $query->selectRaw('1')
                            ->from('model_has_roles as other_roles')
                            ->whereColumn('other_roles.model_id', 'current_roles.model_id')
                            ->whereColumn('other_roles.model_type', 'current_roles.model_type')
                            ->whereRaw('other_roles.role_id != current_roles.role_id');
                    })
                    ->pluck('current_roles.model_id');

                foreach ($userIds as $userId) {
                    DB::table('users')
                        ->where('id', $userId)
                        ->update(['scholarship_position' => $position]);

                    DB::table('model_has_roles')
                        ->where('model_type', User::class)
                        ->where('model_id', $userId)
                        ->where('role_id', $legacyRoleId)
                        ->delete();

                    DB::table('model_has_roles')->insertOrIgnore([
                        'role_id' => $adminRoleId,
                        'model_type' => User::class,
                        'model_id' => $userId,
                    ]);
                }
            }

            $ambiguousCount = DB::table('model_has_roles')
                ->where('model_type', User::class)
                ->whereExists(function ($query) use ($roles): void {
                    $query->selectRaw('1')
                        ->from('model_has_roles as legacy_roles')
                        ->whereColumn('legacy_roles.model_id', 'model_has_roles.model_id')
                        ->whereColumn('legacy_roles.model_type', 'model_has_roles.model_type')
                        ->whereIn('legacy_roles.role_id', $roles->except('admin')->values()->all());
                })
                ->select('model_id')
                ->groupBy('model_id')
                ->havingRaw('COUNT(*) > 1')
                ->count();

            if ($ambiguousCount > 0) {
                Log::warning('Legacy scholarship accounts with ambiguous role assignments were not migrated.', [
                    'user_count' => $ambiguousCount,
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Role reassignment is intentionally not reversed; doing so could undo later account changes.
    }
};
