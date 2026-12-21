<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\ClassroomTimetable;
use App\Models\LessonSlot;
use App\Models\Team;
use App\Models\TimetableEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimetableEntry>
 */
final class TimetableEntryFactory extends Factory
{
    /**
     * Order matters: each closure reads the attributes resolved before it, so the
     * timetable, the slot and the subject all end up in the same school and classroom.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            /** @param  array<string, mixed>  $attributes */
            'classroom_id' => fn (array $attributes): int => Classroom::factory()
                ->create(['team_id' => $attributes['team_id']])
                ->id,
            /** @param  array<string, mixed>  $attributes */
            'timetable_id' => fn (array $attributes): int => ClassroomTimetable::factory()
                ->create(['team_id' => $attributes['team_id'], 'classroom_id' => $attributes['classroom_id']])
                ->id,
            'weekday' => 1,
            /** @param  array<string, mixed>  $attributes */
            'lesson_slot_id' => fn (array $attributes): int => LessonSlot::factory()
                ->create(['team_id' => $attributes['team_id']])
                ->id,
            /** @param  array<string, mixed>  $attributes */
            'subject_id' => fn (array $attributes): int => ClassroomSubject::factory()
                ->create(['team_id' => $attributes['team_id'], 'classroom_id' => $attributes['classroom_id']])
                ->subject_id,
        ];
    }
}
