<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Notifications\Teams\TeamInvitation as TeamInvitationNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('guests are redirected to login from the schools page', function (): void {
    get(route('admin.schools.index'))
        ->assertRedirect(route('login'));
});

test('regular users cannot open the schools page', function (): void {
    $user = User::factory()->create();

    actingAs($user)
        ->get(route('admin.schools.index'))
        ->assertForbidden();
});

test('super admins can list schools', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    Team::factory()->count(2)->create();

    actingAs($superAdmin)
        ->get(route('admin.schools.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/schools/index')
            ->has('schools', 2),
        );
});

test('super admins can create a school and invite the first admin', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->superAdmin()->create();

    actingAs($superAdmin)
        ->post(route('admin.schools.store'), [
            'name' => 'Escola Modelo',
            'admin_email' => ' Diretor@Example.com ',
        ])
        ->assertRedirect(route('admin.schools.index'));

    $team = Team::where('name', 'Escola Modelo')->firstOrFail();

    assertDatabaseHas('team_invitations', [
        'team_id' => $team->id,
        'email' => 'diretor@example.com',
        'role' => TeamRole::Admin->value,
        'invited_by' => $superAdmin->id,
    ]);

    Notification::assertSentOnDemand(
        TeamInvitationNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'diretor@example.com',
    );
});

test('the schools page shows the pending admin invitation', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->superAdmin()->create();

    actingAs($superAdmin)->post(route('admin.schools.store'), [
        'name' => 'Escola Modelo',
        'admin_email' => 'diretor@example.com',
    ]);

    actingAs($superAdmin)
        ->get(route('admin.schools.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schools', 1)
            ->where('schools.0.pendingAdminInvitations.0.email', 'diretor@example.com')
            ->where('schools.0.pendingAdminInvitations.0.isExpired', false),
        );
});

test('creating a school requires a name and a valid e-mail', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    actingAs($superAdmin)
        ->post(route('admin.schools.store'), ['name' => '', 'admin_email' => 'not-an-email'])
        ->assertSessionHasErrors(['name', 'admin_email']);

    expect(Team::count())->toBe(0);
});

test('regular users cannot create schools', function (): void {
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('admin.schools.store'), [
            'name' => 'Escola Modelo',
            'admin_email' => 'diretor@example.com',
        ])
        ->assertForbidden();

    assertDatabaseMissing('teams', ['name' => 'Escola Modelo']);
});

test('super admins can resend an expired invitation with a new link', function (): void {
    Notification::fake();

    $superAdmin = User::factory()->superAdmin()->create();
    $team = Team::factory()->create();
    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'diretor@example.com',
        'role' => TeamRole::Admin,
        'invited_by' => $superAdmin->id,
        'expires_at' => now()->subDay(),
    ]);
    $oldCode = $invitation->code;

    actingAs($superAdmin)
        ->post(route('admin.schools.invitations.resend', [$team, $invitation]))
        ->assertRedirect(route('admin.schools.index'));

    $invitation->refresh();

    expect($invitation->code)->not->toBe($oldCode);
    expect($invitation->isPending())->toBeTrue();

    Notification::assertSentOnDemand(TeamInvitationNotification::class);
});

test('an accepted invitation cannot be resent', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $team = Team::factory()->create();
    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $superAdmin->id,
        'accepted_at' => now(),
    ]);

    actingAs($superAdmin)
        ->post(route('admin.schools.invitations.resend', [$team, $invitation]))
        ->assertNotFound();
});

test('an invitation cannot be resent through another school', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $superAdmin->id,
    ]);

    actingAs($superAdmin)
        ->post(route('admin.schools.invitations.resend', [$otherTeam, $invitation]))
        ->assertNotFound();
});

test('super admins are redirected to the schools page after login', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();

    post(route('login.store'), [
        'email' => $superAdmin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.schools.index'));

    assertAuthenticatedAs($superAdmin);
});
