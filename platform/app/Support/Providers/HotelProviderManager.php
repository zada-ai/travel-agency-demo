<?php

declare(strict_types=1);

namespace App\Support\Providers;

use App\Contracts\HotelProviderInterface;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class HotelProviderManager
{
    public function __construct(protected Container $app) {}

    public function driver(?string $key = null): HotelProviderInterface
    {
        $key ??= (string) config('travel.hotel.default');
        $class = config("travel.hotel.providers.{$key}");

        if (! $class || ! class_exists($class)) {
            throw new InvalidArgumentException("Hotel provider [{$key}] is not registered.");
        }

        return $this->app->make($class);
    }

    /** @return array<int,string> */
    public function available(): array
    {
        return array_keys((array) config('travel.hotel.providers', []));
    }
}
