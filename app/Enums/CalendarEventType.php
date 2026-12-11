<?php

declare(strict_types=1);

namespace App\Enums;

enum CalendarEventType: string
{
    case Holiday = 'holiday';
    case Recess = 'recess';
    case MakeupDay = 'makeup_day';
    case Event = 'event';
    case Meeting = 'meeting';
}
