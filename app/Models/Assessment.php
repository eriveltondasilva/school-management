<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssessmentType;
use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\AssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $team_id
 * @property int $classroom_id
 * @property int $subject_id
 * @property int|null $academic_period_id
 * @property CarbonImmutable $date
 * @property string $weight
 * @property AssessmentType $type
 * @property int $created_by
 */
#[Fillable(['classroom_id', 'subject_id', 'academic_period_id', 'date', 'weight', 'type', 'created_by'])]
final class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<AssessmentResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'classroom_id' => 'integer',
            'subject_id' => 'integer',
            'academic_period_id' => 'integer',
            'date' => 'immutable_date',
            'weight' => 'decimal:2',
            'type' => AssessmentType::class,
            'created_by' => 'integer',
        ];
    }
}
