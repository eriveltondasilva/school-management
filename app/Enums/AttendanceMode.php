<?php

declare(strict_types=1);

namespace App\Enums;

enum AttendanceMode: string
{
    case Daily = 'daily';
    case PerLesson = 'per_lesson';

    public static function defaultFor(GradeLevelStage $stage): self
    {
        return match ($stage) {
            GradeLevelStage::Early => self::Daily,
            GradeLevelStage::Final => self::PerLesson,
        };
    }
}
