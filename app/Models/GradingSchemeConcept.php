<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Database\Factories\GradingSchemeConceptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $team_id
 * @property int $grading_scheme_id
 * @property string $name
 * @property int $position
 * @property bool $is_passing_threshold
 */
#[Fillable(['grading_scheme_id', 'name', 'position', 'is_passing_threshold'])]
final class GradingSchemeConcept extends Model
{
    /** @use HasFactory<GradingSchemeConceptFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return BelongsTo<GradingScheme, $this>
     */
    public function gradingScheme(): BelongsTo
    {
        return $this->belongsTo(GradingScheme::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grading_scheme_id' => 'integer',
            'position' => 'integer',
            'is_passing_threshold' => 'boolean',
        ];
    }
}
