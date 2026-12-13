<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttendanceMode;
use App\Enums\Shift;
use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\ClassroomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $team_id
 * @property int $academic_year_id
 * @property int $grade_level_id
 * @property string $name
 * @property Shift $shift
 * @property int $grading_scheme_id
 * @property AttendanceMode $attendance_mode
 * @property int|null $homeroom_teacher_id
 * @property CarbonImmutable|null $closed_at
 * @property int|null $closed_by
 */
#[Fillable([
    'academic_year_id',
    'grade_level_id',
    'name',
    'shift',
    'grading_scheme_id',
    'attendance_mode',
    'homeroom_teacher_id',
])]
final class Classroom extends Model
{
    /** @use HasFactory<ClassroomFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return BelongsTo<GradingScheme, $this>
     */
    public function gradingScheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homeroom_teacher_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * @return HasMany<ClassroomSubject, $this>
     */
    public function classroomSubjects(): HasMany
    {
        return $this->hasMany(ClassroomSubject::class);
    }

    /**
     * @return HasMany<TeachingAssignment, $this>
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shift' => Shift::class,
            'attendance_mode' => AttendanceMode::class,
            'homeroom_teacher_id' => 'integer',
            'closed_at' => 'immutable_datetime',
            'closed_by' => 'integer',
        ];
    }
}
