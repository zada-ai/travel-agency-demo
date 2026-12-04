<?php

declare(strict_types=1);

namespace App\Providers\Travel\Flight;

use App\Contracts\FlightProviderInterface;
use App\Services\External\PKfareClient;

/**
 * PKFare flight provider. Delegates to the ported PKfareClient. PKFare supports the
 * full lifecycle, so every capability is implemented (none throw UnsupportedFlow).
 */
class PKFareFlightProvider implements FlightProviderInterface
{
    public function __construct(protected PKfareClient $client) {}

    public function key(): string
    {
        return 'pkfare';
    }

    public function search(array $criteria): array
    {
        return $this->client->searchFlights($criteria);
    }

    public function priceCheck(array $criteria): array
    {
        return $this->client->getPrecisePricing($criteria);
    }

    public function book(array $bookingDetails): array
    {
        return $this->client->createBooking($bookingDetails);
    }

    public function ticket(array $criteria): array
    {
        return $this->client->ticketOrder($criteria);
    }

    public function cancel(array $criteria): array
    {
        return $this->client->cancelBooking($criteria);
    }

    public function refund(array $criteria): array
    {
        // PKFare refunds are processed asynchronously via the refund webhook after a
        // cancel; there is no synchronous refund endpoint in the ported client. We cancel
        // (which initiates the refund flow) and let the webhook settle the refund record.
        return $this->client->cancelBooking($criteria);
    }

    public function retrieve(string $reference): array
    {
        return $this->client->getBookingDetails($reference);
    }

    /** Extra PKFare-specific step exposed for the ticketing workflow. */
    public function orderPricing(string $orderNum): array
    {
        return $this->client->orderPricing($orderNum);
    }
}
