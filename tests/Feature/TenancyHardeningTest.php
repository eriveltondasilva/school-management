<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Http\Middleware\EnsureTeamMembership;
use App\Models\AcademicPeriod;
use App\Models\AcademicYear;
use App\Models\CalendarEvent;
use App\Models\SchoolSignatory;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

test('route model binding of a school model runs with the school of the route', function (): void {
    Route::middleware(['web', 'auth', EnsureTeamMembership::class])
        ->get('{current_team}/binding-probe/{signatory}', fn (string $currentTeam, SchoolSignatory $signatory) => response()->json([
            'id' => $signatory->id,
        ]));

    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $own = SchoolSignatory::factory()->for($team)->create();
    $foreign = SchoolSignatory::factory()->for(Team::factory()->create())->create();

    actingAs($user)
        ->getJson("/{$team->slug}/binding-probe/{$own->id}")
        ->assertOk()
        ->assertJson(['id' => $own->id]);

    actingAs($user)
        ->getJson("/{$team->slug}/binding-probe/{$foreign->id}")
        ->assertNotFound();
});

test('a period cannot point to the academic year of another school', function (): void {
    $school = Team::factory()->create();
    $foreignYear = AcademicYear::factory()->create(['team_id' => Team::factory()->create()->id]);

    expect(fn () => AcademicPeriod::factory()->create([
        'team_id' => $school->id,
        'academic_year_id' => $foreignYear->id,
    ]))->toThrow(QueryException::class);
});

test('a calendar event cannot point to the academic year of another school', function (): void {
    $school = Team::factory()->create();
    $foreignYear = AcademicYear::factory()->create(['team_id' => Team::factory()->create()->id]);

    expect(fn () => CalendarEvent::factory()->create([
        'team_id' => $school->id,
        'academic_year_id' => $foreignYear->id,
    ]))->toThrow(QueryException::class);
});

test('a school day cannot point to the academic year of another school', function (): void {
    $school = Team::factory()->create();
    $foreignYear = AcademicYear::factory()->create(['team_id' => Team::factory()->create()->id]);

    expect(fn () => DB::table('school_days')->insert([
        'team_id' => $school->id,
        'academic_year_id' => $foreignYear->id,
        'date' => '2026-02-02',
        'is_instructional' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});
