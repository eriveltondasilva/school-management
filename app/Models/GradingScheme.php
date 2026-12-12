<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AnnualMethod;
use App\Enums\AveragingMethod;
use App\Enums\GradingSchemeType;
use App\Enums\RecoveryMethod;
use App\Models\Concerns\BelongsToTeam;
use Database\Factories\GradingSchemeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $team_id
 * @property string $name
 * @property GradingSchemeType $type
 * @property string|null $scale_min
 * @property string|null $scale_max
 * @property string|null $passing_score
 * @property AveragingMethod $averaging_method
 * @property AnnualMethod $annual_method
 * @property int $decimal_places
 * @property int $minimum_attendance_percentage
 * @property bool $justified_absences_count_as_absence
 * @property bool $period_recovery_enabled
 * @property bool $final_recovery_enabled
 * @property RecoveryMethod|null $period_recovery_method
 * @property RecoveryMethod|null $final_recovery_method
 */
#[Fillable([
    'name',
    'type',
    'scale_min',
    'scale_max',
    'passing_score',
    'averaging_method',
    'annual_method',
    'decimal_places',
    'minimum_attendance_percentage',
    'justified_absences_count_as_absence',
    'period_recovery_enabled',
    'final_recovery_enabled',
    'period_recovery_method',
    'final_recovery_method',
])]
final class GradingScheme extends Model
{
    /** @use HasFactory<GradingSchemeFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @return HasMany<GradingSchemeConcept, $this>
     */
    public function concepts(): HasMany
    {
        return $this->hasMany(GradingSchemeConcept::class)->orderBy('position');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => GradingSchemeType::class,
            'scale_min' => 'decimal:2',
            'scale_max' => 'decimal:2',
            'passing_score' => 'decimal:2',
            'averaging_method' => AveragingMethod::class,
            'annual_method' => AnnualMethod::class,
            'decimal_places' => 'integer',
            'minimum_attendance_percentage' => 'integer',
            'justified_absences_count_as_absence' => 'boolean',
            'period_recovery_enabled' => 'boolean',
            'final_recovery_enabled' => 'boolean',
            'period_recovery_method' => RecoveryMethod::class,
            'final_recovery_method' => RecoveryMethod::class,
        ];
    }
}
