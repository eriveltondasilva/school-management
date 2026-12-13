<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Teams\CreateSchool;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSchoolRequest;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class SchoolController extends Controller
{
    public function index(): Response
    {
        $schools = Team::query()
            ->withCount('members')
            ->with(['invitations' => /** @param HasMany<TeamInvitation, Team> $query */ fn (HasMany $query) => $query
                ->whereNull('accepted_at')
                ->where('role', TeamRole::Admin->value)
                ->latest()])
            ->orderBy('name')
            ->get()
            ->map(fn (Team $team) => [
                'id' => $team->id,
                'name' => $team->name,
                'slug' => $team->slug,
                'membersCount' => $team->members_count,
                'pendingAdminInvitations' => $team->invitations
                    ->map(fn (TeamInvitation $invitation) => [
                        'id' => $invitation->id,
                        'email' => $invitation->email,
                        'expiresAt' => $invitation->expires_at?->toIso8601String(),
                        'isExpired' => $invitation->isExpired(),
                    ])
                    ->values(),
            ]);

        return Inertia::render('admin/schools/index', ['schools' => $schools]);
    }

    public function store(StoreSchoolRequest $request, CreateSchool $createSchool, #[CurrentUser] User $user): RedirectResponse
    {
        Gate::authorize('create', Team::class);

        $createSchool->handle(
            $user,
            $request->validated('name'),
            $request->validated('admin_email'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('School created and invitation sent.')]);

        return to_route('admin.schools.index');
    }
}
