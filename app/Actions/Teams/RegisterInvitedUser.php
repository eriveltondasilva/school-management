<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RegisterInvitedUser
{
    public function handle(TeamInvitation $invitation, string $name, string $password): User
    {
        return DB::transaction(function () use ($invitation, $name, $password) {
            $invitation = TeamInvitation::query()->lockForUpdate()->findOrFail($invitation->id);

            abort_unless($invitation->isPending(), 404);

            $email = Str::lower($invitation->email);

            if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages([
                    'email' => __('An account already exists for this e-mail. Log in to accept the invitation.'),
                ]);
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            // The invitation link reached this inbox, which is what e-mail verification proves.
            $user->forceFill(['email_verified_at' => now()])->save();

            $invitation->team->memberships()->create([
                'user_id' => $user->id,
                'role' => $invitation->role,
            ]);

            $invitation->update(['accepted_at' => now()]);

            $user->switchTeam($invitation->team);

            return $user;
        });
    }
}
