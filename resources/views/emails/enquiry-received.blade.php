@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">We received your quotation request</h1>
    <p style="line-height:1.7;">Dear {{ $enquiry->contact_person }},</p>
    <p style="line-height:1.7;">
        Thank you for contacting Kings Enterprises. We saved your request for {{ $enquiry->name }}.
        Our team will review the requirement and contact you to discuss the quotation.
        No price has been confirmed yet.
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:20px 0;font-size:13px;">
        <tr><td style="padding:6px 0;color:#5d6675;width:40%;">Reference</td><td style="padding:6px 0;"><strong>{{ $enquiry->reference }}</strong></td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Organisation</td><td style="padding:6px 0;">{{ $enquiry->name }}</td></tr>
        @if ($enquiry->collectionLabel())
            <tr><td style="padding:6px 0;color:#5d6675;">Collection</td><td style="padding:6px 0;">{{ $enquiry->collectionLabel() }}</td></tr>
        @endif
        @if ($enquiry->product_name)
            <tr><td style="padding:6px 0;color:#5d6675;">Product</td><td style="padding:6px 0;">{{ $enquiry->product_name }}</td></tr>
        @endif
        <tr><td style="padding:6px 0;color:#5d6675;">Estimated quantity</td><td style="padding:6px 0;">{{ $enquiry->quantity }}</td></tr>
        @if ($enquiry->requirements)
            <tr><td style="padding:6px 0;color:#5d6675;">Requirements</td><td style="padding:6px 0;">{{ $enquiry->requirements }}</td></tr>
        @endif
    </table>
    <p style="line-height:1.7;font-size:13px;color:#5d6675;">
        Keep the reference above when you call or message us. For urgent questions, call {{ $site->phonePrimary() }}.
    </p>
@endsection
