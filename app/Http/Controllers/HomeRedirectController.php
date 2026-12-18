<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Teams\ListPendingInvitations;
use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Serves the Fortify home path, which has no school in it.
 */
final class HomeRedirectController extends Controller
{
    use RedirectsToCurrentTeam;

    public function __invoke(Request $request, #[CurrentUser] User $user, ListPendingInvitations $pendingInvitations): RedirectResponse|Response
    {
        if (! $user->is_super_admin && $this->findTeam($request) === null) {
            return Inertia::render('auth/no-school', [
                'pendingInvitations' => $pendingInvitations->handle($user),
            ]);
        }

        return redirect($this->redirectPathForCurrentTeam($request, '/dashboard'));
    }
}
