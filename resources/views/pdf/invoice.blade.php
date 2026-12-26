<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number }}</title>
    @include('pdf.partials.styles')
</head>
@php($invoiceLogo = pdf_image_data_uri(\App\Support\CollectionMedia::LOGO))
<body>
    <div class="top-rule"></div>

    <table class="header">
        <tr>
            <td>
                @if ($invoiceLogo)
                    <img class="brand-logo" src="{{ $invoiceLogo }}" alt="KINGS ENTERPRISES logo">
                @endif
                <div class="brand">{{ $site->name() }}</div>
                <div class="tagline">{{ $site->tagline() }}</div>
                <div class="business">
                    {{ $site->address() }}<br>
                    {{ $site->phonePrimary() }} &middot; {{ $site->phoneSecondary() }}<br>
                    {{ $site->email() }}
                </div>
            </td>
            <td class="doc-cell">
                <div class="doc-title">INVOICE</div>
                <div class="doc-subtitle">Payment document</div>
                <table class="meta">
                    <tr><td>Invoice no.</td><td>{{ $invoice->number }}</td></tr>
                    <tr><td>Invoice date</td><td>{{ $invoice->invoice_date->format('d M Y') }}</td></tr>
                    <tr><td>Order ID</td><td>{{ $invoice->order?->reference ?: 'Not linked' }}</td></tr>
                    @if ($invoice->due_date)
                        <tr><td>Due date</td><td>{{ $invoice->due_date->format('d M Y') }}</td></tr>
                    @endif
                    <tr><td>Payment</td><td>{{ $invoice->paymentMethodLabel() }}</td></tr>
                    <tr><td>Status</td><td><span class="status">{{ $invoice->paymentLabel() }}</span></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table class="panels">
        <tr>
            <td>
                <div class="panel-title">Billed to</div>
                <strong>{{ $invoice->customer_name }}</strong>
                @if ($invoice->organisation)<p>{{ $invoice->organisation }}</p>@endif
                @if ($invoice->address)<p>{{ $invoice->address }}</p>@endif
                @if ($invoice->phone)<p>{{ $invoice->phone }}</p>@endif
                @if ($invoice->email)<p>{{ $invoice->email }}</p>@endif
            </td>
            <td>
                <div class="panel-title">Order details</div>
                <p><strong>Order ID:</strong> {{ $invoice->order?->reference ?: 'Not linked' }}</p>
                @if ($invoice->quotation)
                    <p><strong>Quotation:</strong> {{ $invoice->quotation->reference }}</p>
                @endif
                <p><strong>Invoice date:</strong> {{ $invoice->invoice_date->format('d M Y') }}</p>
                @if ($invoice->due_date)
                    <p><strong>Due date:</strong> {{ $invoice->due_date->format('d M Y') }}</p>
                @endif
                <p class="muted">Amounts are recorded by Kings Enterprises.</p>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:52%">Item and description</th>
                <th class="right" style="width:10%">Qty</th>
                <th class="right" style="width:18%">Unit price</th>
                <th class="right" style="width:20%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>
                        <div class="item-name">{{ $item->description }}</div>
                        <div class="item-desc">Custom tailoring and uniform work</div>
                    </td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ money_plain($item->unit_price) }}</td>
                    <td class="right">{{ money_plain($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-wrap">
        <tr>
            <td style="width:46%">
                <div class="payment-box">
                    <div class="panel-title">Payment</div>
                    <div class="payment-row"><span>Method</span><strong>{{ $invoice->paymentMethodLabel() }}</strong></div>
                    <div class="payment-row"><span>Status</span><strong>{{ $invoice->paymentLabel() }}</strong></div>
                    <div class="payment-row"><span>Amount paid</span><strong>{{ money_plain($invoice->amount_paid) }}</strong></div>
                    <div class="payment-row"><span>Balance</span><strong>{{ money_plain($invoice->balance()) }}</strong></div>
                </div>
            </td>
            <td style="width:54%; padding-left:18px">
                <table class="totals">
                    <tr><td>Subtotal</td><td>{{ money_plain($invoice->subtotal) }}</td></tr>
                    @if ((float) $invoice->discount > 0)
                        <tr><td>Discount</td><td>- {{ money_plain($invoice->discount) }}</td></tr>
                    @endif
                    <tr><td>Delivery charges</td><td>{{ money_plain($invoice->delivery_charge) }}</td></tr>
                    @if ((float) $invoice->additional_charges > 0)
                        <tr><td>Other charges</td><td>{{ money_plain($invoice->additional_charges) }}</td></tr>
                    @endif
                    @if ((float) $invoice->tax_amount > 0 || (float) $invoice->tax_rate > 0)
                        <tr>
                            <td>Tax ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2), '0'), '.') }}%)</td>
                            <td>{{ money_plain($invoice->tax_amount) }}</td>
                        </tr>
                    @endif
                    <tr class="grand"><td>Total</td><td>{{ money_plain($invoice->total) }}</td></tr>
                    <tr><td>Paid</td><td>{{ money_plain($invoice->amount_paid) }}</td></tr>
                    <tr class="balance"><td>Balance due</td><td>{{ money_plain($invoice->balance()) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($invoice->notes)
        <h2>Notes</h2>
        <div class="notes">{!! nl2br(e($invoice->notes)) !!}</div>
    @endif

    <div class="footer">
        <strong>Thank you for choosing {{ $site->name() }}.</strong><br>
        This invoice is generated from the records held by {{ $site->name() }}. Payment status is recorded by the business.
        For questions, call {{ $site->phonePrimary() }} or email {{ $site->email() }}.
    </div>
</body>
</html>
