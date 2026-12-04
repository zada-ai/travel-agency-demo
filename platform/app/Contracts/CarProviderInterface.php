<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Support\Providers\Exceptions\UnsupportedFlowException;

/**
 * Contract every car-rental provider implements. Like hotels, current providers
 * (RapidAPI) support search/details only; book()/cancel() throw UnsupportedFlowException.
 */
interface CarProviderInterface
{
    public function key(): string;

    /** @param array $criteria location, pickup_at, dropoff_at */
    public function search(array $criteria): array;

    public function details(string $carId, array $criteria = []): array;

    /** @throws UnsupportedFlowException */
    public function book(array $bookingDetails): array;

    /** @throws UnsupportedFlowException */
    public function cancel(array $criteria): array;
}
