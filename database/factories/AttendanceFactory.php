<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Enums\JustifiedAbsenceReason;
use App\Models\Attendance;
use App\Models\ClassroomSubject;
use App\Models\Enrollment;
use App\Models\Team;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Attendance>
 */
final class AttendanceFactory extends Factory
{
    use CreatesSchoolMembers;

    /**
     * A present student in a daily roll call.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'enrollment_id' => fn (array $attributes): int => Enrollment::factory()->create(['team_id' => $attributes['team_id']])->id,
            'classroom_id' => fn (array $attributes): int => DB::table('enrollments')->where('id', $attributes['enrollment_id'])->value('classroom_id'),
            'date' => '2026-03-02',
            'status' => AttendanceStatus::Present,
            'justified_reason' => null,
            'subject_id' => null,
            'lesson_number' => null,
            'recorded_by' => $this->createTeacher(...),
        ];
    }

    public function perLesson(int $lessonNumber = 1): static
    {
        return $this->state(fn (): array => [
            'subject_id' => fn (array $attributes): int => ClassroomSubject::factory()->create([
                'team_id' => $attributes['team_id'],
                'classroom_id' => $attributes['classroom_id'],
            ])->subject_id,
            'lesson_number' => $lessonNumber,
        ]);
    }

    public function justified(JustifiedAbsenceReason $reason = JustifiedAbsenceReason::Health): static
    {
        return $this->state(fn (): array => [
            'status' => AttendanceStatus::Justified,
            'justified_reason' => $reason,
        ]);
    }
}
