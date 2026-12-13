<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\SchoolInvitationController;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

// Platform-level routes: outside the {current_team} prefix, so no school context applies.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'verified', EnsureSuperAdmin::class])
    ->group(function (): void {
        Route::get('schools', [SchoolController::class, 'index'])->name('schools.index');
        Route::post('schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::post('schools/{team}/invitations/{invitation:id}/resend', [SchoolInvitationController::class, 'resend'])
            ->name('schools.invitations.resend');
    });
