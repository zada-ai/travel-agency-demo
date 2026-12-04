<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #0f172a; font-size: 12px; margin: 0; }
        .sheet { padding: 40px; }
        .head { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
        .brand { font-size: 22px; font-weight: bold; color: #0f766e; }
        .muted { color: #64748b; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 24px; letter-spacing: 1px; color: #0f172a; }
        .pill { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 10px;
                font-weight: bold; text-transform: uppercase; }
        .pill-paid { background: #ecfdf5; color: #047857; }
        .pill-issued { background: #fffbeb; color: #b45309; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
        .meta td { vertical-align: top; width: 50%; }
        .label { font-size: 10px; text-transform: uppercase; color: #94a3b8; letter-spacing: .5px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #0f766e; color: #fff; text-align: left; padding: 9px 12px; font-size: 11px; }
        table.items td { padding: 9px 12px; border-bottom: 1px solid #e2e8f0; }
        .totals { width: 42%; float: right; border-collapse: collapse; margin-top: 14px; }
        .totals td { padding: 6px 12px; }
        .totals .grand td { border-top: 2px solid #0f172a; font-size: 15px; font-weight: bold; color: #0f766e; }
        .foot { clear: both; margin-top: 60px; text-align: center; color: #94a3b8; font-size: 10px;
                border-top: 1px solid #e2e8f0; padding-top: 14px; }
        .amber { color: #f59e0b; }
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
                <h1>INVOICE</h1>
                <div class="muted">{{ $invoice->number }}</div>
                <span class="pill {{ $invoice->status === 'paid' ? 'pill-paid' : 'pill-issued' }}">{{ $invoice->status }}</span>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <div class="label">Billed to</div>
                <strong>{{ $booking->contact_name ?? $booking->user?->name }}</strong><br>
                {{ $booking->contact_email ?? $booking->user?->email }}<br>
                {{ $booking->contact_phone }}
            </td>
            <td style="text-align: right;">
                <div class="label">Booking reference</div>
                <strong>{{ $booking->reference }}</strong><br>
                <div class="label" style="margin-top:10px;">Issued</div>
                {{ optional($invoice->issued_at)->format('d M Y') }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr><th>Description</th><th style="text-align:right;">Amount</th></tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong style="text-transform: capitalize;">{{ $booking->booking_type }} booking</strong><br>
                    <span class="muted">Ref {{ $booking->reference }}</span>
                </td>
                <td style="text-align:right;">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td style="text-align:right;">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
        @if ((float) $invoice->discount > 0)
        <tr><td class="muted">Discount</td><td style="text-align:right;">− {{ $invoice->currency }} {{ number_format((float) $invoice->discount, 2) }}</td></tr>
        @endif
        @if ((float) $invoice->tax > 0)
        <tr><td class="muted">Tax</td><td style="text-align:right;">{{ $invoice->currency }} {{ number_format((float) $invoice->tax, 2) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td style="text-align:right;">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td></tr>
    </table>

    <div class="foot">
        Thank you for booking with <span class="amber">{{ $booking->agency?->name ?? config('app.name') }}</span>.
        This invoice was generated electronically and is valid without a signature.
    </div>
</div>
</body>
</html>
