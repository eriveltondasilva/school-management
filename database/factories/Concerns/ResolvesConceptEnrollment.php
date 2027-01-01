<?php

declare(strict_types=1);

namespace Database\Factories\Concerns;

use App\Enums\GradingSchemeType;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\GradingScheme;
use App\Models\GradingSchemeConcept;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * A concept result must use a concept of the scheme of the student's classroom.
 */
trait ResolvesConceptEnrollment
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createConceptEnrollment(array $attributes): int
    {
        $teamId = (int) $attributes['team_id'];
        $gradingScheme = GradingScheme::factory()->concept()->create(['team_id' => $teamId]);
        $classroom = Classroom::factory()->create(['team_id' => $teamId, 'grading_scheme_id' => $gradingScheme->id]);

        return Enrollment::factory()->create(['team_id' => $teamId, 'classroom_id' => $classroom->id])->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function resolveConcept(array $attributes): int
    {
        $gradingScheme = DB::table('enrollments')
            ->join('classrooms', 'classrooms.id', '=', 'enrollments.classroom_id')
            ->join('grading_schemes', 'grading_schemes.id', '=', 'classrooms.grading_scheme_id')
            ->where('enrollments.id', $attributes['enrollment_id'])
            ->first(['grading_schemes.id', 'grading_schemes.type']);

        if ($gradingScheme?->type !== GradingSchemeType::Concept->value) {
            throw new LogicException('A concept result needs an enrollment in a classroom with a concept scheme.');
        }

        return (int) (DB::table('grading_scheme_concepts')->where('grading_scheme_id', $gradingScheme->id)->orderBy('position')->value('id')
            ?? GradingSchemeConcept::factory()->create([
                'team_id' => $attributes['team_id'],
                'grading_scheme_id' => $gradingScheme->id,
            ])->id);
    }
}
