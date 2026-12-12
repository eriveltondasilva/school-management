<?php

declare(strict_types=1);

namespace App\Enums;

enum AnnualMethod: string
{
    case SimpleAverage = 'simple_average';
    case WeightedAverage = 'weighted_average';
}
