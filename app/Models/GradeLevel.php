<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GradeLevelStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Global reference data (not scoped by team).
 *
 * @property int $id
 * @property string $name
 * @property int $position
 * @property GradeLevelStage $stage
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['name', 'position', 'stage'])]
final class GradeLevel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => GradeLevelStage::class,
        ];
    }
}
