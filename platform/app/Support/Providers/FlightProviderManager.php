<?php

declare(strict_types=1);

namespace App\Support\Providers;

use App\Contracts\FlightProviderInterface;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Resolves a flight provider by key from config/travel.php. Adding a provider =
 * implement FlightProviderInterface + add one line to config('travel.flight.providers').
 */
class FlightProviderManager
{
    public function __construct(protected Container $app) {}

    public function driver(?string $key = null): FlightProviderInterface
    {
        $key ??= (string) config('travel.flight.default');
        $class = config("travel.flight.providers.{$key}");

        if (! $class || ! class_exists($class)) {
            throw new InvalidArgumentException("Flight provider [{$key}] is not registered.");
        }

        return $this->app->make($class);
    }

    /** @return array<int,string> */
    public function available(): array
    {
        return array_keys((array) config('travel.flight.providers', []));
    }
}
