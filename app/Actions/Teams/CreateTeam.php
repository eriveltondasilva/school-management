<?php

namespace App\Actions\Teams;

use App\Models\Team;

class CreateTeam
{
    /**
     * Create a new school. Members join later through invitations.
     */
    public function handle(string $name): Team
    {
        return Team::create(['name' => $name]);
    }
}
