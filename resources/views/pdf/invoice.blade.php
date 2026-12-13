<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; margin: 0; }
        .head { border-bottom: 2px solid #101c32; padding-bottom: 12px; margin-bottom: 16px; }
        .head table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .brand { font-size: 22px; letter-spacing: 2px; color: #101c32; font-weight: bold; }
        .muted { color: #6b7280; font-size: 10px; line-height: 1.5; }
        .doc-type { text-align: right; font-size: 13px; letter-spacing: 2px; color: #a3813f; text-transform: uppercase; }
        .meta { margin-bottom: 14px; font-size: 11px; line-height: 1.6; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th { background: #101c32; color: #fff; text-align: left; padding: 7px 8px; font-size: 10px; }
        table.items td { padding: 7px 8px; border-bottom: 1px solid #e5e7eb; }
        .right { text-align: right; }
        .totals { width: 46%; margin-left: auto; margin-top: 12px; border-collapse: collapse; }
        .totals td { padding: 5px 0; font-size: 11px; }
        .totals td:last-child { text-align: right; }
        .totals .grand td { border-top: 1px solid #101c32; font-weight: bold; font-size: 12px; padding-top: 8px; }
        h2 { font-size: 12px; letter-spacing: 1px; text-transform: uppercase; color: #101c32; margin: 18px 0 6px; }
        .footer { margin-top: 28px; border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 9px; color: #6b7280; }
        .status { display: inline-block; padding: 3px 8px; border: 1px solid #101c32; font-size: 9px; letter-spacing: 1px; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td>
                    <div class="brand">KINGS ENTERPRISES</div>
                    <div class="muted">
                        {{ $site->address() }}<br>
                        {{ $site->phonePrimary() }} · {{ $site->phoneSecondary() }}<br>
                        {{ $site->email() }}
                    </div>
                </td>
                <td style="text-align:right">
                    <div class="doc-type">Invoice</div>
                    <div><strong>{{ $invoice->number }}</strong></div>
                    <div class="muted">{{ $invoice->invoice_date->format('d M Y') }}</div>
                    <div class="status">{{ $invoice->paymentLabel() }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="meta">
        <strong>Billed to:</strong> {{ $invoice->customer_name }}<br>
        @if ($invoice->organisation)<strong>Organisation:</strong> {{ $invoice->organisation }}<br>@endif
        @if ($invoice->address)<strong>Address:</strong> {{ $invoice->address }}<br>@endif
        @if ($invoice->phone)<strong>Phone:</strong> {{ $invoice->phone }}<br>@endif
        @if ($invoice->email)<strong>Email:</strong> {{ $invoice->email }}<br>@endif
        @if ($invoice->due_date)<strong>Due date:</strong> {{ $invoice->due_date->format('d M Y') }}@endif
    </div>

    <table class="items">
        <thead>
            <tr><th style="width:52%">Description</th><th class="right" style="width:12%">Qty</th><th class="right" style="width:18%">Unit price</th><th class="right" style="width:18%">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ money_plain($item->unit_price) }}</td>
                    <td class="right">{{ money_plain($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td>{{ money_plain($invoice->subtotal) }}</td></tr>
        <tr><td>Discount</td><td>- {{ money_plain($invoice->discount) }}</td></tr>
        <tr><td>Additional charges</td><td>{{ money_plain($invoice->additional_charges) }}</td></tr>
        <tr><td>Tax ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2), '0'), '.') }}%)</td><td>{{ money_plain($invoice->tax_amount) }}</td></tr>
        <tr class="grand"><td>Total</td><td>{{ money_plain($invoice->total) }}</td></tr>
        <tr><td>Paid</td><td>{{ money_plain($invoice->amount_paid) }}</td></tr>
        <tr><td>Balance</td><td>{{ money_plain($invoice->balance()) }}</td></tr>
    </table>

    @if ($invoice->notes)
        <h2>Notes</h2>
        <div class="muted">{!! nl2br(e($invoice->notes)) !!}</div>
    @endif

    <div class="footer">
        Payments are handled directly with Kings Enterprises. No online payment is taken on the website. Payment status is recorded by the business.
    </div>
</body>
</html>
