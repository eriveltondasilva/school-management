<?php

declare(strict_types=1);

use App\Enums\GradeLevelStage;
use App\Models\GradeLevel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('the grade levels from 4th to 9th year are seeded', function (): void {
    $levels = GradeLevel::query()->orderBy('position')->get();

    expect($levels->pluck('name')->all())
        ->toBe(['4º ano', '5º ano', '6º ano', '7º ano', '8º ano', '9º ano']);
});

test('the early stage covers the 4th and 5th years and the final stage the rest', function (): void {
    $stages = GradeLevel::query()
        ->orderBy('position')
        ->get()
        ->map(fn (GradeLevel $level) => $level->stage)
        ->all();

    expect($stages)->toBe([
        GradeLevelStage::Early,
        GradeLevelStage::Early,
        GradeLevelStage::Final,
        GradeLevelStage::Final,
        GradeLevelStage::Final,
        GradeLevelStage::Final,
    ]);
});

test('the database rejects an unknown stage', function (): void {
    expect(fn () => DB::table('grade_levels')->insert([
        'name' => '1º ano',
        'position' => 1,
        'stage' => 'unknown',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
