<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\MissingCurrentTeamException;
use App\Models\Team;
use Closure;
use Illuminate\Container\Attributes\Singleton;

/**
 * Holds the team (school) of the current request, job or command.
 * Bound as a singleton in AppServiceProvider.
 */
#[Singleton]
final class CurrentTeam
{
    private ?int $teamId = null;

    public function set(Team|int $team): void
    {
        $this->teamId = $team instanceof Team ? $team->id : $team;
    }

    public function id(): ?int
    {
        return $this->teamId;
    }

    public function idOrFail(): int
    {
        return $this->teamId ?? throw MissingCurrentTeamException::noTeamSet();
    }

    public function clear(): void
    {
        $this->teamId = null;
    }

    /**
     * Runs the callback as the given team and restores the previous one afterwards.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runAs(Team|int $team, Closure $callback): mixed
    {
        $previous = $this->teamId;

        $this->set($team);

        try {
            return $callback();
        } finally {
            $this->teamId = $previous;
        }
    }
}
