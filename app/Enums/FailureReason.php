<?php

declare(strict_types=1);

namespace App\Enums;

enum FailureReason: string
{
    case Attendance = 'attendance';
    case Grades = 'grades';
    case Both = 'both';
}
