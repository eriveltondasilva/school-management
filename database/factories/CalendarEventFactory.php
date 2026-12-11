<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CalendarEventEffect;
use App\Enums\CalendarEventType;
use App\Models\AcademicYear;
use App\Models\CalendarEvent;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEvent>
 */
final class CalendarEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'academic_year_id' => fn (array $attributes) => AcademicYear::factory()->create(['team_id' => $attributes['team_id']])->id,
            'classroom_id' => null,
            'title' => fake()->sentence(3),
            'type' => CalendarEventType::Event,
            'start_date' => '2026-02-02',
            'end_date' => '2026-02-02',
            'effect' => CalendarEventEffect::None,
            'follows_weekday' => null,
            'created_by' => User::factory(),
        ];
    }

    public function on(string $date): static
    {
        return $this->state(['start_date' => $date, 'end_date' => $date]);
    }

    public function holiday(): static
    {
        return $this->state([
            'type' => CalendarEventType::Holiday,
            'effect' => CalendarEventEffect::NonInstructional,
        ]);
    }

    public function makeupDay(?int $followsWeekday = null): static
    {
        return $this->state([
            'type' => CalendarEventType::MakeupDay,
            'effect' => CalendarEventEffect::Instructional,
            'follows_weekday' => $followsWeekday,
        ]);
    }
}
