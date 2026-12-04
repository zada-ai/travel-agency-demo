<?php

declare(strict_types=1);

namespace App\Providers\Travel\Hotel;

use App\Contracts\HotelProviderInterface;
use App\Services\External\RapidApiClient;
use App\Support\Providers\Exceptions\UnsupportedFlowException;

/**
 * RapidAPI (Zilyo/Hotels.com) hotel provider. Search + details are live.
 * Booking/cancellation are NOT offered by this host, so they honestly throw
 * UnsupportedFlowException. The hotel_bookings table already exists, so wiring a
 * booking-capable provider later needs no schema change.
 */
class RapidApiHotelProvider implements HotelProviderInterface
{
    public function __construct(protected RapidApiClient $client) {}

    public function key(): string
    {
        return 'rapidapi';
    }

    public function search(array $criteria): array
    {
        return $this->client->searchHotels(
            (string) ($criteria['location'] ?? ''),
            (string) ($criteria['check_in'] ?? ''),
            (string) ($criteria['check_out'] ?? ''),
            (int) ($criteria['adults'] ?? 2),
            (array) ($criteria['options'] ?? []),
        );
    }

    public function details(string $hotelId, array $criteria = []): array
    {
        return $this->client->getHotelDetails(
            $hotelId,
            $criteria['check_in'] ?? null,
            $criteria['check_out'] ?? null,
        );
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
