<?php

declare(strict_types=1);

use App\Enums\EnrollmentOutcome;
use App\Enums\EnrollmentStatus;
use App\Enums\FailureReason;
use App\Enums\TeamRole;
use App\Http\Middleware\EnsureTeamMembership;
use App\Models\Enrollment;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

/**
 * A school with one academic year, one classroom and one student, inserted without models.
 *
 * @return array{teamId: int, academicYearId: int, classroomId: int, studentId: int}
 */
function enrollmentSchool(): array
{
    $teamId = Team::factory()->create()->id;
    $academicYearId = insertAcademicYear($teamId);

    return [
        'teamId' => $teamId,
        'academicYearId' => $academicYearId,
        'classroomId' => insertClassroom($teamId, $academicYearId),
        'studentId' => insertStudent($teamId),
    ];
}

// Foreign keys

test('an enrollment cannot point to a student of another school', function (): void {
    $school = enrollmentSchool();
    $foreign = enrollmentSchool();

    expectForeignKeyViolation(fn () => insertEnrollment(
        $school['teamId'], $foreign['studentId'], $school['classroomId'], $school['academicYearId'],
    ));
});

test('an enrollment cannot point to a classroom of another school', function (): void {
    $school = enrollmentSchool();
    $foreign = enrollmentSchool();

    expectForeignKeyViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $foreign['classroomId'], $foreign['academicYearId'],
    ));
});

test('the academic year of an enrollment must be the year of its classroom', function (): void {
    $school = enrollmentSchool();
    $otherYearId = insertAcademicYear($school['teamId'], ['year' => 2027]);

    expectForeignKeyViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $otherYearId,
    ));
});

test('a student or a classroom with enrollments cannot be physically deleted', function (): void {
    $school = enrollmentSchool();
    insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId']);

    expectRestrictViolation(fn () => DB::table('students')->where('id', $school['studentId'])->delete());
    expectRestrictViolation(fn () => DB::table('classrooms')->where('id', $school['classroomId'])->delete());
});

// One active enrollment per student and year

test('a student has one active enrollment per academic year', function (): void {
    $school = enrollmentSchool();
    insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId']);

    expectUniqueViolation(
        fn () => insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId']),
        'enrollments_active_student_year_unique',
    );
});

test('a new active enrollment is allowed after the previous one ended', function (): void {
    $school = enrollmentSchool();
    insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'], [
        'status' => 'changed_classroom',
        'left_on' => '2026-03-01',
    ]);

    expect(insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId']))->toBeInt();
});

test('a soft deleted enrollment does not block a new active one', function (): void {
    $school = enrollmentSchool();
    insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'], [
        'deleted_at' => now(),
    ]);

    expect(insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId']))->toBeInt();
});

test('the same student can be enrolled in another academic year', function (): void {
    $school = enrollmentSchool();
    insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId']);

    $nextYearId = insertAcademicYear($school['teamId'], ['year' => 2027]);
    $nextClassroomId = insertClassroom($school['teamId'], $nextYearId);

    expect(insertEnrollment($school['teamId'], $school['studentId'], $nextClassroomId, $nextYearId))->toBeInt();
});

// CHECK constraints

test('an enrollment cannot end before it started', function (): void {
    $school = enrollmentSchool();

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['status' => 'dropped', 'enrolled_on' => '2026-03-10', 'left_on' => '2026-03-09'],
    ), 'enrollments_dates_check');

    expect(insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['status' => 'dropped', 'enrolled_on' => '2026-03-10', 'left_on' => '2026-03-10'],
    ))->toBeInt();
});

test('only an ended enrollment has a leaving date', function (string $status, ?string $leftOn): void {
    $school = enrollmentSchool();

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['status' => $status, 'left_on' => $leftOn],
    ), 'enrollments_status_left_on_check');
})->with([
    'active with a leaving date' => ['active', '2026-03-10'],
    'transferred without one' => ['transferred', null],
    'dropped without one' => ['dropped', null],
    'changed classroom without one' => ['changed_classroom', null],
]);

test('only an active enrollment has a year result', function (string $column, string $value): void {
    $school = enrollmentSchool();

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['status' => 'transferred', 'left_on' => '2026-03-10', $column => $value],
    ), 'enrollments_result_only_when_active_check');

    expect(insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        [$column => $value],
    ))->toBeInt();
})->with([
    'outcome' => ['outcome', 'approved'],
    'calculated outcome' => ['calculated_outcome', 'failed'],
    'failure reason' => ['failure_reason', 'attendance'],
]);

test('the enum columns only accept their values', function (string $column, string $constraint): void {
    $school = enrollmentSchool();

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        [$column => 'invalid'],
    ), $constraint);
})->with([
    'status' => ['status', 'enrollments_status_check'],
    'outcome' => ['outcome', 'enrollments_outcome_check'],
    'calculated outcome' => ['calculated_outcome', 'enrollments_calculated_outcome_check'],
    'failure reason' => ['failure_reason', 'enrollments_failure_reason_check'],
]);

test('the override columns are filled together or not at all', function (array $columns): void {
    $school = enrollmentSchool();
    $values = [
        'outcome_override_reason' => 'Decisão da direção',
        'outcome_override_by' => User::factory()->create()->id,
        'outcome_override_at' => now(),
    ];

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        array_intersect_key($values, array_flip($columns)),
    ), 'enrollments_outcome_override_check');
})->with([
    'only reason' => [['outcome_override_reason']],
    'only user' => [['outcome_override_by']],
    'only date' => [['outcome_override_at']],
    'reason and user' => [['outcome_override_reason', 'outcome_override_by']],
    'reason and date' => [['outcome_override_reason', 'outcome_override_at']],
    'user and date' => [['outcome_override_by', 'outcome_override_at']],
]);

test('an override with all three columns, or none, is accepted', function (): void {
    $school = enrollmentSchool();
    $otherStudentId = insertStudent($school['teamId']);

    expect(insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId']))->toBeInt()
        ->and(insertEnrollment($school['teamId'], $otherStudentId, $school['classroomId'], $school['academicYearId'], [
            'outcome_override_reason' => 'Decisão da direção',
            'outcome_override_by' => User::factory()->create()->id,
            'outcome_override_at' => now(),
        ]))->toBeInt();
});

test('the final attendance percentage stays between 0 and 100', function (string $value): void {
    $school = enrollmentSchool();

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['final_attendance_percentage' => $value],
    ), 'enrollments_final_attendance_check');
})->with(['-0.01', '100.01']);

test('the final attendance percentage accepts the limits', function (string $value): void {
    $school = enrollmentSchool();

    expect(insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['final_attendance_percentage' => $value],
    ))->toBeInt();
})->with(['0', '100', '74.99']);

test('the imported attendance has both numbers or none', function (string $column): void {
    $school = enrollmentSchool();

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        [$column => 10],
    ), 'enrollments_imported_attendance_pair_check');
})->with(['imported_attendance_present', 'imported_attendance_total']);

test('the imported attendance cannot have more present than total', function (): void {
    $school = enrollmentSchool();

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['imported_attendance_present' => 11, 'imported_attendance_total' => 10],
    ), 'enrollments_imported_attendance_range_check');

    expectCheckViolation(fn () => insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['imported_attendance_present' => -1, 'imported_attendance_total' => 10],
    ), 'enrollments_imported_attendance_range_check');

    expect(insertEnrollment(
        $school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'],
        ['imported_attendance_present' => 10, 'imported_attendance_total' => 10],
    ))->toBeInt();
});

// Model

test('the enrollment columns are cast', function (): void {
    $enrollment = Enrollment::factory()
        ->closed(EnrollmentOutcome::Failed, FailureReason::Both)
        ->create([
            'final_attendance_percentage' => '92.50',
            'imported_attendance_present' => 10,
            'imported_attendance_total' => 20,
        ])
        ->fresh();

    expect($enrollment->status)->toBe(EnrollmentStatus::Active)
        ->and($enrollment->outcome)->toBe(EnrollmentOutcome::Failed)
        ->and($enrollment->calculated_outcome)->toBe(EnrollmentOutcome::Failed)
        ->and($enrollment->failure_reason)->toBe(FailureReason::Both)
        ->and($enrollment->final_attendance_percentage)->toBe('92.50')
        ->and($enrollment->imported_attendance_present)->toBe(10)
        ->and($enrollment->imported_attendance_total)->toBe(20);
});

test('the year result columns are not mass assignable', function (): void {
    $enrollment = new Enrollment;

    $assignable = collect([
        'outcome',
        'calculated_outcome',
        'failure_reason',
        'outcome_override_reason',
        'outcome_override_by',
        'outcome_override_at',
        'final_attendance_percentage',
        'team_id',
    ])->filter(fn (string $column): bool => $enrollment->isFillable($column))->all();

    expect($assignable)->toBe([])
        ->and($enrollment->isFillable('status'))->toBeTrue()
        ->and($enrollment->isFillable('origin_school_name'))->toBeTrue();
});

test('deleting an enrollment keeps the row', function (): void {
    $enrollment = Enrollment::factory()->create();

    $enrollment->delete();

    expect($enrollment->trashed())->toBeTrue()
        ->and(DB::table('enrollments')->where('id', $enrollment->id)->whereNotNull('deleted_at')->exists())->toBeTrue();
});

test('route model binding of an enrollment runs with the school of the route', function (): void {
    Route::middleware(['web', 'auth', EnsureTeamMembership::class])
        ->get('{current_team}/enrollment-probe/{enrollment}', fn (string $currentTeam, Enrollment $enrollment) => response()->json([
            'id' => $enrollment->id,
        ]));

    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $own = Enrollment::factory()->create(['team_id' => $team->id]);
    $foreign = Enrollment::factory()->create();

    actingAs($user)
        ->getJson("/{$team->slug}/enrollment-probe/{$own->id}")
        ->assertOk()
        ->assertJson(['id' => $own->id]);

    actingAs($user)
        ->getJson("/{$team->slug}/enrollment-probe/{$foreign->id}")
        ->assertNotFound();
});

test('the user who overrode a result cannot be deleted', function (): void {
    $school = enrollmentSchool();
    $userId = insertUser();
    insertEnrollment($school['teamId'], $school['studentId'], $school['classroomId'], $school['academicYearId'], [
        'outcome_override_reason' => 'Decisão da direção',
        'outcome_override_by' => $userId,
        'outcome_override_at' => now(),
    ]);

    expectRestrictViolation(fn () => DB::table('users')->where('id', $userId)->delete(), 'enrollments_outcome_override_by_foreign');
});
