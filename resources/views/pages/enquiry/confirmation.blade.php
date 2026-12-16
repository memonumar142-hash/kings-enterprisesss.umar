@extends('layouts.app')

@section('title', 'Enquiry Received')
@section('description', 'Your Kings Enterprises service enquiry has been saved. Our team will review it and contact you.')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section section--warm">
        <div class="container container--narrow">
            <div class="confirm-wrap">
                <div class="confirm-icon"><x-icon name="check" /></div>
                <span class="eyebrow">Enquiry saved</span>
                <h1>Thank you. Your enquiry is saved.</h1>
                <p class="lead">
                    Thank you, {{ $enquiry->contact_person }}. Our team will review the requirement for
                    {{ $enquiry->organisationName() }} and contact you to discuss the next step.
                </p>

                <div class="reference-box">
                    <span>Enquiry reference</span>
                    <strong>{{ $enquiry->reference }}</strong>
                </div>

                <div class="alert alert--info" style="text-align:left">
                    <x-icon name="info" />
                    <div>
                        <strong>Your enquiry has been recorded.</strong>
                        This enquiry is not a confirmed order, and no price has been issued yet.
                        Kings Enterprises prepares the quotation after reviewing the service, quantity and measurements.
                    </div>
                </div>

                <div class="confirm-card">
                    <h3>Enquiry details</h3>
                    <dl class="review-list mb-0">
                        <div class="review-row"><dt>Status</dt><dd><span class="badge badge--new">New enquiry</span></dd></div>
                        <div class="review-row"><dt>Service category</dt><dd>{{ $enquiry->categoryLabel() }}</dd></div>
                        <div class="review-row"><dt>Organisation</dt><dd>{{ $enquiry->organisationName() }}</dd></div>
                        <div class="review-row"><dt>Customer name</dt><dd>{{ $enquiry->contact_person }}</dd></div>
                        <div class="review-row"><dt>Phone</dt><dd>{{ $enquiry->phone }}</dd></div>
                        <div class="review-row"><dt>Email</dt><dd>{{ $enquiry->email }}</dd></div>
                        <div class="review-row"><dt>Approximate people</dt><dd>{{ $enquiry->quantity }}</dd></div>
                        <div class="review-row"><dt>Uniform requirements</dt><dd>{{ $enquiry->requirements }}</dd></div>
                        @if ($enquiry->additional_instructions)
                            <div class="review-row"><dt>Additional instructions</dt><dd>{{ $enquiry->additional_instructions }}</dd></div>
                        @endif
                        @if ($enquiry->preferred_measurement_date)
                            <div class="review-row"><dt>Preferred measurement date</dt><dd>{{ $enquiry->preferred_measurement_date->format('d M Y') }}</dd></div>
                        @endif
                        <div class="review-row"><dt>Submitted</dt><dd>{{ $enquiry->created_at->format('d M Y, g:i A') }}</dd></div>
                    </dl>
                </div>

                <div class="btn-row" style="justify-content:center">
                    <a class="btn btn--gold" href="{{ $site->whatsappUrl('Hello Kings Enterprises, my enquiry reference is '.$enquiry->reference.' for '.$enquiry->categoryLabel().'.') }}" target="_blank" rel="noopener">
                        <x-icon name="whatsapp" /> Send Reference on WhatsApp
                    </a>
                    <a class="btn btn--outline" href="{{ route('home') }}">Back to Home</a>
                </div>

                <p class="small mt-md">
                    Need to add something? Call <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>,
                    call <a href="{{ phone_tel($site->phoneSecondary()) }}">{{ $site->phoneSecondary() }}</a>
                    or email <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
