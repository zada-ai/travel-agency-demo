<?php

declare(strict_types=1);

namespace App\Providers\Travel\Flight;

use App\Contracts\FlightProviderInterface;
use App\Support\Providers\Exceptions\UnsupportedFlowException;

/**
 * Amadeus flight provider — SCAFFOLD. just-travel only contained an OAuth token
 * manager (no booking calls), so no Amadeus flow is wired yet. Every capability
 * honestly throws UnsupportedFlowException until the Amadeus Self-Service endpoints
 * are implemented. Registered in config/travel.php so it can be switched on later
 * without touching the booking layer.
 */
class AmadeusFlightProvider implements FlightProviderInterface
{
    public function key(): string
    {
        return 'amadeus';
    }

    public function search(array $criteria): array
    {
        throw UnsupportedFlowException::for($this->key(), 'search (not yet wired)');
    }

    public function priceCheck(array $criteria): array
    {
        throw UnsupportedFlowException::for($this->key(), 'priceCheck (not yet wired)');
    }

    public function book(array $bookingDetails): array
    {
        throw UnsupportedFlowException::for($this->key(), 'book (not yet wired)');
    }

    public function ticket(array $criteria): array
    {
        throw UnsupportedFlowException::for($this->key(), 'ticket (not yet wired)');
    }

    public function cancel(array $criteria): array
    {
        throw UnsupportedFlowException::for($this->key(), 'cancel (not yet wired)');
    }

    public function refund(array $criteria): array
    {
        throw UnsupportedFlowException::for($this->key(), 'refund (not yet wired)');
    }

    public function retrieve(string $reference): array
    {
        throw UnsupportedFlowException::for($this->key(), 'retrieve (not yet wired)');
    }
}
