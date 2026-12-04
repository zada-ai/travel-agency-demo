<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Support\Providers\Exceptions\UnsupportedFlowException;

/**
 * Contract every flight provider (PKFare, Amadeus, ...) implements.
 *
 * A provider that does not support a capability MUST throw
 * {@see UnsupportedFlowException} rather than fake a result. The booking layer
 * only exposes what the resolved provider actually supports.
 */
interface FlightProviderInterface
{
    /** Machine key, e.g. "pkfare" / "amadeus". */
    public function key(): string;

    /**
     * Live search. Returns normalized offers (array of DTO-like arrays).
     * @param array $criteria origin, destination, dates, cabin, pax counts
     */
    public function search(array $criteria): array;

    /**
     * Re-price / verify availability for a chosen offer before booking.
     * @throws UnsupportedFlowException
     */
    public function priceCheck(array $criteria): array;

    /**
     * Create a booking / PNR with the provider.
     * @throws UnsupportedFlowException
     */
    public function book(array $bookingDetails): array;

    /**
     * Issue tickets for a booked order (where the provider supports it).
     * @throws UnsupportedFlowException
     */
    public function ticket(array $criteria): array;

    /**
     * Cancel an order.
     * @throws UnsupportedFlowException
     */
    public function cancel(array $criteria): array;

    /**
     * Request a refund (where supported).
     * @throws UnsupportedFlowException
     */
    public function refund(array $criteria): array;

    /**
     * Retrieve current order/booking details from the provider.
     * @throws UnsupportedFlowException
     */
    public function retrieve(string $reference): array;
}
