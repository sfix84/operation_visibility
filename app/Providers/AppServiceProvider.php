<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

use App\Models\TrackedDomain;
use App\Observers\TrackedDomainObserver;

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
        // Laravel Vite-Einstellung
        Vite::prefetch(concurrency: 3);

        // Observer registrieren
        TrackedDomain::observe(TrackedDomainObserver::class);
    }
}
