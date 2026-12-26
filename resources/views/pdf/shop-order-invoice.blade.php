@php
    $invoiceDate = $order->placed_at ?? $order->created_at;
    $paid = $order->paidPayment()?->amount;
    if ($paid === null && $order->payment_status === 'paid') {
        $paid = $order->total;
    }
    $paid = (float) ($paid ?? 0);
    $balance = max(0, round((float) $order->total - $paid, 2));
    $shopInvoiceLogo = pdf_image_data_uri(\App\Support\CollectionMedia::LOGO);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->invoiceNumber() }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    <div class="top-rule"></div>

    <table class="header">
        <tr>
            <td>
                @if ($shopInvoiceLogo)
                    <img class="brand-logo" src="{{ $shopInvoiceLogo }}" alt="KINGS ENTERPRISES logo">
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
                <div class="doc-subtitle">Online shop order</div>
                <table class="meta">
                    <tr><td>Invoice no.</td><td>{{ $order->invoiceNumber() }}</td></tr>
                    <tr><td>Invoice date</td><td>{{ $invoiceDate?->format('d M Y') }}</td></tr>
                    <tr><td>Order ID</td><td>{{ $order->reference }}</td></tr>
                    <tr><td>Payment</td><td>{{ $order->paymentMethodLabel() }}</td></tr>
                    <tr><td>Status</td><td><span class="status">{{ $order->paymentStatusLabel() }}</span></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table class="panels">
        <tr>
            <td>
                <div class="panel-title">Billed to</div>
                <strong>{{ $order->customer_name }}</strong>
                <p>{{ $order->house_number }}</p>
                <p>{{ $order->street_area }}</p>
                <p>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}</p>
                <p>{{ $order->phone }}</p>
                <p>{{ $order->email }}</p>
            </td>
            <td>
                <div class="panel-title">Order details</div>
                <p><strong>Order ID:</strong> {{ $order->reference }}</p>
                <p><strong>Order date:</strong> {{ $invoiceDate?->format('d M Y') }}</p>
                <p><strong>Order status:</strong> {{ $order->statusLabel() }}</p>
                @if ($order->courier_name || $order->tracking_number)
                    <p><strong>Shipping:</strong> {{ $order->courier_name ?: 'Courier' }}@if ($order->tracking_number) &middot; {{ $order->tracking_number }}@endif</p>
                @endif
                @if ($order->instructions)
                    <p class="muted"><strong>Instructions:</strong> {{ $order->instructions }}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:52%">Product and description</th>
                <th class="right" style="width:10%">Qty</th>
                <th class="right" style="width:18%">Unit price</th>
                <th class="right" style="width:20%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                @php
                    $photo = pdf_image_data_uri($item->photoPath());
                    $description = $item->product?->short_description ?: $item->product?->description;
                @endphp
                <tr>
                    <td>
                        <table class="item-table">
                            <tr>
                                @if ($photo)
                                    <td class="thumb"><img src="{{ $photo }}" alt=""></td>
                                @endif
                                <td>
                                    <div class="item-name">{{ $item->name }}</div>
                                    @if ($description)
                                        <div class="item-desc">{{ \Illuminate\Support\Str::limit($description, 150) }}</div>
                                    @endif
                                    <div class="item-meta">{{ $item->companyName() }}@if ($item->size) &middot; Size {{ $item->size }}@endif</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ money_plain($item->unit_price) }}</td>
                    <td class="right">{{ money_plain($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-wrap">
        <tr>
            <td style="width:46%">
                <div class="payment-box">
                    <div class="panel-title">Payment</div>
                    <div class="payment-row"><span>Method</span><strong>{{ $order->paymentMethodLabel() }}</strong></div>
                    <div class="payment-row"><span>Status</span><strong>{{ $order->paymentStatusLabel() }}</strong></div>
                    <div class="payment-row"><span>Amount paid</span><strong>{{ money_plain($paid) }}</strong></div>
                    <div class="payment-row"><span>Balance</span><strong>{{ money_plain($balance) }}</strong></div>
                </div>
            </td>
            <td style="width:54%; padding-left:18px">
                <table class="totals">
                    <tr><td>Subtotal</td><td>{{ money_plain($order->subtotal) }}</td></tr>
                    <tr><td>Delivery charges</td><td>{{ money_plain($order->delivery_fee) }}</td></tr>
                    <tr class="grand"><td>Total</td><td>{{ money_plain($order->total) }}</td></tr>
                    <tr><td>Paid</td><td>{{ money_plain($paid) }}</td></tr>
                    <tr class="balance"><td>Balance due</td><td>{{ money_plain($balance) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        <strong>Thank you for choosing {{ $site->name() }}.</strong><br>
        This invoice is generated from the records held by {{ $site->name() }}. Payment status is recorded by the business.
        For questions, call {{ $site->phonePrimary() }} or email {{ $site->email() }}.
    </div>
</body>
</html>
