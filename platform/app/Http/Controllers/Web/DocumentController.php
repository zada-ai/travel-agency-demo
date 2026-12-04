<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Document;
use App\Services\Document\DocumentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Customer-facing document uploads for the products that require them
 * (visa applications, Hajj/Umrah package registrations). Files are stored on a
 * private disk; every read streams through downloadForBooking behind an
 * ownership check, so documents are never served statically.
 */
class DocumentController extends Controller
{
    /** Categories a customer is allowed to upload against a booking. */
    private const CATEGORIES = ['passport', 'cnic', 'photo', 'visa', 'vaccine', 'payment_proof', 'other'];

    public function store(Request $request, Booking $booking, DocumentService $documents)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:8192', 'mimes:pdf,jpg,jpeg,png'],
            'category' => ['required', 'string', 'in:' . implode(',', self::CATEGORIES)],
        ]);

        $documentable = $this->documentableFor($booking);
        abort_if($documentable === null, 422, 'This booking does not accept document uploads.');

        $documents->store($documentable, $request->file('file'), $data['category'], $request->user());

        return back()->with('success', 'Document uploaded. An agent will review it.');
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        $booking = $this->bookingForDocument($document);

        // Owner may read their own; staff/admin reviewers may read any.
        $user = $request->user();
        $isOwner = $booking && $booking->user_id === $user->id;
        $isReviewer = $user->hasAnyRole(['super_admin', 'admin', 'staff']);
        abort_unless($isOwner || $isReviewer, 403);

        $disk = Storage::disk($document->disk);
        abort_unless($disk->exists($document->path), 404);

        return $disk->download($document->path, $document->original_name ?: basename($document->path));
    }

    public function destroy(Request $request, Document $document, DocumentService $documents)
    {
        $booking = $this->bookingForDocument($document);
        abort_unless($booking && $booking->user_id === $request->user()->id, 403);

        // Once an agent has verified a document the customer can no longer remove it.
        abort_if($document->status === 'verified', 422, 'A verified document cannot be removed.');

        $documents->delete($document);

        return back()->with('success', 'Document removed.');
    }

    /** The detail record (lead applicant/registration) that owns documents for this booking. */
    private function documentableFor(Booking $booking): ?Model
    {
        return match ($booking->booking_type) {
            'visa' => $booking->visaApplications()->first(),
            'package' => $booking->packageRegistrations()->orderByDesc('is_lead')->first(),
            default => null,
        };
    }

    /** Walk a document back to its owning booking for the authorization check. */
    private function bookingForDocument(Document $document): ?Booking
    {
        $owner = $document->documentable; // VisaApplication | PackageRegistration | …

        if ($owner && isset($owner->booking_id)) {
            return $owner->booking;
        }

        return null;
    }
}
