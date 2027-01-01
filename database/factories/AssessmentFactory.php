<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AssessmentType;
use App\Models\AcademicPeriod;
use App\Models\Assessment;
use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\Team;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Assessment>
 */
final class AssessmentFactory extends Factory
{
    use CreatesSchoolMembers;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'classroom_id' => fn (array $attributes): int => Classroom::factory()->create(['team_id' => $attributes['team_id']])->id,
            'subject_id' => fn (array $attributes): int => ClassroomSubject::factory()->create([
                'team_id' => $attributes['team_id'],
                'classroom_id' => $attributes['classroom_id'],
            ])->subject_id,
            // Reuses a period of the year: two new periods would overlap.
            'academic_period_id' => function (array $attributes): int {
                $academicYearId = DB::table('classrooms')->where('id', $attributes['classroom_id'])->value('academic_year_id');

                return DB::table('academic_periods')->where('academic_year_id', $academicYearId)->orderBy('position')->value('id')
                    ?? AcademicPeriod::factory()->create([
                        'team_id' => $attributes['team_id'],
                        'academic_year_id' => $academicYearId,
                    ])->id;
            },
            'date' => fn (array $attributes): string => DB::table('academic_periods')
                ->where('id', $attributes['academic_period_id'])
                ->value('start_date') ?? '2026-12-10',
            'weight' => '1.00',
            'type' => AssessmentType::Regular,
            'created_by' => $this->createTeacher(...),
        ];
    }

    public function periodRecovery(): static
    {
        return $this->state(fn (): array => ['type' => AssessmentType::PeriodRecovery]);
    }

    public function finalRecovery(): static
    {
        return $this->state(fn (): array => [
            'type' => AssessmentType::FinalRecovery,
            'academic_period_id' => null,
        ]);
    }
}
