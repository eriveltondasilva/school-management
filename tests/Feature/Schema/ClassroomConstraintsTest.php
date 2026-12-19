<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function gradeLevelId(int $position): int
{
    return DB::table('grade_levels')->where('position', $position)->value('id');
}

function insertGradeLevelSubject(int $teamId, int $gradeLevelId, int $subjectId, array $overrides = []): int
{
    return DB::table('grade_level_subjects')->insertGetId([
        'team_id' => $teamId,
        'grade_level_id' => $gradeLevelId,
        'subject_id' => $subjectId,
        'annual_hours' => 80,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertTeachingAssignment(int $teamId, int $classroomId, int $subjectId, int $userId): int
{
    return DB::table('teaching_assignments')->insertGetId([
        'team_id' => $teamId,
        'classroom_id' => $classroomId,
        'subject_id' => $subjectId,
        'user_id' => $userId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function insertCalendarRow(string $table, int $teamId, int $academicYearId, ?int $classroomId): int
{
    $columns = [
        'team_id' => $teamId,
        'academic_year_id' => $academicYearId,
        'classroom_id' => $classroomId,
        'created_at' => now(),
        'updated_at' => now(),
    ];

    return DB::table($table)->insertGetId(match ($table) {
        'calendar_events' => [
            ...$columns,
            'title' => 'Reunião',
            'type' => 'meeting',
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-02',
            'effect' => 'none',
            'created_by' => User::factory()->create()->id,
        ],
        'school_days' => [
            ...$columns,
            'date' => '2026-03-02',
            'is_instructional' => true,
        ],
    });
}

// Grade level matrix

test('the matrix of a grade level rejects a workload that is not positive', function (): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertGradeLevelSubject($school->id, gradeLevelId(4), insertSubject($school->id), ['annual_hours' => 0]),
        'grade_level_subjects_annual_hours_check',
    );
});

test('a subject enters the matrix of a grade level once per school', function (): void {
    $school = Team::factory()->create();
    $subject = insertSubject($school->id);

    insertGradeLevelSubject($school->id, gradeLevelId(4), $subject);
    insertGradeLevelSubject($school->id, gradeLevelId(5), $subject);

    expectUniqueViolation(
        fn () => insertGradeLevelSubject($school->id, gradeLevelId(4), $subject),
        'grade_level_subjects_team_id_grade_level_id_subject_id_unique',
    );
});

test('the matrix of a grade level cannot use a subject of another school', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $foreignSubject = insertSubject($secondSchool->id);

    expectForeignKeyViolation(fn () => insertGradeLevelSubject($firstSchool->id, gradeLevelId(4), $foreignSubject));
});

// Classrooms

test('a classroom by lesson does not need a homeroom teacher', function (): void {
    $school = Team::factory()->create();

    $classroom = DB::table('classrooms')->find(insertClassroom($school->id, insertAcademicYear($school->id)));

    expect($classroom->attendance_mode)->toBe('per_lesson')
        ->and($classroom->homeroom_teacher_id)->toBeNull()
        ->and($classroom->closed_at)->toBeNull();
});

test('a classroom cannot use the academic year of another school', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $foreignYear = insertAcademicYear($secondSchool->id);

    expectForeignKeyViolation(fn () => insertClassroom($firstSchool->id, $foreignYear));
});

test('a classroom cannot use a grading scheme of another school', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $year = insertAcademicYear($firstSchool->id);
    $foreignScheme = insertGradingScheme($secondSchool->id);

    expectForeignKeyViolation(fn () => insertClassroom($firstSchool->id, $year, ['grading_scheme_id' => $foreignScheme]));
});

test('a classroom name is unique per school and academic year', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $year = insertAcademicYear($firstSchool->id);
    $nextYear = insertAcademicYear($firstSchool->id, ['year' => 2027, 'start_date' => '2027-02-01', 'end_date' => '2027-12-15']);

    insertClassroom($firstSchool->id, $year, ['name' => '6º A']);
    insertClassroom($firstSchool->id, $nextYear, ['name' => '6º A']);
    insertClassroom($secondSchool->id, insertAcademicYear($secondSchool->id), ['name' => '6º A']);

    expectUniqueViolation(
        fn () => insertClassroom($firstSchool->id, $year, ['name' => '6º A']),
        'classrooms_team_id_academic_year_id_name_unique',
    );
});

test('the database rejects an unknown shift or attendance mode', function (string $constraint, array $columns): void {
    $school = Team::factory()->create();
    $year = insertAcademicYear($school->id);

    expectCheckViolation(fn () => insertClassroom($school->id, $year, $columns), $constraint);
})->with([
    'unknown shift' => ['classrooms_shift_check', ['shift' => 'night']],
    'unknown attendance mode' => ['classrooms_attendance_mode_check', ['attendance_mode' => 'weekly']],
]);

test('a daily classroom needs a homeroom teacher', function (): void {
    $school = Team::factory()->create();
    $year = insertAcademicYear($school->id);
    $teacher = User::factory()->create();

    expectCheckViolation(
        fn () => insertClassroom($school->id, $year, ['attendance_mode' => 'daily']),
        'classrooms_homeroom_teacher_check',
    );

    $classroom = DB::table('classrooms')->find(
        insertClassroom($school->id, $year, ['attendance_mode' => 'daily', 'homeroom_teacher_id' => $teacher->id]),
    );

    expect($classroom->homeroom_teacher_id)->toBe($teacher->id);
});

test('closing a classroom fills closed_at and closed_by together or not at all', function (string $filled): void {
    $school = Team::factory()->create();
    $year = insertAcademicYear($school->id);
    $closer = User::factory()->create();

    $partial = $filled === 'closed_at' ? ['closed_at' => now()] : ['closed_by' => $closer->id];

    expectCheckViolation(fn () => insertClassroom($school->id, $year, $partial), 'classrooms_closed_check');

    $closed = DB::table('classrooms')->find(
        insertClassroom($school->id, $year, ['closed_at' => now(), 'closed_by' => $closer->id]),
    );

    expect($closed->closed_by)->toBe($closer->id);
})->with(['closed_at', 'closed_by']);

// Classroom subjects

test('a classroom subject counts for approval by default', function (): void {
    $school = Team::factory()->create();
    $classroom = insertClassroom($school->id, insertAcademicYear($school->id));

    $row = DB::table('classroom_subjects')->find(insertClassroomSubject($school->id, $classroom, insertSubject($school->id)));

    expect($row->counts_for_approval)->toBeTrue();
});

test('a classroom subject rejects a workload that is not positive', function (): void {
    $school = Team::factory()->create();
    $classroom = insertClassroom($school->id, insertAcademicYear($school->id));
    $subject = insertSubject($school->id);

    expectCheckViolation(
        fn () => insertClassroomSubject($school->id, $classroom, $subject, ['annual_hours' => 0]),
        'classroom_subjects_annual_hours_check',
    );
});

test('a subject enters the matrix of a classroom once', function (): void {
    $school = Team::factory()->create();
    $year = insertAcademicYear($school->id);
    $subject = insertSubject($school->id);
    $firstClassroom = insertClassroom($school->id, $year);
    $secondClassroom = insertClassroom($school->id, $year);

    insertClassroomSubject($school->id, $firstClassroom, $subject);
    insertClassroomSubject($school->id, $secondClassroom, $subject);

    expectUniqueViolation(
        fn () => insertClassroomSubject($school->id, $firstClassroom, $subject),
        'classroom_subjects_team_id_classroom_id_subject_id_unique',
    );
});

test('a classroom subject cannot mix schools', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $classroom = insertClassroom($firstSchool->id, insertAcademicYear($firstSchool->id));
    $subject = insertSubject($firstSchool->id);
    $foreignClassroom = insertClassroom($secondSchool->id, insertAcademicYear($secondSchool->id));
    $foreignSubject = insertSubject($secondSchool->id);

    expectForeignKeyViolation(fn () => insertClassroomSubject($firstSchool->id, $foreignClassroom, $subject));
    expectForeignKeyViolation(fn () => insertClassroomSubject($firstSchool->id, $classroom, $foreignSubject));
});

// Teaching assignments

test('a teacher can be assigned to a subject of the classroom matrix', function (): void {
    $school = Team::factory()->create();
    $classroom = insertClassroom($school->id, insertAcademicYear($school->id));
    $subject = insertSubject($school->id);
    insertClassroomSubject($school->id, $classroom, $subject);

    expect(insertTeachingAssignment($school->id, $classroom, $subject, User::factory()->create()->id))->toBeInt();
});

test('an assignment needs the subject in the matrix of that classroom', function (): void {
    $school = Team::factory()->create();
    $year = insertAcademicYear($school->id);
    $classroomWithSubject = insertClassroom($school->id, $year);
    $classroomWithoutSubject = insertClassroom($school->id, $year);
    $subject = insertSubject($school->id);
    $teacher = User::factory()->create();

    insertClassroomSubject($school->id, $classroomWithSubject, $subject);

    expectForeignKeyViolation(fn () => insertTeachingAssignment($school->id, $classroomWithoutSubject, $subject, $teacher->id));
});

test('a subject of a classroom has one teacher only', function (): void {
    $school = Team::factory()->create();
    $classroom = insertClassroom($school->id, insertAcademicYear($school->id));
    $subject = insertSubject($school->id);
    insertClassroomSubject($school->id, $classroom, $subject);

    insertTeachingAssignment($school->id, $classroom, $subject, User::factory()->create()->id);

    expectUniqueViolation(
        fn () => insertTeachingAssignment($school->id, $classroom, $subject, User::factory()->create()->id),
        'teaching_assignments_team_id_classroom_id_subject_id_unique',
    );
});

// Classroom foreign keys of the calendar tables

test('a calendar row cannot point to a classroom of another school', function (string $table): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $year = insertAcademicYear($firstSchool->id);
    $foreignClassroom = insertClassroom($secondSchool->id, insertAcademicYear($secondSchool->id));

    expectForeignKeyViolation(fn () => insertCalendarRow($table, $firstSchool->id, $year, $foreignClassroom));
})->with(['calendar_events', 'school_days']);

test('a calendar row cannot point to a classroom of another academic year', function (string $table): void {
    $school = Team::factory()->create();
    $year = insertAcademicYear($school->id);
    $nextYear = insertAcademicYear($school->id, ['year' => 2027, 'start_date' => '2027-02-01', 'end_date' => '2027-12-15']);
    $nextYearClassroom = insertClassroom($school->id, $nextYear);

    expectForeignKeyViolation(fn () => insertCalendarRow($table, $school->id, $year, $nextYearClassroom));
})->with(['calendar_events', 'school_days']);

test('a calendar row can cover the whole school or a classroom of the same year', function (string $table): void {
    $school = Team::factory()->create();
    $year = insertAcademicYear($school->id);
    $classroom = insertClassroom($school->id, $year);

    expect(insertCalendarRow($table, $school->id, $year, null))->toBeInt()
        ->and(insertCalendarRow($table, $school->id, $year, $classroom))->toBeInt();
})->with(['calendar_events', 'school_days']);
