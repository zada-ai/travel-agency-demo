<?php

namespace Tests\Feature;

use App\Contracts\CarProviderInterface;
use App\Contracts\FlightProviderInterface;
use App\Models\MarkupRule;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Booking\RefundService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\WalletService;
use App\Support\Providers\Exceptions\UnsupportedFlowException;
use App\Support\Providers\FlightProviderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_service_applies_markup_to_total(): void
    {
        MarkupRule::create([
            'agency_id' => 1, 'product_type' => 'tour', 'type' => 'percentage',
            'value' => 10, 'priority' => 1, 'active' => true,
        ]);

        $booking = app(BookingService::class)->createHeader([
            'booking_type' => 'tour',
            'base_amount' => 1000,
        ]);

        $this->assertEquals(1000, (float) $booking->base_amount);
        $this->assertEquals(100, (float) $booking->markup_amount); // 10%
        $this->assertEquals(1100, (float) $booking->total_amount);
        $this->assertStringStartsWith('BK-', $booking->reference);
        $this->assertEquals('unpaid', $booking->payment_status);
    }

    public function test_wallet_payment_marks_booking_paid_and_writes_ledger(): void
    {
        $user = User::factory()->create();
        app(WalletService::class)->topup($user, 5000);

        $booking = app(BookingService::class)->createHeader([
            'user_id' => $user->id,
            'booking_type' => 'package',
            'base_amount' => 2000,
        ]);

        $payment = app(PaymentService::class)->payWithWallet($booking->fresh());

        $this->assertEquals('completed', $payment->status);
        $this->assertEquals('paid', $booking->fresh()->payment_status);
        $this->assertEquals('confirmed', $booking->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id, 'type' => 'payment', 'status' => 'completed',
        ]);
        // Wallet debited 2000 of 5000.
        $this->assertEquals(3000, (float) app(WalletService::class)->walletFor($user)->balance);
    }

    public function test_wallet_refund_returns_funds_and_marks_refunded(): void
    {
        $user = User::factory()->create();
        app(WalletService::class)->topup($user, 5000);
        $booking = app(BookingService::class)->createHeader([
            'user_id' => $user->id, 'booking_type' => 'tour', 'base_amount' => 1000,
        ]);
        app(PaymentService::class)->payWithWallet($booking->fresh());

        $refunds = app(RefundService::class);
        $refund = $refunds->request($booking->fresh(), 1000, 'customer cancelled', $user->id);
        $refunds->approve($refund, $user->id);
        $refund = $refunds->process($refund->fresh());

        $this->assertEquals('completed', $refund->status);
        $this->assertEquals('wallet', $refund->method);
        $this->assertEquals('refunded', $booking->fresh()->payment_status);
        // 5000 - 1000 (paid) + 1000 (refund) = 5000
        $this->assertEquals(5000, (float) app(WalletService::class)->walletFor($user)->balance);
    }

    public function test_flight_provider_resolves_to_pkfare_by_default(): void
    {
        $provider = app(FlightProviderManager::class)->driver();
        $this->assertInstanceOf(FlightProviderInterface::class, $provider);
        $this->assertEquals('pkfare', $provider->key());
    }

    public function test_car_provider_honestly_reports_unsupported_search(): void
    {
        $this->expectException(UnsupportedFlowException::class);
        app(CarProviderInterface::class)->search(['location' => 'LHE']);
    }
}
