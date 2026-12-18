<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Teams\ListPendingInvitations;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(#[CurrentUser] User $user, ListPendingInvitations $pendingInvitations): Response
    {
        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations->handle($user),
        ]);
    }
}
