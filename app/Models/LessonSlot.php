<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Shift;
use App\Models\Concerns\BelongsToTeam;
use Database\Factories\LessonSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $team_id
 * @property Shift $shift
 * @property int $lesson_number
 * @property string $starts_at Time of day as PostgreSQL returns it ("07:30:00").
 * @property string $ends_at Time of day as PostgreSQL returns it ("08:20:00").
 */
#[Fillable(['shift', 'lesson_number', 'starts_at', 'ends_at'])]
final class LessonSlot extends Model
{
    /** @use HasFactory<LessonSlotFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shift' => Shift::class,
            'lesson_number' => 'integer',
        ];
    }
}
