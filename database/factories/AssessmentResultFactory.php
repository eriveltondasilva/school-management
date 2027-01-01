<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Enrollment;
use App\Models\Team;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<AssessmentResult>
 */
final class AssessmentResultFactory extends Factory
{
    use CreatesSchoolMembers;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'assessment_id' => fn (array $attributes): int => Assessment::factory()->create(['team_id' => $attributes['team_id']])->id,
            'classroom_id' => fn (array $attributes): int => DB::table('assessments')->where('id', $attributes['assessment_id'])->value('classroom_id'),
            'enrollment_id' => fn (array $attributes): int => Enrollment::factory()->create([
                'team_id' => $attributes['team_id'],
                'classroom_id' => $attributes['classroom_id'],
                'academic_year_id' => DB::table('classrooms')->where('id', $attributes['classroom_id'])->value('academic_year_id'),
            ])->id,
            'score' => '7.00',
            'concept_id' => null,
            'excused' => false,
            'recorded_by' => $this->createTeacher(...),
        ];
    }

    public function excused(): static
    {
        return $this->state(fn (): array => ['score' => null, 'excused' => true]);
    }
}
