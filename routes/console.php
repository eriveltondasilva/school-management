<?php

declare(strict_types=1);

use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

// Kept for a while after expiring: the super admin resends the first admin's invitation from that row.
Schedule::call(function (): void {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now()->subDays(30))
        ->delete();
})->daily()->description('Delete team invitations expired for more than 30 days');
