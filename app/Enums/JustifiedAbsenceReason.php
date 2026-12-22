<?php

declare(strict_types=1);

namespace App\Enums;

enum JustifiedAbsenceReason: string
{
    case Health = 'health';
    case Bereavement = 'bereavement';
    case Religious = 'religious';
    case SchoolActivity = 'school_activity';
    case Family = 'family';
    case Other = 'other';
}
