@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">We received your enquiry</h1>
    <p style="line-height:1.7;">Dear {{ $enquiry->contact_person }},</p>
    <p style="line-height:1.7;">
        Thank you for contacting Kings Enterprises. We saved your enquiry for {{ $enquiry->organisationName() }}.
        Our team will review the requirement and contact you to discuss the design, quantity and measurements.
        No price has been confirmed yet.
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:20px 0;font-size:13px;">
        <tr><td style="padding:6px 0;color:#5d6675;width:40%;">Enquiry reference</td><td style="padding:6px 0;"><strong>{{ $enquiry->reference }}</strong></td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Service category</td><td style="padding:6px 0;">{{ $enquiry->categoryLabel() }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Organisation</td><td style="padding:6px 0;">{{ $enquiry->organisationName() }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Approximate people</td><td style="padding:6px 0;">{{ $enquiry->quantity }}</td></tr>
        @if ($enquiry->preferred_measurement_date)
            <tr><td style="padding:6px 0;color:#5d6675;">Preferred measurement date</td><td style="padding:6px 0;">{{ $enquiry->preferred_measurement_date->format('d M Y') }}</td></tr>
        @endif
        @if ($enquiry->requirements)
            <tr><td style="padding:6px 0;color:#5d6675;">Uniform requirements</td><td style="padding:6px 0;">{{ $enquiry->requirements }}</td></tr>
        @endif
    </table>
    <p style="line-height:1.7;font-size:13px;color:#5d6675;">
        Keep the reference above when you call or message us. For urgent questions, call {{ $site->phonePrimary() }}
        or {{ $site->phoneSecondary() }}, or email {{ $site->email() }}.
    </p>
@endsection
