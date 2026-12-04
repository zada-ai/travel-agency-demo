<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Package;
use App\Models\Tour;
use App\Models\VisaType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_tours_page_lists_published_tours(): void
    {
        Tour::create([
            'agency_id' => 1, 'title' => 'Test Tour', 'slug' => 'test-tour',
            'base_price' => 1000, 'currency' => 'PKR', 'duration_days' => 3, 'status' => 'published',
        ]);

        $this->get('/tours')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Tours/Index')->has('tours.data', 1));
    }

    public function test_packages_can_be_filtered_by_type(): void
    {
        Package::create(['agency_id' => 1, 'type' => 'umrah', 'title' => 'U', 'slug' => 'u', 'base_price' => 1, 'currency' => 'PKR', 'status' => 'published']);
        Package::create(['agency_id' => 1, 'type' => 'hajj', 'title' => 'H', 'slug' => 'h', 'base_price' => 1, 'currency' => 'PKR', 'status' => 'published']);

        $this->get('/packages?type=umrah')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Packages/Index')->has('packages.data', 1));
    }

    public function test_visa_page_renders(): void
    {
        $country = Country::create(['name' => 'UAE', 'iso2' => 'AE']);
        VisaType::create([
            'agency_id' => 1, 'country_id' => $country->id, 'name' => 'Tourist', 'slug' => 'tourist',
            'entry_type' => 'single', 'fee' => 100, 'currency' => 'PKR', 'status' => 'published',
        ]);

        $this->get('/visa')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Visa/Index')->has('visaTypes', 1));
    }

    public function test_guest_cannot_view_customer_bookings(): void
    {
        $this->get('/dashboard/bookings')->assertRedirect('/login');
    }
}
