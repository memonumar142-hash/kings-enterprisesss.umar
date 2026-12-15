@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Payment received</h1>
    <p style="line-height:1.7;">Dear {{ $order->customer_name }},</p>
    <p style="line-height:1.7;">
        We have received your payment for order <strong>{{ $order->reference }}</strong>.
        Your payment is now marked as <strong>{{ $order->paymentStatusLabel() }}</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin:0 0 8px;">
        <tr><td style="padding:9px 0;color:#5d6675;width:40%;">Receipt number</td><td style="padding:9px 0;">{{ $payment->receiptNumber() }}</td></tr>
        <tr><td style="padding:9px 0;color:#5d6675;">Payment method</td><td style="padding:9px 0;">{{ $payment->methodLabel() }}</td></tr>
        <tr><td style="padding:9px 0;color:#5d6675;">Amount paid</td><td style="padding:9px 0;"><strong>{{ money_inr((float) $payment->amount) }}</strong></td></tr>
        <tr><td style="padding:9px 0;color:#5d6675;">Transaction ID</td><td style="padding:9px 0;">{{ $payment->transaction_id ?: 'Recorded by the team' }}</td></tr>
        <tr><td style="padding:9px 0;color:#5d6675;">Verified on</td><td style="padding:9px 0;">{{ $payment->verified_at?->format('j F Y, g:i A') ?: $payment->updated_at?->format('j F Y, g:i A') }}</td></tr>
    </table>

    @include('emails.partials.order-summary')
@endsection
