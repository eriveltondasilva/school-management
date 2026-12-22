<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\JustifiedAbsenceReason;
use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $classroom_id
 * @property int $enrollment_id
 * @property CarbonImmutable $date
 * @property AttendanceStatus $status
 * @property JustifiedAbsenceReason|null $justified_reason
 * @property int|null $subject_id
 * @property int|null $lesson_number
 * @property int $recorded_by
 */
#[Fillable(['classroom_id', 'enrollment_id', 'date', 'status', 'justified_reason', 'subject_id', 'lesson_number', 'recorded_by'])]
// Hidden so the reason only reaches a response when a Resource exposes it on purpose.
#[Hidden(['justified_reason'])]
final class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'classroom_id' => 'integer',
            'enrollment_id' => 'integer',
            'date' => 'immutable_date',
            'status' => AttendanceStatus::class,
            'justified_reason' => JustifiedAbsenceReason::class,
            'subject_id' => 'integer',
            'lesson_number' => 'integer',
            'recorded_by' => 'integer',
        ];
    }
}
