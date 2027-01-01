<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\EnrollmentPeriodRemark;
use App\Models\Team;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Database\Factories\Concerns\ResolvesAcademicPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<EnrollmentPeriodRemark>
 */
final class EnrollmentPeriodRemarkFactory extends Factory
{
    use CreatesSchoolMembers, ResolvesAcademicPeriod;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'enrollment_id' => fn (array $attributes): int => Enrollment::factory()->create(['team_id' => $attributes['team_id']])->id,
            'academic_period_id' => fn (array $attributes): int => $this->academicPeriodIdFor(
                (int) $attributes['team_id'],
                (int) DB::table('enrollments')->where('id', $attributes['enrollment_id'])->value('classroom_id'),
            ),
            'text' => fake()->paragraph(),
            'written_by' => $this->createTeacher(...),
        ];
    }
}
