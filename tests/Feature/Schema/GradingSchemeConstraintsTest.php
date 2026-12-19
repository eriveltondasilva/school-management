<?php

declare(strict_types=1);

use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function conceptSchemeColumns(): array
{
    return [
        'type' => 'concept',
        'scale_min' => null,
        'scale_max' => null,
        'passing_score' => null,
        'averaging_method' => null,
        'annual_method' => null,
        'decimal_places' => null,
    ];
}

function insertGradingSchemeConcept(int $teamId, int $gradingSchemeId, array $overrides = []): int
{
    return DB::table('grading_scheme_concepts')->insertGetId([
        'team_id' => $teamId,
        'grading_scheme_id' => $gradingSchemeId,
        'name' => 'Concept '.Str::random(8),
        'position' => 1,
        'is_passing_threshold' => false,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

// Subjects

test('a subject is active and counts for approval by default', function (): void {
    $school = Team::factory()->create();

    $subject = DB::table('subjects')->find(insertSubject($school->id));

    expect($subject->is_active)->toBeTrue()
        ->and($subject->counts_for_approval)->toBeTrue();
});

test('the database rejects an unknown curriculum part', function (): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertSubject($school->id, ['curriculum_part' => 'optional']),
        'subjects_curriculum_part_check',
    );
});

test('a subject name is unique per school but can repeat across schools', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();

    insertSubject($firstSchool->id, ['name' => 'Matemática']);
    insertSubject($secondSchool->id, ['name' => 'Matemática']);

    expectUniqueViolation(
        fn () => insertSubject($firstSchool->id, ['name' => 'Matemática']),
        'subjects_team_id_name_unique',
    );
});

// Grading schemes

test('a new scheme gets the defaults of the plan', function (): void {
    $school = Team::factory()->create();

    $scheme = DB::table('grading_schemes')->find(insertGradingScheme($school->id));

    expect($scheme->averaging_method)->toBe('arithmetic')
        ->and($scheme->annual_method)->toBe('simple_average')
        ->and($scheme->decimal_places)->toBe(1)
        ->and($scheme->minimum_attendance_percentage)->toBe(75)
        ->and($scheme->justified_absences_count_as_absence)->toBeTrue()
        ->and($scheme->period_recovery_enabled)->toBeFalse()
        ->and($scheme->final_recovery_enabled)->toBeFalse();
});

test('the database accepts a concept scheme without scale and calculation rules', function (): void {
    $school = Team::factory()->create();

    $scheme = DB::table('grading_schemes')->find(insertGradingScheme($school->id, conceptSchemeColumns()));

    expect($scheme->type)->toBe('concept')
        ->and($scheme->scale_min)->toBeNull()
        ->and($scheme->passing_score)->toBeNull()
        ->and($scheme->averaging_method)->toBeNull()
        ->and($scheme->annual_method)->toBeNull()
        ->and($scheme->decimal_places)->toBeNull()
        ->and($scheme->minimum_attendance_percentage)->toBe(75);
});

test('the database rejects an incoherent scale', function (array $columns): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertGradingScheme($school->id, $columns),
        'grading_schemes_scale_check',
    );
})->with([
    'numeric without scale' => [['scale_min' => null, 'scale_max' => null, 'passing_score' => null]],
    'numeric without passing score' => [['passing_score' => null]],
    'minimum equal to maximum' => [['scale_min' => 10, 'scale_max' => 10, 'passing_score' => 10]],
    'minimum above maximum' => [['scale_min' => 10, 'scale_max' => 0, 'passing_score' => 5]],
    'passing score above the scale' => [['passing_score' => 11]],
    'passing score below the scale' => [['passing_score' => -1]],
    'concept with a scale' => [[...conceptSchemeColumns(), 'scale_min' => 0, 'scale_max' => 10, 'passing_score' => 6]],
    'concept with only a passing score' => [[...conceptSchemeColumns(), 'passing_score' => 6]],
]);

test('the passing score can sit on either end of the scale', function (): void {
    $school = Team::factory()->create();

    insertGradingScheme($school->id, ['passing_score' => 0]);
    insertGradingScheme($school->id, ['passing_score' => 10]);

    expect(DB::table('grading_schemes')->where('team_id', $school->id)->count())->toBe(2);
});

test('a numeric scheme needs the calculation rules', function (string $column): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertGradingScheme($school->id, [$column => null]),
        'grading_schemes_calculation_check',
    );
})->with(['averaging_method', 'annual_method', 'decimal_places']);

test('a concept scheme cannot have calculation rules', function (string $column, string|int $value): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertGradingScheme($school->id, [...conceptSchemeColumns(), $column => $value]),
        'grading_schemes_calculation_check',
    );
})->with([
    'averaging method' => ['averaging_method', 'arithmetic'],
    'annual method' => ['annual_method', 'simple_average'],
    'decimal places' => ['decimal_places', 1],
]);

test('a numeric scheme with recovery enabled needs the method', function (string $flag): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertGradingScheme($school->id, [$flag => true]),
        'grading_schemes_recovery_required_check',
    );
})->with(['period_recovery_enabled', 'final_recovery_enabled']);

test('a numeric scheme accepts recoveries with a valid method', function (): void {
    $school = Team::factory()->create();

    $scheme = DB::table('grading_schemes')->find(insertGradingScheme($school->id, [
        'period_recovery_enabled' => true,
        'period_recovery_method' => 'replace_if_higher',
        'final_recovery_enabled' => true,
        'final_recovery_method' => 'average',
    ]));

    expect($scheme->period_recovery_method)->toBe('replace_if_higher')
        ->and($scheme->final_recovery_method)->toBe('average');
});

test('a concept scheme cannot have recoveries', function (array $recovery): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertGradingScheme($school->id, [...conceptSchemeColumns(), ...$recovery]),
        'grading_schemes_concept_without_recovery_check',
    );
})->with([
    'period recovery enabled' => [['period_recovery_enabled' => true]],
    'final recovery enabled' => [['final_recovery_enabled' => true]],
    'period method left set' => [['period_recovery_method' => 'replace']],
    'final method left set' => [['final_recovery_method' => 'replace']],
]);

test('the database rejects values outside the allowed lists and ranges', function (?string $constraint, array $columns): void {
    $school = Team::factory()->create();

    expectCheckViolation(
        fn () => insertGradingScheme($school->id, $columns),
        $constraint,
    );
})->with([
    'unknown averaging method' => ['grading_schemes_averaging_method_check', ['averaging_method' => 'median']],
    'unknown annual method' => ['grading_schemes_annual_method_check', ['annual_method' => 'weighted']],
    'unknown period recovery method' => ['grading_schemes_period_recovery_method_check', ['period_recovery_method' => 'sum']],
    'unknown final recovery method' => ['grading_schemes_final_recovery_method_check', ['final_recovery_method' => 'sum']],
    'too many decimal places' => ['grading_schemes_decimal_places_check', ['decimal_places' => 3]],
    'attendance above 100' => ['grading_schemes_minimum_attendance_check', ['minimum_attendance_percentage' => 101]],
    // An unknown type also fails the calculation and scale CHECKs, and PostgreSQL reports CHECKs in alphabetical order.
    'unknown type' => [null, ['type' => 'points_sum']],
]);

test('the database accepts the limits of the ranges', function (): void {
    $school = Team::factory()->create();

    insertGradingScheme($school->id, ['decimal_places' => 0, 'minimum_attendance_percentage' => 0]);
    insertGradingScheme($school->id, ['decimal_places' => 2, 'minimum_attendance_percentage' => 100]);

    expect(DB::table('grading_schemes')->where('team_id', $school->id)->count())->toBe(2);
});

test('a scheme name is unique per school but can repeat across schools', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();

    insertGradingScheme($firstSchool->id, ['name' => 'Notas de 0 a 10']);
    insertGradingScheme($secondSchool->id, ['name' => 'Notas de 0 a 10']);

    expectUniqueViolation(
        fn () => insertGradingScheme($firstSchool->id, ['name' => 'Notas de 0 a 10']),
        'grading_schemes_team_id_name_unique',
    );
});

// Grading scheme concepts

test('a concept cannot point to a scheme of another school', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $foreignScheme = insertGradingScheme($secondSchool->id, conceptSchemeColumns());

    expectForeignKeyViolation(fn () => insertGradingSchemeConcept($firstSchool->id, $foreignScheme));
});

test('concept names and positions are unique within a scheme only', function (): void {
    $school = Team::factory()->create();
    $scheme = insertGradingScheme($school->id, conceptSchemeColumns());
    $otherScheme = insertGradingScheme($school->id, conceptSchemeColumns());

    insertGradingSchemeConcept($school->id, $scheme, ['name' => 'Satisfatório', 'position' => 1]);
    insertGradingSchemeConcept($school->id, $otherScheme, ['name' => 'Satisfatório', 'position' => 1]);

    expectUniqueViolation(
        fn () => insertGradingSchemeConcept($school->id, $scheme, ['name' => 'Satisfatório', 'position' => 2]),
        'grading_scheme_concepts_team_id_grading_scheme_id_name_unique',
    );

    expectUniqueViolation(
        fn () => insertGradingSchemeConcept($school->id, $scheme, ['name' => 'Plenamente satisfatório', 'position' => 1]),
        'grading_scheme_concepts_team_id_grading_scheme_id_position_uniq',
    );
});

test('a scheme has at most one passing threshold concept', function (): void {
    $school = Team::factory()->create();
    $scheme = insertGradingScheme($school->id, conceptSchemeColumns());
    $otherScheme = insertGradingScheme($school->id, conceptSchemeColumns());

    insertGradingSchemeConcept($school->id, $scheme, ['position' => 1]);
    insertGradingSchemeConcept($school->id, $scheme, ['position' => 2, 'is_passing_threshold' => true]);
    insertGradingSchemeConcept($school->id, $otherScheme, ['position' => 1, 'is_passing_threshold' => true]);

    expectUniqueViolation(
        fn () => insertGradingSchemeConcept($school->id, $scheme, ['position' => 3, 'is_passing_threshold' => true]),
        'grading_scheme_concepts_threshold_unique',
    );
});
