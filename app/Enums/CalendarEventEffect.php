<?php

declare(strict_types=1);

namespace App\Enums;

enum CalendarEventEffect: string
{
    case None = 'none';
    case NonInstructional = 'non_instructional';
    case Instructional = 'instructional';
}
