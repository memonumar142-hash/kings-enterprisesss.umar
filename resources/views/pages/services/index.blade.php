@extends('layouts.app')

@section('title', 'Our Services')
@section('description', 'School uniform tailoring, hotel staff uniform tailoring and hospital staff uniform tailoring by Kings Enterprises, Pune. Professional measurement, stitching and fitting for every uniform.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>Our Services</span>
            </nav>
            <h1>Our Services</h1>
            <p>Professional uniform tailoring for schools, hotels and hospitals. Choose a service for full details, or send us an enquiry directly. Every order is made to individual measurements.</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="service-grid">
                @foreach ($serviceLines as $line)
                    @include('partials.tailoring-service-card', ['line' => $line])
                @endforeach
            </div>

            <div class="service-model-note reveal">
                <div>
                    <span class="eyebrow">How we work</span>
                    <h2>We are a tailoring service, not an online clothing store.</h2>
                    <p>Kings Enterprises does not sell ready-made clothing through a shopping cart. You tell us the uniform requirement, we discuss designs, quantities and specifications, coordinate individual measurements, stitch the uniforms professionally, and arrange fitting, collection and delivery with you.</p>
                </div>
                <div class="btn-row">
                    <a class="btn btn--gold" href="{{ route('enquiry.create') }}">Send an Enquiry</a>
                    <a class="btn btn--outline" href="{{ route('contact') }}">Contact Us</a>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Our working process</span>
                <h2>A clear path from enquiry to fitting.</h2>
                <p>Six steps that keep you informed at every stage.</p>
            </div>

            @include('partials.service-process')
        </div>
    </section>

    @if ($additionalServices->isNotEmpty())
        <section class="section section--white">
            <div class="container">
                <div class="section-head reveal">
                    <span class="eyebrow">Also available</span>
                    <h2>Other tailoring requirements.</h2>
                    <p>Corporate staff uniforms and custom tailored suits are handled by the same team.</p>
                </div>
                <div class="related-grid">
                    @foreach ($additionalServices as $item)
                        <a class="related-card" href="{{ route('services.show', $item) }}">
                            <img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}" loading="lazy">
                            <div>
                                <span>{{ $item->category_label ?: 'Service' }}</span>
                                <strong>{{ $item->name }}</strong>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="cta-band">
        <div class="cta-band__bg" style="background-image: url('{{ asset('assets/images/hero-atelier.jpg') }}')"></div>
        <div class="container">
            <div class="cta-band__inner">
                <div>
                    <span class="eyebrow">Next step</span>
                    <h2>LET'S CREATE YOUR PERFECT FIT.</h2>
                    <p>Send your uniform requirement or call our team. We will discuss the design, quantity and measurement arrangements with you.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ route('enquiry.create') }}">Request a Quote</a>
                    <a class="btn btn--outline-light" href="{{ phone_tel($site->phonePrimary()) }}">
                        <x-icon name="phone" /> Call Now
                    </a>
                    <a class="btn btn--outline-light" href="{{ route('contact') }}">Contact Us</a>
                </div>
            </div>
        </div>
    </section>
@endsection
