<?php

use App\Providers\Travel\Flight\AmadeusFlightProvider;
use App\Providers\Travel\Flight\PKFareFlightProvider;
use App\Providers\Travel\Hotel\RapidApiHotelProvider;
use App\Providers\Travel\Car\RapidApiCarProvider;

/**
 * Provider registry. Each product picks its default provider; a manager resolves the
 * concrete class by key. Adding a provider later = implement the interface + add one
 * line here. Credentials are read from env inside each provider, never hardcoded.
 */
return [

    'flight' => [
        'default' => env('FLIGHT_PROVIDER', 'pkfare'),
        'providers' => [
            'pkfare'  => PKFareFlightProvider::class,
            'amadeus' => AmadeusFlightProvider::class, // search scaffold; booking not yet wired
        ],
    ],

    'hotel' => [
        'default' => env('HOTEL_PROVIDER', 'rapidapi'),
        'providers' => [
            'rapidapi' => RapidApiHotelProvider::class, // search-only today
        ],
    ],

    'car' => [
        'default' => env('CAR_PROVIDER', 'rapidapi'),
        'providers' => [
            'rapidapi' => RapidApiCarProvider::class, // search-only today
        ],
    ],

    /*
     | Per-provider credentials/config (env-driven). Endpoints that need verifying
     | against official docs are marked in each provider class.
     */
    'credentials' => [
        'pkfare' => [
            'base_url'   => env('PKFARE_API_BASE_URL', 'https://api.pkfare.com'),
            'api_key'    => env('PKFARE_API_KEY'),
            'api_secret' => env('PKFARE_API_SECRET'),
            'timeout'    => (int) env('PKFARE_TIMEOUT', 75),
        ],
        'amadeus' => [
            'base_url'      => env('AMADEUS_BASE_URL', 'https://test.api.amadeus.com'),
            'client_id'     => env('AMADEUS_CLIENT_ID'),
            'client_secret' => env('AMADEUS_CLIENT_SECRET'),
        ],
        'rapidapi' => [
            'key'  => env('RAPIDAPI_KEY'),
            'host' => env('RAPIDAPI_HOST'),
        ],
    ],

    // Default platform currency.
    'currency' => env('TRAVEL_CURRENCY', 'PKR'),
];
