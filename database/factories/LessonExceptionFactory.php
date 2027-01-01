<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LessonExceptionType;
use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\LessonException;
use App\Models\Team;
use App\Models\User;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonException>
 */
final class LessonExceptionFactory extends Factory
{
    use CreatesSchoolMembers;

    /**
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
            'date' => '2026-03-02',
            /** @param  array<string, mixed>  $attributes */
            'subject_id' => fn (array $attributes): int => ClassroomSubject::factory()
                ->create(['team_id' => $attributes['team_id'], 'classroom_id' => $attributes['classroom_id']])
                ->subject_id,
            'lesson_number' => 1,
            'type' => LessonExceptionType::Cancelled,
            'substitute_user_id' => null,
            'reason' => null,
            'created_by' => $this->createAdmin(...),
        ];
    }

    public function cancelled(): static
    {
        return $this->state(['type' => LessonExceptionType::Cancelled, 'substitute_user_id' => null]);
    }

    public function extra(): static
    {
        return $this->state(['type' => LessonExceptionType::Extra, 'substitute_user_id' => null]);
    }

    public function substituted(User|int|null $substitute = null): static
    {
        return $this->state([
            'type' => LessonExceptionType::Substituted,
            'substitute_user_id' => match (true) {
                $substitute instanceof User => $substitute->id,
                $substitute === null => $this->createTeacher(...),
                default => $substitute,
            },
        ]);
    }
}
