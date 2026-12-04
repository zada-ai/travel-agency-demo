<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Support\Providers\Exceptions\UnsupportedFlowException;

/**
 * Contract every hotel provider implements. Current providers (RapidAPI) support
 * search/details only; book()/cancel() throw UnsupportedFlowException until a
 * booking-capable provider is wired. The booking tables already exist, so adding
 * one later needs no schema change.
 */
interface HotelProviderInterface
{
    public function key(): string;

    /** @param array $criteria location, check_in, check_out, adults, rooms */
    public function search(array $criteria): array;

    public function details(string $hotelId, array $criteria = []): array;

    /** @throws UnsupportedFlowException */
    public function book(array $bookingDetails): array;

    /** @throws UnsupportedFlowException */
    public function cancel(array $criteria): array;
}
