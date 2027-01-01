<?php

declare(strict_types=1);

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\ClassroomPeriodClosure;
use App\Models\ClassroomTimetable;
use App\Models\EnrollmentPeriodRemark;
use App\Models\GradingScheme;
use App\Models\Guardian;
use App\Models\IssuedDocument;
use App\Models\LessonException;
use App\Models\LessonSlot;
use App\Models\PeriodResult;
use App\Models\Subject;
use App\Models\SubjectResult;
use App\Models\Team;
use App\Models\TimetableEntry;
use App\Support\CurrentTeam;
use Illuminate\Support\Facades\DB;

dataset('school models', [
    Subject::class,
    GradingScheme::class,
    Classroom::class,
    Assessment::class,
    AssessmentResult::class,
    Attendance::class,
    ClassroomPeriodClosure::class,
    ClassroomTimetable::class,
    EnrollmentPeriodRemark::class,
    Guardian::class,
    IssuedDocument::class,
    LessonException::class,
    LessonSlot::class,
    PeriodResult::class,
    SubjectResult::class,
    TimetableEntry::class,
]);

function insertRowOf(string $model, int $teamId): int
{
    return match ($model) {
        Subject::class => insertSubject($teamId),
        GradingScheme::class => insertGradingScheme($teamId),
        Classroom::class => insertClassroom($teamId, insertAcademicYear($teamId)),
        default => $model::factory()->create(['team_id' => $teamId])->id,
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
})->with('school models');

test('a row of another school cannot be deleted through the model', function (string $model): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    insertRowOf($model, $firstSchool->id);
    $foreignId = insertRowOf($model, $secondSchool->id);

    app(CurrentTeam::class)->set($firstSchool);

    $table = $model::query()->getModel()->getTable();

    expect($model::query()->whereKey($foreignId)->delete())->toBe(0)
        ->and(DB::table($table)->where('id', $foreignId)->exists())->toBeTrue();
})->with('school models');
