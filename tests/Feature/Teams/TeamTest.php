<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;

test('the teams index page can be rendered', function (): void {
    $user = User::factory()->create();

    actingAs($user)
        ->get(route('teams.index'))
        ->assertOk();
});

test('team slug uses next available suffix', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->superAdmin()->create();

    Team::factory()->create(['name' => 'Acme', 'slug' => 'acme']);
    Team::factory()->create(['name' => 'Acme One', 'slug' => 'acme-1']);
    Team::factory()->create(['name' => 'Acme Ten', 'slug' => 'acme-10']);

    actingAs($superAdmin)
        ->post(route('admin.schools.store'), [
            'name' => 'Acme',
            'admin_email' => 'diretor@example.com',
        ]);

    assertDatabaseHas('teams', ['name' => 'Acme', 'slug' => 'acme-11']);
});

test('the kit routes to create, delete and leave a school no longer exist', function (): void {
    expect(Route::has('teams.store'))->toBeFalse();
    expect(Route::has('teams.destroy'))->toBeFalse();
    expect(Route::has('teams.leave'))->toBeFalse();
});
test('the team edit page can be rendered', function (): void {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    actingAs($user)
        ->get(route('teams.edit', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teams/edit')
            ->where('members.0.role', TeamRole::Admin->value)
            ->where('members.0.role_label', TeamRole::Admin->label()),
        );
});

test('teams can be updated by admins', function (): void {
    $user = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name']);

    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    actingAs($user)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name'])
        ->assertRedirect(route('teams.edit', $team->fresh()));

    assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Updated Name']);
});

test('team slug does not change when the name is updated', function (): void {
    $user = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name', 'slug' => 'original-name']);

    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    actingAs($user)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name']);

    assertDatabaseHas('teams', [
        'id' => $team->id,
        'name' => 'Updated Name',
        'slug' => 'original-name',
    ]);
});

test('teams cannot be updated by teachers', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    actingAs($teacher)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name'])
        ->assertForbidden();
});

test('users can switch teams', function (): void {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($user, ['role' => TeamRole::Teacher->value]);

    actingAs($user)
        ->post(route('teams.switch', $team))
        ->assertRedirect();

    expect($user->fresh()->current_team_id)->toBe($team->id);
});

test('users cannot switch to team they dont belong to', function (): void {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    actingAs($user)
        ->post(route('teams.switch', $team))
        ->assertForbidden();
});

test('the current team comes from the route and is not persisted', function (): void {
    $user = User::factory()->create();
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();

    $firstSchool->members()->attach($user, ['role' => TeamRole::Admin->value]);
    $secondSchool->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $user->update(['current_team_id' => $firstSchool->id]);

    actingAs($user)
        ->get(route('dashboard', ['current_team' => $secondSchool->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentTeam.slug', $secondSchool->slug),
        );

    expect($user->fresh()->current_team_id)->toBe($firstSchool->id);
});

test('users cannot open the dashboard of a team they dont belong to', function (): void {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    actingAs($user)
        ->get(route('dashboard', ['current_team' => $team->slug]))
        ->assertForbidden();
});

test('guests cannot access teams', function (): void {
    get(route('teams.index'))
        ->assertRedirect(route('login'));
});
