<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassroomPeriodClosure;
use App\Models\Team;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Database\Factories\Concerns\ResolvesAcademicPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassroomPeriodClosure>
 */
final class ClassroomPeriodClosureFactory extends Factory
{
    use CreatesSchoolMembers, ResolvesAcademicPeriod;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'classroom_id' => fn (array $attributes): int => Classroom::factory()->create(['team_id' => $attributes['team_id']])->id,
            'academic_period_id' => fn (array $attributes): int => $this->academicPeriodIdFor(
                (int) $attributes['team_id'],
                (int) $attributes['classroom_id'],
            ),
            'closed_at' => '2026-04-20 12:00:00',
            'closed_by' => $this->createAdmin(...),
        ];
    }
}
