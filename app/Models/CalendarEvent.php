<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CalendarEventEffect;
use App\Enums\CalendarEventType;
use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\CalendarEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $academic_year_id
 * @property int|null $classroom_id
 * @property string $title
 * @property CalendarEventType $type
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property CalendarEventEffect $effect
 * @property int|null $follows_weekday
 * @property int $created_by
 */
#[Fillable(['academic_year_id', 'classroom_id', 'title', 'type', 'start_date', 'end_date', 'effect', 'follows_weekday'])]
final class CalendarEvent extends Model
{
    /** @use HasFactory<CalendarEventFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'classroom_id' => 'integer',
            'type' => CalendarEventType::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'effect' => CalendarEventEffect::class,
            'follows_weekday' => 'integer',
        ];
    }
}
