<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PakPay\PakPay\Exceptions\SignatureVerificationException;

/**
 * Receives the gateway return/callback for a hosted-redirect payment and settles it.
 * pak-pay verifies the signature inside PaymentService::handleCallback(); a bad/forged
 * signature throws and we reject the callback (never trust unverified gateway input).
 */
class PaymentCallbackController extends Controller
{
    public function handle(Request $request, string $gateway, PaymentService $payments)
    {
        try {
            $payment = $payments->handleCallback($gateway, $request);
        } catch (SignatureVerificationException $e) {
            Log::warning('Payment callback signature rejected', ['gateway' => $gateway]);

            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $booking = $payment->booking;
        $ok = $payment->status === 'completed';

        // Browser return → send the customer to their booking; server-to-server → JSON.
        if ($request->expectsJson()) {
            return response()->json(['status' => $payment->status, 'booking' => $booking?->reference]);
        }

        return redirect("/dashboard/bookings/{$booking?->id}")
            ->with($ok ? 'success' : 'error', $ok ? 'Payment received.' : 'Payment was not completed.');
    }
}
