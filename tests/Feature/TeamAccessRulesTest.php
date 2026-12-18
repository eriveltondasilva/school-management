<?php

declare(strict_types=1);

use App\Actions\Teams\CreateInvitation;
use App\Actions\Teams\RemoveMember;
use App\Actions\Teams\UpdateMemberRole;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\freezeSecond;

function schoolWith(User $admin, ?User $teacher = null): Team
{
    $team = Team::factory()->create();
    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    if ($teacher instanceof User) {
        $team->members()->attach($teacher, ['role' => TeamRole::Teacher->value]);
    }

    return $team;
}

test('the last admin cannot be removed by the action', function (): void {
    $admin = User::factory()->create();
    $team = schoolWith($admin, User::factory()->create());

    expect(fn () => app(RemoveMember::class)->handle($team, $admin))
        ->toThrow(AuthorizationException::class);

    expect($admin->fresh()->belongsToTeam($team))->toBeTrue();
});

test('the last admin cannot be demoted by the action', function (): void {
    $admin = User::factory()->create();
    $team = schoolWith($admin);

    expect(fn () => app(UpdateMemberRole::class)->handle($team, $admin, TeamRole::Teacher))
        ->toThrow(AuthorizationException::class);

    expect($team->memberships()->where('user_id', $admin->id)->sole()->role)->toBe(TeamRole::Admin);
});

test('an admin can be demoted or removed while another admin remains', function (): void {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $team = schoolWith($first);
    $team->members()->attach($second, ['role' => TeamRole::Admin->value]);

    app(UpdateMemberRole::class)->handle($team, $second, TeamRole::Teacher);
    expect($team->memberships()->where('user_id', $second->id)->sole()->role)->toBe(TeamRole::Teacher);

    $team->memberships()->where('user_id', $second->id)->update(['role' => TeamRole::Admin->value]);

    app(RemoveMember::class)->handle($team, $second);
    expect($second->fresh()->belongsToTeam($team))->toBeFalse();
});

test('removing someone who is not a member returns not found', function (): void {
    $admin = User::factory()->create();
    $team = schoolWith($admin);
    $outsider = User::factory()->create();

    actingAs($admin)
        ->delete(route('teams.members.destroy', [$team, $outsider]))
        ->assertNotFound();

    expect($outsider->fresh()->current_team_id)->not->toBeNull();
});

test('an accepted invitation cannot be cancelled', function (): void {
    $admin = User::factory()->create();
    $team = schoolWith($admin);
    $invitation = TeamInvitation::factory()->accepted()->create([
        'team_id' => $team->id,
        'invited_by' => $admin->id,
    ]);

    actingAs($admin)
        ->delete(route('teams.invitations.destroy', [$team, $invitation]))
        ->assertNotFound();

    assertDatabaseHas('team_invitations', ['id' => $invitation->id]);
});

test('invitation e-mails are normalized and expire after the default period', function (): void {
    Notification::fake();
    freezeSecond();

    $admin = User::factory()->create();
    $team = schoolWith($admin);

    actingAs($admin)
        ->post(route('teams.invitations.store', $team), [
            'email' => '  Invited@Example.COM ',
            'role' => TeamRole::Teacher->value,
        ])
        ->assertSessionHasNoErrors();

    $invitation = TeamInvitation::query()->where('email', 'invited@example.com')->sole();

    expect($invitation->expires_at->equalTo(now()->addDays(CreateInvitation::VALID_DAYS)))->toBeTrue();
    expect($invitation->invited_by)->toBe($admin->id);
});

test('a super admin e-mail cannot be invited to a school', function (): void {
    Notification::fake();

    User::factory()->superAdmin()->create(['email' => 'root@example.com']);
    $admin = User::factory()->create();
    $team = schoolWith($admin);

    actingAs($admin)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'ROOT@example.com',
            'role' => TeamRole::Teacher->value,
        ])
        ->assertSessionHasErrors('email');

    assertDatabaseMissing('team_invitations', ['email' => 'root@example.com']);
});

test('a super admin cannot accept an invitation to a school', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $admin = User::factory()->create();
    $team = schoolWith($admin);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => $superAdmin->email,
        'invited_by' => $admin->id,
    ]);

    actingAs($superAdmin)
        ->post(route('invitations.accept', $invitation))
        ->assertSessionHasErrors('invitation');

    expect($superAdmin->teams()->exists())->toBeFalse();
    expect($invitation->fresh()->isAccepted())->toBeFalse();
});

test('a school cannot be created for the e-mail of a super admin', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->superAdmin()->create();
    $other = User::factory()->superAdmin()->create(['email' => 'other-root@example.com']);

    actingAs($superAdmin)
        ->post(route('admin.schools.store'), [
            'name' => 'Escola Nova',
            'admin_email' => $other->email,
        ])
        ->assertSessionHasErrors('admin_email');

    assertDatabaseMissing('teams', ['name' => 'Escola Nova']);
});

test('a school cannot be created with a reserved name', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->superAdmin()->create();

    actingAs($superAdmin)
        ->post(route('admin.schools.store'), [
            'name' => 'Admin',
            'admin_email' => 'diretor@example.com',
        ])
        ->assertSessionHasErrors('name');

    assertDatabaseMissing('teams', ['name' => 'Admin']);
});
