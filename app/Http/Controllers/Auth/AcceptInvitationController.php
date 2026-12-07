<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Teams\RegisterInvitedUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

final class AcceptInvitationController extends Controller
{
    public function show(TeamInvitation $invitation): Response|RedirectResponse
    {
        abort_unless($invitation->isPending(), 404);

        if ($this->accountExists($invitation)) {
            return to_route('login', ['invitation' => $invitation->code]);
        }

        return Inertia::render('auth/accept-invitation', [
            'invitation' => [
                'code' => $invitation->code,
                'email' => $invitation->email,
                'teamName' => $invitation->team->name,
                'roleLabel' => $invitation->role->label(),
            ],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(
        AcceptInvitationRequest $request,
        TeamInvitation $invitation,
        RegisterInvitedUser $registerInvitedUser,
    ): RedirectResponse {
        abort_unless($invitation->isPending(), 404);

        if ($this->accountExists($invitation)) {
            return to_route('login', ['invitation' => $invitation->code]);
        }

        $user = $registerInvitedUser->handle(
            $invitation,
            $request->validated('name'),
            $request->validated('password'),
        );

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Welcome! Your access is ready.')]);

        return to_route('dashboard', ['current_team' => $invitation->team->slug]);
    }

    private function accountExists(TeamInvitation $invitation): bool
    {
        return User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower($invitation->email)])
            ->exists();
    }
}
