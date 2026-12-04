<?php

declare(strict_types=1);

namespace App\Support\Providers;

use App\Contracts\CarProviderInterface;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class CarProviderManager
{
    public function __construct(protected Container $app) {}

    public function driver(?string $key = null): CarProviderInterface
    {
        $key ??= (string) config('travel.car.default');
        $class = config("travel.car.providers.{$key}");

        if (! $class || ! class_exists($class)) {
            throw new InvalidArgumentException("Car provider [{$key}] is not registered.");
        }

        return $this->app->make($class);
    }

    /** @return array<int,string> */
    public function available(): array
    {
        return array_keys((array) config('travel.car.providers', []));
    }
}
