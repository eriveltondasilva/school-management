<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\Subject;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassroomSubject>
 */
final class ClassroomSubjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'classroom_id' => fn (array $attributes): int => Classroom::factory()->create(['team_id' => $attributes['team_id']])->id,
            'subject_id' => fn (array $attributes): int => Subject::factory()->create(['team_id' => $attributes['team_id']])->id,
            'counts_for_approval' => true,
            'annual_hours' => 80,
        ];
    }
}
