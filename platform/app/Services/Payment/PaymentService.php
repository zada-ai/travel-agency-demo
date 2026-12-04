<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\Billing\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PakPay\PakPay\DTOs\PaymentRequest;
use PakPay\PakPay\Facades\PakPay;

/**
 * Single app-side entry point for payments. Wraps the pak-pay gateway drivers
 * (jazzcash/easypaisa/safepay/nayapay) and adds app-level `manual` (bank transfer +
 * proof) and `wallet` gateways. Never fakes a result — pak-pay throws
 * UnsupportedFlowException for a gateway that cannot do a flow, which we surface.
 *
 * NOTE: pak-pay expresses amounts in paisa (1 PKR = 100). We convert here.
 */
class PaymentService
{
    /** Pakistani gateways handled by the pak-pay package. */
    public const GATEWAY_DRIVERS = ['jazzcash', 'easypaisa', 'safepay', 'nayapay', 'payfast', 'raast'];

    public function __construct(protected WalletService $wallet, protected InvoiceService $invoices) {}

    /**
     * Begin a hosted-redirect payment for a booking. Returns the gateway redirect.
     */
    public function initiate(Booking $booking, string $gateway, ?string $returnUrl = null)
    {
        $payment = $this->record($booking, $gateway, 'pending');

        $request = new PaymentRequest(
            amount: (int) round(((float) $booking->total_amount) * 100), // paisa
            orderId: $booking->reference . '-' . $payment->id,
            currency: $booking->currency ?: 'PKR',
            description: ucfirst($booking->booking_type) . ' booking ' . $booking->reference,
            returnUrl: $returnUrl,
        );

        // pak-pay will throw UnsupportedFlowException if the gateway has no hosted flow.
        return PakPay::gateway($gateway)->checkout($request);
    }

    /**
     * Verify and settle a gateway callback/return. Updates payment + booking + ledger.
     */
    public function handleCallback(string $gateway, Request $request): Payment
    {
        $result = PakPay::gateway($gateway)->verifyCallback($request); // throws on bad signature

        // pak-pay order id = "{reference}-{paymentId}"
        $paymentId = (int) substr(strrchr((string) $result->orderId, '-'), 1);
        $payment = Payment::findOrFail($paymentId);

        return $this->settle($payment, $result->isPaid(), [
            'gateway_txn_id' => $result->transactionId,
            'payload' => $result->toArray(),
        ]);
    }

    /** Record a manual (bank transfer) payment with an uploaded proof document id. */
    public function recordManual(Booking $booking, float $amount, ?int $proofDocumentId = null): Payment
    {
        return $this->record($booking, 'manual', 'pending', [
            'amount' => $amount,
            'proof_document_id' => $proofDocumentId,
        ]);
    }

    /** Pay from the customer's wallet (immediate debit). */
    public function payWithWallet(Booking $booking): Payment
    {
        $payment = $this->record($booking, 'wallet', 'pending');
        $this->wallet->debit($booking->user, (float) $booking->total_amount, $booking, 'Booking ' . $booking->reference);

        return $this->settle($payment, true, []);
    }

    /** Mark a payment completed/failed and sync the booking + ledger. */
    public function settle(Payment $payment, bool $success, array $extra = []): Payment
    {
        $fullyPaid = DB::transaction(function () use ($payment, $success, $extra) {
            $payment->update(array_merge([
                'status' => $success ? 'completed' : 'failed',
                'paid_at' => $success ? now() : null,
            ], $extra));

            if (! $success) {
                return false;
            }

            $booking = $payment->booking;
            $paid = (float) $booking->payments()->where('status', 'completed')->sum('amount');
            $fullyPaid = $paid >= (float) $booking->total_amount;
            $booking->update([
                'payment_status' => $fullyPaid ? 'paid' : 'partial',
                'status' => $booking->status === 'pending' ? 'confirmed' : $booking->status,
            ]);

            // Issue the invoice once the booking is settled in full.
            if ($fullyPaid) {
                $this->invoices->issueFor($booking->refresh());
            }

            Transaction::create([
                'agency_id' => $payment->agency_id,
                'user_id' => $payment->user_id,
                'booking_id' => $booking->id,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'type' => 'payment',
                'status' => 'completed',
                'payment_gateway_reference' => $payment->gateway_txn_id,
                'description' => "Payment via {$payment->gateway}",
            ]);

            return $fullyPaid;
        });

        // Post-commit side effect: attempt provider ticketing for flights. Kept out of
        // the transaction because it makes a network call; it is best-effort and never
        // fakes a result (an unavailable provider leaves the booking for manual issuance).
        if ($fullyPaid) {
            $this->issueFlightIfApplicable($payment->booking->refresh());
        }

        return $payment->refresh();
    }

    /** If the paid booking is a not-yet-issued flight, ask the provider to ticket it. */
    protected function issueFlightIfApplicable(Booking $booking): void
    {
        if ($booking->booking_type !== 'flight') {
            return;
        }

        $flight = $booking->flightBooking;
        if ($flight && str_starts_with((string) $flight->order_num, 'LOCAL-')) {
            app(\App\Services\Booking\FlightBookingService::class)->issueWithProvider($flight);
        }
    }

    protected function record(Booking $booking, string $gateway, string $status, array $extra = []): Payment
    {
        return Payment::create(array_merge([
            'agency_id' => $booking->agency_id,
            'booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'gateway' => $gateway,
            'amount' => $booking->total_amount,
            'currency' => $booking->currency,
            'status' => $status,
        ], $extra));
    }
}
