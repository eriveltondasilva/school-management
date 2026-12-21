<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Shift;
use App\Models\LessonSlot;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonSlot>
 */
final class LessonSlotFactory extends Factory
{
    private const LESSON_MINUTES = 50;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'shift' => Shift::Morning,
            'lesson_number' => 1,
            ...self::timesOfLesson(1),
        ];
    }

    /**
     * Sets the lesson number and the matching times (50 minutes each, from 07:00).
     * Several slots of the same school and shift need different numbers.
     */
    public function lesson(int $lessonNumber): static
    {
        return $this->state(fn (): array => [
            'lesson_number' => $lessonNumber,
            ...self::timesOfLesson($lessonNumber),
        ]);
    }

    /**
     * @return array{starts_at: string, ends_at: string}
     */
    private static function timesOfLesson(int $lessonNumber): array
    {
        $startsAt = CarbonImmutable::createFromTime(7, 0, 0)->addMinutes(($lessonNumber - 1) * self::LESSON_MINUTES);

        return [
            'starts_at' => $startsAt->format('H:i:s'),
            'ends_at' => $startsAt->addMinutes(self::LESSON_MINUTES)->format('H:i:s'),
        ];
    }
}
