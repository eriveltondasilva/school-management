<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
final class GuardianFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'student_id' => $this->createStudent(...),
            'name' => fake()->name(),
            'relationship' => fake()->randomElement(['Mãe', 'Pai', 'Avó', 'Avô', 'Tia', 'Tio']),
            'phone' => fake()->numerify('(##) 9####-####'),
            'position' => 1,
            'is_affiliation' => false,
        ];
    }

    /**
     * Sets the school together with the student, because the composite foreign key requires the same one.
     */
    public function forStudent(Student $student): static
    {
        return $this->state([
            'team_id' => $student->team_id,
            'student_id' => $student->id,
        ]);
    }

    public function affiliation(int $position): static
    {
        return $this->state([
            'is_affiliation' => true,
            'position' => $position,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createStudent(array $attributes): int
    {
        return Student::factory()->create(['team_id' => $attributes['team_id']])->id;
    }
}
