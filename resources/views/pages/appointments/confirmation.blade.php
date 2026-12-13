@extends('layouts.app')

@section('title', 'Appointment Request Received')
@section('description', 'Your Kings Enterprises appointment request has been saved. Our team will confirm the appointment.')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section section--warm">
        <div class="container container--narrow">
            <div class="confirm-wrap">
                <div class="confirm-icon"><x-icon name="calendar" /></div>
                <span class="eyebrow">Request received</span>
                <h1>Your appointment request is saved.</h1>
                <p class="lead">
                    Thank you, {{ $appointment->name }}. Our team will check the slot and confirm the appointment
                    with you by phone{{ $appointment->email ? ' or email' : '' }}.
                </p>

                <div class="reference-box">
                    <span>Booking reference</span>
                    <strong>{{ $appointment->reference }}</strong>
                </div>

                <div class="alert alert--info" style="text-align:left">
                    <x-icon name="info" />
                    <div>
                        <strong>This appointment is not confirmed yet.</strong>
                        The time is held for review. Kings Enterprises confirms every appointment before it is final.
                        Please quote your booking reference when you contact us.
                    </div>
                </div>

                <div class="confirm-card">
                    <h3>Appointment details</h3>
                    <dl class="review-list mb-0">
                        <div class="review-row"><dt>Status</dt><dd><span class="badge badge--pending">Awaiting confirmation</span></dd></div>
                        <div class="review-row"><dt>Service</dt><dd>{{ $appointment->service_name }}</dd></div>
                        <div class="review-row"><dt>Date</dt><dd>{{ $appointment->appointment_date->format('l, j F Y') }}</dd></div>
                        <div class="review-row"><dt>Time</dt><dd>{{ $appointment->time_label }}</dd></div>
                        <div class="review-row"><dt>Appointment type</dt><dd>{{ $appointment->typeLabel() }}</dd></div>
                        <div class="review-row"><dt>People to measure</dt><dd>{{ $appointment->people_count }}</dd></div>
                        @if ($appointment->organisation)
                            <div class="review-row"><dt>Organisation</dt><dd>{{ $appointment->organisation }}</dd></div>
                        @endif
                        <div class="review-row"><dt>Mobile</dt><dd>{{ $appointment->phone }}</dd></div>
                        @if ($appointment->email)
                            <div class="review-row"><dt>Email</dt><dd>{{ $appointment->email }}</dd></div>
                        @endif
                        @if ($appointment->notes)
                            <div class="review-row"><dt>Requirements</dt><dd>{{ $appointment->notes }}</dd></div>
                        @endif
                    </dl>
                </div>

                <div class="confirm-card">
                    <h3>What happens next</h3>
                    <ul class="stat-list" style="grid-template-columns:1fr">
                        <li><x-icon name="check" /> Our team reviews the request and the slot.</li>
                        <li><x-icon name="check" /> We contact you on {{ $appointment->phone }} to confirm or suggest another time.</li>
                        <li><x-icon name="check" /> If you need to change the appointment, call us with the reference above.</li>
                    </ul>
                </div>

                <div class="btn-row" style="justify-content:center">
                    <a class="btn btn--gold" href="{{ $site->whatsappUrl('Hello Kings Enterprises, my appointment reference is '.$appointment->reference.'.') }}" target="_blank" rel="noopener">
                        <x-icon name="whatsapp" />
                        Send Reference on WhatsApp
                    </a>
                    <a class="btn btn--outline" href="{{ route('home') }}">Back to Home</a>
                </div>

                <p class="small mt-md">
                    Need to speak to us now? Call <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>
                    or <a href="{{ phone_tel($site->phoneSecondary()) }}">{{ $site->phoneSecondary() }}</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
