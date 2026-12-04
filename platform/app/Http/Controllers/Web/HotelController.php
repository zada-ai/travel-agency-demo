<?php

namespace App\Http\Controllers\Web;

use App\Contracts\HotelProviderInterface;
use App\Http\Controllers\Controller;
use App\Support\Providers\Exceptions\UnsupportedFlowException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Throwable;

/**
 * Customer hotel search. The active provider (RapidAPI) supports search + details
 * only — it cannot create a booking — so the UI is honest: results lead to an
 * enquiry/contact flow, not a fake "book now". No ticket/PNR is ever implied.
 */
class HotelController extends Controller
{
    public function index(Request $request, HotelProviderInterface $provider)
    {
        $results = null;
        $error = null;
        $criteria = $request->only(['location', 'check_in', 'check_out', 'adults']);

        if ($request->filled('location') && $request->filled('check_in') && $request->filled('check_out')) {
            $validated = $request->validate([
                'location' => ['required', 'string', 'max:120'],
                'check_in' => ['required', 'date'],
                'check_out' => ['required', 'date', 'after:check_in'],
                'adults' => ['nullable', 'integer', 'min:1', 'max:20'],
            ]);

            try {
                $results = $provider->search([
                    'location' => $validated['location'],
                    'check_in' => $validated['check_in'],
                    'check_out' => $validated['check_out'],
                    'adults' => (int) ($validated['adults'] ?? 2),
                ]);
            } catch (UnsupportedFlowException $e) {
                $error = 'Hotel search is not available for the active provider.';
            } catch (Throwable $e) {
                Log::warning('Hotel search failed', ['error' => $e->getMessage()]);
                $error = 'Hotel search is temporarily unavailable. Please ensure the hotel provider is configured.';
            }
        }

        return Inertia::render('Hotels/Index', [
            'provider' => $provider->key(),
            'criteria' => $criteria,
            'results' => $results,
            'error' => $error,
            'bookingOnline' => false, // provider cannot book online — UI stays honest
        ]);
    }
}
