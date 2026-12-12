<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CurriculumPart;
use App\Models\Concerns\BelongsToTeam;
use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $team_id
 * @property string $name
 * @property bool $is_active
 * @property bool $counts_for_approval
 * @property CurriculumPart $curriculum_part
 */
#[Fillable(['name', 'is_active', 'counts_for_approval', 'curriculum_part'])]
final class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'counts_for_approval' => 'boolean',
            'curriculum_part' => CurriculumPart::class,
        ];
    }
}
