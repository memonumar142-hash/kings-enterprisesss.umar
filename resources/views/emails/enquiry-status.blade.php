@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Your enquiry status changed</h1>
    <p style="line-height:1.7;">Dear {{ $enquiry->contact_person }},</p>
    <p style="line-height:1.7;">
        The status of your Kings Enterprises enquiry <strong>{{ $enquiry->reference }}</strong> is now
        <strong>{{ $enquiry->statusLabel() }}</strong>.
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:20px 0;font-size:13px;">
        <tr><td style="padding:6px 0;color:#5d6675;width:40%;">Reference</td><td style="padding:6px 0;"><strong>{{ $enquiry->reference }}</strong></td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Organisation</td><td style="padding:6px 0;">{{ $enquiry->name }}</td></tr>
        @if ($enquiry->collectionLabel())
            <tr><td style="padding:6px 0;color:#5d6675;">Collection</td><td style="padding:6px 0;">{{ $enquiry->collectionLabel() }}</td></tr>
        @endif
        <tr><td style="padding:6px 0;color:#5d6675;">Estimated quantity</td><td style="padding:6px 0;">{{ $enquiry->quantity }}</td></tr>
    </table>
    <p style="line-height:1.7;">
        Our team will contact you if more details are needed. A quotation is confirmed only after Kings Enterprises shares it with you.
    </p>
@endsection
