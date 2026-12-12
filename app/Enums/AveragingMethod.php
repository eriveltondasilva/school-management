<?php

declare(strict_types=1);

namespace App\Enums;

enum AveragingMethod: string
{
    case Arithmetic = 'arithmetic';
    case Weighted = 'weighted';
}
