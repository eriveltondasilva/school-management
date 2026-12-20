<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'name',
    'relationship',
    'phone',
    'cpf',
    'position',
    'is_affiliation',
])]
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
