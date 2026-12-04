<?php

namespace App\Http\Controllers\Web;

use App\Contracts\FlightProviderInterface;
use App\Http\Controllers\Controller;
use App\Services\Booking\FlightBookingService;
use App\Support\Providers\Exceptions\UnsupportedFlowException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Throwable;

class FlightController extends Controller
{
    /** Session key holding the offer a customer picked before signing in / paying. */
    private const SELECTION_KEY = 'flight.selected';

    public function index(Request $request, FlightProviderInterface $provider)
    {
        $results = null;
        $error = null;
        $criteria = $request->only(['origin', 'destination', 'depart', 'returnDate', 'adults', 'children', 'infants', 'cabinClass']);

        if ($request->filled('origin') && $request->filled('destination') && $request->filled('depart')) {
            $validated = $request->validate([
                'origin' => ['required', 'string', 'max:8'],
                'destination' => ['required', 'string', 'max:8'],
                'depart' => ['required', 'date'],
                'returnDate' => ['nullable', 'date', 'after_or_equal:depart'],
                'adults' => ['nullable', 'integer', 'min:1', 'max:9'],
                'children' => ['nullable', 'integer', 'min:0', 'max:9'],
                'infants' => ['nullable', 'integer', 'min:0', 'max:9'],
                'cabinClass' => ['nullable', 'string'],
            ]);

            try {
                $results = $provider->search([
                    'flights' => [[
                        'origin' => strtoupper($validated['origin']),
                        'destination' => strtoupper($validated['destination']),
                        'depart' => $validated['depart'],
                        'cabinClass' => $validated['cabinClass'] ?? '',
                    ]],
                    'returnDate' => $validated['returnDate'] ?? null,
                    'origin' => strtoupper($validated['origin']),
                    'destination' => strtoupper($validated['destination']),
                    'adults' => (int) ($validated['adults'] ?? 1),
                    'children' => (int) ($validated['children'] ?? 0),
                    'infants' => (int) ($validated['infants'] ?? 0),
                ]);
            } catch (UnsupportedFlowException $e) {
                $error = 'Flight search is not available for the active provider.';
            } catch (Throwable $e) {
                // Most commonly: provider credentials not configured in this environment.
                Log::warning('Flight search failed', ['error' => $e->getMessage()]);
                $error = 'Flight search is temporarily unavailable. Please ensure the flight provider is configured.';
            }
        }

        return Inertia::render('Flights/Index', [
            'provider' => $provider->key(),
            'criteria' => $criteria,
            'results' => $results,
            'error' => $error,
        ]);
    }

    /**
     * Stash the chosen offer in the session and move the customer to the passenger
     * form. Keeping it server-side avoids trusting a re-posted price at booking time.
     */
    public function select(Request $request)
    {
        $data = $request->validate([
            'solution' => ['required', 'array'],
            'criteria' => ['required', 'array'],
        ]);

        $request->session()->put(self::SELECTION_KEY, $data);

        return redirect()->route('flights.book');
    }

    /** Render the passenger-capture form for the stashed offer. */
    public function book(Request $request)
    {
        $selection = $request->session()->get(self::SELECTION_KEY);
        if (! $selection) {
            return redirect()->route('flights.index')->with('error', 'Please search and select a flight first.');
        }

        return Inertia::render('Flights/Book', [
            'solution' => $selection['solution'],
            'criteria' => $selection['criteria'],
        ]);
    }

    /** Create the booking from captured passengers, then go to checkout. */
    public function store(Request $request, FlightBookingService $flights)
    {
        $selection = $request->session()->get(self::SELECTION_KEY);
        if (! $selection) {
            return redirect()->route('flights.index')->with('error', 'Your selection expired. Please search again.');
        }

        $data = $request->validate([
            'passengers' => ['required', 'array', 'min:1'],
            'passengers.*.type' => ['required', 'in:ADT,CHD,INF'],
            'passengers.*.firstName' => ['required', 'string', 'max:100'],
            'passengers.*.lastName' => ['required', 'string', 'max:100'],
            'passengers.*.gender' => ['required', 'in:M,F'],
            'passengers.*.dob' => ['required', 'date'],
            'passengers.*.nationality' => ['nullable', 'string', 'max:4'],
            'passengers.*.passportNumber' => ['nullable', 'string', 'max:64'],
            'passengers.*.passportExpiry' => ['nullable', 'date'],
            'contact.name' => ['required', 'string', 'max:150'],
            'contact.email' => ['required', 'email'],
            'contact.phone' => ['required', 'string', 'max:32'],
        ]);

        $booking = $flights->createFromSelection(
            $request->user(),
            $selection['solution'],
            $selection['criteria'],
            $data['passengers'],
            $data['contact'],
        );

        $request->session()->forget(self::SELECTION_KEY);

        return redirect()->route('checkout.show', $booking)
            ->with('success', 'Flight held. Complete payment to confirm — ticketing follows issuance.');
    }
}
