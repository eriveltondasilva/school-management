<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

const INVITED_USER_PASSWORD = 'Str0ng-Passw0rd!2026';

function pendingAdminInvitation(array $attributes = []): TeamInvitation
{
    $inviter = User::factory()->superAdmin()->create();

    return TeamInvitation::factory()->create(array_merge([
        'team_id' => Team::factory()->create()->id,
        'email' => 'diretor@example.com',
        'role' => TeamRole::Admin,
        'invited_by' => $inviter->id,
        'expires_at' => now()->addDays(3),
    ], $attributes));
}

test('the invitation link shows the password form for a new user', function (): void {
    $invitation = pendingAdminInvitation();

    get(route('invitations.join.show', $invitation->code))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/accept-invitation')
            ->where('invitation.email', 'diretor@example.com')
            ->where('invitation.teamName', $invitation->team->name),
        );
});

test('the invitation link redirects to login when the account already exists', function (): void {
    $invitation = pendingAdminInvitation();
    User::factory()->create(['email' => 'diretor@example.com']);

    get(route('invitations.join.show', $invitation->code))
        ->assertRedirect(route('login', ['invitation' => $invitation->code]));
});

test('expired and accepted invitation links are not found', function (): void {
    $expired = pendingAdminInvitation(['expires_at' => now()->subMinute()]);
    $accepted = pendingAdminInvitation(['email' => 'outro@example.com', 'accepted_at' => now()]);

    get(route('invitations.join.show', $expired->code))->assertNotFound();
    get(route('invitations.join.show', $accepted->code))->assertNotFound();
});

test('a new user can set a password and join the school', function (): void {
    $invitation = pendingAdminInvitation();

    post(route('invitations.join.store', $invitation->code), [
        'name' => 'Maria Silva',
        'password' => INVITED_USER_PASSWORD,
        'password_confirmation' => INVITED_USER_PASSWORD,
    ])->assertRedirect(route('dashboard', ['current_team' => $invitation->team->slug]));

    $user = User::where('email', 'diretor@example.com')->firstOrFail();

    assertAuthenticatedAs($user);
    expect($user->name)->toBe('Maria Silva');
    expect($user->email_verified_at)->not->toBeNull();
    expect(Hash::check(INVITED_USER_PASSWORD, $user->password))->toBeTrue();
    expect($user->teamRole($invitation->team))->toBe(TeamRole::Admin);
    expect($user->current_team_id)->toBe($invitation->team_id);
    expect($invitation->fresh()->isAccepted())->toBeTrue();
});

test('the password confirmation is required', function (): void {
    $invitation = pendingAdminInvitation();

    post(route('invitations.join.store', $invitation->code), [
        'name' => 'Maria Silva',
        'password' => INVITED_USER_PASSWORD,
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');

    assertGuest();
    expect(User::where('email', 'diretor@example.com')->exists())->toBeFalse();
    expect($invitation->fresh()->isPending())->toBeTrue();
});

test('a used invitation cannot create another account', function (): void {
    $invitation = pendingAdminInvitation(['accepted_at' => now()]);

    post(route('invitations.join.store', $invitation->code), [
        'name' => 'Maria Silva',
        'password' => INVITED_USER_PASSWORD,
        'password_confirmation' => INVITED_USER_PASSWORD,
    ])->assertNotFound();

    expect(User::where('email', 'diretor@example.com')->exists())->toBeFalse();
});

test('an existing account is sent to login instead of being overwritten', function (): void {
    $invitation = pendingAdminInvitation();
    $existing = User::factory()->create(['email' => 'diretor@example.com', 'name' => 'Original']);

    post(route('invitations.join.store', $invitation->code), [
        'name' => 'Intruder',
        'password' => INVITED_USER_PASSWORD,
        'password_confirmation' => INVITED_USER_PASSWORD,
    ])->assertRedirect(route('login', ['invitation' => $invitation->code]));

    assertGuest();
    expect($existing->fresh()->name)->toBe('Original');
    expect($invitation->fresh()->isPending())->toBeTrue();
});
