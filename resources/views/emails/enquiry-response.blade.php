@extends('emails.layout')

@section('content')
    <h1 style="font-family:Georgia,serif;font-size:24px;color:#101c32;margin:0 0 12px;">{{ $responseSubject }}</h1>
    <p style="line-height:1.7;">Dear {{ $enquiry->contact_person }},</p>
    <p style="line-height:1.7;">
        This message is about your Kings Enterprises enquiry <strong>{{ $enquiry->reference }}</strong>
        for {{ $enquiry->name }}.
    </p>
    <div style="background:#f7f4ed;border-left:3px solid #c9a45c;padding:14px 16px;margin:20px 0;line-height:1.7;">
        {!! nl2br(e($responseMessage)) !!}
    </div>
    @if ($enquiry->collectionLabel() || $enquiry->product_name)
        <p style="line-height:1.7;font-size:13px;color:#5d6675;">
            Enquiry: {{ $enquiry->collectionLabel() ?: 'Uniform requirement' }}@if ($enquiry->product_name) &middot; {{ $enquiry->product_name }}@endif
        </p>
    @endif
    <p style="line-height:1.7;font-size:13px;color:#5d6675;">
        For anything else, call {{ $site->phonePrimary() }} or {{ $site->phoneSecondary() }}.
    </p>
@endsection
