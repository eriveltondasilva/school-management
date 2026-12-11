<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicPeriod>
 */
final class AcademicPeriodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'academic_year_id' => fn (array $attributes) => AcademicYear::factory()->create(['team_id' => $attributes['team_id']])->id,
            'name' => '1º bimestre',
            'start_date' => '2026-02-02',
            'end_date' => '2026-04-17',
            'position' => 1,
            'weight' => 1,
        ];
    }
}
