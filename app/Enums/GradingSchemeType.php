<?php

declare(strict_types=1);

namespace App\Enums;

enum GradingSchemeType: string
{
    case Numeric = 'numeric';
    case Concept = 'concept';
}
