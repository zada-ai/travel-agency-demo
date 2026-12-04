<?php

namespace App\Providers;

use App\Contracts\CarProviderInterface;
use App\Contracts\FlightProviderInterface;
use App\Contracts\HotelProviderInterface;
use App\Support\Providers\CarProviderManager;
use App\Support\Providers\FlightProviderManager;
use App\Support\Providers\HotelProviderManager;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind the default provider per product to its interface so controllers and
        // services typehint the interface and stay provider-agnostic.
        $this->app->bind(FlightProviderInterface::class, fn ($app) => $app->make(FlightProviderManager::class)->driver());
        $this->app->bind(HotelProviderInterface::class, fn ($app) => $app->make(HotelProviderManager::class)->driver());
        $this->app->bind(CarProviderInterface::class, fn ($app) => $app->make(CarProviderManager::class)->driver());
    }

    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Super admin bypasses all permission checks (Filament + policies).
        Gate::before(function ($user, $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('super_admin') ? true : null;
        });
    }
}
