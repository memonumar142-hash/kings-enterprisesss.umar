@extends('layouts.app')

@section('title', 'Petrol Pump Collections')
@section('description', 'Dedicated uniform clothing collections for HPCL, BPCL, IndianOil and MNGL petrol pump teams, tailored by Kings Enterprises, Pune.')

@section('content')
    <section class="page-hero page-hero--fuel">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Petrol Pump Collections'],
            ]])
            <span class="eyebrow">Petrol Pump Uniforms</span>
            <h1>Petrol Pump Collections</h1>
            <p>Four dedicated uniform collections for HPCL, BPCL, IndianOil and MNGL teams. Every company keeps its own collection, so new uniforms added to one company never appear under another.</p>
            <div class="btn-row page-hero__actions">
                <a class="btn btn--gold" href="{{ route('quotes.create', ['category' => 'corporate', 'collection' => 'corporate', 'product' => 'Petrol pump uniforms']) }}">Request a Quote</a>
                <a class="btn btn--outline-light" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener">
                    <x-icon name="whatsapp" />
                    WhatsApp Enquiry
                </a>
            </div>
        </div>
    </section>

    <section class="section section--white" id="collections">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Explore the brands</span>
                <h2>Choose your company collection.</h2>
                <p>Open a brand to see its uniforms, photographs and enquiry options. Each brand has its own page and its own photographs.</p>
            </div>

            <div class="fuel-grid">
                @foreach ($entries as $entry)
                    @include('partials.fuel-card', ['entry' => $entry])
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="split">
                <div class="split__body reveal">
                    <span class="eyebrow">Uniform programme</span>
                    <h2>Uniforms built around the forecourt team.</h2>
                    <p>Petrol pump staff work long shifts in the open. Uniform clothing must stay comfortable, keep a neat company look, and carry the company identity correctly.</p>
                    <ul class="feature-list" style="grid-template-columns: 1fr">
                        <li><x-icon name="check" /> Company colours and logo placement as approved by the company</li>
                        <li><x-icon name="check" /> Shirts, trousers, jackets and coveralls for forecourt teams</li>
                        <li><x-icon name="check" /> Size recording for each staff member</li>
                        <li><x-icon name="check" /> Repeat orders when new staff join</li>
                    </ul>
                    <div class="btn-row mt-md">
                        <a class="btn btn--gold" href="{{ route('quotes.create', ['category' => 'corporate', 'collection' => 'corporate', 'product' => 'Petrol pump uniforms']) }}">Request a Quote</a>
                        <a class="btn btn--outline" href="{{ route('contact') }}">Talk to the team</a>
                    </div>
                </div>
                <div class="split__media split__media--framed reveal">
                    <img src="{{ asset('assets/images/corporate-uniform.jpg') }}" alt="Corporate staff uniform made by Kings Enterprises" width="1184" height="880" loading="lazy" decoding="async">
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
                    <p>Send the company, staff count and uniform type. Our team will confirm the details and prepare the quotation.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book Your Appointment</a>
                    <a class="btn btn--outline-light" href="{{ route('quotes.create', ['category' => 'corporate', 'collection' => 'corporate', 'product' => 'Petrol pump uniforms']) }}">Request a Quote</a>
                </div>
            </div>
        </div>
    </section>
@endsection
