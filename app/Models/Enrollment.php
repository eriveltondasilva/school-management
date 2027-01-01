<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EnrollmentOutcome;
use App\Enums\EnrollmentStatus;
use App\Enums\FailureReason;
use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $team_id
 * @property int $student_id
 * @property int $classroom_id
 * @property int $academic_year_id
 * @property EnrollmentStatus $status
 * @property CarbonImmutable $enrolled_on
 * @property CarbonImmutable|null $left_on
 * @property EnrollmentOutcome|null $outcome
 * @property EnrollmentOutcome|null $calculated_outcome
 * @property FailureReason|null $failure_reason
 * @property string|null $outcome_override_reason
 * @property int|null $outcome_override_by
 * @property CarbonImmutable|null $outcome_override_at
 * @property string|null $final_attendance_percentage
 * @property int|null $imported_attendance_present
 * @property int|null $imported_attendance_total
 * @property string|null $origin_school_name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
// The year result (outcome, calculated_outcome, failure_reason, override and final attendance) is not fillable:
// only the closing and override actions may write it, by direct assignment.
#[Fillable([
    'student_id',
    'classroom_id',
    'academic_year_id',
    'status',
    'enrolled_on',
    'left_on',
    'origin_school_name',
    'imported_attendance_present',
    'imported_attendance_total',
])]
final class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use BelongsToTeam, HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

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
    public function outcomeOverrideBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'outcome_override_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'enrolled_on' => 'immutable_date',
            'left_on' => 'immutable_date',
            'outcome' => EnrollmentOutcome::class,
            'calculated_outcome' => EnrollmentOutcome::class,
            'failure_reason' => FailureReason::class,
            'outcome_override_at' => 'immutable_datetime',
            // A string ("92.50"), never a float: grade math is exact (plan 04).
            'final_attendance_percentage' => 'decimal:2',
            'imported_attendance_present' => 'integer',
            'imported_attendance_total' => 'integer',
        ];
    }
}
