<?php

namespace App\Services\Billing;

use App\Models\Booking;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfInstance;
use Illuminate\Support\Str;

/**
 * Issues invoices for bookings and renders them to PDF with dompdf.
 *
 * An invoice is created once a booking is (fully or partially) paid; the number
 * is stable and unique. The PDF is rendered on demand from the branded Blade
 * template — we do not persist the binary unless asked, so a re-issue always
 * reflects the booking's current figures.
 */
class InvoiceService
{
    /** Create the invoice for a booking if it has none, else return the existing one. */
    public function issueFor(Booking $booking): Invoice
    {
        return $booking->invoice()->firstOr(fn () => $booking->invoice()->create([
            'agency_id' => $booking->agency_id,
            'number' => $this->generateNumber(),
            'subtotal' => $booking->base_amount + $booking->markup_amount,
            'tax' => $booking->tax_amount,
            'discount' => $booking->discount_amount,
            'total' => $booking->total_amount,
            'currency' => $booking->currency,
            'status' => $booking->payment_status === 'paid' ? 'paid' : 'issued',
            'issued_at' => now(),
        ]));
    }

    /** Render the invoice to a dompdf instance (stream/download/output as needed). */
    public function pdf(Invoice $invoice): PdfInstance
    {
        $invoice->loadMissing(['booking.user', 'booking.agency']);

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'booking' => $invoice->booking,
        ])->setPaper('a4');
    }

    private function generateNumber(): string
    {
        do {
            $number = 'INV-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        } while (Invoice::where('number', $number)->exists());

        return $number;
    }
}
