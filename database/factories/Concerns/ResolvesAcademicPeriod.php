<?php

declare(strict_types=1);

namespace Database\Factories\Concerns;

use App\Models\AcademicPeriod;
use Illuminate\Support\Facades\DB;

trait ResolvesAcademicPeriod
{
    // Reuses a period of the classroom's year: two new periods would overlap.
    private function academicPeriodIdFor(int $teamId, int $classroomId): int
    {
        $academicYearId = (int) DB::table('classrooms')->where('id', $classroomId)->value('academic_year_id');

        return (int) (DB::table('academic_periods')->where('academic_year_id', $academicYearId)->orderBy('position')->value('id')
            ?? AcademicPeriod::factory()->create(['team_id' => $teamId, 'academic_year_id' => $academicYearId])->id);
    }
}
