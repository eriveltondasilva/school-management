<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Exceptions\MissingCurrentTeamException;
use App\Http\Middleware\EnsureTeamMembership;
use App\Models\SchoolSignatory;
use App\Models\Team;
use App\Models\User;
use App\Support\CurrentTeam;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;

test('records are filled with the current team on creation', function (): void {
    $team = Team::factory()->create();
    app(CurrentTeam::class)->set($team);

    $signatory = SchoolSignatory::create(['position' => 'Diretor(a)', 'name' => 'Maria Silva']);

    expect($signatory->team_id)->toBe($team->id);
});

test('creating a record without a current team throws', function (): void {
    expect(fn () => SchoolSignatory::create(['position' => 'Diretor(a)', 'name' => 'Maria Silva']))
        ->toThrow(MissingCurrentTeamException::class);
});

test('querying without a current team throws', function (): void {
    expect(fn () => SchoolSignatory::count())->toThrow(MissingCurrentTeamException::class);
});

test('queries only see the records of the current team', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();

    SchoolSignatory::factory()->for($firstSchool)->create(['name' => 'Ana']);
    SchoolSignatory::factory()->for($secondSchool)->create(['name' => 'Bruno']);

    $current = app(CurrentTeam::class);

    $current->set($firstSchool);
    expect(SchoolSignatory::pluck('name')->all())->toBe(['Ana']);

    $current->set($secondSchool);
    expect(SchoolSignatory::pluck('name')->all())->toBe(['Bruno']);
});

test('a record of another school cannot be found by id', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();

    $foreign = SchoolSignatory::factory()->for($secondSchool)->create();

    app(CurrentTeam::class)->set($firstSchool);

    expect(SchoolSignatory::find($foreign->id))->toBeNull();
});

test('running as a team restores the previous one afterwards', function (): void {
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();
    $current = app(CurrentTeam::class);

    $current->set($firstSchool);

    $insideId = $current->runAs($secondSchool, fn () => $current->id());

    expect($insideId)->toBe($secondSchool->id);
    expect($current->id())->toBe($firstSchool->id);
});

test('the team membership middleware sets the current team', function (): void {
    Route::middleware(['web', 'auth', EnsureTeamMembership::class])
        ->get('{current_team}/tenancy-probe', fn () => response()->json([
            'team_id' => app(CurrentTeam::class)->id(),
        ]));

    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    actingAs($user)
        ->getJson("/{$team->slug}/tenancy-probe")
        ->assertOk()
        ->assertJson(['team_id' => $team->id]);
});
