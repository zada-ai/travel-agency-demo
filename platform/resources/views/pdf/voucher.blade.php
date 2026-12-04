<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #0f172a; font-size: 12px; margin: 0; }
        .sheet { padding: 40px; }
        .head { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .brand { font-size: 22px; font-weight: bold; color: #0f766e; }
        .muted { color: #64748b; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 22px; letter-spacing: 1px; }
        .bar { height: 4px; background: #0f766e; margin: 14px 0 22px; border-radius: 2px; }
        .ref { font-size: 13px; }
        .ref strong { color: #0f766e; }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
        .pill-ok { background: #ecfdf5; color: #047857; }
        .pill-wait { background: #fffbeb; color: #b45309; }
        .section { margin-top: 24px; }
        .section h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .5px; color: #94a3b8; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; }
        table.kv { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.kv td { padding: 6px 0; vertical-align: top; }
        table.kv td.k { color: #64748b; width: 38%; }
        .notice { margin-top: 10px; padding: 10px 12px; border-radius: 8px; font-size: 11px; }
        .notice-wait { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .notice-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .foot { margin-top: 48px; text-align: center; color: #94a3b8; font-size: 10px; border-top: 1px solid #e2e8f0; padding-top: 14px; }
    </style>
</head>
<body>
<div class="sheet">
    <table class="head">
        <tr>
            <td>
                <div class="brand">{{ $booking->agency?->name ?? config('app.name') }}</div>
                <div class="muted">Travel &amp; Booking Services</div>
            </td>
            <td class="title">
                <h1>{{ $booking->booking_type === 'flight' ? 'E-TICKET / VOUCHER' : 'BOOKING VOUCHER' }}</h1>
                <div class="muted" style="text-transform: capitalize;">{{ $booking->booking_type }}</div>
            </td>
        </tr>
    </table>
    <div class="bar"></div>

    <div class="ref">
        Reference <strong>{{ $booking->reference }}</strong>
        &nbsp;·&nbsp;
        <span class="pill {{ $booking->payment_status === 'paid' ? 'pill-ok' : 'pill-wait' }}">{{ $booking->payment_status }}</span>
        <span class="pill {{ $booking->status === 'confirmed' ? 'pill-ok' : 'pill-wait' }}">{{ $booking->status }}</span>
    </div>

    <div class="section">
        <h2>Traveller / Contact</h2>
        <table class="kv">
            <tr><td class="k">Name</td><td>{{ $booking->contact_name ?? $booking->user?->name }}</td></tr>
            <tr><td class="k">Email</td><td>{{ $booking->contact_email ?? $booking->user?->email }}</td></tr>
            <tr><td class="k">Phone</td><td>{{ $booking->contact_phone }}</td></tr>
        </table>
    </div>

    @if (count($lines))
    <div class="section">
        <h2>Itinerary / Details</h2>
        <table class="kv">
            @foreach ($lines as $line)
                <tr><td class="k">{{ $line['label'] }}</td><td>{{ $line['value'] ?: '—' }}</td></tr>
            @endforeach
        </table>
    </div>
    @endif

    @if ($ticketing !== null)
    <div class="section">
        <h2>Ticketing</h2>
        @if ($ticketing['issued'])
            <table class="kv">
                <tr><td class="k">PNR</td><td><strong>{{ $ticketing['pnr'] }}</strong></td></tr>
                <tr><td class="k">Order number</td><td>{{ $ticketing['order_num'] }}</td></tr>
                @if (count($ticketing['passengers']))
                    <tr><td class="k">Passengers</td><td>{{ implode(', ', $ticketing['passengers']) }}</td></tr>
                @endif
            </table>
            <div class="notice notice-ok">Your tickets have been issued. Carry this document and valid photo ID at check-in.</div>
        @else
            @if (count($ticketing['passengers']))
                <table class="kv">
                    <tr><td class="k">Passengers</td><td>{{ implode(', ', $ticketing['passengers']) }}</td></tr>
                </table>
            @endif
            <div class="notice notice-wait">
                This is a booking confirmation. Ticket numbers are <strong>not yet issued</strong> and will be
                added once ticketing completes. This document is not a valid ticket for boarding until then.
            </div>
        @endif
    </div>
    @endif

    <div class="section">
        <h2>Amount</h2>
        <table class="kv">
            <tr><td class="k">Total</td><td><strong style="color:#0f766e; font-size:14px;">{{ $booking->currency }} {{ number_format((float) $booking->total_amount, 2) }}</strong></td></tr>
        </table>
    </div>

    <div class="foot">
        Issued by {{ $booking->agency?->name ?? config('app.name') }} · Generated {{ now()->format('d M Y H:i') }} ·
        This voucher is valid without a signature.
    </div>
</div>
</body>
</html>
