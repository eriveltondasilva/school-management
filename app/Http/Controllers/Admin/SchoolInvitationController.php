<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Teams\RenewInvitation;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamInvitation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class SchoolInvitationController extends Controller
{
    /**
     * The invitation is scoped to the school by the route binding (invitation:id).
     */
    public function resend(Team $team, TeamInvitation $invitation, RenewInvitation $renewInvitation): RedirectResponse
    {
        $renewInvitation->handle($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation resent.')]);

        return to_route('admin.schools.index');
    }
}
