<?php

namespace Database\Seeders;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class InitializeSuperAdminTeamSeeder extends Seeder
{
    public function run(): void
    {
        $team = Team::query()->updateOrCreate(
            ['slug' => Team::SUPER_ADMIN_TEAM_SLUG],
            [
                'name' => 'Super Admin Team',
                'is_personal' => true,
            ],
        );

        User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'superadmin'))
            ->get()
            ->each(function (User $user) use ($team): void {
                $user->teams()->syncWithoutDetaching([
                    $team->id => ['role' => TeamRole::Owner->value],
                ]);

                if ($user->current_team_id === null) {
                    $user->forceFill(['current_team_id' => $team->id])->save();
                }
            });
    }
}
