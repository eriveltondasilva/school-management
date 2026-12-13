<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AttendanceMode;
use App\Enums\Shift;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\GradeLevel;
use App\Models\GradingScheme;
use App\Models\Team;
use App\Models\User;
use App\Support\CurrentTeam;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
final class ClassroomFactory extends Factory
{
    /**
     * A final-stage classroom (per lesson). Use daily() for the early years.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'academic_year_id' => fn (array $attributes): int => $this->academicYearId((int) $attributes['team_id']),
            'grade_level_id' => fn (): int => $this->gradeLevelId(6),
            'name' => fake()->unique()->numerify('Turma ###'),
            'shift' => Shift::Morning,
            'grading_scheme_id' => fn (array $attributes): int => GradingScheme::factory()->create(['team_id' => $attributes['team_id']])->id,
            'attendance_mode' => AttendanceMode::PerLesson,
            'homeroom_teacher_id' => null,
        ];
    }

    public function daily(): static
    {
        return $this->state([
            'grade_level_id' => fn (): int => $this->gradeLevelId(4),
            'attendance_mode' => AttendanceMode::Daily,
            'homeroom_teacher_id' => fn (array $attributes): int => User::factory()->teacherIn((int) $attributes['team_id'])->create()->id,
        ]);
    }

    // Reused because a school has a single academic year per calendar year.
    private function academicYearId(int $teamId): int
    {
        return app(CurrentTeam::class)->runAs($teamId, fn (): int => AcademicYear::query()->where('year', 2026)->value('id')
            ?? AcademicYear::factory()->create(['team_id' => $teamId])->id);
    }

    private function gradeLevelId(int $position): int
    {
        return GradeLevel::query()->where('position', $position)->firstOrFail()->id;
    }
}
