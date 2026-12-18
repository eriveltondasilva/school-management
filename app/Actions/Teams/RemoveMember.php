<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class RemoveMember
{
    public function handle(Team $team, User $user): void
    {
        DB::transaction(function () use ($team, $user): void {
            // Serializes concurrent removals and demotions in the same school.
            Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($team->isLastAdmin($user)) {
                throw new AuthorizationException(__('The last admin cannot be removed.'));
            }

            $team->memberships()
                ->where('user_id', $user->id)
                ->firstOrFail()
                ->delete();

            if ($user->isCurrentTeam($team)) {
                $user->update(['current_team_id' => $user->fallbackTeam()?->id]);
            }
        });
    }
}
