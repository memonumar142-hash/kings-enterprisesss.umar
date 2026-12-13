@extends('layouts.app')

@section('title', 'Our Services')
@section('description', 'School uniforms, complete school uniform setups, corporate staff uniforms, hotel uniforms, hospital uniforms and custom tailored suits by Kings Enterprises, Pune.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>Our Services</span>
            </nav>
            <h1>Our Services</h1>
            <p>Six service lines, one team. Choose the category that fits your requirement and open the page for details, or send us a quotation request directly.</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="service-grid">
                @foreach ($services as $service)
                    @include('partials.service-card', ['service' => $service])
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">How it works</span>
                <h2>A clear path from enquiry to fitting.</h2>
            </div>

            <div class="process-grid">
                <div class="process-step reveal">
                    <span>01</span>
                    <h3>Share your requirement</h3>
                    <p>Send an enquiry, request a quotation, or book a measurement appointment with the service you need.</p>
                </div>
                <div class="process-step reveal">
                    <span>02</span>
                    <h3>Review the details</h3>
                    <p>Our team reviews the category, quantity, fabric preference and appointment request with you.</p>
                </div>
                <div class="process-step reveal">
                    <span>03</span>
                    <h3>Confirm</h3>
                    <p>Quotations and appointment confirmations come from the business. Nothing is final until the team confirms it.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-band">
        <div class="cta-band__bg" style="background-image: url('{{ asset('assets/images/hero-atelier.jpg') }}')"></div>
        <div class="container">
            <div class="cta-band__inner">
                <div>
                    <span class="eyebrow">Next step</span>
                    <h2>LET'S CREATE YOUR PERFECT FIT.</h2>
                    <p>Book a measurement or send a bulk quotation request. Our team will confirm the details.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book Your Appointment</a>
                    <a class="btn btn--outline-light" href="{{ route('quotes.create') }}">Request a Quote</a>
                </div>
            </div>
        </div>
    </section>
@endsection
