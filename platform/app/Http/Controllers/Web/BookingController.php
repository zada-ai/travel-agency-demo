<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\Tour;
use App\Models\TourDeparture;
use App\Models\VisaType;
use App\Services\Booking\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Creates customer bookings for the DB-driven products (tour / package / visa).
 * Each flow: validate → BookingService::createHeader (applies markup) → write the
 * product-detail row → redirect to unified checkout. Flight booking is a separate
 * provider-driven flow (needs live PKFare pricing + passenger capture).
 */
class BookingController extends Controller
{
    public function storeTour(Request $request, string $slug, BookingService $bookings)
    {
        $tour = Tour::where('slug', $slug)->where('status', 'published')->firstOrFail();

        $data = $request->validate([
            'tour_departure_id' => ['nullable', 'integer'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'infants' => ['nullable', 'integer', 'min:0', 'max:20'],
            'lead_name' => ['required', 'string', 'max:150'],
            'lead_email' => ['required', 'email'],
            'lead_phone' => ['required', 'string', 'max:32'],
        ]);

        $departureId = $data['tour_departure_id'] ?? null;
        $departure = $departureId ? TourDeparture::find($departureId) : null;
        $unit = (float) ($departure?->price_override ?? $tour->discount_price ?? $tour->base_price);
        $base = $unit * (int) $data['adults'];

        $booking = DB::transaction(function () use ($bookings, $tour, $departure, $data, $base, $request) {
            $booking = $bookings->createHeader([
                'user_id' => $request->user()->id,
                'booking_type' => 'tour',
                'base_amount' => $base,
                'currency' => $tour->currency,
                'contact' => ['name' => $data['lead_name'], 'email' => $data['lead_email'], 'phone' => $data['lead_phone']],
            ]);

            $booking->tourBooking()->create([
                'tour_id' => $tour->id,
                'tour_departure_id' => $departure?->id,
                'adults' => $data['adults'],
                'children' => $data['children'] ?? 0,
                'infants' => $data['infants'] ?? 0,
                'travelers' => [['name' => $data['lead_name'], 'lead' => true]],
                'status' => 'pending',
            ]);

            return $booking;
        });

        return redirect()->route('checkout.show', $booking)->with('success', 'Tour booking created — complete payment to confirm.');
    }

    public function storePackage(Request $request, string $slug, BookingService $bookings)
    {
        $package = Package::where('slug', $slug)->where('status', 'published')->firstOrFail();

        $data = $request->validate([
            'package_departure_id' => ['nullable', 'integer'],
            'room_type' => ['nullable', 'string'],
            'full_name' => ['required', 'string', 'max:150'],
            'passport_no' => ['nullable', 'string', 'max:64'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email'],
        ]);

        $departureId = $data['package_departure_id'] ?? null;
        $departure = $departureId ? PackageDeparture::find($departureId) : null;
        $room = $package->rooms()->where('room_type', $data['room_type'] ?? null)->first();
        $base = (float) ($room?->price ?? $departure?->price_override ?? $package->base_price);

        $booking = DB::transaction(function () use ($bookings, $package, $departure, $data, $base, $request) {
            $booking = $bookings->createHeader([
                'user_id' => $request->user()->id,
                'booking_type' => 'package',
                'base_amount' => $base,
                'currency' => $package->currency,
                'contact' => ['name' => $data['full_name'], 'email' => $data['email'], 'phone' => $data['phone']],
            ]);

            $booking->packageRegistrations()->create([
                'package_id' => $package->id,
                'package_departure_id' => $departure?->id,
                'is_lead' => true,
                'full_name' => $data['full_name'],
                'passport_no' => $data['passport_no'] ?? null,
                'phone' => $data['phone'],
                'room_type' => $data['room_type'] ?? null,
                'status' => 'pending',
            ]);

            return $booking;
        });

        return redirect()->route('checkout.show', $booking)
            ->with('success', 'Registration created — upload documents and complete payment. Admin approval follows.');
    }

    public function storeVisa(Request $request, string $slug, BookingService $bookings)
    {
        $visaType = VisaType::where('slug', $slug)->where('status', 'published')->firstOrFail();

        $data = $request->validate([
            'applicant_name' => ['required', 'string', 'max:150'],
            'passport_no' => ['required', 'string', 'max:64'],
            'passport_expiry' => ['nullable', 'date'],
            'travel_date' => ['nullable', 'date'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email'],
        ]);

        $base = (float) ($visaType->fee + $visaType->service_fee);

        $booking = DB::transaction(function () use ($bookings, $visaType, $data, $base, $request) {
            $booking = $bookings->createHeader([
                'user_id' => $request->user()->id,
                'booking_type' => 'visa',
                'base_amount' => $base,
                'currency' => $visaType->currency,
                'contact' => ['name' => $data['applicant_name'], 'email' => $data['email'], 'phone' => $data['phone']],
            ]);

            $booking->visaApplications()->create([
                'visa_type_id' => $visaType->id,
                'country_id' => $visaType->country_id,
                'applicant_name' => $data['applicant_name'],
                'passport_no' => $data['passport_no'],
                'passport_expiry' => $data['passport_expiry'] ?? null,
                'travel_date' => $data['travel_date'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'],
                'status' => 'pending',
            ]);

            return $booking;
        });

        return redirect()->route('checkout.show', $booking)
            ->with('success', 'Visa application created — upload documents and pay the fee. Admin review follows.');
    }
}
