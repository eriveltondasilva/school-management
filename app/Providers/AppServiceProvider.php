<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

final class AppServiceProvider extends ServiceProvider
{
    /** Register any application services. */
    public function register(): void
    {
        //
    }

    /** Bootstrap any application services. */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /** Configure default behaviors for production-ready applications. */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // TODO: Enable strict mode when Laravel supports it in production.
        // Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(app()->isProduction());

        URL::forceHttps(app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)->mixedCase()->letters()->numbers()->symbols()->uncompromised()
            : null,
        );
    }
}
