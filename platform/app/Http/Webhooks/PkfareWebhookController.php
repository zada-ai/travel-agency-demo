<?php

namespace App\Http\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\FlightBooking;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * PKFare async notifications (ticketing / refund / schedule change), ported in concept
 * from flygasal-api. Each request is signature-verified before any state change.
 *
 * NOTE: PKFare's exact webhook payload keys should be confirmed against the partner
 * docs; mapping here uses the documented field names (orderNum, passengerIndex, ticketNum)
 * and fails safe (logs + 200) on anything unrecognised so PKFare does not retry forever.
 */
class PkfareWebhookController extends Controller
{
    /** Verify the md5(partnerId.secret) signature PKFare signs requests with. */
    protected function verify(Request $request): bool
    {
        $apiKey = (string) config('travel.credentials.pkfare.api_key');
        $apiSecret = (string) config('travel.credentials.pkfare.api_secret');

        // No creds configured (e.g. local without PKFare) → do not process, but 200 so
        // the sender stops retrying. In production creds are always set.
        if ($apiKey === '' || $apiSecret === '') {
            Log::warning('PKFare webhook received but credentials are not configured.');
            return false;
        }

        $provided = (string) ($request->input('authentication.sign') ?? $request->header('X-PKFARE-SIGN', ''));
        $expected = md5($apiKey . $apiSecret);

        return $provided !== '' && hash_equals($expected, $provided);
    }

    public function ticketIssuanceNotify(Request $request)
    {
        if (! $this->verify($request)) {
            return response()->json(['message' => 'ignored'], 200);
        }

        $orderNum = (string) $request->input('orderNum', $request->input('data.orderNum', ''));
        $flightBooking = FlightBooking::where('order_num', $orderNum)->first();

        if (! $flightBooking) {
            Log::info('PKFare ticket webhook: unknown orderNum', ['orderNum' => $orderNum]);
            return response()->json(['message' => 'unknown order'], 200);
        }

        // Map issued ticket numbers onto passengers (by passengerIndex) where provided.
        foreach ((array) $request->input('passengers', []) as $p) {
            $idx = $p['passengerIndex'] ?? null;
            $ticket = $p['ticketNum'] ?? $p['ticket_num'] ?? null;
            if ($idx !== null && $ticket) {
                $flightBooking->passengers()->where('passenger_index', $idx)->update(['ticket_num' => $ticket]);
            }
        }

        // Mark the booking confirmed/ticketed.
        $flightBooking->booking?->update(['status' => 'confirmed']);
        Log::info('PKFare ticket issuance processed', ['orderNum' => $orderNum]);

        return response()->json(['message' => 'ok']);
    }

    public function refundResultNotify(Request $request)
    {
        if (! $this->verify($request)) {
            return response()->json(['message' => 'ignored'], 200);
        }

        $orderNum = (string) $request->input('orderNum', $request->input('data.orderNum', ''));
        $flightBooking = FlightBooking::with('booking')->where('order_num', $orderNum)->first();
        $success = (bool) $request->input('success', true);

        if ($flightBooking?->booking) {
            $refund = Refund::where('booking_id', $flightBooking->booking->id)
                ->whereIn('status', ['processing', 'approved', 'requested'])
                ->latest()->first();

            if ($refund) {
                $refund->update([
                    'status' => $success ? 'completed' : 'failed',
                    'method' => 'gateway',
                    'provider_refund_ref' => $request->input('refundNum'),
                    'processed_at' => now(),
                ]);
                if ($success) {
                    $flightBooking->booking->update(['payment_status' => 'refunded']);
                }
            }
        }

        Log::info('PKFare refund result processed', ['orderNum' => $orderNum, 'success' => $success]);

        return response()->json(['message' => 'ok']);
    }

    public function reimbursedResultNotify(Request $request)
    {
        if (! $this->verify($request)) {
            return response()->json(['message' => 'ignored'], 200);
        }
        Log::info('PKFare reimbursed result', $request->all());

        return response()->json(['message' => 'ok']);
    }

    public function scheduleChangeNotify(Request $request)
    {
        if (! $this->verify($request)) {
            return response()->json(['message' => 'ignored'], 200);
        }

        // Store schedule-change payload on the booking meta for staff follow-up.
        $orderNum = (string) $request->input('orderNum', $request->input('data.orderNum', ''));
        $flightBooking = FlightBooking::with('booking')->where('order_num', $orderNum)->first();
        if ($flightBooking?->booking) {
            $meta = $flightBooking->booking->meta ?? [];
            $meta['schedule_changes'][] = ['at' => now()->toIso8601String(), 'payload' => $request->all()];
            $flightBooking->booking->update(['meta' => $meta]);
        }
        Log::info('PKFare schedule change', ['orderNum' => $orderNum]);

        return response()->json(['message' => 'ok']);
    }
}
