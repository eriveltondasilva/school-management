<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => self::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            /* @chisel-2fa */
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            /* @end-chisel-2fa */
        ];
    }

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterCreating(function ($user): void {
            // A super admin lives outside any school.
            if ($user->is_super_admin) {
                return;
            }

            $team = Team::factory()->create([
                'name' => $user->name."'s School",
            ]);

            $team->members()->attach($user, [
                'role' => TeamRole::Admin->value,
            ]);

            $user->switchTeam($team);
        });
    }

    /**
     * Also make the user a teacher in an existing school.
     */
    public function teacherIn(int $teamId): static
    {
        return $this->memberOf($teamId, TeamRole::Teacher);
    }

    /**
     * Also make the user an admin of an existing school.
     */
    public function adminIn(int $teamId): static
    {
        return $this->memberOf($teamId, TeamRole::Admin);
    }

    /**
     * Indicate that the user is a platform-wide super admin.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_super_admin' => true,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /* @chisel-2fa */
    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
    /* @end-chisel-2fa */

    private function memberOf(int $teamId, TeamRole $role): static
    {
        return $this->afterCreating(function (User $user) use ($teamId, $role): void {
            Team::query()->findOrFail($teamId)->members()->attach($user, [
                'role' => $role->value,
            ]);
        });
    }
}
