<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Support\CurrentTeam;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

final class EnsureTeamMembership
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $minimumRole = null): Response
    {
        [$user, $team] = [$request->user(), $this->team($request)];

        abort_if(! $user || ! $team || ! $user->belongsToTeam($team), 403);

        $this->ensureTeamMemberHasRequiredRole($user, $team, $minimumRole);

        // Covers both the current_team and team route parameters.
        app(CurrentTeam::class)->set($team);

        if ($request->route('current_team')) {
            $this->useTeamForThisRequest($user, $team);
        }

        return $next($request);
    }

    /**
     * Resolve the current team from the route for this request only.
     *
     * It is never persisted: two tabs on different schools would overwrite each
     * other's current_team_id and later writes could land in the wrong school.
     */
    private function useTeamForThisRequest(User $user, Team $team): void
    {
        $user->setAttribute('current_team_id', $team->id);
        $user->syncOriginalAttribute('current_team_id');
        $user->setRelation('currentTeam', $team);

        URL::defaults(['current_team' => $team->slug, 'team' => $team->slug]);
    }

    /**
     * Ensure the given user has at least the given role, if applicable.
     */
    private function ensureTeamMemberHasRequiredRole(User $user, Team $team, ?string $minimumRole): void
    {
        if ($minimumRole === null) {
            return;
        }

        $role = $user->teamRole($team);

        $requiredRole = TeamRole::tryFrom($minimumRole);

        abort_if(
            $requiredRole === null ||
            $role === null ||
            ! $role->isAtLeast($requiredRole),
            403,
        );
    }

    /**
     * Get the team associated with the request.
     */
    private function team(Request $request): ?Team
    {
        $team = $request->route('current_team') ?? $request->route('team');

        if (is_string($team)) {
            $team = Team::where('slug', $team)->first();
        }

        return $team;
    }
}
