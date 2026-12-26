<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Quotation {{ $quotation->reference }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; margin: 0; }
        .head { border-bottom: 2px solid #101c32; padding-bottom: 12px; margin-bottom: 16px; }
        .head table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .brand { font-size: 22px; letter-spacing: 2px; color: #101c32; font-weight: bold; }
        .brand-logo { width: 58px; height: 58px; margin-bottom: 6px; }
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
    </style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td>
                    @php($quotationLogo = pdf_image_data_uri(\App\Support\CollectionMedia::LOGO))
                    @if ($quotationLogo)
                        <img class="brand-logo" src="{{ $quotationLogo }}" alt="KINGS ENTERPRISES logo">
                    @endif
                    <div class="brand">KINGS ENTERPRISES</div>
                    <div class="muted">
                        {{ $site->address() }}<br>
                        {{ $site->phonePrimary() }} · {{ $site->phoneSecondary() }}<br>
                        {{ $site->email() }}
                    </div>
                </td>
                <td style="text-align:right">
                    <div class="doc-type">Quotation</div>
                    <div><strong>{{ $quotation->reference }}</strong></div>
                    <div class="muted">{{ $quotation->created_at->format('d M Y') }}<br>Status: {{ $quotation->statusLabel() }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="meta">
        <strong>Prepared for:</strong> {{ $quotation->customer_name }}<br>
        @if ($quotation->organisation)<strong>Organisation:</strong> {{ $quotation->organisation }}<br>@endif
        @if ($quotation->contact_person)<strong>Contact person:</strong> {{ $quotation->contact_person }}<br>@endif
        @if ($quotation->phone)<strong>Phone:</strong> {{ $quotation->phone }}<br>@endif
        @if ($quotation->email)<strong>Email:</strong> {{ $quotation->email }}<br>@endif
        @if ($quotation->valid_until)<strong>Valid until:</strong> {{ $quotation->valid_until->format('d M Y') }}@endif
    </div>

    <table class="items">
        <thead>
            <tr><th style="width:46%">Description</th><th class="right" style="width:12%">Qty</th><th class="right" style="width:20%">Unit price</th><th class="right" style="width:22%">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($quotation->items as $item)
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
        <tr><td>Subtotal</td><td>{{ money_plain($quotation->subtotal) }}</td></tr>
        <tr><td>Discount</td><td>- {{ money_plain($quotation->discount) }}</td></tr>
        <tr><td>Additional charges</td><td>{{ money_plain($quotation->additional_charges) }}</td></tr>
        <tr><td>Tax ({{ rtrim(rtrim(number_format((float) $quotation->tax_rate, 2), '0'), '.') }}%)</td><td>{{ money_plain($quotation->tax_amount) }}</td></tr>
        <tr class="grand"><td>Total</td><td>{{ money_plain($quotation->total) }}</td></tr>
    </table>

    @if ($quotation->terms)
        <h2>Terms</h2>
        <div class="muted">{!! nl2br(e($quotation->terms)) !!}</div>
    @endif

    <div class="footer">
        This quotation is prepared by Kings Enterprises from the recorded requirement. Amounts are entered or approved by the business. No online payment is taken on the website.
    </div>
</body>
</html>
