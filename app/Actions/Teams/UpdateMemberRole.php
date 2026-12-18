<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class UpdateMemberRole
{
    public function handle(Team $team, User $user, TeamRole $role): void
    {
        DB::transaction(function () use ($team, $user, $role): void {
            // Serializes concurrent removals and demotions in the same school.
            Team::query()->whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($role !== TeamRole::Admin && $team->isLastAdmin($user)) {
                throw new AuthorizationException(__('The last admin cannot be demoted.'));
            }

            $team->memberships()
                ->where('user_id', $user->id)
                ->firstOrFail()
                ->update(['role' => $role]);
        });
    }
}
