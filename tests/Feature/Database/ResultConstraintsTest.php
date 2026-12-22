<?php

declare(strict_types=1);

use App\Models\ClassroomPeriodClosure;
use App\Models\EnrollmentPeriodRemark;
use App\Models\PeriodResult;
use App\Models\SubjectResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

function insertPeriodResult(array $scenario, array $overrides = []): int
{
    return DB::table('period_results')->insertGetId([
        'team_id' => $scenario['teamId'],
        'enrollment_id' => $scenario['enrollmentId'],
        'subject_id' => $scenario['subjectId'],
        'academic_period_id' => $scenario['periodId'],
        'source' => 'calculated',
        'average' => 7,
        'score' => 7,
        'closed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertSubjectResult(array $scenario, array $overrides = []): int
{
    return DB::table('subject_results')->insertGetId([
        'team_id' => $scenario['teamId'],
        'enrollment_id' => $scenario['enrollmentId'],
        'subject_id' => $scenario['subjectId'],
        'annual_average' => 7,
        'final_score' => 7,
        'closed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertPeriodClosure(array $scenario, array $overrides = []): int
{
    return DB::table('classroom_period_closures')->insertGetId([
        'team_id' => $scenario['teamId'],
        'classroom_id' => $scenario['classroomId'],
        'academic_period_id' => $scenario['periodId'],
        'closed_at' => now(),
        'closed_by' => $overrides['closed_by'] ?? insertUser(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function insertPeriodRemark(array $scenario, array $overrides = []): int
{
    return DB::table('enrollment_period_remarks')->insertGetId([
        'team_id' => $scenario['teamId'],
        'enrollment_id' => $scenario['enrollmentId'],
        'academic_period_id' => $scenario['periodId'],
        'text' => 'Parecer',
        'written_by' => $overrides['written_by'] ?? insertUser(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);
}

function conceptFor(array $scenario): int
{
    return insertSchemeConcept($scenario['teamId'], insertGradingScheme($scenario['teamId']));
}

test('period_results recusa combinações inválidas', function (string $constraint, Closure $overrides): void {
    $scenario = insertClassroomScenario();
    $values = $overrides($scenario);

    expectCheckViolation(fn () => insertPeriodResult($scenario, $values), "period_results_{$constraint}_check");
})->with([
    'origem desconhecida' => ['source', fn (): array => ['source' => 'manual']],
    'cópia sem origem' => ['carried_over', fn (): array => ['source' => 'carried_over']],
    'origem sem ser cópia' => ['carried_over', fn (): array => ['original_source' => 'calculated']],
    'cópia de cópia como origem' => ['original_source', fn (): array => ['source' => 'carried_over', 'original_source' => 'carried_over']],
    'nota e conceito juntos' => ['result', fn (array $scenario): array => ['concept_id' => conceptFor($scenario), 'recorded_by' => insertUser()]],
    'sem nota nem conceito' => ['result', fn (): array => ['average' => null, 'score' => null]],
    'dispensado com nota' => ['result', fn (): array => ['source' => 'exempt', 'average' => null]],
    'calculado sem média' => ['calculated_average', fn (): array => ['average' => null]],
    'importado com média' => ['imported_values', fn (): array => ['source' => 'imported', 'imported_by' => insertUser()]],
    'importado sem autor' => ['imported_by', fn (): array => ['source' => 'imported', 'average' => null]],
    'calculado com autor de importação' => ['imported_by', fn (): array => ['imported_by' => insertUser()]],
    'recuperação sem média' => ['recovery', fn (array $scenario): array => [
        'average' => null, 'score' => null, 'recovery_score' => 5,
        'concept_id' => conceptFor($scenario), 'recorded_by' => insertUser(),
    ]],
    'conceito sem autor' => ['concept_author', fn (array $scenario): array => [
        'average' => null, 'score' => null, 'concept_id' => conceptFor($scenario),
    ]],
    'rascunho numérico' => ['draft', fn (): array => ['closed_at' => null]],
]);

test('period_results aceita rascunho de conceito', function (): void {
    $scenario = insertClassroomScenario();

    $id = insertPeriodResult($scenario, [
        'average' => null,
        'score' => null,
        'concept_id' => conceptFor($scenario),
        'recorded_by' => insertUser(),
        'closed_at' => null,
    ]);

    expect($id)->toBeInt();
});

test('subject_results recusa combinações inválidas', function (string $constraint, Closure $overrides): void {
    $scenario = insertClassroomScenario();
    $values = $overrides($scenario);

    expectCheckViolation(fn () => insertSubjectResult($scenario, $values), "subject_results_{$constraint}_check");
})->with([
    'nota e conceito juntos' => ['result', fn (array $scenario): array => ['concept_id' => conceptFor($scenario), 'recorded_by' => insertUser()]],
    'sem nota nem conceito' => ['result', fn (): array => ['annual_average' => null, 'final_score' => null]],
    'nota sem média anual' => ['average', fn (): array => ['annual_average' => null]],
    'recuperação sem média' => ['recovery', fn (array $scenario): array => [
        'annual_average' => null, 'final_score' => null, 'final_recovery_score' => 5,
        'concept_id' => conceptFor($scenario), 'recorded_by' => insertUser(),
    ]],
    'conceito sem autor' => ['concept_author', fn (array $scenario): array => [
        'annual_average' => null, 'final_score' => null, 'concept_id' => conceptFor($scenario),
    ]],
    'rascunho numérico' => ['draft', fn (): array => ['closed_at' => null]],
]);

test('cada tabela aceita uma única linha por chave', function (Closure $insert): void {
    $scenario = insertClassroomScenario();
    $insert($scenario);

    expectUniqueViolation(fn () => $insert($scenario));
})->with([
    'period_results' => [fn (array $scenario): int => insertPeriodResult($scenario)],
    'subject_results' => [fn (array $scenario): int => insertSubjectResult($scenario)],
    'classroom_period_closures' => [fn (array $scenario): int => insertPeriodClosure($scenario)],
    'enrollment_period_remarks' => [fn (array $scenario): int => insertPeriodRemark($scenario)],
]);

test('matrícula de outra escola é recusada', function (Closure $insert): void {
    $scenario = insertClassroomScenario();
    $other = insertClassroomScenario();

    expectForeignKeyViolation(fn () => $insert($scenario, ['enrollment_id' => $other['enrollmentId']]));
})->with([
    'period_results' => [fn (array $scenario, array $overrides): int => insertPeriodResult($scenario, $overrides)],
    'subject_results' => [fn (array $scenario, array $overrides): int => insertSubjectResult($scenario, $overrides)],
    'enrollment_period_remarks' => [fn (array $scenario, array $overrides): int => insertPeriodRemark($scenario, $overrides)],
]);

test('turma de outra escola não pode ser fechada', function (): void {
    $scenario = insertClassroomScenario();
    $other = insertClassroomScenario();

    expectForeignKeyViolation(fn () => insertPeriodClosure($scenario, ['classroom_id' => $other['classroomId']]));
});

test('período com resultado não pode ser apagado', function (): void {
    $scenario = insertClassroomScenario();
    insertPeriodResult($scenario);

    expectRestrictViolation(fn () => DB::table('academic_periods')->where('id', $scenario['periodId'])->delete());
});

test('factories criam linhas válidas', function (Model $model): void {
    expect($model->exists)->toBeTrue();
})->with([
    'calculado' => fn () => PeriodResult::factory()->create(),
    'importado e copiado' => fn () => PeriodResult::factory()->imported()->carriedOver()->create(),
    'dispensado e copiado' => fn () => PeriodResult::factory()->exempt()->carriedOver()->create(),
    'rascunho de período' => fn () => PeriodResult::factory()->conceptDraft()->create(),
    'anual numérico' => fn () => SubjectResult::factory()->create(),
    'rascunho anual' => fn () => SubjectResult::factory()->conceptDraft()->create(),
    'fechamento' => fn () => ClassroomPeriodClosure::factory()->create(),
    'parecer' => fn () => EnrollmentPeriodRemark::factory()->create(),
]);
