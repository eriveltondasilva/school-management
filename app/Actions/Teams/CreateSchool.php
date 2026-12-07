<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateSchool
{
    public function __construct(
        private CreateTeam $createTeam,
        private CreateInvitation $createInvitation,
        private SendInvitation $sendInvitation,
    ) {}

    public function handle(User $superAdmin, string $name, string $adminEmail): Team
    {
        $invitation = DB::transaction(function () use ($superAdmin, $name, $adminEmail) {
            $team = $this->createTeam->handle($name);

            return $this->createInvitation->handle($team, $adminEmail, TeamRole::Admin, $superAdmin);
        });

        // Sent after the commit so the queued mail never points at a rolled-back invitation.
        $this->sendInvitation->handle($invitation);

        return $invitation->team;
    }
}
