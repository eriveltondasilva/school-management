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

        $team = $this->findTeam($request);

        // A user without a school lands on /dashboard, which lists the pending invitations.
        if ($team === null) {
            return route('home.redirect', absolute: false);
        }

        URL::defaults(['current_team' => $team->slug]);

        return "/{$team->slug}{$redirect}";
    }

    protected function findTeam(Request $request): ?Team
    {
        $user = $request->user();

        abort_if(! $user, 403);

        return $user->currentTeam ?? $user->fallbackTeam();
    }
}
