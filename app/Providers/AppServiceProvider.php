<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Contracts\LogbookRepository::class, \App\Repositories\SessionLogbookRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('logbook.hosted_preview') && $this->app->environment('preview')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
