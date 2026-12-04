<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletService
{
    public function walletFor(User $user): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['agency_id' => $user->agency_id ?? 1, 'balance' => 0, 'currency' => config('travel.currency', 'PKR')],
        );
    }

    public function topup(User $user, float $amount, ?string $reference = null): WalletTransaction
    {
        return $this->apply($user, 'topup', $amount, null, $reference, 'Wallet top-up');
    }

    public function debit(User $user, float $amount, ?Booking $booking = null, ?string $description = null): WalletTransaction
    {
        $wallet = $this->walletFor($user);
        if ((float) $wallet->balance < $amount) {
            throw new RuntimeException('Insufficient wallet balance.');
        }

        return $this->apply($user, 'debit', -$amount, $booking, null, $description ?? 'Wallet debit');
    }

    public function refundToWallet(User $user, float $amount, ?Booking $booking = null): WalletTransaction
    {
        return $this->apply($user, 'refund', $amount, $booking, null, 'Refund to wallet');
    }

    protected function apply(User $user, string $type, float $signedAmount, ?Booking $booking, ?string $reference, string $description): WalletTransaction
    {
        return DB::transaction(function () use ($user, $type, $signedAmount, $booking, $reference, $description) {
            $wallet = $this->walletFor($user);
            $wallet->balance = (float) $wallet->balance + $signedAmount;
            $wallet->save();

            return $wallet->transactions()->create([
                'type' => $type,
                'amount' => abs($signedAmount),
                'balance_after' => $wallet->balance,
                'booking_id' => $booking?->id,
                'reference' => $reference,
                'description' => $description,
            ]);
        });
    }
}
