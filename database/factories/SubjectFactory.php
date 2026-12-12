<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CurriculumPart;
use App\Models\Subject;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
final class SubjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => fake()->unique()->words(2, true),
            'is_active' => true,
            'counts_for_approval' => true,
            'curriculum_part' => CurriculumPart::NationalBase,
        ];
    }
}
