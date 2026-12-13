<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Database\Factories\GradeLevelSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Curriculum template of a grade level, copied to each new classroom.
 *
 * @property int $id
 * @property int $team_id
 * @property int $grade_level_id
 * @property int $subject_id
 * @property int $annual_hours
 */
#[Fillable(['grade_level_id', 'subject_id', 'annual_hours'])]
final class GradeLevelSubject extends Model
{
    /** @use HasFactory<GradeLevelSubjectFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'annual_hours' => 'integer',
        ];
    }
}
