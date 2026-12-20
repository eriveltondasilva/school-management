<?php

declare(strict_types=1);

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Transferred = 'transferred';
    case Dropped = 'dropped';
    case ChangedClassroom = 'changed_classroom';
}
