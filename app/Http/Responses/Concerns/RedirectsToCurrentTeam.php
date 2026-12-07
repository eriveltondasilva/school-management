<?php

declare(strict_types=1);

namespace App\Http\Responses\Concerns;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

trait RedirectsToCurrentTeam
{
    protected function redirectPathForCurrentTeam(Request $request, string $redirect): string
    {
        // A super admin belongs to no school, so the post-login landing page is the platform area.
        if ($request->user()?->is_super_admin) {
            return route('admin.schools.index', absolute: false);
        }

        $team = $this->currentTeam($request);

        URL::defaults(['current_team' => $team->slug]);

        return "/{$team->slug}{$redirect}";
    }

    protected function currentTeam(Request $request): Team
    {
        $user = $request->user();

        abort_if(! $user, 403);

        $team = $user->currentTeam ?? $user->fallbackTeam();

        abort_if(! $team, 403);

        return $team;
    }
}
