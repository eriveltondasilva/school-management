<?php

declare(strict_types=1);

namespace App\Enums;

enum RecoveryMethod: string
{
    case ReplaceIfHigher = 'replace_if_higher';
    case Average = 'average';
    case Replace = 'replace';
}
