<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Responses\Concerns\RedirectsToCurrentTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Serves the Fortify home path, which has no school in it.
 */
final class HomeRedirectController extends Controller
{
    use RedirectsToCurrentTeam;

    public function __invoke(Request $request): RedirectResponse
    {
        return redirect($this->redirectPathForCurrentTeam($request, '/dashboard'));
    }
}
