<?php

namespace App\Services\External;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Exception;

/**
 * Low-level PKfare Flight API client — ported from flygasal-api (proven code),
 * with credentials read from config('travel.credentials.pkfare.*') (env-driven).
 * Covers the full lifecycle PKfare actually supports: search, precise pricing,
 * ancillary pricing, booking, order detail, cancel, order pricing and ticketing.
 */
class PKfareClient
{
    protected ?Client $client = null;
    protected string $baseUrl;
    protected string $apiKey;
    protected string $apiSecret;
    protected int $timeout;

    public function __construct()
    {
        // Config only — no credential check here, so the provider can be resolved
        // (and listed in admin) without keys. Credentials are validated lazily on the
        // first real API call via client(), so a missing key fails loudly at call time.
        $creds = (array) config('travel.credentials.pkfare', []);
        $this->baseUrl = (string) ($creds['base_url'] ?? 'https://api.pkfare.com');
        $this->apiKey = (string) ($creds['api_key'] ?? '');
        $this->apiSecret = (string) ($creds['api_secret'] ?? '');
        $this->timeout = (int) ($creds['timeout'] ?? 75);
    }

    protected function client(): Client
    {
        if ($this->apiKey === '' || $this->apiSecret === '') {
            Log::error('PKfare API keys are not set in the environment variables.');
            throw new InvalidArgumentException('PKfare API keys are not configured.');
        }

        return $this->client ??= new Client([
            'base_uri' => $this->baseUrl,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'timeout' => $this->timeout,
        ]);
    }

    protected function getAuthPayload(): array
    {
        return [
            'partnerId' => $this->apiKey,
            'sign' => md5($this->apiKey . $this->apiSecret),
        ];
    }

    protected function formatJourneys(array $journeys): array
    {
        if (! empty($journeys) && isset($journeys[0]['flightNum'])) {
            $journeys = [$journeys];
        }

        $formatted = [];
        foreach ($journeys as $index => $segments) {
            $formatted['journey_' . $index] = array_map(function ($segment) {
                return [
                    'airline' => $segment['airline'] ?? '',
                    'flightNum' => $segment['flightNum'] ?? '',
                    'arrival' => $segment['arrival'] ?? '',
                    'arrivalDate' => $segment['strArrivalDate'] ?? $segment['arrivalDate'] ?? '',
                    'arrivalTime' => $segment['strArrivalTime'] ?? $segment['arrivalTime'] ?? '',
                    'departure' => $segment['departure'] ?? '',
                    'departureDate' => $segment['strDepartureDate'] ?? $segment['departureDate'] ?? '',
                    'departureTime' => $segment['strDepartureTime'] ?? $segment['departureTime'] ?? '',
                    'bookingCode' => $segment['bookingCode'] ?? '',
                ];
            }, $segments);
        }

        return $formatted;
    }

    public function post(string $endpoint, array $data = []): array
    {
        try {
            $response = $this->client()->post($endpoint, ['json' => $data]);
            $decoded = json_decode($response->getBody()->getContents(), true);

            if (! is_array($decoded)) {
                throw new Exception("Invalid JSON response from PKfare API on POST {$endpoint}");
            }

            return $decoded;
        } catch (RequestException $e) {
            throw $this->handleRequestException($e, $endpoint);
        }
    }

    protected function handleRequestException(RequestException $e, string $endpoint): Exception
    {
        $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 'N/A';
        $responseBody = $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : 'No response body';

        Log::error("PKfare API request failed for endpoint: {$endpoint}", [
            'status_code' => $statusCode,
            'message' => $e->getMessage(),
            'response_body' => $responseBody,
        ]);

        return new Exception('PKfare API request failed: ' . $e->getMessage());
    }

    public function searchFlights(array $criteria): array
    {
        $flights = $criteria['flights'] ?? [];
        if (empty($flights)) {
            throw new Exception('At least one flight leg must be provided.');
        }

        $payload = [
            'authentication' => $this->getAuthPayload(),
            'search' => [
                'adults' => $criteria['adults'] ?? 1,
                'children' => $criteria['children'] ?? 0,
                'infants' => $criteria['infants'] ?? 0,
                'nonstop' => $criteria['nonstop'] ?? 0,
                'airline' => $criteria['airline'] ?? '',
                'solutions' => $criteria['solutions'] ?? 0,
                'tag' => '',
                'returnTagPrice' => 'Y',
                'searchAirLegs' => [],
            ],
        ];

        foreach ($flights as $flight) {
            $payload['search']['searchAirLegs'][] = [
                'cabinClass' => $flight['cabinClass'] ?? $criteria['cabinClass'] ?? '',
                'departureDate' => $flight['depart'],
                'origin' => $flight['origin'],
                'destination' => $flight['destination'],
                'airline' => $flight['airline'] ?? $criteria['airline'] ?? '',
            ];
        }

        if (! empty($criteria['returnDate'])) {
            $payload['search']['searchAirLegs'][] = [
                'cabinClass' => '',
                'departureDate' => $criteria['returnDate'],
                'origin' => $criteria['destination'],
                'destination' => $criteria['origin'],
                'airline' => $criteria['airline'] ?? '',
            ];
        }

        return $this->post('/json/shoppingV8', $payload);
    }

    public function getPrecisePricing(array $criteria): array
    {
        return $this->post('/json/precisePricing_V10', [
            'authentication' => $this->getAuthPayload(),
            'pricing' => [
                'journeys' => $this->formatJourneys($criteria['journeys'] ?? []),
                'adults' => $criteria['adults'] ?? 1,
                'children' => $criteria['children'] ?? 0,
                'infants' => $criteria['infants'] ?? 0,
                'solutionId' => 'direct_pricing',
                'solutionKey' => $criteria['solutionKey'] ?? '',
                'cabin' => '',
                'tag' => '',
            ],
        ]);
    }

    public function ancillaryPricing(array $criteria): array
    {
        return $this->post('/json/ancillaryPricingV6', [
            'authentication' => $this->getAuthPayload(),
            'pricing' => [
                'adults' => $criteria['adults'] ?? 1,
                'children' => $criteria['children'] ?? 0,
                'ancillary' => [2],
                'solutionId' => $criteria['solutionId'] ?? null,
                'journeys' => $this->formatJourneys($criteria['journeys'] ?? []),
            ],
        ]);
    }

    public function createBooking(array $bookingDetails): array
    {
        $payload = [
            'authentication' => $this->getAuthPayload(),
            'booking' => [
                'passengers' => array_map(function ($passenger, $index) {
                    return [
                        'passengerIndex' => $index + 1,
                        'birthday' => $passenger['dob'],
                        'firstName' => $passenger['firstName'],
                        'lastName' => $passenger['lastName'],
                        'nationality' => $passenger['nationality'] ?? 'PK',
                        'cardType' => $passenger['cardType'] ?? 'P',
                        'cardNum' => $passenger['passportNumber'] ?? null,
                        'cardExpiredDate' => $passenger['passportExpiry'] ?? null,
                        'psgType' => $passenger['type'],
                        'sex' => $passenger['gender'],
                        'ffpNumber' => $passenger['ffpNumber'] ?? null,
                        'ffpAirline' => $passenger['ffpAirline'] ?? null,
                        'ktn' => $passenger['ktn'] ?? null,
                        'redress' => $passenger['redress'] ?? null,
                        'associatedPassengerIndex' => $passenger['associatedPassengerIndex'] ?? null,
                    ];
                }, $bookingDetails['passengers'], array_keys($bookingDetails['passengers'])),
                'solution' => [
                    'solutionId' => $bookingDetails['solutionId'],
                    'adtFare' => $bookingDetails['selectedFlight']['priceBreakdown']['ADT']['fare'] ?? 0,
                    'adtTax' => $bookingDetails['selectedFlight']['priceBreakdown']['ADT']['taxes'] ?? 0,
                    'chdFare' => $bookingDetails['selectedFlight']['priceBreakdown']['CHD']['fare'] ?? 0,
                    'chdTax' => $bookingDetails['selectedFlight']['priceBreakdown']['CHD']['taxes'] ?? 0,
                    'infFare' => $bookingDetails['selectedFlight']['priceBreakdown']['INF']['fare'] ?? 0,
                    'infTax' => $bookingDetails['selectedFlight']['priceBreakdown']['INF']['taxes'] ?? 0,
                    'journeys' => $this->formatJourneys($bookingDetails['selectedFlight']['segments'] ?? []),
                ],
                'contact' => [
                    'name' => $bookingDetails['contactInfo']['name'],
                    'email' => $bookingDetails['contactInfo']['email'],
                    'telCode' => $bookingDetails['contactInfo']['telCode'] ?? '+92',
                    'mobile' => $bookingDetails['contactInfo']['phone'],
                ],
                'ancillary' => $bookingDetails['ancillary'] ?? [],
            ],
        ];

        return $this->post('/json/preciseBooking_V7', $payload);
    }

    public function getBookingDetails(string $bookingReference): array
    {
        return $this->post('/json/orderDetail/v10', [
            'authentication' => $this->getAuthPayload(),
            'data' => [
                'orderNum' => $bookingReference,
                'includeFields' => 'passengers,journeys,solutions,ancillary,scheduleChange,checkinInfo',
            ],
        ]);
    }

    public function cancelBooking(array $bookingDetails): array
    {
        return $this->post('/json/cancel', [
            'authentication' => $this->getAuthPayload(),
            'cancel' => [
                'orderNum' => $bookingDetails['orderNum'],
                'virtualPnr' => $bookingDetails['pnr'] ?? null,
            ],
        ]);
    }

    public function orderPricing(string $orderNum): array
    {
        return $this->post('/json/orderPricingV5', [
            'authentication' => $this->getAuthPayload(),
            'orderPricing' => ['orderNum' => $orderNum],
        ]);
    }

    public function ticketOrder(array $criteria): array
    {
        return $this->post('/json/ticketing', [
            'authentication' => $this->getAuthPayload(),
            'ticketing' => [
                'orderNum' => $criteria['orderNum'],
                'PNR' => $criteria['PNR'],
                'name' => $criteria['name'] ?? null,
                'email' => $criteria['email'] ?? null,
                'telNum' => $criteria['telNum'] ?? null,
            ],
        ]);
    }
}
