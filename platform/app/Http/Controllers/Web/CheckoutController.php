<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Payment\PaymentService;
use App\Services\Payment\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Throwable;

class CheckoutController extends Controller
{
    public function show(Request $request, Booking $booking, WalletService $wallet)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        return Inertia::render('Checkout/Show', [
            'booking' => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'type' => $booking->booking_type,
                'total' => $booking->total_amount,
                'currency' => $booking->currency,
                'payment_status' => $booking->payment_status,
            ],
            'walletBalance' => (float) $wallet->walletFor($request->user())->balance,
            'gateways' => [
                ['key' => 'jazzcash', 'label' => 'JazzCash'],
                ['key' => 'easypaisa', 'label' => 'Easypaisa'],
                ['key' => 'safepay', 'label' => 'Safepay (Card)'],
                ['key' => 'nayapay', 'label' => 'NayaPay'],
                ['key' => 'wallet', 'label' => 'Wallet balance'],
                ['key' => 'manual', 'label' => 'Bank transfer (manual)'],
            ],
        ]);
    }

    public function pay(Request $request, Booking $booking, PaymentService $payments)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'gateway' => ['required', 'string'],
        ]);
        $gateway = $data['gateway'];

        // Wallet — immediate debit.
        if ($gateway === 'wallet') {
            try {
                $payments->payWithWallet($booking);
            } catch (Throwable $e) {
                return back()->with('error', $e->getMessage()); // e.g. insufficient balance
            }

            return redirect()->route('bookings.show', $booking)->with('success', 'Paid from wallet.');
        }

        // Manual bank transfer — create a pending payment the customer proves + admin verifies.
        if ($gateway === 'manual') {
            $payments->recordManual($booking, (float) $booking->total_amount);

            return redirect()->route('bookings.show', $booking)
                ->with('success', 'Bank-transfer payment recorded. Upload your proof; an admin will verify it.');
        }

        // Hosted-redirect gateway (pak-pay). Needs configured credentials.
        try {
            return $payments->initiate($booking, $gateway, route('payments.callback', $gateway));
        } catch (Throwable $e) {
            Log::warning('Checkout gateway initiate failed', ['gateway' => $gateway, 'error' => $e->getMessage()]);

            return back()->with('error', "This gateway isn't available right now. Try wallet or bank transfer, or contact support.");
        }
    }
}
