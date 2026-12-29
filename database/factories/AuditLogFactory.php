<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
final class AuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => null,
            'ip_address' => fake()->ipv4(),
            'auditable_type' => 'team',
            'auditable_id' => fn (array $attributes): int => (int) $attributes['team_id'],
            'action' => AuditAction::SchoolCreated,
            'before' => null,
            'after' => ['name' => fake()->company()],
        ];
    }
}
