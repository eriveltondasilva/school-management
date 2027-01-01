<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\IssuedDocumentType;
use App\Models\AcademicPeriod;
use App\Models\Enrollment;
use App\Models\IssuedDocument;
use App\Models\Student;
use App\Models\Team;
use Database\Factories\Concerns\CreatesSchoolMembers;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<IssuedDocument>
 */
final class IssuedDocumentFactory extends Factory
{
    use CreatesSchoolMembers;

    /**
     * A transcript. Use reportCard() for a report card.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'type' => IssuedDocumentType::Transcript,
            'student_id' => $this->createStudent(...),
            'enrollment_id' => null,
            'academic_period_id' => null,
            'issued_by' => $this->createAdmin(...),
            'issued_at' => now(),
            'snapshot' => ['school' => ['name' => fake()->company()], 'signatories' => []],
            'file_path' => 'documents/'.fake()->uuid().'.pdf',
        ];
    }

    /**
     * Annual when no period is given. The period must be of the enrollment's academic year.
     */
    public function reportCard(Enrollment $enrollment, ?AcademicPeriod $period = null): static
    {
        // Read from the table: the factory may run without a current school.
        $row = DB::table('enrollments')->where('id', $enrollment->getKey())->first(['team_id', 'student_id']);

        return $this->state([
            'type' => IssuedDocumentType::ReportCard,
            'team_id' => $row?->team_id,
            'student_id' => $row?->student_id,
            'enrollment_id' => $enrollment->getKey(),
            'academic_period_id' => $period?->getKey(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createStudent(array $attributes): int
    {
        return Student::factory()->create(['team_id' => $attributes['team_id']])->id;
    }
}
