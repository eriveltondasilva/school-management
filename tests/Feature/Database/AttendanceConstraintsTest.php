<?php

declare(strict_types=1);

use App\Models\Attendance;

test('a chamada diária não repete o aluno na data', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = insertClassroomScenario();
    insertAttendance($team, $classroom, $enrollment);

    expectUniqueViolation(fn () => insertAttendance($team, $classroom, $enrollment), 'attendances_daily_unique');
});

test('a chamada por aula não repete o aluno na mesma aula', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment, 'subjectId' => $subject] = insertClassroomScenario();
    $lesson = ['subject_id' => $subject, 'lesson_number' => 1];
    insertAttendance($team, $classroom, $enrollment, $lesson);
    insertAttendance($team, $classroom, $enrollment, [...$lesson, 'lesson_number' => 2]);

    expectUniqueViolation(fn () => insertAttendance($team, $classroom, $enrollment, $lesson), 'attendances_lesson_unique');
});

test('disciplina e número da aula vêm juntos', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment, 'subjectId' => $subject] = insertClassroomScenario();

    expectCheckViolation(fn () => insertAttendance($team, $classroom, $enrollment, ['subject_id' => $subject]), 'attendances_lesson_check');
    expectCheckViolation(fn () => insertAttendance($team, $classroom, $enrollment, ['lesson_number' => 1]), 'attendances_lesson_check');
});

test('a justificativa existe somente em falta justificada', function (): void {
    ['teamId' => $team, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = insertClassroomScenario();

    expectCheckViolation(fn () => insertAttendance($team, $classroom, $enrollment, ['status' => 'justified']), 'attendances_justification_check');
    expectCheckViolation(fn () => insertAttendance($team, $classroom, $enrollment, ['justified_reason' => 'health']), 'attendances_justification_check');
    expectCheckViolation(
        fn () => insertAttendance($team, $classroom, $enrollment, ['status' => 'justified', 'justified_reason' => 'flu']),
        'attendances_justified_reason_check',
    );
});

test('a turma é a da matrícula e a disciplina é da turma', function (): void {
    ['teamId' => $team, 'academicYearId' => $year, 'classroomId' => $classroom, 'enrollmentId' => $enrollment] = insertClassroomScenario();
    $otherClassroom = insertClassroom($team, $year);
    $foreignSubject = insertSubject($team);

    expectForeignKeyViolation(fn () => insertAttendance($team, $otherClassroom, $enrollment));
    expectForeignKeyViolation(fn () => insertAttendance($team, $classroom, $enrollment, ['subject_id' => $foreignSubject, 'lesson_number' => 1]));
});

test('não aceita matrícula de outra escola', function (): void {
    $first = insertClassroomScenario();
    $second = insertClassroomScenario();

    expectForeignKeyViolation(fn () => insertAttendance($first['teamId'], $first['classroomId'], $second['enrollmentId']));
});

test('a factory gera chamadas coerentes e esconde a justificativa', function (): void {
    $attendance = Attendance::factory()->perLesson()->justified()->create();

    expect($attendance->exists)->toBeTrue()
        ->and($attendance->getAttributes())->toHaveKey('justified_reason')
        ->and($attendance->getHidden())->toContain('justified_reason');
});
