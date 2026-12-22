<?php

declare(strict_types=1);

use App\Actions\Calendar\SyncSchoolDays;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CalendarEvent;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\SchoolDay;
use App\Models\Team;
use App\Support\CurrentTeam;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $team = Team::factory()->create();
    app(CurrentTeam::class)->set($team);

    $this->year = AcademicYear::factory()->create(['team_id' => $team->id]);
    $owner = ['team_id' => $team->id, 'academic_year_id' => $this->year->id];
    $this->owner = $owner;

    // Two full weeks: 10 weekdays.
    AcademicPeriod::factory()->create([...$owner, 'start_date' => '2026-02-02', 'end_date' => '2026-02-13']);

    $this->holiday = CalendarEvent::factory()->holiday()->on('2026-02-04')->create($owner);
    CalendarEvent::factory()->makeupDay(3)->on('2026-02-07')->create($owner);
    $this->classroom = Classroom::factory()->create($owner);
    CalendarEvent::factory()->holiday()->on('2026-02-05')->create([...$owner, 'classroom_id' => $this->classroom->id]);

    app(SyncSchoolDays::class)->handle($this->year);
});

function schoolDaysSnapshot(): array
{
    return SchoolDay::query()
        ->orderBy('date')
        ->orderBy('classroom_id')
        ->get()
        ->map(fn (SchoolDay $day): array => [
            $day->date->toDateString(),
            $day->classroom_id,
            $day->calendar_event_id,
            $day->is_instructional,
            $day->description,
            $day->follows_weekday,
        ])
        ->all();
}

test('gera os dias letivos a partir dos períodos e eventos', function (): void {
    $school = SchoolDay::query()->whereNull('classroom_id');
    $saturday = SchoolDay::query()->whereDate('date', '2026-02-07')->sole();

    expect((clone $school)->count())->toBe(11)
        ->and((clone $school)->where('is_instructional', true)->count())->toBe(10)
        ->and($saturday->follows_weekday)->toBe(3)
        ->and(SchoolDay::query()->where('classroom_id', $this->classroom->id)->sole()->is_instructional)->toBeFalse();
});

test('o estado atual é igual ao reconstruído a partir dos eventos', function (): void {
    $holidayRow = SchoolDay::query()->where('calendar_event_id', $this->holiday->id)->sole();

    app(SyncSchoolDays::class)->handle($this->year, removing: $this->holiday);
    $this->holiday->delete();

    expect($holidayRow->fresh()->is_instructional)->toBeTrue();

    $current = schoolDaysSnapshot();

    SchoolDay::query()->delete();
    app(SyncSchoolDays::class)->handle($this->year);

    expect(schoolDaysSnapshot())->toBe($current);
});

function rollCall(Classroom $classroom, string $date, bool $perLesson = false): void
{
    $enrollment = Enrollment::factory()->forClassroom($classroom)->create();
    $factory = Attendance::factory();

    if ($perLesson) {
        $factory = $factory->perLesson();
    }

    $factory->create(['team_id' => $classroom->team_id, 'enrollment_id' => $enrollment->id, 'date' => $date]);
}

test('recusa cancelar um dia que já tem chamada', function (bool $onlyClassroom): void {
    rollCall($this->classroom, '2026-02-03');
    CalendarEvent::factory()->holiday()->on('2026-02-03')->create([
        ...$this->owner,
        'classroom_id' => $onlyClassroom ? $this->classroom->id : null,
    ]);
    $before = schoolDaysSnapshot();

    expect(fn () => app(SyncSchoolDays::class)->handle($this->year))->toThrow(ValidationException::class)
        ->and(schoolDaysSnapshot())->toBe($before);
})->with([
    'escola toda' => false,
    'só a turma' => true,
]);

test('recusa remover o sábado letivo que já tem chamada', function (): void {
    rollCall($this->classroom, '2026-02-07');
    $makeupDay = CalendarEvent::query()->whereDate('start_date', '2026-02-07')->sole();

    expect(fn () => app(SyncSchoolDays::class)->handle($this->year, removing: $makeupDay))
        ->toThrow(ValidationException::class);
});

test('recusa trocar o dia da grade quando há chamada por aula', function (): void {
    rollCall($this->classroom, '2026-02-07', perLesson: true);
    CalendarEvent::query()->whereDate('start_date', '2026-02-07')->sole()->update(['follows_weekday' => 4]);

    expect(fn () => app(SyncSchoolDays::class)->handle($this->year))->toThrow(ValidationException::class);
});

test('aceita trocar o dia da grade quando a chamada é diária', function (): void {
    rollCall($this->classroom, '2026-02-07');
    CalendarEvent::query()->whereDate('start_date', '2026-02-07')->sole()->update(['follows_weekday' => 4]);

    app(SyncSchoolDays::class)->handle($this->year);

    expect(SchoolDay::query()->whereDate('date', '2026-02-07')->sole()->follows_weekday)->toBe(4);
});

test('aceita mudar só o título de um evento em dia com chamada', function (): void {
    rollCall($this->classroom, '2026-02-07', perLesson: true);
    CalendarEvent::query()->whereDate('start_date', '2026-02-07')->sole()->update(['title' => 'Reposição']);

    app(SyncSchoolDays::class)->handle($this->year);

    expect(SchoolDay::query()->whereDate('date', '2026-02-07')->sole()->description)->toBe('Reposição');
});
