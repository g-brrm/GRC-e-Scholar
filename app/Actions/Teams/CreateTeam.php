<?php

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTeam
{
    public function handle(User $owner, string $name): Team
    {
        return DB::transaction(function () use ($owner, $name): Team {
            $team = Team::query()->create(['name' => $name]);

            $team->memberships()->create([
                'user_id' => $owner->id,
                'role' => TeamRole::Owner,
            ]);

            $owner->switchTeam($team);

            return $team;
        });
    }
}
