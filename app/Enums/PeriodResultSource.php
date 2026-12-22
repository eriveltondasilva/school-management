<?php

declare(strict_types=1);

namespace App\Enums;

enum PeriodResultSource: string
{
    case Calculated = 'calculated';
    case Imported = 'imported';
    case CarriedOver = 'carried_over';
    case Exempt = 'exempt';
}
