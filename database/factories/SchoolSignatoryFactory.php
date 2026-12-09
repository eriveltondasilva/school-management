<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SchoolSignatory;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolSignatory>
 */
final class SchoolSignatoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'position' => fake()->randomElement(['Diretor(a)', 'Secretário(a)', 'Coordenador(a)']),
            'name' => fake()->name(),
            'registration_number' => fake()->numerify('########'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
