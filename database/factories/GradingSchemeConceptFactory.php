<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GradingScheme;
use App\Models\GradingSchemeConcept;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingSchemeConcept>
 */
final class GradingSchemeConceptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'grading_scheme_id' => fn (array $attributes) => GradingScheme::factory()->concept()->create(['team_id' => $attributes['team_id']])->id,
            'name' => fake()->unique()->words(2, true),
            'position' => fake()->unique()->numberBetween(1, 30000),
            'is_passing_threshold' => false,
        ];
    }

    public function forScheme(GradingScheme $gradingScheme): static
    {
        return $this->state([
            'team_id' => $gradingScheme->team_id,
            'grading_scheme_id' => $gradingScheme->id,
        ]);
    }

    public function passingThreshold(): static
    {
        return $this->state(['is_passing_threshold' => true]);
    }
}
