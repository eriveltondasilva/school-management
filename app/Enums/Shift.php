<?php

declare(strict_types=1);

namespace App\Enums;

enum Shift: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Evening = 'evening';
    case FullTime = 'full_time';
}
