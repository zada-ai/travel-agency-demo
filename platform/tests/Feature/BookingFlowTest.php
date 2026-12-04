<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\User;
use App\Services\Payment\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function tour(): Tour
    {
        $tour = Tour::create([
            'agency_id' => 1, 'title' => 'Flow Tour', 'slug' => 'flow-tour',
            'base_price' => 1000, 'currency' => 'PKR', 'duration_days' => 3, 'status' => 'published',
        ]);
        $tour->departures()->create([
            'departs_on' => now()->addMonth()->toDateString(), 'seats_total' => 10, 'seats_booked' => 0, 'status' => 'open',
        ]);

        return $tour;
    }

    public function test_customer_can_book_a_tour_and_is_sent_to_checkout(): void
    {
        $user = User::factory()->create();
        $tour = $this->tour();

        $response = $this->actingAs($user)->post("/tours/{$tour->slug}/book", [
            'tour_departure_id' => $tour->departures->first()->id,
            'adults' => 2, 'children' => 0, 'infants' => 0,
            'lead_name' => 'Ali', 'lead_email' => 'ali@example.com', 'lead_phone' => '03001234567',
        ]);

        $this->assertDatabaseHas('bookings', [
            'user_id' => $user->id, 'booking_type' => 'tour', 'base_amount' => 2000, 'total_amount' => 2000,
        ]);
        $this->assertDatabaseHas('tour_bookings', ['tour_id' => $tour->id, 'adults' => 2]);

        $booking = $user->bookings()->first();
        $response->assertRedirect(route('checkout.show', $booking));
    }

    public function test_wallet_checkout_pays_the_booking(): void
    {
        $user = User::factory()->create();
        app(WalletService::class)->topup($user, 10000);
        $tour = $this->tour();

        $this->actingAs($user)->post("/tours/{$tour->slug}/book", [
            'tour_departure_id' => $tour->departures->first()->id,
            'adults' => 1, 'lead_name' => 'Ali', 'lead_email' => 'ali@example.com', 'lead_phone' => '0300',
        ]);
        $booking = $user->bookings()->firstOrFail();

        $this->actingAs($user)->post("/checkout/{$booking->id}/pay", ['gateway' => 'wallet'])
            ->assertRedirect(route('bookings.show', $booking));

        $this->assertEquals('paid', $booking->fresh()->payment_status);
        $this->assertEquals('confirmed', $booking->fresh()->status);
    }

    public function test_manual_checkout_records_pending_payment(): void
    {
        $user = User::factory()->create();
        $tour = $this->tour();
        $this->actingAs($user)->post("/tours/{$tour->slug}/book", [
            'adults' => 1, 'lead_name' => 'A', 'lead_email' => 'a@b.com', 'lead_phone' => '0300',
        ]);
        $booking = $user->bookings()->firstOrFail();

        $this->actingAs($user)->post("/checkout/{$booking->id}/pay", ['gateway' => 'manual']);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id, 'gateway' => 'manual', 'status' => 'pending',
        ]);
    }

    public function test_cannot_checkout_another_users_booking(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour();
        $this->actingAs($owner)->post("/tours/{$tour->slug}/book", [
            'adults' => 1, 'lead_name' => 'A', 'lead_email' => 'a@b.com', 'lead_phone' => '0300',
        ]);
        $booking = $owner->bookings()->firstOrFail();

        $intruder = User::factory()->create();
        $this->actingAs($intruder)->get(route('checkout.show', $booking))->assertForbidden();
    }
}
