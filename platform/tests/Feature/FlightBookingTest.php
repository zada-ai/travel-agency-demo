<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Payment\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightBookingTest extends TestCase
{
    use RefreshDatabase;

    private array $solution = [
        'solutionId' => 'SOL123',
        'fareType' => 'Published',
        'currency' => 'PKR',
        'adtFare' => 20000,
        'adtTax' => 5000,
        'platingCarrier' => 'PK',
    ];

    private array $criteria = [
        'origin' => 'LHE', 'destination' => 'JED', 'depart' => '2026-12-20',
        'returnDate' => '2026-12-28', 'adults' => 1, 'children' => 0, 'infants' => 0, 'currency' => 'PKR',
    ];

    public function test_selecting_then_booking_a_flight_creates_records_and_goes_to_checkout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/flights/select', [
            'solution' => $this->solution,
            'criteria' => $this->criteria,
        ])->assertRedirect(route('flights.book'));

        $this->actingAs($user)->post('/flights/book', [
            'passengers' => [[
                'type' => 'ADT', 'firstName' => 'Ali', 'lastName' => 'Khan',
                'gender' => 'M', 'dob' => '1990-01-01', 'nationality' => 'PK',
                'passportNumber' => 'AB1234567', 'passportExpiry' => '2030-01-01',
            ]],
            'contact' => ['name' => 'Ali Khan', 'email' => 'ali@example.com', 'phone' => '03001234567'],
        ]);

        $booking = $user->bookings()->firstOrFail();
        $this->assertEquals('flight', $booking->booking_type);
        // (20000 + 5000) * 1 adult
        $this->assertEquals(25000, (float) $booking->base_amount);

        $flight = $booking->flightBooking;
        $this->assertNotNull($flight);
        $this->assertEquals('SOL123', $flight->solution_id);
        $this->assertStringStartsWith('LOCAL-', $flight->order_num); // not yet issued — honest
        $this->assertCount(1, $flight->passengers);
        $this->assertCount(2, $flight->segments); // outbound + return
    }

    public function test_paying_a_flight_does_not_fabricate_a_pnr_when_provider_unavailable(): void
    {
        $user = User::factory()->create();
        app(WalletService::class)->topup($user, 100000);

        $this->actingAs($user)->post('/flights/select', ['solution' => $this->solution, 'criteria' => $this->criteria]);
        $this->actingAs($user)->post('/flights/book', [
            'passengers' => [[
                'type' => 'ADT', 'firstName' => 'Ali', 'lastName' => 'Khan',
                'gender' => 'M', 'dob' => '1990-01-01',
            ]],
            'contact' => ['name' => 'Ali Khan', 'email' => 'ali@example.com', 'phone' => '0300'],
        ]);
        $booking = $user->bookings()->firstOrFail();

        $this->actingAs($user)->post("/checkout/{$booking->id}/pay", ['gateway' => 'wallet']);

        $booking->refresh();
        $this->assertEquals('paid', $booking->payment_status);
        // Provider has no credentials in tests, so ticketing must NOT be faked.
        $flight = $booking->flightBooking;
        $this->assertNull($flight->pnr);
        $this->assertStringStartsWith('LOCAL-', $flight->order_num);
    }

    public function test_book_without_a_selection_redirects_to_search(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/flights/book')->assertRedirect(route('flights.index'));
    }
}
