<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Database\Factories\TimetableEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $timetable_id
 * @property int $classroom_id
 * @property int $weekday ISO weekday, 1 (Monday) to 7 (Sunday).
 * @property int $lesson_slot_id
 * @property int $subject_id
 */
#[Fillable(['timetable_id', 'classroom_id', 'weekday', 'lesson_slot_id', 'subject_id'])]
final class TimetableEntry extends Model
{
    /** @use HasFactory<TimetableEntryFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<ClassroomTimetable, $this>
     */
    public function timetable(): BelongsTo
    {
        return $this->belongsTo(ClassroomTimetable::class, 'timetable_id');
    }

    /**
     * @return BelongsTo<LessonSlot, $this>
     */
    public function lessonSlot(): BelongsTo
    {
        return $this->belongsTo(LessonSlot::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }
}
