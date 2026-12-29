<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IssuedDocumentType;
use App\Models\Concerns\BelongsToTeam;
use App\Support\VerificationCode;
use Carbon\CarbonImmutable;
use Database\Factories\IssuedDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property IssuedDocumentType $type
 * @property int $student_id
 * @property int|null $enrollment_id
 * @property int|null $academic_period_id
 * @property int $issued_by
 * @property CarbonImmutable $issued_at
 * @property array<string, mixed> $snapshot
 * @property string $verification_code
 * @property string $file_path
 */
// `verification_code` is not fillable: it is only generated here.
#[Fillable(['type', 'student_id', 'enrollment_id', 'academic_period_id', 'issued_by', 'issued_at', 'snapshot', 'file_path'])]
final class IssuedDocument extends Model
{
    /** @use HasFactory<IssuedDocumentFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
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
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    protected static function booted(): void
    {
        self::creating(static function (self $document): void {
            if ($document->getAttribute('verification_code') === null) {
                $document->verification_code = VerificationCode::generate();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => IssuedDocumentType::class,
            'student_id' => 'integer',
            'enrollment_id' => 'integer',
            'academic_period_id' => 'integer',
            'issued_by' => 'integer',
            'issued_at' => 'immutable_datetime',
            'snapshot' => 'array',
        ];
    }
}
