<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Database\Factories\ClassroomSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $classroom_id
 * @property int $subject_id
 * @property bool $counts_for_approval
 * @property int $annual_hours
 */
#[Fillable(['classroom_id', 'subject_id', 'counts_for_approval', 'annual_hours'])]
final class ClassroomSubject extends Model
{
    /** @use HasFactory<ClassroomSubjectFactory> */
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'counts_for_approval' => 'boolean',
            'annual_hours' => 'integer',
        ];
    }
}
