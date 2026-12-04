<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\User;
use App\Services\Billing\VoucherService;
use App\Services\Payment\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    private function paidTour(User $user)
    {
        $tour = Tour::create([
            'agency_id' => 1, 'title' => 'Voucher Tour', 'slug' => 'voucher-tour',
            'base_price' => 1500, 'currency' => 'PKR', 'duration_days' => 4, 'status' => 'published',
        ]);
        app(WalletService::class)->topup($user, 10000);
        $this->actingAs($user)->post("/tours/{$tour->slug}/book", [
            'adults' => 1, 'lead_name' => 'Ali', 'lead_email' => 'ali@example.com', 'lead_phone' => '0300',
        ]);
        $booking = $user->bookings()->firstOrFail();
        $this->actingAs($user)->post("/checkout/{$booking->id}/pay", ['gateway' => 'wallet']);

        return $booking->fresh();
    }

    public function test_voucher_renders_to_pdf(): void
    {
        $user = User::factory()->create();
        $booking = $this->paidTour($user);

        $pdf = app(VoucherService::class)->pdf($booking)->output();
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_owner_downloads_voucher_stranger_forbidden(): void
    {
        $user = User::factory()->create();
        $booking = $this->paidTour($user);

        $this->actingAs($user)->get("/bookings/{$booking->id}/voucher")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get("/bookings/{$booking->id}/voucher")->assertForbidden();
    }
}
