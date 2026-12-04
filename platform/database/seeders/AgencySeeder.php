<?php

namespace Database\Seeders;

use App\Models\Agency;
use Illuminate\Database\Seeder;

class AgencySeeder extends Seeder
{
    public function run(): void
    {
        Agency::updateOrCreate(['id' => 1], [
            'name' => config('app.name', 'Travel Platform'),
            'slug' => 'platform',
            'status' => 'active',
            'email' => env('AGENCY_EMAIL', 'support@example.com'),
            'phone' => env('AGENCY_PHONE'),
            'branding' => [
                'font' => 'Outfit',
                'colors' => [
                    'primary' => '#0F766E',   // teal  (brand)
                    'accent'  => '#F59E0B',   // amber (accent)
                    'dark'    => '#0F172A',   // slate (neutral/dark)
                ],
            ],
        ]);
    }
}
