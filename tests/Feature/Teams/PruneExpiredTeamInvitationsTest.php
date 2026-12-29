<?php

declare(strict_types=1);

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\travelTo;

test('only invitations expired for more than 30 days are deleted by the scheduled cleanup', function (): void {
    travelTo(now()->startOfDay());

    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Admin->value]);

    $longExpiredInvitation = TeamInvitation::factory()->expired()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
        'expires_at' => now()->subDays(31),
    ]);

    // Kept: the super admin can still resend it.
    $recentlyExpiredInvitation = TeamInvitation::factory()->expired()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
        'expires_at' => now()->subDays(29),
    ]);

    $unexpiredInvitation = TeamInvitation::factory()->expiresIn(1)->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);

    $invitationWithoutExpiration = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);

    artisan('schedule:run')->assertSuccessful();

    assertDatabaseMissing('team_invitations', [
        'id' => $longExpiredInvitation->id,
    ]);

    assertDatabaseHas('team_invitations', [
        'id' => $recentlyExpiredInvitation->id,
    ]);

    assertDatabaseHas('team_invitations', [
        'id' => $unexpiredInvitation->id,
    ]);

    assertDatabaseHas('team_invitations', [
        'id' => $invitationWithoutExpiration->id,
    ]);
});
