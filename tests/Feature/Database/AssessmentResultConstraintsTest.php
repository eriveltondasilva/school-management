<?php

declare(strict_types=1);

use App\Models\AssessmentResult;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->scenario = insertClassroomScenario();
    $this->assessmentId = insertAssessment(
        $this->scenario['teamId'],
        $this->scenario['classroomId'],
        $this->scenario['subjectId'],
        $this->scenario['periodId'],
    );
});

test('há um resultado por aluno em cada avaliação', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = $this->scenario;
    insertAssessmentResult($team, $classroom, $this->assessmentId, $enrollment);

    expectUniqueViolation(fn () => insertAssessmentResult($team, $classroom, $this->assessmentId, $enrollment));
});

test('nota e conceito não vêm juntos', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = $this->scenario;
    $concept = insertSchemeConcept($team, insertGradingScheme($team));

    expectCheckViolation(
        fn () => insertAssessmentResult($team, $classroom, $this->assessmentId, $enrollment, ['score' => 7, 'concept_id' => $concept]),
        'assessment_results_score_or_concept_check',
    );
});

test('a avaliação e a matrícula são da mesma turma', function (): void {
    ['teamId' => $team, 'academicYearId' => $year, 'classroomId' => $classroom] = $this->scenario;
    $otherClassroom = insertClassroom($team, $year);
    $otherEnrollment = insertEnrollment($team, insertStudent($team), $otherClassroom, $year);

    expectForeignKeyViolation(fn () => insertAssessmentResult($team, $classroom, $this->assessmentId, $otherEnrollment));
    expectForeignKeyViolation(fn () => insertAssessmentResult($team, $otherClassroom, $this->assessmentId, $otherEnrollment));
});

test('não aceita conceito de outra escola', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = $this->scenario;
    $otherTeam = insertClassroomScenario()['teamId'];
    $concept = insertSchemeConcept($otherTeam, insertGradingScheme($otherTeam));

    expectForeignKeyViolation(
        fn () => insertAssessmentResult($team, $classroom, $this->assessmentId, $enrollment, ['concept_id' => $concept]),
    );
});

test('avaliação com resultado não pode ser apagada', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = $this->scenario;
    insertAssessmentResult($team, $classroom, $this->assessmentId, $enrollment);

    expectRestrictViolation(fn () => DB::table('assessments')->where('id', $this->assessmentId)->delete());
});

test('a factory gera resultado na turma da avaliação', function (): void {
    $result = AssessmentResult::factory()->create();

    expect($result->classroom_id)->toBe(DB::table('assessments')->where('id', $result->assessment_id)->value('classroom_id'));
});

test('não aceita avaliação nem matrícula de outra escola', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = $this->scenario;
    $other = insertClassroomScenario();
    $otherAssessmentId = insertAssessment($other['teamId'], $other['classroomId'], $other['subjectId'], $other['periodId']);

    expectForeignKeyViolation(fn () => insertAssessmentResult($team, $classroom, $otherAssessmentId, $enrollment));
    expectForeignKeyViolation(fn () => insertAssessmentResult($team, $classroom, $this->assessmentId, $other['enrollmentId']));
});

test('o que o resultado referencia não pode ser apagado', function (string $constraint, Closure $arrange): void {
    $target = $arrange($this->scenario, $this->assessmentId);

    expectRestrictViolation(fn () => $target->delete(), $constraint);
})->with([
    'matrícula' => [
        'assessment_results_team_id_classroom_id_enrollment_id_foreign',
        function (array $scenario, int $assessmentId): Builder {
            insertAssessmentResult($scenario['teamId'], $scenario['classroomId'], $assessmentId, $scenario['enrollmentId']);

            return DB::table('enrollments')->where('id', $scenario['enrollmentId']);
        },
    ],
    'conceito' => [
        'assessment_results_team_id_concept_id_foreign',
        function (array $scenario, int $assessmentId): Builder {
            $conceptId = insertSchemeConcept($scenario['teamId'], insertGradingScheme($scenario['teamId']));
            insertAssessmentResult($scenario['teamId'], $scenario['classroomId'], $assessmentId, $scenario['enrollmentId'], [
                'concept_id' => $conceptId,
            ]);

            return DB::table('grading_scheme_concepts')->where('id', $conceptId);
        },
    ],
    'quem lançou' => [
        'assessment_results_recorded_by_foreign',
        function (array $scenario, int $assessmentId): Builder {
            $userId = insertUser();
            insertAssessmentResult($scenario['teamId'], $scenario['classroomId'], $assessmentId, $scenario['enrollmentId'], [
                'recorded_by' => $userId,
            ]);

            return DB::table('users')->where('id', $userId);
        },
    ],
]);
