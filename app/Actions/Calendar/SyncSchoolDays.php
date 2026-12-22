<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Enums\CalendarEventEffect;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CalendarEvent;
use App\Models\Classroom;
use App\Models\SchoolDay;
use App\Support\CurrentTeam;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SyncSchoolDays
{
    public function __construct(private readonly CurrentTeam $currentTeam) {}

    /**
     * Pass $removing when an event is about to be deleted: its rows must be
     * rewritten first because the foreign key restricts the deletion.
     *
     * @throws ValidationException when a day that already has roll call would change
     */
    public function handle(AcademicYear $academicYear, ?CalendarEvent $removing = null): void
    {
        $this->currentTeam->runAs($academicYear->team_id, fn () => DB::transaction(function () use ($academicYear, $removing): void {
            AcademicYear::query()->whereKey($academicYear->id)->lockForUpdate()->firstOrFail();

            $existing = SchoolDay::query()
                ->where('academic_year_id', $academicYear->id)
                ->get()
                ->keyBy(fn (SchoolDay $day): string => "{$day->classroom_id}|{$day->date->toDateString()}");
            $expected = $this->expectedDays($academicYear, $removing);

            $this->ensureRollCallsArePreserved($academicYear, $existing, $expected);
            $this->persist($academicYear, $existing, $expected);
        }));
    }

    /**
     * Keys are "classroomId|date"; an empty classroom id means the whole school.
     *
     * @return array<string, array<string, mixed>>
     */
    private function expectedDays(AcademicYear $academicYear, ?CalendarEvent $removing): array
    {
        $days = $this->weekdaysInPeriods($academicYear);

        $events = CalendarEvent::query()
            ->where('academic_year_id', $academicYear->id)
            ->where('effect', '!=', CalendarEventEffect::None)
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->reject(fn (CalendarEvent $event): bool => $event->is($removing))
            // Classroom events come last so they can see every school day, including extra Saturdays.
            ->sortBy(fn (CalendarEvent $event): bool => $event->classroom_id !== null);

        foreach ($events as $event) {
            $isInstructional = $event->effect === CalendarEventEffect::Instructional;

            foreach (CarbonPeriod::create($event->start_date, $event->end_date) as $date) {
                $day = $date->toDateString();

                // A cancellation only matters where the school would otherwise have a day.
                if (! $isInstructional && ! isset($days["|{$day}"])) {
                    continue;
                }

                $days["{$event->classroom_id}|{$day}"] = [
                    'classroom_id' => $event->classroom_id,
                    'calendar_event_id' => $event->id,
                    'date' => $day,
                    'is_instructional' => $isInstructional,
                    'description' => $event->title,
                    'follows_weekday' => $event->follows_weekday,
                ];
            }
        }

        return $days;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function weekdaysInPeriods(AcademicYear $academicYear): array
    {
        $days = [];

        foreach (AcademicPeriod::query()->where('academic_year_id', $academicYear->id)->get() as $period) {
            foreach (CarbonPeriod::create($period->start_date, $period->end_date) as $date) {
                if (! $date->isWeekday()) {
                    continue;
                }

                $days["|{$date->toDateString()}"] = [
                    'classroom_id' => null,
                    'calendar_event_id' => null,
                    'date' => $date->toDateString(),
                    'is_instructional' => true,
                    'description' => null,
                    'follows_weekday' => null,
                ];
            }
        }

        return $days;
    }

    /**
     * Compares what each classroom actually sees, because a new classroom row can override
     * a school day without changing any stored row.
     *
     * @param  Collection<string, SchoolDay>  $existing
     * @param  array<string, array<string, mixed>>  $expected
     */
    private function ensureRollCallsArePreserved(AcademicYear $academicYear, Collection $existing, array $expected): void
    {
        $current = $existing
            ->map(fn (SchoolDay $day): array => [
                'is_instructional' => $day->is_instructional,
                'follows_weekday' => $day->follows_weekday,
            ])
            ->all();

        $rollCalls = Attendance::query()
            ->whereIn('classroom_id', Classroom::query()->select('id')->where('academic_year_id', $academicYear->id))
            ->select(['classroom_id', 'date'])
            ->selectRaw('bool_or(lesson_number IS NOT NULL) AS has_lessons')
            ->groupBy('classroom_id', 'date')
            ->orderBy('date')
            ->toBase()
            ->get();

        $affectedDates = [];

        foreach ($rollCalls as $rollCall) {
            $date = CarbonImmutable::parse($rollCall->date);
            $before = $this->followedWeekday($current, (int) $rollCall->classroom_id, $date);
            $after = $this->followedWeekday($expected, (int) $rollCall->classroom_id, $date);

            // The weekday only picks the timetable, so it does not matter to a daily roll call.
            if ($before !== null && ($after === null || ($rollCall->has_lessons && $after !== $before))) {
                $affectedDates[$date->toDateString()] = $date->format('d/m/Y');
            }
        }

        if ($affectedDates !== []) {
            throw ValidationException::withMessages([
                'school_days' => __('This change affects days that already have roll call: :dates.', [
                    'dates' => implode(', ', $affectedDates),
                ]),
            ]);
        }
    }

    /**
     * The weekday whose timetable applies to the classroom on that date, or null without classes.
     *
     * @param  array<string, array<string, mixed>>  $days
     */
    private function followedWeekday(array $days, int $classroomId, CarbonImmutable $date): ?int
    {
        $key = $date->toDateString();
        $day = $days["{$classroomId}|{$key}"] ?? $days["|{$key}"] ?? null;

        if ($day === null || ! $day['is_instructional']) {
            return null;
        }

        return (int) ($day['follows_weekday'] ?? $date->dayOfWeekIso);
    }

    /**
     * @param  Collection<string, SchoolDay>  $existing
     * @param  array<string, array<string, mixed>>  $expected
     */
    private function persist(AcademicYear $academicYear, Collection $existing, array $expected): void
    {
        $existing->diffKeys($expected)->each(fn (SchoolDay $day) => $day->delete());

        foreach ($expected as $key => $attributes) {
            $day = $existing->get($key) ?? new SchoolDay(['academic_year_id' => $academicYear->id]);

            $day->fill($attributes)->save();
        }
    }
}
