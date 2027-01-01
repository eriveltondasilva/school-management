<?php

declare(strict_types=1);

use App\Enums\LessonExceptionType;
use App\Models\LessonException;
use App\Models\LessonSlot;
use App\Models\TimetableEntry;
use Illuminate\Support\Facades\DB;

// The factories build a chain of rows across tables; the foreign keys reject an inconsistent chain.
test('a factory da entrada da grade monta grade, turma, horário e disciplina coerentes', function (): void {
    $entry = TimetableEntry::factory()->create();

    $timetableClassroomId = DB::table('classroom_timetables')->where('id', $entry->timetable_id)->value('classroom_id');

    expect($entry->classroom_id)->toBe($timetableClassroomId);
});

test('a factory cria várias entradas da grade na mesma escola', function (): void {
    $first = TimetableEntry::factory()->create();
    $second = TimetableEntry::factory()->create(['team_id' => $first->team_id]);

    expect($second->lesson_slot_id)->not->toBe($first->lesson_slot_id);
});

test('a factory do horário calcula os horários pelo número da aula', function (): void {
    $slot = LessonSlot::factory()->lesson(3)->create();

    $row = DB::table('lesson_slots')->where('id', $slot->id)->first();

    expect($row->starts_at)->toBe('08:40:00')
        ->and($row->ends_at)->toBe('09:30:00');
});

test('a factory da exceção de aula cria cada tipo com o substituto certo', function (): void {
    $cancelled = LessonException::factory()->cancelled()->create();
    $extra = LessonException::factory()->extra()->create();
    $substituted = LessonException::factory()->substituted()->create();

    $rows = DB::table('lesson_exceptions')->whereIn('id', [$cancelled->id, $extra->id, $substituted->id])->pluck('substitute_user_id', 'type');

    expect($rows[LessonExceptionType::Cancelled->value])->toBeNull()
        ->and($rows[LessonExceptionType::Extra->value])->toBeNull()
        ->and($rows[LessonExceptionType::Substituted->value])->not->toBeNull();
});
