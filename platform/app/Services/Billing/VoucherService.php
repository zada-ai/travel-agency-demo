<?php

namespace App\Services\Billing;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfInstance;

/**
 * Renders a booking voucher / e-ticket PDF.
 *
 * Honesty rule: for flights the document only presents a PNR / ticket numbers
 * when the provider has actually issued them. Until then it is a confirmation
 * that clearly states ticketing is pending — it never shows a fabricated ticket.
 */
class VoucherService
{
    public function pdf(Booking $booking): PdfInstance
    {
        $booking->loadMissing(['user', 'agency']);
        $detail = $this->detailFor($booking);

        return Pdf::loadView('pdf.voucher', [
            'booking' => $booking,
            'detail' => $detail['model'],
            'lines' => $detail['lines'],
            'ticketing' => $detail['ticketing'],
        ])->setPaper('a4');
    }

    /**
     * Build a type-specific summary: the detail model, display lines, and (for
     * flights) the real ticketing state.
     */
    private function detailFor(Booking $booking): array
    {
        $lines = [];
        $ticketing = null;

        switch ($booking->booking_type) {
            case 'flight':
                $flight = $booking->flightBooking()->with(['segments', 'passengers'])->first();
                foreach ($flight?->segments ?? [] as $s) {
                    $lines[] = [
                        'label' => trim("{$s->departure} → {$s->arrival}"),
                        'value' => trim(($s->flight_num ? $s->airline . $s->flight_num . ' · ' : '') . optional($s->departure_date)->format('d M Y')),
                    ];
                }
                $issued = $flight && ! str_starts_with((string) $flight->order_num, 'LOCAL-') && $flight->pnr;
                $ticketing = [
                    'issued' => (bool) $issued,
                    'pnr' => $issued ? $flight->pnr : null,
                    'order_num' => $issued ? $flight->order_num : null,
                    'passengers' => ($flight?->passengers ?? collect())->map(fn ($p) => trim("{$p->first_name} {$p->last_name}"))->filter()->values()->all(),
                ];

                return ['model' => $flight, 'lines' => $lines, 'ticketing' => $ticketing];

            case 'tour':
                $t = $booking->tourBooking()->with('tour')->first();
                if ($t) {
                    $lines[] = ['label' => 'Tour', 'value' => $t->tour?->title];
                    $lines[] = ['label' => 'Travelers', 'value' => "{$t->adults} adult(s), {$t->children} child(ren)"];
                }

                return ['model' => $t, 'lines' => $lines, 'ticketing' => null];

            case 'package':
                $reg = $booking->packageRegistrations()->with('package')->orderByDesc('is_lead')->first();
                if ($reg) {
                    $lines[] = ['label' => 'Package', 'value' => $reg->package?->title];
                    $lines[] = ['label' => 'Lead pilgrim', 'value' => $reg->full_name];
                    $lines[] = ['label' => 'Room', 'value' => $reg->room_type ?: '—'];
                }

                return ['model' => $reg, 'lines' => $lines, 'ticketing' => null];

            case 'visa':
                $app = $booking->visaApplications()->with(['visaType', 'country'])->first();
                if ($app) {
                    $lines[] = ['label' => 'Visa', 'value' => $app->visaType?->name];
                    $lines[] = ['label' => 'Country', 'value' => $app->country?->name];
                    $lines[] = ['label' => 'Applicant', 'value' => $app->applicant_name];
                    $lines[] = ['label' => 'Passport', 'value' => $app->passport_no];
                }

                return ['model' => $app, 'lines' => $lines, 'ticketing' => null];

            default:
                return ['model' => null, 'lines' => $lines, 'ticketing' => null];
        }
    }
}
