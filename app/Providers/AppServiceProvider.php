<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        // Behind a TLS-terminating proxy the request arrives as http; keep
        // generated URLs (assets, Livewire endpoints, redirects) on https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
