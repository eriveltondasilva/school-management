<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PeriodResultSource;
use App\Models\ClassroomSubject;
use App\Models\Enrollment;
use App\Models\GradingSchemeConcept;
use App\Models\PeriodResult;
use App\Models\Team;
use App\Models\User;
use Database\Factories\Concerns\ResolvesAcademicPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<PeriodResult>
 */
final class PeriodResultFactory extends Factory
{
    use ResolvesAcademicPeriod;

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
            'academic_period_id' => fn (array $attributes): int => $this->academicPeriodIdFor(
                (int) $attributes['team_id'],
                (int) DB::table('enrollments')->where('id', $attributes['enrollment_id'])->value('classroom_id'),
            ),
            'source' => PeriodResultSource::Calculated,
            'original_source' => null,
            'average' => '7.00',
            'recovery_score' => null,
            'score' => '7.00',
            'concept_id' => null,
            'recorded_by' => null,
            'imported_by' => null,
            'closed_at' => '2026-04-20 12:00:00',
        ];
    }

    public function concept(): static
    {
        return $this->state(fn (): array => [
            'average' => null,
            'score' => null,
            'concept_id' => fn (array $attributes): int => GradingSchemeConcept::factory()->create(['team_id' => $attributes['team_id']])->id,
            'recorded_by' => User::factory(),
        ]);
    }

    public function conceptDraft(): static
    {
        return $this->concept()->state(fn (): array => ['closed_at' => null]);
    }

    public function imported(): static
    {
        return $this->state(fn (): array => [
            'source' => PeriodResultSource::Imported,
            'average' => null,
            'imported_by' => User::factory(),
        ]);
    }

    public function exempt(): static
    {
        return $this->state(fn (): array => [
            'source' => PeriodResultSource::Exempt,
            'average' => null,
            'score' => null,
        ]);
    }

    /**
     * Apply it after the state that sets the original source.
     */
    public function carriedOver(): static
    {
        return $this->state(fn (array $attributes): array => [
            'original_source' => $attributes['source'],
            'source' => PeriodResultSource::CarriedOver,
        ]);
    }
}
