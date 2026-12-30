<?php

namespace App\Providers;

use App\Services\SecretsManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SecretsManager::class, fn () => new SecretsManager(config('aws_secrets')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->make(SecretsManager::class)->apply();
    }
}
