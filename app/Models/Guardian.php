<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Carbon\CarbonImmutable;
use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $student_id
 * @property string $name
 * @property string $relationship
 * @property string|null $phone
 * @property string|null $cpf
 * @property int $position
 * @property bool $is_affiliation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'student_id',
    'name',
    'relationship',
    'phone',
    'cpf',
    'position',
    'is_affiliation',
])]
// Hidden so these only reach a response when a Resource exposes them on purpose.
#[Hidden(['phone', 'cpf'])]
final class Guardian extends Model
{
    /** @use HasFactory<GuardianFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'cpf' => 'encrypted',
            'position' => 'integer',
            'is_affiliation' => 'boolean',
        ];
    }
}
