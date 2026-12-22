<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AnnualMethod;
use App\Enums\AveragingMethod;
use App\Enums\GradingSchemeType;
use App\Models\GradingScheme;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingScheme>
 */
final class GradingSchemeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'name' => fake()->unique()->words(2, true),
            'type' => GradingSchemeType::Numeric,
            'scale_min' => '0.00',
            'scale_max' => '10.00',
            'passing_score' => '6.00',
            'averaging_method' => AveragingMethod::Arithmetic,
            'annual_method' => AnnualMethod::SimpleAverage,
            'decimal_places' => 1,
            'minimum_attendance_percentage' => 75,
            'justified_absences_count_as_absence' => true,
            'period_recovery_enabled' => false,
            'final_recovery_enabled' => false,
            'period_recovery_method' => null,
            'final_recovery_method' => null,
        ];
    }

    public function concept(): static
    {
        return $this->state([
            'type' => GradingSchemeType::Concept,
            'scale_min' => null,
            'scale_max' => null,
            'passing_score' => null,
            'averaging_method' => null,
            'annual_method' => null,
            'decimal_places' => null,
        ]);
    }
}
