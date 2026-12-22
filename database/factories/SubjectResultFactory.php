<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ClassroomSubject;
use App\Models\Enrollment;
use App\Models\GradingSchemeConcept;
use App\Models\SubjectResult;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<SubjectResult>
 */
final class SubjectResultFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'enrollment_id' => fn (array $attributes): int => Enrollment::factory()->create(['team_id' => $attributes['team_id']])->id,
            'subject_id' => fn (array $attributes): int => ClassroomSubject::factory()->create([
                'team_id' => $attributes['team_id'],
                'classroom_id' => DB::table('enrollments')->where('id', $attributes['enrollment_id'])->value('classroom_id'),
            ])->subject_id,
            'annual_average' => '7.00',
            'final_recovery_score' => null,
            'final_score' => '7.00',
            'concept_id' => null,
            'recorded_by' => null,
            'closed_at' => '2026-12-18 12:00:00',
        ];
    }

    public function concept(): static
    {
        return $this->state(fn (): array => [
            'annual_average' => null,
            'final_score' => null,
            'concept_id' => fn (array $attributes): int => GradingSchemeConcept::factory()->create(['team_id' => $attributes['team_id']])->id,
            'recorded_by' => User::factory(),
        ]);
    }

    public function conceptDraft(): static
    {
        return $this->concept()->state(fn (): array => ['closed_at' => null]);
    }
}
