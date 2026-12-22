<?php

declare(strict_types=1);

use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
| Raw inserts for the constraint tests.
|
| The rows are inserted with the query builder on purpose: these tests check what PostgreSQL
| enforces, so no model, factory or Action may stand between the test and the constraint.
| Each helper returns the id and accepts overrides that win over its defaults.
*/

function insertAcademicYear(int $teamId, array $overrides = []): int
{
    return DB::table('academic_years')->insertGetId([
        'team_id' => $teamId,
        'year' => 2026,
        'start_date' => '2026-02-01',
        'end_date' => '2026-12-15',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertAcademicPeriod(int $teamId, int $academicYearId, array $overrides = []): int
{
    return DB::table('academic_periods')->insertGetId([
        'team_id' => $teamId,
        'academic_year_id' => $academicYearId,
        'name' => '1º bimestre',
        'start_date' => '2026-02-01',
        'end_date' => '2026-04-30',
        'position' => 1,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertSubject(int $teamId, array $overrides = []): int
{
    return DB::table('subjects')->insertGetId([
        'team_id' => $teamId,
        'name' => 'Subject '.Str::random(8),
        'curriculum_part' => 'base_nacional',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertGradingScheme(int $teamId, array $overrides = []): int
{
    return DB::table('grading_schemes')->insertGetId([
        'team_id' => $teamId,
        'name' => 'Scheme '.Str::random(8),
        'type' => 'numeric',
        'scale_min' => 0,
        'scale_max' => 10,
        'passing_score' => 6,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertSchemeConcept(int $teamId, int $gradingSchemeId, array $overrides = []): int
{
    return DB::table('grading_scheme_concepts')->insertGetId([
        'team_id' => $teamId,
        'grading_scheme_id' => $gradingSchemeId,
        'name' => 'Conceito '.Str::random(8),
        'position' => 1,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertClassroom(int $teamId, int $academicYearId, array $overrides = []): int
{
    return DB::table('classrooms')->insertGetId([
        'team_id' => $teamId,
        'academic_year_id' => $academicYearId,
        'grade_level_id' => DB::table('grade_levels')->orderBy('position')->value('id'),
        'name' => 'Turma '.Str::random(8),
        'shift' => 'morning',
        'grading_scheme_id' => $overrides['grading_scheme_id'] ?? insertGradingScheme($teamId),
        'attendance_mode' => 'per_lesson',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertClassroomSubject(int $teamId, int $classroomId, int $subjectId, array $overrides = []): int
{
    return DB::table('classroom_subjects')->insertGetId([
        'team_id' => $teamId,
        'classroom_id' => $classroomId,
        'subject_id' => $subjectId,
        'annual_hours' => 80,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertStudent(int $teamId, array $overrides = []): int
{
    return DB::table('students')->insertGetId([
        'team_id' => $teamId,
        'registration_number' => Str::random(12),
        'public_token' => (string) Str::uuid(),
        'full_name' => 'Aluno '.Str::random(8),
        'birth_date' => '2015-05-10',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertGuardian(int $teamId, int $studentId, array $overrides = []): int
{
    return DB::table('guardians')->insertGetId([
        'team_id' => $teamId,
        'student_id' => $studentId,
        'name' => 'Responsável '.Str::random(8),
        'relationship' => 'Mãe',
        'position' => 1,
        'is_affiliation' => false,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertEnrollment(int $teamId, int $studentId, int $classroomId, int $academicYearId, array $overrides = []): int
{
    return DB::table('enrollments')->insertGetId([
        'team_id' => $teamId,
        'student_id' => $studentId,
        'classroom_id' => $classroomId,
        'academic_year_id' => $academicYearId,
        'status' => 'active',
        'enrolled_on' => '2026-02-02',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

// Incidental to the constraints under test (created_by, substitute_user_id): a user with no school.
function insertUser(array $overrides = []): int
{
    return DB::table('users')->insertGetId([
        'name' => 'Usuário '.Str::random(8),
        'email' => Str::random(12).'@example.com',
        'password' => 'not-a-real-hash',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertLessonSlot(int $teamId, array $overrides = []): int
{
    return DB::table('lesson_slots')->insertGetId([
        'team_id' => $teamId,
        'shift' => 'morning',
        'lesson_number' => 1,
        'starts_at' => '07:00:00',
        'ends_at' => '07:50:00',
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertClassroomTimetable(int $teamId, int $classroomId, array $overrides = []): int
{
    return DB::table('classroom_timetables')->insertGetId([
        'team_id' => $teamId,
        'classroom_id' => $classroomId,
        'valid_from' => '2026-02-02',
        'valid_until' => null,
        'created_by' => $overrides['created_by'] ?? insertUser(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertTimetableEntry(int $teamId, int $timetableId, int $classroomId, int $lessonSlotId, int $subjectId, array $overrides = []): int
{
    return DB::table('timetable_entries')->insertGetId([
        'team_id' => $teamId,
        'timetable_id' => $timetableId,
        'classroom_id' => $classroomId,
        'weekday' => 1,
        'lesson_slot_id' => $lessonSlotId,
        'subject_id' => $subjectId,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertLessonException(int $teamId, int $classroomId, int $subjectId, array $overrides = []): int
{
    return DB::table('lesson_exceptions')->insertGetId([
        'team_id' => $teamId,
        'classroom_id' => $classroomId,
        'date' => '2026-03-02',
        'subject_id' => $subjectId,
        'lesson_number' => 1,
        'type' => 'cancelled',
        'substitute_user_id' => null,
        'reason' => null,
        'created_by' => $overrides['created_by'] ?? insertUser(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertAttendance(int $teamId, int $classroomId, int $enrollmentId, array $overrides = []): int
{
    return DB::table('attendances')->insertGetId([
        'team_id' => $teamId,
        'classroom_id' => $classroomId,
        'enrollment_id' => $enrollmentId,
        'date' => '2026-03-02',
        'status' => 'present',
        'recorded_by' => $overrides['recorded_by'] ?? insertUser(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertAssessment(int $teamId, int $classroomId, int $subjectId, ?int $academicPeriodId, array $overrides = []): int
{
    return DB::table('assessments')->insertGetId([
        'team_id' => $teamId,
        'classroom_id' => $classroomId,
        'subject_id' => $subjectId,
        'academic_period_id' => $academicPeriodId,
        'date' => '2026-03-02',
        'type' => 'regular',
        'created_by' => $overrides['created_by'] ?? insertUser(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertAssessmentResult(int $teamId, int $classroomId, int $assessmentId, int $enrollmentId, array $overrides = []): int
{
    return DB::table('assessment_results')->insertGetId([
        'team_id' => $teamId,
        'classroom_id' => $classroomId,
        'assessment_id' => $assessmentId,
        'enrollment_id' => $enrollmentId,
        'recorded_by' => $overrides['recorded_by'] ?? insertUser(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

// A school with one classroom, one of its subjects, one period and one enrolled student.
function insertClassroomScenario(): array
{
    $teamId = Team::factory()->create()->id;
    $academicYearId = insertAcademicYear($teamId);
    $classroomId = insertClassroom($teamId, $academicYearId);
    $subjectId = insertSubject($teamId);
    insertClassroomSubject($teamId, $classroomId, $subjectId);
    $enrollmentId = insertEnrollment($teamId, insertStudent($teamId), $classroomId, $academicYearId);
    $periodId = insertAcademicPeriod($teamId, $academicYearId);

    return compact('teamId', 'academicYearId', 'classroomId', 'subjectId', 'enrollmentId', 'periodId');
}
