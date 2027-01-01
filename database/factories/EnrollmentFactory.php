<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EnrollmentOutcome;
use App\Enums\EnrollmentStatus;
use App\Enums\FailureReason;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Enrollment>
 */
final class EnrollmentFactory extends Factory
{
    /**
     * The closures run in order, each one seeing the attributes resolved before it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'student_id' => $this->createStudent(...),
            'classroom_id' => $this->createClassroom(...),
            'academic_year_id' => $this->resolveAcademicYear(...),
            'status' => EnrollmentStatus::Active,
            // Same calendar as the other factories: attendances and assessments are dated in 2026.
            'enrolled_on' => '2026-02-02',
        ];
    }

    public function forStudent(Student $student): static
    {
        return $this->state([
            'team_id' => $student->team_id,
            'student_id' => $student->id,
        ]);
    }

    /**
     * The academic year follows the classroom, as the composite foreign key requires.
     */
    public function forClassroom(Classroom $classroom): static
    {
        return $this->state([
            'team_id' => $classroom->team_id,
            'classroom_id' => $classroom->id,
        ]);
    }

    /**
     * An enrollment that ended (transferred, dropped or changed classroom), on the day it started.
     */
    public function left(EnrollmentStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'left_on' => $attributes['enrolled_on'],
        ]);
    }

    /**
     * An active enrollment with the year closed.
     */
    public function closed(EnrollmentOutcome $outcome, ?FailureReason $failureReason = null): static
    {
        return $this->state([
            'outcome' => $outcome,
            'calculated_outcome' => $outcome,
            'failure_reason' => $failureReason,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createStudent(array $attributes): int
    {
        return Student::factory()->create(['team_id' => $attributes['team_id']])->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createClassroom(array $attributes): int
    {
        return Classroom::factory()->create(['team_id' => $attributes['team_id']])->id;
    }

    /**
     * A plain query on purpose: the factory has no current school, and the team scope must not be skipped here.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function resolveAcademicYear(array $attributes): int
    {
        return (int) DB::table('classrooms')->where('id', $attributes['classroom_id'])->value('academic_year_id');
    }
}
