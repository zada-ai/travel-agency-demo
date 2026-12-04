<?php

namespace App\Services\External;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * RapidAPI client — ported from just-travel. Credentials from config('travel.credentials.rapidapi').
 * Hotel search/details are real (Zilyo/Hotels.com). The source project documents that the
 * car endpoint is NOT available on this host, so car search is surfaced as unsupported by
 * the car provider rather than faked here.
 */
class RapidApiClient
{
    protected string $apiKey;
    protected string $host;
    protected int $timeout = 30;

    public function __construct()
    {
        $creds = (array) config('travel.credentials.rapidapi', []);
        $this->apiKey = (string) ($creds['key'] ?? '');
        $this->host = (string) ($creds['host'] ?? 'zilyo.p.rapidapi.com');
    }

    protected function makeRequest(string $endpoint, array $params = [], string $method = 'GET'): array
    {
        if ($this->apiKey === '') {
            throw new \Exception('RapidAPI key is not configured. Set RAPIDAPI_KEY in your .env file.');
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'X-RapidAPI-Key' => $this->apiKey,
                    'X-RapidAPI-Host' => $this->host,
                ])
                ->{strtolower($method)}("https://{$this->host}/{$endpoint}", $params);

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            if ($response->status() === 429) {
                Log::warning('RapidAPI rate limit exceeded', ['endpoint' => $endpoint]);
                throw new \Exception('API rate limit exceeded. Please try again later.');
            }

            $errorBody = $response->json();
            $errorMessage = $errorBody['message'] ?? $errorBody['error'] ?? $response->body();
            Log::error('RapidAPI request failed', ['endpoint' => $endpoint, 'status' => $response->status()]);

            throw new \Exception("API request failed with status {$response->status()}: " .
                (is_string($errorMessage) ? $errorMessage : json_encode($errorMessage)));
        } catch (\Exception $e) {
            Log::error('RapidAPI service error', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function searchHotels(string $location, string $checkIn, string $checkOut, int $adults = 2, array $options = []): array
    {
        $cacheKey = "rapidapi:hotels:{$location}:{$checkIn}:{$checkOut}:{$adults}";

        return Cache::remember($cacheKey, 3600, function () use ($location, $checkIn, $checkOut, $adults, $options) {
            $params = array_merge([
                'location' => $location,
                'checkin' => $checkIn,
                'checkout' => $checkOut,
                'adults' => $adults,
            ], $options);

            return $this->makeRequest('search', $params);
        });
    }

    public function getHotelDetails(string $hotelId, ?string $checkIn = null, ?string $checkOut = null): array
    {
        $cacheKey = "rapidapi:hotel:{$hotelId}:{$checkIn}:{$checkOut}";

        return Cache::remember($cacheKey, 3600, function () use ($hotelId, $checkIn, $checkOut) {
            $params = ['id' => $hotelId];
            if ($checkIn && $checkOut) {
                $params['checkin_date'] = $checkIn;
                $params['checkout_date'] = $checkOut;
            }

            return $this->makeRequest('v2/hotels/details', $params);
        });
    }
}
