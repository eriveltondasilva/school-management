<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;

final class CreateInvitation
{
    public const int VALID_DAYS = 3;

    public function handle(Team $team, string $email, TeamRole $role, User $inviter): TeamInvitation
    {
        return $team->invitations()->create([
            'email' => $email,
            'role' => $role,
            'invited_by' => $inviter->id,
            'expires_at' => now()->addDays(self::VALID_DAYS),
        ]);
    }
}
