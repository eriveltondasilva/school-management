<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Database\Factories\AssessmentResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $classroom_id
 * @property int $assessment_id
 * @property int $enrollment_id
 * @property string|null $score
 * @property int|null $concept_id
 * @property bool $excused
 * @property int $recorded_by
 */
#[Fillable(['classroom_id', 'assessment_id', 'enrollment_id', 'score', 'concept_id', 'excused', 'recorded_by'])]
final class AssessmentResult extends Model
{
    /** @use HasFactory<AssessmentResultFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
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
            'classroom_id' => 'integer',
            'assessment_id' => 'integer',
            'enrollment_id' => 'integer',
            'score' => 'decimal:2',
            'concept_id' => 'integer',
            'excused' => 'boolean',
            'recorded_by' => 'integer',
        ];
    }
}
