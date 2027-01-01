<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\ClassroomPeriodClosure;
use App\Models\ClassroomTimetable;
use App\Models\EnrollmentPeriodRemark;
use App\Models\IssuedDocument;
use App\Models\LessonException;
use App\Models\PeriodResult;
use App\Models\SubjectResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

function expectSchoolRole(Model $record, string $column, TeamRole $role): void
{
    $actualRole = DB::table('team_members')
        ->where('team_id', $record->getAttribute('team_id'))
        ->where('user_id', $record->getAttribute($column))
        ->value('role');

    expect($actualRole)->toBe($role->value);
}

test('the author of a school record belongs to its school', function (string $model, string $column, TeamRole $role): void {
    expectSchoolRole($model::factory()->create(), $column, $role);
})->with([
    'attendance' => [Attendance::class, 'recorded_by', TeamRole::Teacher],
    'assessment' => [Assessment::class, 'created_by', TeamRole::Teacher],
    'assessment result' => [AssessmentResult::class, 'recorded_by', TeamRole::Teacher],
    'remark' => [EnrollmentPeriodRemark::class, 'written_by', TeamRole::Teacher],
    'period closure' => [ClassroomPeriodClosure::class, 'closed_by', TeamRole::Admin],
    'timetable' => [ClassroomTimetable::class, 'created_by', TeamRole::Admin],
    'lesson exception' => [LessonException::class, 'created_by', TeamRole::Admin],
    'issued document' => [IssuedDocument::class, 'issued_by', TeamRole::Admin],
]);

test('the substitute and the importer belong to the school of the record', function (): void {
    expectSchoolRole(LessonException::factory()->substituted()->create(), 'substitute_user_id', TeamRole::Teacher);
    expectSchoolRole(PeriodResult::factory()->imported()->create(), 'imported_by', TeamRole::Admin);
});

test('a concept result uses a concept of the scheme of the classroom', function (string $model): void {
    $result = $model::factory()->concept()->create();

    $classroomSchemeId = DB::table('enrollments')
        ->join('classrooms', 'classrooms.id', '=', 'enrollments.classroom_id')
        ->where('enrollments.id', $result->enrollment_id)
        ->value('classrooms.grading_scheme_id');
    $conceptSchemeId = DB::table('grading_scheme_concepts')->where('id', $result->concept_id)->value('grading_scheme_id');

    expect($conceptSchemeId)->toBe($classroomSchemeId);
    expectSchoolRole($result, 'recorded_by', TeamRole::Teacher);
})->with([PeriodResult::class, SubjectResult::class]);

test('the default roll call and score are not dated before the enrollment', function (): void {
    $attendance = Attendance::factory()->create();
    $assessmentResult = AssessmentResult::factory()->create();

    $enrolledOn = fn (int $enrollmentId): string => DB::table('enrollments')->where('id', $enrollmentId)->value('enrolled_on');
    $assessmentDate = DB::table('assessments')->where('id', $assessmentResult->assessment_id)->value('date');

    expect($attendance->date->toDateString() >= $enrolledOn($attendance->enrollment_id))->toBeTrue()
        ->and($assessmentDate >= $enrolledOn($assessmentResult->enrollment_id))->toBeTrue();
});
