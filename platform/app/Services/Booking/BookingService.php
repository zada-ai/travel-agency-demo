<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Booking;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of booking headers. Every product calls createHeader() to get a
 * unified bookings row (reference, status, pricing) and then persists its own detail
 * row. This keeps booking/payment/refund/invoice logic identical across all products.
 */
class BookingService
{
    public function __construct(protected PricingService $pricing) {}

    /**
     * Create a booking header with pricing applied.
     *
     * @param array{
     *   user_id?:int, booking_type:string, base_amount:float, provider?:string,
     *   currency?:string, tax?:float, discount?:float, contact?:array, meta?:array, agency_id?:int
     * } $data
     */
    public function createHeader(array $data): Booking
    {
        $agencyId = $data['agency_id'] ?? 1;
        $priced = $this->pricing->price(
            (float) $data['base_amount'],
            $data['booking_type'],
            $data['provider'] ?? null,
            $agencyId,
        );

        $tax = (float) ($data['tax'] ?? 0);
        $discount = (float) ($data['discount'] ?? 0);
        $total = round($priced['total'] + $tax - $discount, 2);

        return DB::transaction(fn () => Booking::create([
            'agency_id' => $agencyId,
            'user_id' => $data['user_id'] ?? null,
            'booking_type' => $data['booking_type'],
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'currency' => $data['currency'] ?? config('travel.currency', 'PKR'),
            'base_amount' => $priced['base'],
            'markup_amount' => $priced['markup'],
            'tax_amount' => $tax,
            'discount_amount' => $discount,
            'total_amount' => $total,
            'contact_name' => $data['contact']['name'] ?? null,
            'contact_email' => $data['contact']['email'] ?? null,
            'contact_phone' => $data['contact']['phone'] ?? null,
            'meta' => $data['meta'] ?? null,
            'booked_at' => now(),
        ]));
    }

    public function markConfirmed(Booking $booking): Booking
    {
        $booking->update(['status' => 'confirmed']);

        return $booking;
    }

    public function markCancelled(Booking $booking): Booking
    {
        $booking->update(['status' => 'cancelled']);

        return $booking;
    }
}
