<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Invoice;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\VoucherService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /** Stream the invoice PDF. Owner or a staff reviewer only. */
    public function download(Request $request, Invoice $invoice, InvoiceService $invoices)
    {
        $invoice->loadMissing('booking');

        abort_unless($this->mayAccess($request, $invoice->booking), 403);

        return $invoices->pdf($invoice)->download("{$invoice->number}.pdf");
    }

    /** Stream the booking voucher / e-ticket PDF. Owner or a staff reviewer only. */
    public function voucher(Request $request, Booking $booking, VoucherService $vouchers)
    {
        abort_unless($this->mayAccess($request, $booking), 403);

        return $vouchers->pdf($booking)->download("voucher-{$booking->reference}.pdf");
    }

    private function mayAccess(Request $request, ?Booking $booking): bool
    {
        $user = $request->user();
        $isOwner = $booking && $booking->user_id === $user->id;
        $isReviewer = $user->hasAnyRole(['super_admin', 'admin', 'staff']);

        return $isOwner || $isReviewer;
    }
}
