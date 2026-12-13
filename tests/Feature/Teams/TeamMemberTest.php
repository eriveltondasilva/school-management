<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;

function memberRole(Team $team, User $user): string
{
    return $team->members()->where('user_id', $user->id)->first()->pivot->role->value;
}

test('team member roles can be updated by admins', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($admin)
        ->patch(route('teams.members.update', [$team, $teacher]), ['role' => TeamRole::Admin->value])
        ->assertRedirect(route('teams.edit', $team));

    expect(memberRole($team, $teacher))->toBe(TeamRole::Admin->value);
});

test('team member roles cannot be updated by teachers', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $otherTeacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);
    $team->members()->attach($otherTeacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($teacher)
        ->patch(route('teams.members.update', [$team, $otherTeacher]), ['role' => TeamRole::Admin->value])
        ->assertForbidden();
});

test('team members can be removed by admins', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($admin)
        ->delete(route('teams.members.destroy', [$team, $teacher]))
        ->assertRedirect(route('teams.edit', $team));

    expect($teacher->fresh()->belongsToTeam($team))->toBeFalse();
});

test('team members cannot be removed by teachers', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $otherTeacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);
    $team->members()->attach($otherTeacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($teacher)
        ->delete(route('teams.members.destroy', [$team, $otherTeacher]))
        ->assertForbidden();
});

test('an admin can be removed when another admin remains', function (): void {
    $admin = User::factory()->create();
    $otherAdmin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($otherAdmin, ['role' => TeamRole::Admin->value]);

    $this->actingAs($admin)
        ->delete(route('teams.members.destroy', [$team, $otherAdmin]))
        ->assertRedirect(route('teams.edit', $team));

    expect($otherAdmin->fresh()->belongsToTeam($team))->toBeFalse();
});

test('the last admin cannot be removed', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($admin)
        ->delete(route('teams.members.destroy', [$team, $admin]))
        ->assertForbidden();

    expect($admin->fresh()->belongsToTeam($team))->toBeTrue();
});

test('the last admin cannot be demoted', function (): void {
    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $this->actingAs($admin)
        ->patch(route('teams.members.update', [$team, $admin]), ['role' => TeamRole::Teacher->value])
        ->assertForbidden();

    expect(memberRole($team, $admin))->toBe(TeamRole::Admin->value);
});

test('team member role cannot be set to an unknown role', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    $this->actingAs($admin)
        ->patch(route('teams.members.update', [$team, $teacher]), ['role' => 'owner'])
        ->assertSessionHasErrors('role');

    expect(memberRole($team, $teacher))->toBe(TeamRole::Teacher->value);
});

test('removed member current team falls back to another team', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $remainingTeam = $teacher->currentTeam;
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    $teacher->update(['current_team_id' => $team->id]);

    $this->actingAs($admin)
        ->delete(route('teams.members.destroy', [$team, $teacher]));

    expect($teacher->fresh()->current_team_id)->toBe($remainingTeam->id);
});
