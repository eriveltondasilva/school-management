<?php

declare(strict_types=1);

use App\Models\Team;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One school with a classroom that has one subject, ready to receive timetable rows.
 *
 * @return array{teamId: int, yearId: int, classroomId: int, subjectId: int}
 */
function timetableScenario(): array
{
    $teamId = Team::factory()->create()->id;
    $yearId = insertAcademicYear($teamId);
    $classroomId = insertClassroom($teamId, $yearId);
    $subjectId = insertSubject($teamId);
    insertClassroomSubject($teamId, $classroomId, $subjectId);

    return compact('teamId', 'yearId', 'classroomId', 'subjectId');
}

// lesson_slots

test('lesson_slots: o número da aula é único por escola e turno', function (): void {
    $teamId = Team::factory()->create()->id;
    insertLessonSlot($teamId, ['lesson_number' => 1]);

    expectUniqueViolation(
        fn () => insertLessonSlot($teamId, ['lesson_number' => 1]),
        'lesson_slots_team_id_shift_lesson_number_unique',
    );
});

test('lesson_slots: o mesmo número é aceito em outro turno e em outra escola', function (): void {
    $teamId = Team::factory()->create()->id;
    insertLessonSlot($teamId, ['lesson_number' => 1]);

    expect(insertLessonSlot($teamId, ['lesson_number' => 1, 'shift' => 'afternoon']))->toBeInt();
    expect(insertLessonSlot(Team::factory()->create()->id, ['lesson_number' => 1]))->toBeInt();
});

test('lesson_slots: início antes do fim, número a partir de 1 e turno válido', function (): void {
    $teamId = Team::factory()->create()->id;

    expectCheckViolation(
        fn () => insertLessonSlot($teamId, ['starts_at' => '08:00:00', 'ends_at' => '08:00:00']),
        'lesson_slots_times_check',
    );
    expectCheckViolation(fn () => insertLessonSlot($teamId, ['lesson_number' => 0]), 'lesson_slots_lesson_number_check');
    expectCheckViolation(fn () => insertLessonSlot($teamId, ['shift' => 'night']), 'lesson_slots_shift_check');
});

// classroom_timetables

test('classroom_timetables: vigências da mesma turma não podem se sobrepor', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId] = timetableScenario();
    insertClassroomTimetable($teamId, $classroomId, ['valid_from' => '2026-02-02', 'valid_until' => '2026-06-30']);

    // The last day of a version is inclusive, so the next one can only start the day after.
    expectDatabaseRejection(
        '23P01',
        fn () => insertClassroomTimetable($teamId, $classroomId, ['valid_from' => '2026-06-30']),
        'classroom_timetables_no_overlap',
    );
    expect(insertClassroomTimetable($teamId, $classroomId, ['valid_from' => '2026-07-01']))->toBeInt();
});

test('classroom_timetables: só uma versão pode estar em aberto por turma', function (): void {
    ['teamId' => $teamId, 'yearId' => $yearId, 'classroomId' => $classroomId] = timetableScenario();
    insertClassroomTimetable($teamId, $classroomId, ['valid_from' => '2026-02-02']);

    expectDatabaseRejection(
        '23P01',
        fn () => insertClassroomTimetable($teamId, $classroomId, ['valid_from' => '2026-09-01']),
        'classroom_timetables_no_overlap',
    );
    // Another classroom has its own timeline.
    expect(insertClassroomTimetable($teamId, insertClassroom($teamId, $yearId)))->toBeInt();
});

test('classroom_timetables: o fim da vigência não pode ser anterior ao início', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId] = timetableScenario();

    expectCheckViolation(
        fn () => insertClassroomTimetable($teamId, $classroomId, ['valid_from' => '2026-03-02', 'valid_until' => '2026-03-01']),
        'classroom_timetables_dates_check',
    );
});

test('classroom_timetables: a turma tem de ser da mesma escola', function (): void {
    ['classroomId' => $classroomId] = timetableScenario();
    $otherTeamId = Team::factory()->create()->id;

    expectForeignKeyViolation(fn () => insertClassroomTimetable($otherTeamId, $classroomId));
});

// timetable_entries

test('timetable_entries: o dia da semana vai de 1 a 7', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();
    $timetableId = insertClassroomTimetable($teamId, $classroomId);
    $slotId = insertLessonSlot($teamId);

    expectCheckViolation(
        fn () => insertTimetableEntry($teamId, $timetableId, $classroomId, $slotId, $subjectId, ['weekday' => 8]),
        'timetable_entries_weekday_check',
    );
    expect(insertTimetableEntry($teamId, $timetableId, $classroomId, $slotId, $subjectId, ['weekday' => 7]))->toBeInt();
});

test('timetable_entries: um horário só recebe uma disciplina por dia da semana', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();
    $timetableId = insertClassroomTimetable($teamId, $classroomId);
    $slotId = insertLessonSlot($teamId);
    insertTimetableEntry($teamId, $timetableId, $classroomId, $slotId, $subjectId);

    $otherSubjectId = insertSubject($teamId);
    insertClassroomSubject($teamId, $classroomId, $otherSubjectId);

    expectUniqueViolation(
        fn () => insertTimetableEntry($teamId, $timetableId, $classroomId, $slotId, $otherSubjectId),
        'timetable_entries_timetable_id_weekday_lesson_slot_id_unique',
    );
    expect(insertTimetableEntry($teamId, $timetableId, $classroomId, $slotId, $otherSubjectId, ['weekday' => 2]))->toBeInt();
});

test('timetable_entries: a disciplina tem de pertencer à turma', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId] = timetableScenario();
    $timetableId = insertClassroomTimetable($teamId, $classroomId);
    $slotId = insertLessonSlot($teamId);
    $subjectOutsideClassroomId = insertSubject($teamId);

    expectForeignKeyViolation(
        fn () => insertTimetableEntry($teamId, $timetableId, $classroomId, $slotId, $subjectOutsideClassroomId),
    );
});

test('timetable_entries: a turma da entrada tem de ser a da grade', function (): void {
    ['teamId' => $teamId, 'yearId' => $yearId, 'classroomId' => $classroomId] = timetableScenario();
    $otherClassroomId = insertClassroom($teamId, $yearId);
    $otherSubjectId = insertSubject($teamId);
    insertClassroomSubject($teamId, $otherClassroomId, $otherSubjectId);
    $timetableId = insertClassroomTimetable($teamId, $classroomId);
    $slotId = insertLessonSlot($teamId);

    expectForeignKeyViolation(
        fn () => insertTimetableEntry($teamId, $timetableId, $otherClassroomId, $slotId, $otherSubjectId),
    );
});

test('timetable_entries: o horário tem de ser da mesma escola', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();
    $timetableId = insertClassroomTimetable($teamId, $classroomId);
    $slotOfOtherTeamId = insertLessonSlot(Team::factory()->create()->id);

    expectForeignKeyViolation(
        fn () => insertTimetableEntry($teamId, $timetableId, $classroomId, $slotOfOtherTeamId, $subjectId),
    );
});

test('timetable_entries: grade, horário e disciplina em uso não podem ser apagados', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();
    $timetableId = insertClassroomTimetable($teamId, $classroomId);
    $slotId = insertLessonSlot($teamId);
    insertTimetableEntry($teamId, $timetableId, $classroomId, $slotId, $subjectId);

    expectRestrictViolation(fn () => DB::table('classroom_timetables')->where('id', $timetableId)->delete());
    expectRestrictViolation(fn () => DB::table('lesson_slots')->where('id', $slotId)->delete());
    expectRestrictViolation(
        fn () => DB::table('classroom_subjects')->where('classroom_id', $classroomId)->where('subject_id', $subjectId)->delete(),
    );
});

// lesson_exceptions

test('lesson_exceptions: uma exceção por turma, data, disciplina e número da aula', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();
    insertLessonException($teamId, $classroomId, $subjectId);

    expectUniqueViolation(
        fn () => insertLessonException($teamId, $classroomId, $subjectId),
        'lesson_exceptions_lesson_unique',
    );
    expect(insertLessonException($teamId, $classroomId, $subjectId, ['lesson_number' => 2]))->toBeInt();
});

test('lesson_exceptions: a substituição exige o substituto e os outros tipos não', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();

    expectCheckViolation(
        fn () => insertLessonException($teamId, $classroomId, $subjectId, ['type' => 'substituted']),
        'lesson_exceptions_substitute_check',
    );
    expect(insertLessonException($teamId, $classroomId, $subjectId, [
        'type' => 'substituted',
        'substitute_user_id' => insertUser(),
    ]))->toBeInt();
    expect(insertLessonException($teamId, $classroomId, $subjectId, ['type' => 'cancelled', 'lesson_number' => 2]))->toBeInt();
    expect(insertLessonException($teamId, $classroomId, $subjectId, ['type' => 'extra', 'lesson_number' => 3]))->toBeInt();
});

test('lesson_exceptions: aula cancelada ou extra não tem substituto', function (string $type): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();

    expectCheckViolation(
        fn () => insertLessonException($teamId, $classroomId, $subjectId, [
            'type' => $type,
            'substitute_user_id' => insertUser(),
        ]),
        'lesson_exceptions_substitute_check',
    );
})->with(['cancelled', 'extra']);

test('lesson_exceptions: tipo válido e número da aula a partir de 1', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId, 'subjectId' => $subjectId] = timetableScenario();

    expectCheckViolation(
        fn () => insertLessonException($teamId, $classroomId, $subjectId, ['type' => 'moved']),
        'lesson_exceptions_type_check',
    );
    expectCheckViolation(
        fn () => insertLessonException($teamId, $classroomId, $subjectId, ['lesson_number' => 0]),
        'lesson_exceptions_lesson_number_check',
    );
});

test('lesson_exceptions: a disciplina tem de pertencer à turma, da mesma escola', function (): void {
    ['teamId' => $teamId, 'classroomId' => $classroomId] = timetableScenario();
    $subjectOutsideClassroomId = insertSubject($teamId);
    ['classroomId' => $otherClassroomId, 'subjectId' => $otherSubjectId] = timetableScenario();

    expectForeignKeyViolation(fn () => insertLessonException($teamId, $classroomId, $subjectOutsideClassroomId));
    expectForeignKeyViolation(fn () => insertLessonException($teamId, $otherClassroomId, $otherSubjectId));
});

test('turma e usuários referenciados pela grade e pelas exceções não podem ser apagados', function (string $constraint, Closure $arrange): void {
    $target = $arrange(timetableScenario());

    expectRestrictViolation(fn () => $target->delete(), $constraint);
})->with([
    'turma com grade' => ['classroom_timetables_team_id_classroom_id_foreign', function (array $scenario): Builder {
        $classroomId = insertClassroom($scenario['teamId'], $scenario['yearId']);
        insertClassroomTimetable($scenario['teamId'], $classroomId);

        return DB::table('classrooms')->where('id', $classroomId);
    }],
    'quem criou a grade' => ['classroom_timetables_created_by_foreign', function (array $scenario): Builder {
        $userId = insertUser();
        insertClassroomTimetable($scenario['teamId'], $scenario['classroomId'], ['created_by' => $userId]);

        return DB::table('users')->where('id', $userId);
    }],
    'disciplina da turma com exceção' => ['lesson_exceptions_team_id_classroom_id_subject_id_foreign', function (array $scenario): Builder {
        insertLessonException($scenario['teamId'], $scenario['classroomId'], $scenario['subjectId']);

        return DB::table('classroom_subjects')->where('classroom_id', $scenario['classroomId']);
    }],
    'quem criou a exceção' => ['lesson_exceptions_created_by_foreign', function (array $scenario): Builder {
        $userId = insertUser();
        insertLessonException($scenario['teamId'], $scenario['classroomId'], $scenario['subjectId'], ['created_by' => $userId]);

        return DB::table('users')->where('id', $userId);
    }],
    'substituto' => ['lesson_exceptions_substitute_user_id_foreign', function (array $scenario): Builder {
        $userId = insertUser();
        insertLessonException($scenario['teamId'], $scenario['classroomId'], $scenario['subjectId'], [
            'type' => 'substituted',
            'substitute_user_id' => $userId,
        ]);

        return DB::table('users')->where('id', $userId);
    }],
]);
