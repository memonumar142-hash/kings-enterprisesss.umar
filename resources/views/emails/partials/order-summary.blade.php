<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin:0 0 8px;">
    <tr><td style="padding:9px 0;color:#5d6675;width:40%;">Customer name</td><td style="padding:9px 0;">{{ $order->customer_name }}</td></tr>
    <tr><td style="padding:9px 0;color:#5d6675;">Order ID</td><td style="padding:9px 0;"><strong>{{ $order->reference }}</strong></td></tr>
    <tr><td style="padding:9px 0;color:#5d6675;">Order status</td><td style="padding:9px 0;"><strong>{{ $order->statusLabel() }}</strong></td></tr>
    <tr><td style="padding:9px 0;color:#5d6675;">Payment</td><td style="padding:9px 0;">{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</td></tr>
    <tr><td style="padding:9px 0;color:#5d6675;">Placed on</td><td style="padding:9px 0;">{{ $order->placed_at?->format('j F Y, g:i A') }}</td></tr>
</table>

<h3 style="font-family:Georgia,serif;font-size:18px;color:#101c32;margin:22px 0 8px;">Your products</h3>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
    <tr style="background:#f4f2ec;">
        <th align="left" style="padding:10px;border-bottom:1px solid #e3dfd4;">Product</th>
        <th align="left" style="padding:10px;border-bottom:1px solid #e3dfd4;">Size</th>
        <th align="left" style="padding:10px;border-bottom:1px solid #e3dfd4;">Qty</th>
        <th align="right" style="padding:10px;border-bottom:1px solid #e3dfd4;">Total</th>
    </tr>
    @foreach ($order->items as $item)
        <tr>
            <td style="padding:10px;border-bottom:1px solid #f0ece2;">
                {{ $item->name }}<br><span style="color:#5d6675;font-size:12px;">{{ $item->companyName() }}</span>
            </td>
            <td style="padding:10px;border-bottom:1px solid #f0ece2;">{{ $item->size ?: '—' }}</td>
            <td style="padding:10px;border-bottom:1px solid #f0ece2;">{{ $item->quantity }}</td>
            <td align="right" style="padding:10px;border-bottom:1px solid #f0ece2;">{{ money_inr((float) $item->line_total) }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="3" align="right" style="padding:10px;">Subtotal</td>
        <td align="right" style="padding:10px;">{{ money_inr((float) $order->subtotal) }}</td>
    </tr>
    <tr>
        <td colspan="3" align="right" style="padding:10px;">Delivery</td>
        <td align="right" style="padding:10px;">{{ (float) $order->delivery_fee > 0 ? money_inr((float) $order->delivery_fee) : 'Free' }}</td>
    </tr>
    <tr>
        <td colspan="3" align="right" style="padding:10px;font-weight:bold;">Total</td>
        <td align="right" style="padding:10px;font-weight:bold;">{{ money_inr((float) $order->total) }}</td>
    </tr>
</table>

@if ($order->courier_name || $order->tracking_number)
    <h3 style="font-family:Georgia,serif;font-size:18px;color:#101c32;margin:22px 0 8px;">Shipping</h3>
    <p style="line-height:1.7;margin:0;">
        @if ($order->courier_name) Courier: <strong>{{ $order->courier_name }}</strong><br>@endif
        @if ($order->tracking_number) Tracking number: <strong>{{ $order->tracking_number }}</strong>@endif
    </p>
@endif

<h3 style="font-family:Georgia,serif;font-size:18px;color:#101c32;margin:22px 0 8px;">Delivery address</h3>
<p style="line-height:1.7;margin:0;">
    {{ $order->house_number ?: $order->address_line }}<br>
    {{ $order->street_area ?: '' }}<br>
    {{ $order->city }}, {{ $order->state }} {{ $order->pincode }}<br>
    {{ $order->phone }}
</p>

@php
    // Signed link: only the inbox that received this email can open it.
    $trackUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
        'track.show',
        now()->addDays(90),
        ['shopOrder' => $order, 'email_hash' => sha1(strtolower(trim($order->email)))]
    );
@endphp

<table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 8px;">
    <tr>
        <td style="background:#c9a45c;padding:12px 22px;">
            <a href="{{ $trackUrl }}" style="color:#101c32;text-decoration:none;font-weight:bold;font-size:13px;letter-spacing:1px;">TRACK YOUR ORDER</a>
        </td>
    </tr>
</table>
