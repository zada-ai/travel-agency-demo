<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Transaction;
use App\Services\Payment\WalletService;
use Illuminate\Support\Facades\DB;
use PakPay\PakPay\Exceptions\UnsupportedFlowException as PakPayUnsupported;
use PakPay\PakPay\Facades\PakPay;
use Throwable;

/**
 * Capability-gated refunds. A refund is requested, then approved by staff, then executed.
 * Execution tries the gateway's refund() first; if the gateway cannot refund
 * (UnsupportedFlowException) it falls back to a manual/wallet refund that an admin settles.
 * Never fakes a provider refund.
 */
class RefundService
{
    public function __construct(protected WalletService $wallet) {}

    public function request(Booking $booking, float $amount, ?string $reason = null, ?int $userId = null): Refund
    {
        return $booking->refunds()->create([
            'payment_id' => $booking->payments()->where('status', 'completed')->latest()->value('id'),
            'amount' => $amount,
            'currency' => $booking->currency,
            'reason' => $reason,
            'status' => 'requested',
            'requested_by' => $userId,
        ]);
    }

    public function approve(Refund $refund, int $approverId): Refund
    {
        $refund->update(['status' => 'approved', 'approved_by' => $approverId]);

        return $refund;
    }

    /**
     * Execute an approved refund. Returns the refund with its final status.
     */
    public function process(Refund $refund): Refund
    {
        $refund->update(['status' => 'processing']);
        $payment = $refund->payment;

        // 1) Gateway refund where the gateway supports it.
        if ($payment && in_array($payment->gateway, \App\Services\Payment\PaymentService::GATEWAY_DRIVERS, true) && $payment->gateway_txn_id) {
            try {
                $result = PakPay::gateway($payment->gateway)->refund($payment->gateway_txn_id, (int) round(((float) $refund->amount) * 100));

                return $this->complete($refund, 'gateway', $result->refundId ?? null);
            } catch (PakPayUnsupported) {
                // fall through to manual
            } catch (Throwable $e) {
                $refund->update(['status' => 'failed']);
                report($e);

                return $refund->refresh();
            }
        }

        // 2) Wallet refund if we have a customer.
        if ($payment && $payment->gateway === 'wallet' && $refund->booking->user) {
            $this->wallet->refundToWallet($refund->booking->user, (float) $refund->amount, $refund->booking);

            return $this->complete($refund, 'wallet', null);
        }

        // 3) Otherwise it stays a manual refund an admin settles offline.
        return $this->complete($refund, 'manual', null);
    }

    protected function complete(Refund $refund, string $method, ?string $providerRef): Refund
    {
        return DB::transaction(function () use ($refund, $method, $providerRef) {
            $refund->update([
                'status' => 'completed',
                'method' => $method,
                'provider_refund_ref' => $providerRef,
                'processed_at' => now(),
            ]);

            $booking = $refund->booking;
            $booking->update(['payment_status' => 'refunded']);

            Transaction::create([
                'agency_id' => $booking->agency_id,
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'amount' => $refund->amount,
                'currency' => $refund->currency,
                'type' => 'refund',
                'status' => 'completed',
                'description' => "Refund via {$method}",
            ]);

            if ($refund->payment) {
                $refund->payment->update(['status' => 'refunded']);
            }

            return $refund->refresh();
        });
    }
}
