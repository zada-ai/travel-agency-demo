<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerBookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15)
            ->through(fn (Booking $b) => [
                'id' => $b->id,
                'reference' => $b->reference,
                'type' => $b->booking_type,
                'status' => $b->status,
                'payment_status' => $b->payment_status,
                'total' => $b->total_amount,
                'currency' => $b->currency,
                'created_at' => $b->created_at?->toDateString(),
            ]);

        return Inertia::render('Bookings/Index', ['bookings' => $bookings]);
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $booking->load(['payments', 'refunds', 'invoice', 'transactions']);

        return Inertia::render('Bookings/Show', [
            'booking' => $booking,
            'documents' => $this->documentsPayload($booking),
            'requiredDocuments' => $this->requiredDocuments($booking),
            'acceptsDocuments' => in_array($booking->booking_type, ['visa', 'package'], true),
        ]);
    }

    /** Uploaded documents for the booking's detail record, shaped for the UI. */
    private function documentsPayload(Booking $booking): array
    {
        $owner = match ($booking->booking_type) {
            'visa' => $booking->visaApplications()->with('documents.uploader')->first(),
            'package' => $booking->packageRegistrations()->orderByDesc('is_lead')->with('documents.uploader')->first(),
            default => null,
        };

        if ($owner === null) {
            return [];
        }

        return $owner->documents->map(fn ($d) => [
            'id' => $d->id,
            'category' => $d->category,
            'original_name' => $d->original_name,
            'status' => $d->status,
            'size' => $d->size,
            'uploaded_at' => $d->created_at?->toDateString(),
        ])->values()->all();
    }

    /** The product's declared document checklist: [{key,label,required}]. */
    private function requiredDocuments(Booking $booking): array
    {
        $source = match ($booking->booking_type) {
            'visa' => $booking->visaApplications()->with('visaType')->first()?->visaType,
            'package' => $booking->packageRegistrations()->with('package')->first()?->package,
            default => null,
        };

        return $source?->required_documents ?? [];
    }
}
