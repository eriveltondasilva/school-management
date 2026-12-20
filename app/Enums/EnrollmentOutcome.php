<?php

declare(strict_types=1);

namespace App\Enums;

enum EnrollmentOutcome: string
{
    case Approved = 'approved';
    case Failed = 'failed';
    case Pending = 'pending';
}
