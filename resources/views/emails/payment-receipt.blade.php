<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment receipt</title>
</head>
<body style="margin:0;padding:0;background:#f4f2ec;font-family:Arial,Helvetica,sans-serif;color:#1b2433;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f2ec;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #e3dfd4;">
                    <tr>
                        <td style="background:#101c32;padding:28px 32px;">
                            <div style="font-family:Georgia,serif;font-size:22px;letter-spacing:3px;color:#ffffff;">KINGS ENTERPRISES</div>
                            <div style="font-size:10px;letter-spacing:2px;color:#c9a45c;margin-top:6px;text-transform:uppercase;">Payment receipt</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 32px 8px;">
                            <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Payment received</h1>
                            <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
                            <p style="line-height:1.7;">We verified your payment of <strong>{{ money_inr((float) $payment->amount) }}</strong> for order <strong>{{ $order->reference }}</strong>.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 32px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                                <tr><td style="padding:10px 0;color:#5d6675;width:42%;">Receipt number</td><td style="padding:10px 0;">{{ $payment->receiptNumber() }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Payment date</td><td style="padding:10px 0;">{{ $payment->verified_at?->format('j F Y, g:i A') }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Order</td><td style="padding:10px 0;">{{ $order->reference }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Method</td><td style="padding:10px 0;">{{ $payment->methodLabel() }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Transaction ID</td><td style="padding:10px 0;">{{ $payment->transaction_id ?: '—' }}</td></tr>
                                <tr><td style="padding:10px 0;color:#5d6675;">Amount paid</td><td style="padding:10px 0;"><strong>{{ money_inr((float) $payment->amount) }}</strong></td></tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px 32px;">
                            <p style="line-height:1.7;margin:0 0 8px;">You can open the receipt on the website and print it.</p>
                            <p style="line-height:1.7;margin:0;font-size:14px;">
                                Phone: <a href="tel:{{ preg_replace('/\s+/', '', $site->phonePrimary()) }}" style="color:#101c32;">{{ $site->phonePrimary() }}</a><br>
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
