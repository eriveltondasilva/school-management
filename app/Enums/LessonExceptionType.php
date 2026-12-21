<?php

declare(strict_types=1);

namespace App\Enums;

enum LessonExceptionType: string
{
    case Cancelled = 'cancelled';
    case Substituted = 'substituted';
    case Extra = 'extra';
}
