<?php

declare(strict_types=1);

namespace App\Providers\Travel\Car;

use App\Contracts\CarProviderInterface;
use App\Support\Providers\Exceptions\UnsupportedFlowException;

/**
 * Car provider placeholder on the RapidAPI host. The source project (just-travel)
 * documents that the configured Hotels.com/Zilyo host does NOT expose a car endpoint,
 * so every capability honestly throws UnsupportedFlowException rather than fake data.
 * The car_bookings table + CarProviderInterface are in place: supply a car-capable
 * provider (implement this interface, add it to config/travel.php) to enable cars.
 */
class RapidApiCarProvider implements CarProviderInterface
{
    public function key(): string
    {
        return 'rapidapi';
    }

    public function search(array $criteria): array
    {
        throw UnsupportedFlowException::for($this->key(), 'car search (no car endpoint on the configured RapidAPI host)');
    }

    public function details(string $carId, array $criteria = []): array
    {
        throw UnsupportedFlowException::for($this->key(), 'car details');
    }

    public function book(array $bookingDetails): array
    {
        throw UnsupportedFlowException::for($this->key(), 'book');
    }

    public function cancel(array $criteria): array
    {
        throw UnsupportedFlowException::for($this->key(), 'cancel');
    }
}
