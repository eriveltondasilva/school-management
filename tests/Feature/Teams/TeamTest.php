<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the teams index page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('teams.index'))
        ->assertOk();
});

test('teams can be created by super admins', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $this->actingAs($superAdmin)
        ->post(route('teams.store'), ['name' => 'Test Team'])
        ->assertRedirect();

    $this->assertDatabaseHas('teams', ['name' => 'Test Team']);
});

test('teams cannot be created by regular users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('teams.store'), ['name' => 'Test Team'])
        ->assertForbidden();

    $this->assertDatabaseMissing('teams', ['name' => 'Test Team']);
});

test('team slug uses next available suffix', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    Team::factory()->create(['name' => 'Acme', 'slug' => 'acme']);
    Team::factory()->create(['name' => 'Acme One', 'slug' => 'acme-1']);
    Team::factory()->create(['name' => 'Acme Ten', 'slug' => 'acme-10']);

    $this->actingAs($superAdmin)
        ->post(route('teams.store'), ['name' => 'Acme']);

    $this->assertDatabaseHas('teams', ['name' => 'Acme', 'slug' => 'acme-11']);
});

test('the team edit page can be rendered', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $this->actingAs($user)
        ->get(route('teams.edit', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('teams/edit')
            ->where('members.0.role', TeamRole::Admin->value)
            ->where('members.0.role_label', TeamRole::Admin->label()),
        );
});

test('teams can be updated by admins', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name']);

    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $this->actingAs($user)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name'])
        ->assertRedirect(route('teams.edit', $team->fresh()));

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'name' => 'Updated Name']);
});

test('team slug does not change when the name is updated', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Original Name', 'slug' => 'original-name']);

    $team->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $this->actingAs($user)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name']);

    $this->assertDatabaseHas('teams', [
        'id' => $team->id,
        'name' => 'Updated Name',
        'slug' => 'original-name',
    ]);
});

test('teams cannot be updated by teachers', function () {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($teacher)
        ->patch(route('teams.update', $team), ['name' => 'Updated Name'])
        ->assertForbidden();
});

test('teams cannot be deleted by school admins', function () {
    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $this->actingAs($admin)
        ->delete(route('teams.destroy', $team), ['name' => $team->name])
        ->assertForbidden();

    $this->assertDatabaseHas('teams', ['id' => $team->id, 'deleted_at' => null]);
});

test('members cannot leave teams', function () {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($teacher)
        ->delete(route('teams.leave', $team))
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('teams.leave', $team))
        ->assertForbidden();

    expect($teacher->fresh()->belongsToTeam($team))->toBeTrue();
    expect($admin->fresh()->belongsToTeam($team))->toBeTrue();
});

test('users can switch teams', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($user, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($user)
        ->post(route('teams.switch', $team))
        ->assertRedirect();

    expect($user->fresh()->current_team_id)->toBe($team->id);
});

test('users cannot switch to team they dont belong to', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $this->actingAs($user)
        ->post(route('teams.switch', $team))
        ->assertForbidden();
});

test('the current team comes from the route and is not persisted', function () {
    $user = User::factory()->create();
    $firstSchool = Team::factory()->create();
    $secondSchool = Team::factory()->create();

    $firstSchool->members()->attach($user, ['role' => TeamRole::Admin->value]);
    $secondSchool->members()->attach($user, ['role' => TeamRole::Admin->value]);

    $user->update(['current_team_id' => $firstSchool->id]);

    $this->actingAs($user)
        ->get(route('dashboard', ['current_team' => $secondSchool->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('currentTeam.slug', $secondSchool->slug),
        );

    expect($user->fresh()->current_team_id)->toBe($firstSchool->id);
});

test('users cannot open the dashboard of a team they dont belong to', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard', ['current_team' => $team->slug]))
        ->assertForbidden();
});

test('guests cannot access teams', function () {
    $this->get(route('teams.index'))
        ->assertRedirect(route('login'));
});
