<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\SubjectResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $enrollment_id
 * @property int $subject_id
 * @property string|null $annual_average
 * @property string|null $final_recovery_score
 * @property string|null $final_score
 * @property int|null $concept_id
 * @property int|null $recorded_by
 * @property CarbonImmutable|null $closed_at
 */
// `closed_at` is not fillable: only the closing and reopening actions may write it.
#[Fillable(['enrollment_id', 'subject_id', 'annual_average', 'final_recovery_score', 'final_score', 'concept_id', 'recorded_by'])]
final class SubjectResult extends Model
{
    /** @use HasFactory<SubjectResultFactory> */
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enrollment_id' => 'integer',
            'subject_id' => 'integer',
            'annual_average' => 'decimal:2',
            'final_recovery_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'concept_id' => 'integer',
            'recorded_by' => 'integer',
            'closed_at' => 'immutable_datetime',
        ];
    }
}
