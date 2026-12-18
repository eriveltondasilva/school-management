<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Notifications\Teams\TeamInvitation as TeamInvitationNotification;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

test('team invitations can be created', function (): void {
    Notification::fake();

    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    actingAs($admin)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'invited@example.com',
            'role' => TeamRole::Teacher->value,
        ])
        ->assertRedirect(route('teams.edit', $team));

    assertDatabaseHas('team_invitations', [
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'role' => TeamRole::Teacher->value,
    ]);
});

test('invitation email for existing users uses login route', function (): void {
    $admin = User::factory()->create();
    User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $admin->id,
    ]);

    $mail = (new TeamInvitationNotification($invitation))->toMail((object) []);

    expect($mail->actionUrl)->toBe(route('login', ['invitation' => $invitation->code]));
    expect(mb_strtolower(implode(' ', $mail->introLines)))->toContain('log in');
});

test('invitation email for unknown users links to the password page', function (): void {
    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'unknown@example.com',
        'invited_by' => $admin->id,
    ]);

    $mail = (new TeamInvitationNotification($invitation))->toMail((object) []);

    expect($mail->actionUrl)->toBe(route('invitations.join.show', $invitation->code));
    expect(mb_strtolower(implode(' ', $mail->introLines)))->toContain('password');
});

test('team invitations can be created by admins', function (): void {
    Notification::fake();

    $firstAdmin = User::factory()->create();
    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($firstAdmin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    actingAs($admin)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'invited@example.com',
            'role' => TeamRole::Teacher->value,
        ])
        ->assertRedirect(route('teams.edit', $team));
});

test('existing team members cannot be invited', function (): void {
    Notification::fake();

    $admin = User::factory()->create();
    $teacher = User::factory()->create(['email' => 'teacher@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    actingAs($admin)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'teacher@example.com',
            'role' => TeamRole::Teacher->value,
        ])
        ->assertSessionHasErrors('email');
});

test('duplicate invitations cannot be created', function (): void {
    Notification::fake();

    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $admin->id,
    ]);

    actingAs($admin)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'invited@example.com',
            'role' => TeamRole::Teacher->value,
        ])
        ->assertSessionHasErrors('email');
});

test('team invitations cannot be created by teachers', function (): void {
    $admin = User::factory()->create();
    $teacher = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);

    actingAs($teacher)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'invited@example.com',
            'role' => TeamRole::Teacher->value,
        ])
        ->assertForbidden();
});

test('team invitations can be cancelled by admins', function (): void {
    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $admin->id,
    ]);

    actingAs($admin)
        ->delete(route('teams.invitations.destroy', [$team, $invitation]))
        ->assertRedirect(route('teams.edit', $team));

    assertDatabaseMissing('team_invitations', ['id' => $invitation->id]);
});

test('team invitations can be accepted', function (): void {
    $admin = User::factory()->create();
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'role' => TeamRole::Teacher,
        'invited_by' => $admin->id,
    ]);

    $response = actingAs($invitedUser)
        ->post(route('invitations.accept', $invitation));

    $response->assertRedirect(route('dashboard'));
    $response->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Invitation accepted.']);

    expect($invitedUser->fresh()->belongsToTeam($team))->toBeTrue();
    expect($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('team invitations can be declined by the invited user', function (): void {
    $admin = User::factory()->create();
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $admin->id,
    ]);

    actingAs($invitedUser)
        ->delete(route('invitations.decline', $invitation))
        ->assertRedirect(route('home.redirect'));

    assertDatabaseMissing('team_invitations', ['id' => $invitation->id]);
});

test('team invitations cannot be declined by uninvited user', function (): void {
    $admin = User::factory()->create();
    $uninvitedUser = User::factory()->create(['email' => 'uninvited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $admin->id,
    ]);

    actingAs($uninvitedUser)
        ->delete(route('invitations.decline', $invitation))
        ->assertSessionHasErrors('invitation');

    assertDatabaseHas('team_invitations', ['id' => $invitation->id]);
});

test('accepted team invitations cannot be declined', function (): void {
    $admin = User::factory()->create();
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->accepted()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $admin->id,
    ]);

    actingAs($invitedUser)
        ->delete(route('invitations.decline', $invitation))
        ->assertSessionHasErrors('invitation');

    assertDatabaseHas('team_invitations', ['id' => $invitation->id]);
});

test('team invitations cannot be accepted by uninvited user', function (): void {
    $admin = User::factory()->create();
    $uninvitedUser = User::factory()->create(['email' => 'uninvited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $admin->id,
    ]);

    actingAs($uninvitedUser)
        ->post(route('invitations.accept', $invitation))
        ->assertSessionHasErrors('invitation');

    expect($uninvitedUser->fresh()->belongsToTeam($team))->toBeFalse();
});

test('expired invitations cannot be accepted', function (): void {
    $admin = User::factory()->create();
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create();

    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $invitation = TeamInvitation::factory()->expired()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $admin->id,
    ]);

    actingAs($invitedUser)
        ->post(route('invitations.accept', $invitation))
        ->assertSessionHasErrors('invitation');

    expect($invitedUser->fresh()->belongsToTeam($team))->toBeFalse();
});
