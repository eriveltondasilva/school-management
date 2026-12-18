<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

function userWithoutSchool(): User
{
    $user = User::factory()->create();
    $user->teams()->detach();
    $user->update(['current_team_id' => null]);

    return $user->refresh();
}

function invitationFor(User $user, ?Team $team = null): TeamInvitation
{
    $team ??= Team::factory()->create();
    $inviter = User::factory()->create();
    $team->members()->attach($inviter, ['role' => TeamRole::Admin->value]);

    return TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => $user->email,
        'role' => TeamRole::Teacher,
        'invited_by' => $inviter->id,
    ]);
}

test('guests are sent to the login page', function (): void {
    get('/dashboard')->assertRedirect(route('login'));
});

test('a super admin is sent to the platform area', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    actingAs($superAdmin)
        ->get('/dashboard')
        ->assertRedirect('/admin/schools');
});

test('a school member is sent to the dashboard of the current school', function (): void {
    $user = User::factory()->create();

    actingAs($user)
        ->get('/dashboard')
        ->assertRedirect("/{$user->currentTeam->slug}/dashboard");
});

test('a user without a school sees the pending invitations', function (): void {
    $user = userWithoutSchool();
    $invitation = invitationFor($user);

    actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/no-school')
            ->has('pendingInvitations', 1)
            ->where('pendingInvitations.0.code', $invitation->code)
            ->where('pendingInvitations.0.team.slug', $invitation->team->slug),
        );
});

test('a user without a school and without invitations sees an empty list', function (): void {
    actingAs(userWithoutSchool())
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/no-school')
            ->has('pendingInvitations', 0),
        );
});

test('logging in without a school lands on the home redirect instead of failing', function (): void {
    $user = userWithoutSchool();

    post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    assertAuthenticatedAs($user);
});

test('a user without a school can accept an invitation from the no-school page', function (): void {
    $user = userWithoutSchool();
    $invitation = invitationFor($user);

    actingAs($user)
        ->post(route('invitations.accept', $invitation))
        ->assertRedirect("/{$invitation->team->slug}/dashboard");

    expect($user->fresh()->belongsToTeam($invitation->team))->toBeTrue();
    expect($user->fresh()->current_team_id)->toBe($invitation->team_id);
});

test('a user without a school can decline an invitation', function (): void {
    $user = userWithoutSchool();
    $invitation = invitationFor($user);

    actingAs($user)
        ->delete(route('invitations.decline', $invitation))
        ->assertRedirect(route('home.redirect'));

    assertDatabaseMissing('team_invitations', ['id' => $invitation->id]);
});
