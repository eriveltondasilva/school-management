<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonExceptionType;
use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\LessonExceptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $classroom_id
 * @property CarbonImmutable $date
 * @property int $subject_id
 * @property int $lesson_number
 * @property LessonExceptionType $type
 * @property int|null $substitute_user_id
 * @property string|null $reason
 * @property int $created_by
 */
#[Fillable(['classroom_id', 'date', 'subject_id', 'lesson_number', 'type', 'substitute_user_id', 'reason'])]
final class LessonException extends Model
{
    /** @use HasFactory<LessonExceptionFactory> */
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
     * @return BelongsTo<User, $this>
     */
    public function substitute(): BelongsTo
    {
        return $this->belongsTo(User::class, 'substitute_user_id');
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
            'date' => 'immutable_date',
            'lesson_number' => 'integer',
            'type' => LessonExceptionType::class,
            'substitute_user_id' => 'integer',
        ];
    }
}
