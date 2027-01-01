<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassroomTimetable;
use App\Models\Team;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassroomTimetable>
 */
final class ClassroomTimetableFactory extends Factory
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
            'valid_from' => '2026-02-02',
            'valid_until' => null,
            'created_by' => $this->createAdmin(...),
        ];
    }
}
