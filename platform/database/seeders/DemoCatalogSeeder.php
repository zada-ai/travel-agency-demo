<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\MarkupRule;
use App\Models\Package;
use App\Models\Tour;
use App\Models\VisaType;
use Illuminate\Database\Seeder;

/**
 * Demo catalog so the customer-facing pages show real content out of the box.
 * Safe to skip in production (or replace with real data via the admin panel).
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // A sample markup rule (10% on all products).
        MarkupRule::updateOrCreate(
            ['agency_id' => 1, 'product_type' => '*', 'provider' => null],
            ['type' => 'percentage', 'value' => 10, 'priority' => 0, 'active' => true],
        );

        // Tour
        $tour = Tour::updateOrCreate(
            ['agency_id' => 1, 'slug' => 'istanbul-explorer-5d'],
            [
                'title' => 'Istanbul Explorer', 'category' => 'city-break',
                'summary' => 'Five unforgettable days across historic Istanbul.',
                'description' => "Discover the Blue Mosque, Hagia Sophia, Bosphorus cruise and the Grand Bazaar.",
                'base_price' => 185000, 'currency' => 'PKR', 'duration_days' => 5,
                'rating' => 4.8, 'is_featured' => true, 'status' => 'published',
            ],
        );
        $tour->itineraries()->delete();
        $tour->itineraries()->createMany([
            ['day_no' => 1, 'title' => 'Arrival & Sultanahmet', 'description' => 'Airport transfer, hotel check-in, evening walk.'],
            ['day_no' => 2, 'title' => 'Historic Peninsula', 'description' => 'Hagia Sophia, Blue Mosque, Topkapi Palace.'],
            ['day_no' => 3, 'title' => 'Bosphorus & Bazaar', 'description' => 'Cruise and Grand Bazaar shopping.'],
        ]);
        $tour->departures()->updateOrCreate(
            ['departs_on' => now()->addMonth()->toDateString()],
            ['returns_on' => now()->addMonth()->addDays(5)->toDateString(), 'seats_total' => 30, 'seats_booked' => 6, 'status' => 'open'],
        );

        // Umrah package
        $pkg = Package::updateOrCreate(
            ['agency_id' => 1, 'slug' => 'umrah-premium-14d'],
            [
                'type' => 'umrah', 'category' => 'premium', 'title' => 'Premium Umrah 14 Days',
                'duration_days' => 14, 'hotel_makkah' => 'Swissotel Al Maqam',
                'hotel_madinah' => 'Dar Al Taqwa', 'base_price' => 450000, 'currency' => 'PKR',
                'rating' => 4.9, 'is_featured' => true, 'status' => 'published',
                'description' => 'A premium 14-day Umrah with 5-star hotels steps from the Haramain.',
                'required_documents' => [
                    ['key' => 'passport', 'label' => 'Passport (valid 6+ months)', 'required' => true],
                    ['key' => 'photo', 'label' => 'Passport-size photo', 'required' => true],
                    ['key' => 'vaccine', 'label' => 'Vaccination certificate', 'required' => true],
                ],
            ],
        );
        $pkg->rooms()->updateOrCreate(['room_type' => 'quad'], ['price' => 450000]);
        $pkg->rooms()->updateOrCreate(['room_type' => 'double'], ['price' => 620000]);
        $pkg->departures()->updateOrCreate(
            ['departs_on' => now()->addMonths(2)->toDateString()],
            ['returns_on' => now()->addMonths(2)->addDays(14)->toDateString(), 'seats_total' => 40, 'seats_booked' => 10, 'status' => 'open'],
        );

        // Visa type
        $sa = Country::where('iso2', 'SA')->first();
        $uae = Country::where('iso2', 'AE')->first();
        if ($uae) {
            VisaType::updateOrCreate(
                ['agency_id' => 1, 'slug' => 'uae-tourist-30'],
                [
                    'country_id' => $uae->id, 'name' => 'UAE Tourist Visa (30 days)',
                    'entry_type' => 'single', 'validity_days' => 60, 'processing_days' => 4,
                    'fee' => 42000, 'service_fee' => 5000, 'currency' => 'PKR', 'status' => 'published',
                    'description' => 'Single-entry 30-day UAE tourist visa for Pakistani passport holders.',
                    'required_documents' => [
                        ['key' => 'passport', 'label' => 'Passport scan', 'required' => true],
                        ['key' => 'photo', 'label' => 'Photo (white background)', 'required' => true],
                        ['key' => 'ticket', 'label' => 'Confirmed return ticket', 'required' => false],
                    ],
                ],
            );
        }
        if ($sa) {
            VisaType::updateOrCreate(
                ['agency_id' => 1, 'slug' => 'saudi-umrah-visa'],
                [
                    'country_id' => $sa->id, 'name' => 'Saudi Umrah Visa',
                    'entry_type' => 'single', 'validity_days' => 90, 'processing_days' => 7,
                    'fee' => 38000, 'currency' => 'PKR', 'status' => 'published',
                    'description' => 'Umrah visa for performing Umrah outside the Hajj season.',
                ],
            );
        }
    }
}
