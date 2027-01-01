<?php

declare(strict_types=1);

use App\Models\Guardian;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

test('phone and cpf of a guardian are stored encrypted', function (): void {
    $guardian = Guardian::factory()->create(['phone' => '(82) 99999-0000', 'cpf' => '12345678909']);

    $stored = DB::table('guardians')->where('id', $guardian->id)->first();

    expect($stored->phone)->not->toBe('(82) 99999-0000');
    expect($stored->cpf)->not->toBe('12345678909');

    $reloaded = $guardian->fresh();

    expect($reloaded->phone)->toBe('(82) 99999-0000')
        ->and($reloaded->cpf)->toBe('12345678909');
});

test('phone and cpf stay out of the serialized guardian', function (): void {
    $guardian = Guardian::factory()->create(['phone' => '(82) 99999-0000', 'cpf' => '12345678909'])->fresh();

    $exposed = array_intersect(['phone', 'cpf'], array_keys($guardian->toArray()));

    expect($exposed)->toBe([]);
});

test('the guardian flags and position are cast', function (): void {
    $guardian = Guardian::factory()->affiliation(2)->create()->fresh();

    expect($guardian->is_affiliation)->toBeTrue()
        ->and($guardian->position)->toBe(2);
});

test('an affiliation guardian takes position 1 or 2', function (): void {
    $team = Team::factory()->create();
    $studentId = insertStudent($team->id);

    expectCheckViolation(
        fn () => insertGuardian($team->id, $studentId, ['is_affiliation' => true, 'position' => 3]),
        'guardians_affiliation_position_check',
    );
    expectCheckViolation(
        fn () => insertGuardian($team->id, $studentId, ['is_affiliation' => true, 'position' => 0]),
        'guardians_affiliation_position_check',
    );

    expect(insertGuardian($team->id, $studentId, ['is_affiliation' => true, 'position' => 2]))->toBeInt()
        ->and(insertGuardian($team->id, $studentId, ['is_affiliation' => false, 'position' => 3]))->toBeInt();
});

test('a student has at most one affiliation guardian per position', function (): void {
    $team = Team::factory()->create();
    $studentId = insertStudent($team->id);
    $otherStudentId = insertStudent($team->id);

    insertGuardian($team->id, $studentId, ['is_affiliation' => true, 'position' => 1]);

    expectUniqueViolation(
        fn () => insertGuardian($team->id, $studentId, ['is_affiliation' => true, 'position' => 1]),
        'guardians_affiliation_position_unique',
    );

    expect(insertGuardian($team->id, $studentId, ['is_affiliation' => true, 'position' => 2]))->toBeInt()
        ->and(insertGuardian($team->id, $otherStudentId, ['is_affiliation' => true, 'position' => 1]))->toBeInt();
});

test('guardians outside the affiliation can share a position', function (): void {
    $team = Team::factory()->create();
    $studentId = insertStudent($team->id);

    insertGuardian($team->id, $studentId, ['position' => 1]);
    insertGuardian($team->id, $studentId, ['position' => 1]);

    expect(insertGuardian($team->id, $studentId, ['is_affiliation' => true, 'position' => 1]))->toBeInt();
});

test('a guardian cannot point to a student of another school', function (): void {
    $school = Team::factory()->create();
    $foreignStudentId = insertStudent(Team::factory()->create()->id);

    expectForeignKeyViolation(fn () => insertGuardian($school->id, $foreignStudentId));
});

test('a student with guardians cannot be physically deleted', function (): void {
    $team = Team::factory()->create();
    $studentId = insertStudent($team->id);
    insertGuardian($team->id, $studentId);

    expectRestrictViolation(fn () => DB::table('students')->where('id', $studentId)->delete());
});
