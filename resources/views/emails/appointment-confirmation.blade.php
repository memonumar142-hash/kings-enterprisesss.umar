@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">Appointment request received</h1>
    <p style="line-height:1.7;">Dear {{ $appointment->name }},</p>
    <p style="line-height:1.7;">
        Thank you for booking a measurement appointment with Kings Enterprises. We saved your request.
        Our team will check the slot and confirm the appointment with you by phone or email.
        The time is held for review until we confirm it.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:20px 0;font-size:13px;">
        <tr><td style="padding:6px 0;color:#5d6675;width:40%;">Booking reference</td><td style="padding:6px 0;"><strong>{{ $appointment->reference }}</strong></td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Service</td><td style="padding:6px 0;">{{ $appointment->service_name }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Date</td><td style="padding:6px 0;">{{ $appointment->appointment_date->format('l, j F Y') }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Time</td><td style="padding:6px 0;">{{ $appointment->time_label }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Appointment type</td><td style="padding:6px 0;">{{ $appointment->typeLabel() }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">People to measure</td><td style="padding:6px 0;">{{ $appointment->people_count }}</td></tr>
        @if ($appointment->organisation)
            <tr><td style="padding:6px 0;color:#5d6675;">Organisation</td><td style="padding:6px 0;">{{ $appointment->organisation }}</td></tr>
        @endif
        <tr><td style="padding:6px 0;color:#5d6675;">Mobile</td><td style="padding:6px 0;">{{ $appointment->phone }}</td></tr>
        @if ($appointment->notes)
            <tr><td style="padding:6px 0;color:#5d6675;">Requirements</td><td style="padding:6px 0;">{{ $appointment->notes }}</td></tr>
        @endif
    </table>

    @if ($appointment->appointment_type === 'shop')
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:18px 0;background:#f7f4ed;border:1px solid #e4ddcf;">
            <tr>
                <td style="padding:16px 18px;font-size:13px;line-height:1.7;">
                    <div style="font-size:10px;letter-spacing:1.6px;text-transform:uppercase;color:#8f6d2f;font-weight:bold;margin-bottom:6px;">Shop address</div>
                    <strong style="color:#101c32;">KINGS ENTERPRISES &middot; Shop No. 234, 1st Floor</strong><br>
                    @foreach (array_slice($site->addressLines(), 1) as $line)
                        {{ $line }}@if (! $loop->last)<br>@endif
                    @endforeach
                    <br><br>
                    <a href="{{ $site->directionsUrl() }}" style="color:#101c32;font-weight:bold;">Get directions to our shop</a>
                </td>
            </tr>
        </table>
        <p style="line-height:1.7;font-size:13px;color:#5d6675;">
            Enter UNITAS Fashion Center and go up to the 1st Floor. Our shop is Shop No. 234.
            The Google map pin can stop at the building, so look for the Kings Enterprises crest on the 1st Floor.
        </p>
    @else
        <p style="line-height:1.7;font-size:13px;color:#5d6675;">
            You asked for a measurement arrangement outside the shop. This is a request only.
            Our team will contact you to discuss whether it is possible.
        </p>
    @endif

    <p style="line-height:1.7;"><strong>What happens next</strong></p>
    <ul style="line-height:1.8;padding-left:20px;margin-top:0;">
        <li>Our team reviews the request and the slot.</li>
        <li>We contact you on {{ $appointment->phone }} to confirm or suggest another time.</li>
        <li>If you need to change the appointment, call us with the reference above.</li>
    </ul>

    <p style="line-height:1.7;font-size:13px;color:#5d6675;">
        Need to speak to us now? Call {{ $site->phonePrimary() }} or {{ $site->phoneSecondary() }},
        or email {{ $site->email() }}. Send your booking reference on
        <a href="{{ $site->whatsappUrl('Hello Kings Enterprises, my appointment reference is '.$appointment->reference.'.') }}" style="color:#101c32;">WhatsApp</a>.
    </p>
@endsection
