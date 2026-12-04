<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\User;
use App\Services\Billing\InvoiceService;
use App\Services\Payment\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function paidTourBooking(User $user)
    {
        $tour = Tour::create([
            'agency_id' => 1, 'title' => 'Inv Tour', 'slug' => 'inv-tour',
            'base_price' => 1000, 'currency' => 'PKR', 'duration_days' => 2, 'status' => 'published',
        ]);
        app(WalletService::class)->topup($user, 10000);

        $this->actingAs($user)->post("/tours/{$tour->slug}/book", [
            'adults' => 1, 'lead_name' => 'Ali', 'lead_email' => 'ali@example.com', 'lead_phone' => '0300',
        ]);
        $booking = $user->bookings()->firstOrFail();
        $this->actingAs($user)->post("/checkout/{$booking->id}/pay", ['gateway' => 'wallet']);

        return $booking->fresh();
    }

    public function test_paying_in_full_issues_an_invoice(): void
    {
        $user = User::factory()->create();
        $booking = $this->paidTourBooking($user);

        $this->assertDatabaseHas('invoices', [
            'booking_id' => $booking->id, 'status' => 'paid', 'total' => 1000,
        ]);
        $this->assertStringStartsWith('INV-', $booking->invoice->number);
    }

    public function test_invoice_renders_to_pdf(): void
    {
        $user = User::factory()->create();
        $booking = $this->paidTourBooking($user);

        $output = app(InvoiceService::class)->pdf($booking->invoice)->output();

        $this->assertStringStartsWith('%PDF-', $output);
    }

    public function test_owner_can_download_invoice_but_stranger_cannot(): void
    {
        $user = User::factory()->create();
        $booking = $this->paidTourBooking($user);

        $this->actingAs($user)->get("/invoices/{$booking->invoice->id}/download")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get("/invoices/{$booking->invoice->id}/download")->assertForbidden();
    }
}
