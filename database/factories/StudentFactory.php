<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Student;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
final class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'registration_number' => (string) fake()->unique()->numberBetween(100000, 999999),
            'full_name' => fake()->name(),
            // 4th to 9th grade: roughly 9 to 14 years old.
            'birth_date' => fake()->dateTimeBetween('-14 years', '-9 years'),
            'birthplace_city' => fake()->city(),
            'birthplace_state' => fake()->randomElement(['AL', 'BA', 'CE', 'PB', 'PE', 'SE', 'SP']),
            'nationality' => 'Brasileira',
            'birth_certificate_number' => fake()->numerify(str_repeat('#', 32)),
        ];
    }

    /**
     * `cpf` and `cpf_hash` come together (CHECK). The hash has the production shape (HMAC-SHA256, 64 hex)
     * until the real hasher exists.
     */
    public function withCpf(?string $cpf = null): static
    {
        $cpf ??= fake()->numerify('###########');

        return $this->state([
            'cpf' => $cpf,
            'cpf_hash' => hash_hmac('sha256', $cpf, (string) config('app.key')),
        ]);
    }
}
