@extends('layouts.app')

@section('title', 'Quotation Request Received')
@section('description', 'Your Kings Enterprises quotation request has been saved. Our team will review it and contact you.')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section section--warm">
        <div class="container container--narrow">
            <div class="confirm-wrap">
                <div class="confirm-icon"><x-icon name="check" /></div>
                <span class="eyebrow">Request received</span>
                <h1>Your quotation request is saved.</h1>
                <p class="lead">
                    Thank you, {{ $enquiry->contact_person }}. Our team will review the requirement for
                    {{ $enquiry->name }} and contact you to discuss the quotation.
                </p>

                <div class="reference-box">
                    <span>Enquiry reference</span>
                    <strong>{{ $enquiry->reference }}</strong>
                </div>

                <div class="alert alert--info" style="text-align:left">
                    <x-icon name="info" />
                    <div>
                        <strong>No price has been issued yet.</strong>
                        This request saves your requirement. Kings Enterprises prepares the actual quotation after
                        reviewing fabric, quantity and sizing. Please quote your reference when you contact us.
                    </div>
                </div>

                <div class="confirm-card">
                    <h3>Request details</h3>
                    <dl class="review-list mb-0">
                        <div class="review-row"><dt>Status</dt><dd><span class="badge badge--new">New enquiry</span></dd></div>
                        <div class="review-row"><dt>Organisation</dt><dd>{{ $enquiry->name }} ({{ $enquiry->categoryLabel() }})</dd></div>
                        <div class="review-row"><dt>Uniform category</dt><dd>{{ config('kings.uniform_categories')[$enquiry->uniform_category] ?? $enquiry->uniform_category }}</dd></div>
                        @if ($enquiry->collectionLabel())
                            <div class="review-row"><dt>Product collection</dt><dd>{{ $enquiry->collectionLabel() }}</dd></div>
                        @endif
                        @if ($enquiry->product_name)
                            <div class="review-row"><dt>Product</dt><dd>{{ $enquiry->product_name }}</dd></div>
                        @endif
                        <div class="review-row"><dt>Estimated quantity</dt><dd>{{ $enquiry->quantity }}</dd></div>
                        @if ($enquiry->fabric)
                            <div class="review-row"><dt>Preferred fabric</dt><dd>{{ $enquiry->fabric }}</dd></div>
                        @endif
                        <div class="review-row"><dt>Contact person</dt><dd>{{ $enquiry->contact_person }}</dd></div>
                        <div class="review-row"><dt>Phone</dt><dd>{{ $enquiry->phone }}</dd></div>
                        @if ($enquiry->email)
                            <div class="review-row"><dt>Email</dt><dd>{{ $enquiry->email }}</dd></div>
                        @endif
                        @if ($enquiry->requirements)
                            <div class="review-row"><dt>Requirements</dt><dd>{{ $enquiry->requirements }}</dd></div>
                        @endif
                        @if ($enquiry->imageUrl())
                            <div class="review-row"><dt>Reference image</dt><dd>Received with this request</dd></div>
                        @endif
                    </dl>
                </div>

                <div class="btn-row" style="justify-content:center">
                    <a class="btn btn--gold" href="{{ $site->whatsappUrl('Hello Kings Enterprises, my quotation reference is '.$enquiry->reference.'.') }}" target="_blank" rel="noopener">
                        <x-icon name="whatsapp" />
                        Send Reference on WhatsApp
                    </a>
                    <a class="btn btn--outline" href="{{ route('home') }}">Back to Home</a>
                </div>

                <p class="small mt-md">
                    Need to add something? Call <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>
                    or email <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
