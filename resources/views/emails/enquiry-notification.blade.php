@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">New service enquiry</h1>
    <p style="line-height:1.7;">
        A new enquiry was submitted on the Kings Enterprises website. The details are saved in the admin dashboard.
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:20px 0;font-size:13px;">
        <tr><td style="padding:6px 0;color:#5d6675;width:40%;">Reference</td><td style="padding:6px 0;"><strong>{{ $enquiry->reference }}</strong></td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Service category</td><td style="padding:6px 0;">{{ $enquiry->categoryLabel() }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Customer name</td><td style="padding:6px 0;">{{ $enquiry->contact_person }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Organisation</td><td style="padding:6px 0;">{{ $enquiry->organisationName() }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Phone</td><td style="padding:6px 0;">{{ $enquiry->phone }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Email</td><td style="padding:6px 0;">{{ $enquiry->email ?: 'Not provided' }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Approximate people</td><td style="padding:6px 0;">{{ $enquiry->quantity }}</td></tr>
        <tr><td style="padding:6px 0;color:#5d6675;">Uniform requirements</td><td style="padding:6px 0;">{{ $enquiry->requirements ?: 'Not provided' }}</td></tr>
        @if ($enquiry->additional_instructions)
            <tr><td style="padding:6px 0;color:#5d6675;">Additional instructions</td><td style="padding:6px 0;">{{ $enquiry->additional_instructions }}</td></tr>
        @endif
        @if ($enquiry->preferred_measurement_date)
            <tr><td style="padding:6px 0;color:#5d6675;">Preferred measurement date</td><td style="padding:6px 0;">{{ $enquiry->preferred_measurement_date->format('d M Y') }}</td></tr>
        @endif
        <tr><td style="padding:6px 0;color:#5d6675;">Submitted</td><td style="padding:6px 0;">{{ $enquiry->created_at->format('d M Y, g:i A') }}</td></tr>
    </table>
    <p style="line-height:1.7;font-size:13px;">
        Open the enquiry in the admin dashboard to update the status, add a private note or reply to the customer:
        <a href="{{ route('admin.enquiries.show', $enquiry) }}" style="color:#101c32;">{{ route('admin.enquiries.show', $enquiry) }}</a>
    </p>
@endsection
