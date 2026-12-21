<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Platform admin: clinics and their subscriptions only.
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
        // Anyone working inside a clinic (manager or doctor).
        Gate::define('clinic', fn (User $user): bool => $user->belongsToClinic());
        // The clinic's manager: its doctors and clinic-wide figures.
        Gate::define('manage-clinic', fn (User $user): bool => $user->isManager() && $user->clinic_id !== null);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
            // No ->uncompromised(): it calls an external breach API, and this
            // clinic system is meant to run fully offline.
            : null,
        );
    }
}
