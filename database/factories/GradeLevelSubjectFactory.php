<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GradeLevel;
use App\Models\GradeLevelSubject;
use App\Models\Subject;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeLevelSubject>
 */
final class GradeLevelSubjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            // Grade levels are seeded by their migration.
            'grade_level_id' => fn (): int => GradeLevel::query()->where('position', 6)->firstOrFail()->id,
            'subject_id' => fn (array $attributes): int => Subject::factory()->create(['team_id' => $attributes['team_id']])->id,
            'annual_hours' => 80,
        ];
    }
}
