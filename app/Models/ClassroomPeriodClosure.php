<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\ClassroomPeriodClosureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $classroom_id
 * @property int $academic_period_id
 * @property CarbonImmutable $closed_at
 * @property int $closed_by
 */
#[Fillable(['classroom_id', 'academic_period_id', 'closed_at', 'closed_by'])]
final class ClassroomPeriodClosure extends Model
{
    /** @use HasFactory<ClassroomPeriodClosureFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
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
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'classroom_id' => 'integer',
            'academic_period_id' => 'integer',
            'closed_at' => 'immutable_datetime',
            'closed_by' => 'integer',
        ];
    }
}
