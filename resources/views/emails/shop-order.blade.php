<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $statusLabel }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f2ec;font-family:Arial,Helvetica,sans-serif;color:#1b2433;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f2ec;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #e3dfd4;">
                    <tr>
                        <td style="background:#101c32;padding:28px 32px;">
                            <div style="font-family:Georgia,serif;font-size:22px;letter-spacing:3px;color:#ffffff;">KINGS ENTERPRISES</div>
                            <div style="font-size:10px;letter-spacing:2px;color:#c9a45c;margin-top:6px;text-transform:uppercase;">Tailoring &amp; Uniform Solutions</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 32px 8px;">
                            <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">{{ $statusLabel }}</h1>

                            @if ($status === 'confirmed')
                                <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
                                <p style="line-height:1.7;">Thank you for placing your order with Kings Enterprises. Your order has been successfully received and our team will review and process it.</p>
                            @elseif ($status === 'packed')
                                <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
                                <p style="line-height:1.7;">Good news! Your order has been successfully packed and is being prepared for the next stage of delivery. Your order status is now <strong>PACKED</strong>.</p>
                            @elseif ($status === 'shipped')
                                <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
                                <p style="line-height:1.7;">Your order has been shipped. Your order status is now <strong>SHIPPED</strong>.</p>
                                @if ($order->courier_name || $order->tracking_number)
                                    <p style="line-height:1.7;">
                                        @if ($order->courier_name) Courier: <strong>{{ $order->courier_name }}</strong><br>@endif
                                        @if ($order->tracking_number) Tracking number: <strong>{{ $order->tracking_number }}</strong>@endif
                                    </p>
                                @endif
                            @elseif ($status === 'delivered')
                                <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
                                <p style="line-height:1.7;">Your order has been delivered. Thank you for choosing Kings Enterprises.</p>
                            @elseif ($status === 'cancelled')
                                <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
                                <p style="line-height:1.7;">Your order has been cancelled. If this was not expected, please contact our team and we will help you.</p>
                            @else
                                <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
                                <p style="line-height:1.7;">There is an update on your order: <strong>{{ $statusLabel }}</strong>.</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 32px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                                <tr><td style="padding:10px 0;color:#5d6675;width:40%;">Order ID</td><td style="padding:10px 0;"><strong>{{ $order->reference }}</strong></td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Customer name</td><td style="padding:10px 0;">{{ $order->customer_name }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Payment method</td><td style="padding:10px 0;">{{ $order->paymentMethodLabel() }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Payment status</td><td style="padding:10px 0;">{{ $order->paymentStatusLabel() }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Order status</td><td style="padding:10px 0;">{{ $statusLabel }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Delivery address</td><td style="padding:10px 0;">{{ $order->address_line }}, {{ $order->city }}, {{ $order->state }} {{ $order->pincode }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Mobile</td><td style="padding:10px 0;">{{ $order->phone }}</td></tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                                <tr style="background:#f4f2ec;">
                                    <th align="left" style="padding:10px;border-bottom:1px solid #e3dfd4;">Product</th>
                                    <th align="left" style="padding:10px;border-bottom:1px solid #e3dfd4;">Size</th>
                                    <th align="left" style="padding:10px;border-bottom:1px solid #e3dfd4;">Qty</th>
                                    <th align="right" style="padding:10px;border-bottom:1px solid #e3dfd4;">Total</th>
                                </tr>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td style="padding:10px;border-bottom:1px solid #f0ece2;">{{ $item->name }}<br><span style="color:#5d6675;font-size:12px;">{{ $item->companyName() }}</span></td>
                                        <td style="padding:10px;border-bottom:1px solid #f0ece2;">{{ $item->size ?: '—' }}</td>
                                        <td style="padding:10px;border-bottom:1px solid #f0ece2;">{{ $item->quantity }}</td>
                                        <td align="right" style="padding:10px;border-bottom:1px solid #f0ece2;">₹{{ number_format((float) $item->line_total, 2) }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td colspan="3" align="right" style="padding:10px;">Subtotal</td>
                                    <td align="right" style="padding:10px;">₹{{ number_format((float) $order->subtotal, 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" align="right" style="padding:10px;">Delivery</td>
                                    <td align="right" style="padding:10px;">{{ (float) $order->delivery_fee > 0 ? '₹'.number_format((float) $order->delivery_fee, 2) : 'Free' }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" align="right" style="padding:10px;font-weight:bold;">Total</td>
                                    <td align="right" style="padding:10px;font-weight:bold;">₹{{ number_format((float) $order->total, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px 32px;">
                            <p style="line-height:1.7;margin:0 0 8px;">For more information, please contact Kings Enterprises.</p>
                            <p style="line-height:1.7;margin:0;font-size:14px;">
                                Phone: <a href="tel:{{ preg_replace('/\s+/', '', $site->phonePrimary()) }}" style="color:#101c32;">{{ $site->phonePrimary() }}</a><br>
                                Phone: <a href="tel:{{ preg_replace('/\s+/', '', $site->phoneSecondary()) }}" style="color:#101c32;">{{ $site->phoneSecondary() }}</a><br>
                                Email: <a href="mailto:{{ $site->email() }}" style="color:#101c32;">{{ $site->email() }}</a>
                            </p>
                            <p style="line-height:1.7;margin:16px 0 0;color:#5d6675;font-size:13px;">Thank you for choosing Kings Enterprises.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#101c32;padding:16px 32px;color:#8f9aab;font-size:11px;">
                            Kings Enterprises · {{ $site->address() }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
