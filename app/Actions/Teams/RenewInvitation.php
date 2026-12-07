<?php

declare(strict_types=1);

namespace App\Actions\Teams;

use App\Models\TeamInvitation;
use Illuminate\Support\Str;

final class RenewInvitation
{
    public function __construct(private SendInvitation $sendInvitation) {}

    public function handle(TeamInvitation $invitation): TeamInvitation
    {
        abort_if($invitation->isAccepted(), 404);

        // A new code invalidates the link that was already sent.
        $invitation->forceFill([
            'code' => Str::random(64),
            'expires_at' => now()->addDays(CreateInvitation::VALID_DAYS),
        ])->save();

        $this->sendInvitation->handle($invitation);

        return $invitation;
    }
}
