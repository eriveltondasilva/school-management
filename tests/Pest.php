<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something(): void
{
    // ..
}

/*
| Database constraint helpers.
|
| The rows are inserted with the query builder on purpose: these tests check what PostgreSQL
| enforces, so no model, factory or Action may stand between the test and the constraint.
*/

// A failed statement aborts the transaction that RefreshDatabase keeps open on PostgreSQL.
// The nested transaction becomes a savepoint, so the test can keep using the connection.
function expectDatabaseRejection(string $sqlState, callable $statement, ?string $constraint = null): void
{
    try {
        DB::transaction(fn () => $statement());
    } catch (QueryException $exception) {
        expect($exception->getCode())->toBe($sqlState);

        if ($constraint !== null) {
            expect($exception->getMessage())->toContain($constraint);
        }

        return;
    }

    Assert::fail('The database accepted a statement that it should have rejected.');
}

function expectUniqueViolation(callable $statement, ?string $index = null): void
{
    expectDatabaseRejection('23505', $statement, $index);
}

function expectForeignKeyViolation(callable $statement): void
{
    expectDatabaseRejection('23503', $statement);
}

function expectCheckViolation(callable $statement, ?string $constraint = null): void
{
    expectDatabaseRejection('23514', $statement, $constraint);
}

// ON DELETE RESTRICT (restrictOnDelete) reports 23001, not the 23503 of an insert that breaks a foreign key.
function expectRestrictViolation(callable $statement): void
{
    expectDatabaseRejection('23001', $statement);
}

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
