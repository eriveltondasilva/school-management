<?php

declare(strict_types=1);

use App\Models\Assessment;

test('só a recuperação final dispensa o período', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'subjectId' => $subject, 'periodId' => $period] = insertClassroomScenario();

    expectCheckViolation(fn () => insertAssessment($team, $classroom, $subject, null), 'assessments_period_check');
    expectCheckViolation(fn () => insertAssessment($team, $classroom, $subject, $period, ['type' => 'final_recovery']), 'assessments_period_check');
});

test('o peso é positivo', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'subjectId' => $subject, 'periodId' => $period] = insertClassroomScenario();

    expectCheckViolation(fn () => insertAssessment($team, $classroom, $subject, $period, ['weight' => 0]), 'assessments_weight_check');
});

test('há uma recuperação por período e uma final', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'subjectId' => $subject, 'periodId' => $period] = insertClassroomScenario();
    insertAssessment($team, $classroom, $subject, $period);
    insertAssessment($team, $classroom, $subject, $period);
    insertAssessment($team, $classroom, $subject, $period, ['type' => 'period_recovery']);
    insertAssessment($team, $classroom, $subject, null, ['type' => 'final_recovery']);

    expectUniqueViolation(
        fn () => insertAssessment($team, $classroom, $subject, $period, ['type' => 'period_recovery']),
        'assessments_period_recovery_unique',
    );
    expectUniqueViolation(
        fn () => insertAssessment($team, $classroom, $subject, null, ['type' => 'final_recovery']),
        'assessments_final_recovery_unique',
    );
});

test('não aceita disciplina fora da turma nem período de outra escola', function (): void {
    $first = insertClassroomScenario();
    $second = insertClassroomScenario();
    $foreignSubject = insertSubject($first['teamId']);

    expectForeignKeyViolation(fn () => insertAssessment($first['teamId'], $first['classroomId'], $foreignSubject, $first['periodId']));
    expectForeignKeyViolation(fn () => insertAssessment($first['teamId'], $first['classroomId'], $first['subjectId'], $second['periodId']));
});

test('a factory reaproveita o período do ano', function (): void {
    $first = Assessment::factory()->create();
    $second = Assessment::factory()->create(['team_id' => $first->team_id]);
    $final = Assessment::factory()->finalRecovery()->create(['team_id' => $first->team_id]);

    expect($second->academic_period_id)->toBe($first->academic_period_id)
        ->and($final->academic_period_id)->toBeNull();
});
