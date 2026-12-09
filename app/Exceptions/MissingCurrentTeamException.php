<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class MissingCurrentTeamException extends RuntimeException
{
    public static function noTeamSet(): self
    {
        return new self('No current team is set. Use CurrentTeam::set() or CurrentTeam::runAs() before touching school data.');
    }
}
