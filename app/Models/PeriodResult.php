<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PeriodResultSource;
use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\PeriodResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $enrollment_id
 * @property int $subject_id
 * @property int $academic_period_id
 * @property PeriodResultSource $source
 * @property PeriodResultSource|null $original_source
 * @property string|null $average
 * @property string|null $recovery_score
 * @property string|null $score
 * @property int|null $concept_id
 * @property int|null $recorded_by
 * @property int|null $imported_by
 * @property CarbonImmutable|null $closed_at
 */
// `closed_at` is not fillable: only the closing and reopening actions may write it.
#[Fillable(['enrollment_id', 'subject_id', 'academic_period_id', 'source', 'original_source', 'average', 'recovery_score', 'score', 'concept_id', 'recorded_by', 'imported_by'])]
final class PeriodResult extends Model
{
    /** @use HasFactory<PeriodResultFactory> */
    use BelongsToTeam, HasFactory;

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
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    /**
     * @return BelongsTo<GradingSchemeConcept, $this>
     */
    public function concept(): BelongsTo
    {
        return $this->belongsTo(GradingSchemeConcept::class, 'concept_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enrollment_id' => 'integer',
            'subject_id' => 'integer',
            'academic_period_id' => 'integer',
            'source' => PeriodResultSource::class,
            'original_source' => PeriodResultSource::class,
            'average' => 'decimal:2',
            'recovery_score' => 'decimal:2',
            'score' => 'decimal:2',
            'concept_id' => 'integer',
            'recorded_by' => 'integer',
            'imported_by' => 'integer',
            'closed_at' => 'immutable_datetime',
        ];
    }
}
