<?php

namespace App\Services\Booking;

use App\Contracts\FlightProviderInterface;
use App\Models\Booking;
use App\Models\FlightBooking;
use App\Models\User;
use App\Support\Providers\Exceptions\UnsupportedFlowException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds a local flight booking from a selected search solution and (where the
 * provider is configured and supports it) issues the PNR/ticket.
 *
 * Honesty rule: we never fabricate a PNR or ticket number. The local record is
 * always written from exactly what the customer selected; provider booking and
 * ticketing are attempted only when credentials exist and the provider supports
 * them, and any failure leaves the booking for manual issuance rather than
 * pretending it succeeded.
 */
class FlightBookingService
{
    public function __construct(
        protected BookingService $bookings,
        protected FlightProviderInterface $provider,
    ) {}

    /**
     * Create the unified booking header + flight detail rows from a selection.
     *
     * @param  array  $solution    the chosen offer (as returned in search results)
     * @param  array  $criteria    origin/destination/dates/pax from the search
     * @param  array  $passengers  validated passenger rows
     * @param  array  $contact     name/email/phone
     */
    public function createFromSelection(User $user, array $solution, array $criteria, array $passengers, array $contact): Booking
    {
        $adults = (int) ($criteria['adults'] ?? 1);
        $children = (int) ($criteria['children'] ?? 0);
        $infants = (int) ($criteria['infants'] ?? 0);

        $adtFare = (float) ($solution['adtFare'] ?? 0);
        $adtTax = (float) ($solution['adtTax'] ?? 0);
        $chdFare = (float) ($solution['chdFare'] ?? 0);
        $chdTax = (float) ($solution['chdTax'] ?? 0);
        $infFare = (float) ($solution['infFare'] ?? 0);
        $infTax = (float) ($solution['infTax'] ?? 0);

        $base = ($adtFare + $adtTax) * $adults
            + ($chdFare + $chdTax) * $children
            + ($infFare + $infTax) * $infants;

        return DB::transaction(function () use (
            $user, $solution, $criteria, $passengers, $contact,
            $adults, $children, $infants, $adtFare, $adtTax, $chdFare, $chdTax, $base
        ) {
            $booking = $this->bookings->createHeader([
                'user_id' => $user->id,
                'booking_type' => 'flight',
                'base_amount' => $base,
                'currency' => $solution['currency'] ?? ($criteria['currency'] ?? 'PKR'),
                'contact' => $contact,
            ]);

            /** @var FlightBooking $flight */
            $flight = $booking->flightBooking()->create([
                'provider' => $this->provider->key(),
                // No provider order yet — a local reference until issuance assigns one.
                'order_num' => 'LOCAL-' . $booking->reference,
                'solution_id' => $solution['solutionId'] ?? null,
                'fare_type' => $solution['fareType'] ?? null,
                'currency' => $solution['currency'] ?? ($criteria['currency'] ?? 'PKR'),
                'adt_fare' => $adtFare,
                'adt_tax' => $adtTax,
                'chd_fare' => $chdFare,
                'chd_tax' => $chdTax,
                'adults' => $adults,
                'children' => $children,
                'infants' => $infants,
                'plating_carrier' => $solution['platingCarrier'] ?? null,
                'raw' => $solution, // full provider payload, for precise issuance later
            ]);

            foreach (array_values($passengers) as $i => $p) {
                $flight->passengers()->create([
                    'passenger_index' => $i + 1,
                    'psg_type' => $p['type'] ?? 'ADT',
                    'sex' => $p['gender'] ?? null,
                    'birthday' => $p['dob'] ?? null,
                    'first_name' => $p['firstName'] ?? null,
                    'last_name' => $p['lastName'] ?? null,
                    'nationality' => $p['nationality'] ?? 'PK',
                    'card_type' => $p['cardType'] ?? 'P',
                    'card_num' => $p['passportNumber'] ?? null,
                    'card_expired_date' => $p['passportExpiry'] ?? null,
                ]);
            }

            // Itinerary segments from the searched legs (honest: reflects the route the
            // customer chose; the raw provider payload is kept for precise ticketing).
            $this->writeSegments($flight, $criteria);

            return $booking;
        });
    }

    /** Write segment rows from the search legs. */
    private function writeSegments(FlightBooking $flight, array $criteria): void
    {
        $legs = [];
        $legs[] = [
            'departure' => strtoupper((string) ($criteria['origin'] ?? '')),
            'arrival' => strtoupper((string) ($criteria['destination'] ?? '')),
            'departure_date' => $criteria['depart'] ?? null,
            'cabin_class' => $criteria['cabinClass'] ?? null,
        ];
        if (! empty($criteria['returnDate'])) {
            $legs[] = [
                'departure' => strtoupper((string) ($criteria['destination'] ?? '')),
                'arrival' => strtoupper((string) ($criteria['origin'] ?? '')),
                'departure_date' => $criteria['returnDate'],
                'cabin_class' => $criteria['cabinClass'] ?? null,
            ];
        }

        foreach ($legs as $no => $leg) {
            if ($leg['departure'] === '' || $leg['arrival'] === '') {
                continue;
            }
            $flight->segments()->create([
                'segment_no' => $no + 1,
                'departure' => $leg['departure'],
                'arrival' => $leg['arrival'],
                'departure_date' => $leg['departure_date'],
                'cabin_class' => $leg['cabin_class'],
            ]);
        }
    }

    /**
     * Attempt to book + ticket with the provider. Returns true only if the provider
     * actually created the order; false (with a logged reason) when the provider is
     * unavailable/unsupported so the booking can be issued manually. Never fakes it.
     */
    public function issueWithProvider(FlightBooking $flight): bool
    {
        try {
            $result = $this->provider->book([
                'solutionId' => $flight->solution_id,
                'selectedFlight' => $flight->raw,
                'passengers' => $flight->passengers->map(fn ($p) => [
                    'dob' => optional($p->birthday)->format('Y-m-d'),
                    'firstName' => $p->first_name,
                    'lastName' => $p->last_name,
                    'nationality' => $p->nationality,
                    'cardType' => $p->card_type,
                    'passportNumber' => $p->card_num,
                    'passportExpiry' => optional($p->card_expired_date)->format('Y-m-d'),
                    'type' => $p->psg_type,
                    'gender' => $p->sex,
                ])->all(),
                'contactInfo' => [
                    'name' => $flight->booking->contact_name,
                    'email' => $flight->booking->contact_email,
                    'phone' => $flight->booking->contact_phone,
                ],
            ]);

            $orderNum = $result['data']['orderNum'] ?? $result['orderNum'] ?? null;
            if ($orderNum) {
                $flight->update([
                    'order_num' => $orderNum,
                    'pnr' => $result['data']['pnr'] ?? $result['pnr'] ?? null,
                ]);

                return true;
            }

            Log::warning('Flight provider booking returned no order number', [
                'booking' => $flight->booking->reference, 'result' => $result,
            ]);

            return false;
        } catch (UnsupportedFlowException $e) {
            Log::info('Flight provider does not support booking; left for manual issuance', [
                'provider' => $this->provider->key(), 'booking' => $flight->booking->reference,
            ]);

            return false;
        } catch (Throwable $e) {
            // Most commonly: provider credentials not configured in this environment.
            Log::warning('Flight provider booking failed; left for manual issuance', [
                'booking' => $flight->booking->reference, 'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
