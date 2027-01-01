<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Http\Middleware\EnsureTeamMembership;
use App\Models\Student;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

test('creating a student generates a UUID v4 public token', function (): void {
    $student = Student::factory()->create();

    expect($student->public_token)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/');
});

test('each student gets a different public token', function (): void {
    $tokens = Student::factory()->count(3)->create()->pluck('public_token')->unique();

    expect($tokens)->toHaveCount(3);
});

test('the public token and the cpf hash are not mass assignable', function (): void {
    $student = new Student;

    expect($student->isFillable('public_token'))->toBeFalse()
        ->and($student->isFillable('cpf_hash'))->toBeFalse()
        ->and($student->isFillable('team_id'))->toBeFalse()
        ->and($student->isFillable('full_name'))->toBeTrue()
        ->and($student->isFillable('cpf'))->toBeTrue();
});

test('cpf and birth certificate number are stored encrypted', function (): void {
    $student = Student::factory()->withCpf('12345678909')->create(['birth_certificate_number' => '1234567890123456789012345678901234']);

    $stored = DB::table('students')->where('id', $student->id)->first();

    expect($stored->cpf)->not->toBe('12345678909');
    expect($stored->birth_certificate_number)->not->toBe('1234567890123456789012345678901234');

    $reloaded = $student->fresh();

    expect($reloaded->cpf)->toBe('12345678909')
        ->and($reloaded->birth_certificate_number)->toBe('1234567890123456789012345678901234');
});

test('sensitive columns stay out of the serialized student', function (): void {
    $student = Student::factory()->withCpf('12345678909')->create(['birth_certificate_number' => '123456'])->fresh();

    $exposed = array_intersect(['cpf', 'cpf_hash', 'birth_certificate_number', 'public_token'], array_keys($student->toArray()));

    expect($exposed)->toBe([]);
});

test('the name search ignores accents and case', function (): void {
    $team = Team::factory()->create();
    $jose = Student::factory()->create(['team_id' => $team->id, 'full_name' => 'José da Conceição']);
    Student::factory()->create(['team_id' => $team->id, 'full_name' => 'Maria Silva']);

    $search = fn (string $term): array => DB::table('students')
        ->whereRaw('immutable_unaccent(full_name) ILIKE immutable_unaccent(?)', ["%{$term}%"])
        ->pluck('id')
        ->all();

    expect($search('jose'))->toBe([$jose->id])
        ->and($search('CONCEIÇÃO'))->toBe([$jose->id])
        ->and($search('conceicao'))->toBe([$jose->id]);
});

test('a deleted student is kept and still holds its registration number', function (): void {
    $team = Team::factory()->create();
    $student = Student::factory()->create(['team_id' => $team->id, 'registration_number' => '500100']);

    $student->delete();

    expect($student->trashed())->toBeTrue()
        ->and(DB::table('students')->where('id', $student->id)->whereNotNull('deleted_at')->exists())->toBeTrue();

    expectUniqueViolation(
        fn () => insertStudent($team->id, ['registration_number' => '500100']),
        'students_team_id_registration_number_unique',
    );
});

test('the registration number is unique per school', function (): void {
    $schoolA = Team::factory()->create();
    $schoolB = Team::factory()->create();

    insertStudent($schoolA->id, ['registration_number' => '1001']);

    expectUniqueViolation(
        fn () => insertStudent($schoolA->id, ['registration_number' => '1001']),
        'students_team_id_registration_number_unique',
    );

    expect(insertStudent($schoolB->id, ['registration_number' => '1001']))->toBeInt();
});

test('the public token is unique across schools', function (): void {
    $schoolA = Team::factory()->create();
    $schoolB = Team::factory()->create();
    $token = '2f6f1c1e-5b7c-4a0e-9d57-0d6a3f2b9c11';

    insertStudent($schoolA->id, ['public_token' => $token]);

    expectUniqueViolation(
        fn () => insertStudent($schoolB->id, ['public_token' => $token]),
        'students_public_token_unique',
    );
});

test('cpf and cpf hash are filled together or not at all', function (): void {
    $team = Team::factory()->create();

    expectCheckViolation(fn () => insertStudent($team->id, ['cpf' => 'encrypted-value']), 'students_cpf_hash_check');
    expectCheckViolation(fn () => insertStudent($team->id, ['cpf_hash' => str_repeat('a', 64)]), 'students_cpf_hash_check');

    expect(insertStudent($team->id, ['cpf' => 'encrypted-value', 'cpf_hash' => str_repeat('a', 64)]))->toBeInt()
        ->and(insertStudent($team->id))->toBeInt();
});

test('the same cpf cannot be registered twice in one school', function (): void {
    $schoolA = Team::factory()->create();
    $schoolB = Team::factory()->create();
    $hash = str_repeat('b', 64);

    insertStudent($schoolA->id, ['cpf' => 'first', 'cpf_hash' => $hash]);

    expectUniqueViolation(
        fn () => insertStudent($schoolA->id, ['cpf' => 'second', 'cpf_hash' => $hash]),
        'students_team_id_cpf_hash_unique',
    );

    expect(insertStudent($schoolB->id, ['cpf' => 'third', 'cpf_hash' => $hash]))->toBeInt();
});

test('students without cpf do not collide', function (): void {
    $team = Team::factory()->create();

    insertStudent($team->id);

    expect(insertStudent($team->id))->toBeInt();
});

test('route model binding of a student runs with the school of the route', function (): void {
    Route::middleware(['web', 'auth', EnsureTeamMembership::class])
        ->get('{current_team}/student-probe/{student}', fn (string $currentTeam, Student $student) => response()->json([
            'id' => $student->id,
        ]));

    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $own = Student::factory()->create(['team_id' => $team->id]);
    $foreign = Student::factory()->create(['team_id' => Team::factory()->create()->id]);

    actingAs($user)
        ->getJson("/{$team->slug}/student-probe/{$own->id}")
        ->assertOk()
        ->assertJson(['id' => $own->id]);

    actingAs($user)
        ->getJson("/{$team->slug}/student-probe/{$foreign->id}")
        ->assertNotFound();
});
