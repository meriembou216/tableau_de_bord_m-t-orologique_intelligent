<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // 10 req/min par IP pour login/register
        RateLimiter::for('auth', fn (Request $r) =>
            Limit::perMinute(10)->by($r->ip())
        );

        // 120 req/min par utilisateur pour l'API générale
        RateLimiter::for('api', fn (Request $r) =>
            Limit::perMinute(120)->by($r->user()?->id ?: $r->ip())
        );

        // 30 req/min par utilisateur pour les appels météo (éviter l'abus Open-Meteo)
        RateLimiter::for('weather', fn (Request $r) =>
            Limit::perMinute(30)->by($r->user()?->id ?: $r->ip())
        );
    }
}
