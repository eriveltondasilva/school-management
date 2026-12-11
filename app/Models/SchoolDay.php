<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Derived from periods and calendar events: only SyncSchoolDays writes it.
 *
 * @property int $id
 * @property int $team_id
 * @property int $academic_year_id
 * @property int|null $classroom_id
 * @property int|null $calendar_event_id
 * @property CarbonImmutable $date
 * @property bool $is_instructional
 * @property string|null $description
 * @property int|null $follows_weekday
 */
#[Fillable(['academic_year_id', 'classroom_id', 'calendar_event_id', 'date', 'is_instructional', 'description', 'follows_weekday'])]
final class SchoolDay extends Model
{
    use BelongsToTeam;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'classroom_id' => 'integer',
            'calendar_event_id' => 'integer',
            'date' => 'immutable_date',
            'is_instructional' => 'boolean',
            'follows_weekday' => 'integer',
        ];
    }
}
