<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['name' => 'Saudi Arabia', 'iso2' => 'SA', 'iso3' => 'SAU', 'phone_code' => '966', 'currency' => 'SAR', 'flag_emoji' => '🇸🇦'],
            ['name' => 'United Arab Emirates', 'iso2' => 'AE', 'iso3' => 'ARE', 'phone_code' => '971', 'currency' => 'AED', 'flag_emoji' => '🇦🇪'],
            ['name' => 'Pakistan', 'iso2' => 'PK', 'iso3' => 'PAK', 'phone_code' => '92', 'currency' => 'PKR', 'flag_emoji' => '🇵🇰'],
            ['name' => 'Turkey', 'iso2' => 'TR', 'iso3' => 'TUR', 'phone_code' => '90', 'currency' => 'TRY', 'flag_emoji' => '🇹🇷'],
            ['name' => 'United Kingdom', 'iso2' => 'GB', 'iso3' => 'GBR', 'phone_code' => '44', 'currency' => 'GBP', 'flag_emoji' => '🇬🇧'],
            ['name' => 'United States', 'iso2' => 'US', 'iso3' => 'USA', 'phone_code' => '1', 'currency' => 'USD', 'flag_emoji' => '🇺🇸'],
            ['name' => 'Malaysia', 'iso2' => 'MY', 'iso3' => 'MYS', 'phone_code' => '60', 'currency' => 'MYR', 'flag_emoji' => '🇲🇾'],
            ['name' => 'Thailand', 'iso2' => 'TH', 'iso3' => 'THA', 'phone_code' => '66', 'currency' => 'THB', 'flag_emoji' => '🇹🇭'],
        ];

        foreach ($countries as $c) {
            Country::updateOrCreate(['iso2' => $c['iso2']], $c);
        }
    }
}
