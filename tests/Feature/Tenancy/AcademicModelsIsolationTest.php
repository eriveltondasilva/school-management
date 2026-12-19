<?php

declare(strict_types=1);

use App\Models\Classroom;
use App\Models\GradingScheme;
use App\Models\Subject;
use App\Models\Team;
use App\Support\CurrentTeam;
use Illuminate\Support\Facades\DB;

function insertRowOf(string $model, int $teamId): int
{
    return match ($model) {
        Subject::class => insertSubject($teamId),
        GradingScheme::class => insertGradingScheme($teamId),
        Classroom::class => insertClassroom($teamId, insertAcademicYear($teamId)),
    };
}

test('queries only see the rows of the current school', function (string $model): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $firstId = insertRowOf($model, $firstSchool->id);
    $secondId = insertRowOf($model, $secondSchool->id);

    $currentTeam = app(CurrentTeam::class);

    $currentTeam->set($firstSchool);
    expect($model::query()->pluck('id')->all())->toBe([$firstId])
        ->and($model::query()->find($secondId))->toBeNull();

    $currentTeam->set($secondSchool);
    expect($model::query()->pluck('id')->all())->toBe([$secondId])
        ->and($model::query()->find($firstId))->toBeNull();
})->with([Subject::class, GradingScheme::class, Classroom::class]);

test('a row of another school cannot be deleted through the model', function (string $model): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    insertRowOf($model, $firstSchool->id);
    $foreignId = insertRowOf($model, $secondSchool->id);

    app(CurrentTeam::class)->set($firstSchool);

    $table = $model::query()->getModel()->getTable();

    expect($model::query()->whereKey($foreignId)->delete())->toBe(0)
        ->and(DB::table($table)->where('id', $foreignId)->exists())->toBeTrue();
})->with([Subject::class, GradingScheme::class, Classroom::class]);
