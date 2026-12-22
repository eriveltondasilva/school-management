<?php

declare(strict_types=1);

namespace App\Enums;

enum AssessmentType: string
{
    case Regular = 'regular';
    case PeriodRecovery = 'period_recovery';
    case FinalRecovery = 'final_recovery';
}
