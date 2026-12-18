<?php

declare(strict_types=1);

use App\Models\Membership;
use App\Models\User;

use function Pest\Laravel\artisan;

test('an existing user without a school can be promoted', function (): void {
    $user = User::factory()->create(['email' => 'root@example.com']);
    Membership::query()->where('user_id', $user->id)->delete();

    artisan('app:make-super-admin', ['email' => 'root@example.com'])
        ->assertExitCode(0);

    expect($user->fresh()->is_super_admin)->toBeTrue();
});

test('a user who belongs to a school cannot be promoted', function (): void {
    $user = User::factory()->create(['email' => 'root@example.com']);

    artisan('app:make-super-admin', ['email' => 'root@example.com'])
        ->assertExitCode(1);

    expect($user->fresh()->is_super_admin)->toBeFalse();
});

test('a new super admin can be created', function (): void {
    artisan('app:make-super-admin', ['email' => 'Root@Example.com'])
        ->expectsQuestion('Name', 'Ana Admin')
        ->expectsQuestion('Password', 'Str0ng-Passw0rd!2026')
        ->assertExitCode(0);

    $user = User::where('email', 'root@example.com')->firstOrFail();

    expect($user->is_super_admin)->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->teams()->exists())->toBeFalse();
});

test('a weak password is rejected', function (): void {
    artisan('app:make-super-admin', ['email' => 'root@example.com'])
        ->expectsQuestion('Name', 'Ana Admin')
        ->expectsQuestion('Password', '123')
        ->assertExitCode(1);

    expect(User::where('email', 'root@example.com')->exists())->toBeFalse();
});
