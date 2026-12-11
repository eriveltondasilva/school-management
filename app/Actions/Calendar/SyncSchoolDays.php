<?php

declare(strict_types=1);

namespace App\Actions\Calendar;

use App\Enums\CalendarEventEffect;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\CalendarEvent;
use App\Models\SchoolDay;
use App\Support\CurrentTeam;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

final class SyncSchoolDays
{
    public function __construct(private readonly CurrentTeam $currentTeam) {}

    /**
     * Pass $removing when an event is about to be deleted: its rows must be
     * rewritten first because the foreign key restricts the deletion.
     */
    public function handle(AcademicYear $academicYear, ?CalendarEvent $removing = null): void
    {
        $this->currentTeam->runAs($academicYear->team_id, fn () => DB::transaction(function () use ($academicYear, $removing): void {
            AcademicYear::query()->whereKey($academicYear->id)->lockForUpdate()->firstOrFail();

            $this->persist($academicYear, $this->expectedDays($academicYear, $removing));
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
     * @param  array<string, array<string, mixed>>  $expected
     */
    private function persist(AcademicYear $academicYear, array $expected): void
    {
        $existing = SchoolDay::query()
            ->where('academic_year_id', $academicYear->id)
            ->get()
            ->keyBy(fn (SchoolDay $day): string => "{$day->classroom_id}|{$day->date->toDateString()}");

        $existing->diffKeys($expected)->each(fn (SchoolDay $day) => $day->delete());

        foreach ($expected as $key => $attributes) {
            $day = $existing->get($key) ?? new SchoolDay(['academic_year_id' => $academicYear->id]);

            $day->fill($attributes)->save();
        }
    }
}
