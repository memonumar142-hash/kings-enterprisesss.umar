@extends('layouts.app')

@section('title', 'About Us')
@section('description', 'Kings Enterprises is a tailoring and uniform solutions business in Kondhwa Khurd, Pune, serving individual customers, schools, hospitals, hotels and corporate offices.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>About Us</span>
            </nav>
            <h1>A tailoring house built around the person who wears the uniform.</h1>
            <p>Custom tailoring, institutional uniform programmes and bespoke suits from our shop at Shop No. 234, 1st Floor, UNITAS Fashion Center, Kondhwa, Pune.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="split">
                <div class="split__body reveal">
                    <span class="eyebrow">Who we are</span>
                    <h2>Kings Enterprises</h2>
                    <p>{{ $site->aboutIntro() }}</p>
                    <p>Our work covers the full uniform requirement of an institution as well as the individual customer: measuring, fabric selection, tailoring and fitting, with one team to talk to throughout.</p>
                    <div class="btn-row">
                        <a class="btn btn--navy" href="{{ route('services.index') }}">Our Services</a>
                        <a class="btn btn--outline" href="{{ route('appointments.create') }}">Book an Appointment</a>
                    </div>
                </div>
                <div class="split__media split__media--framed reveal">
                    <img src="{{ asset('assets/images/measuring.jpg') }}" alt="A tailor taking measurements for a jacket" width="1184" height="880" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">What we focus on</span>
                <h2>Tailoring, uniforms and fitting — handled with care.</h2>
            </div>

            <div class="about-values">
                <div class="about-value reveal">
                    <div class="about-value__icon"><x-icon name="scissors" /></div>
                    <h3>Custom tailoring</h3>
                    <p>Garments are tailored to the measurements of the person who will wear them, not taken from a standard size chart alone.</p>
                </div>
                <div class="about-value reveal">
                    <div class="about-value__icon"><x-icon name="school" /></div>
                    <h3>School uniform solutions</h3>
                    <p>Shirts, trousers, skirts, blazers, ties and complete uniform setups for schools and educational institutions, including bulk requirements.</p>
                </div>
                <div class="about-value reveal">
                    <div class="about-value__icon"><x-icon name="users" /></div>
                    <h3>Institutional uniforms</h3>
                    <p>Staff uniforms for corporate offices, hotels and hospitals, planned around roles, department colours and staff-specific requirements.</p>
                </div>
                <div class="about-value reveal">
                    <div class="about-value__icon"><x-icon name="corporate" /></div>
                    <h3>Professional staff uniforms</h3>
                    <p>Uniform categories for front-of-house, back-of-house and clinical teams, with fabric and finishing discussed for the work environment.</p>
                </div>
                <div class="about-value reveal">
                    <div class="about-value__icon"><x-icon name="suit" /></div>
                    <h3>Bespoke suits</h3>
                    <p>Formal, business and wedding suits with personal fitting, fabric and style preferences discussed in a measurement appointment.</p>
                </div>
                <div class="about-value reveal">
                    <div class="about-value__icon"><x-icon name="shield" /></div>
                    <h3>Customer-specific requirements</h3>
                    <p>Every enquiry is reviewed by the team and answered with the requirement, quantity and fabric in mind. Quotations come from the business, not automatically.</p>
                </div>
            </div>
        </div>
    </section>

    @if ($site->aboutHistory() || $site->aboutFounder() || $site->aboutCraft())
        <section class="section section--warm">
            <div class="container container--narrow">
                <div class="section-head reveal">
                    <span class="eyebrow">Our story</span>
                    <h2>The people and the craft.</h2>
                </div>

                <div class="legal-body reveal">
                    @if ($site->aboutHistory())
                        <h2>Our history</h2>
                        <p>{!! nl2br(e($site->aboutHistory())) !!}</p>
                    @endif

                    @if ($site->aboutFounder())
                        <h2>{{ $site->aboutFounderRole() ?: 'Founder' }}</h2>
                        <p>{!! nl2br(e($site->aboutFounder())) !!}</p>
                    @endif

                    @if ($site->aboutCraft())
                        <h2>Our craft</h2>
                        <p>{!! nl2br(e($site->aboutCraft())) !!}</p>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <section class="section section--warm">
        <div class="container">
            <div class="split split--reverse">
                <div class="split__media reveal">
                    <img src="{{ asset('assets/images/atelier-workshop.jpg') }}" alt="Fabric and tailoring tools in the Kings Enterprises workroom" width="1184" height="880" loading="lazy">
                </div>
                <div class="split__body reveal">
                    <span class="eyebrow">Visit us</span>
                    <h2>Meet the team at our Pune shop.</h2>
                    <p>Our address is {{ $site->address() }}. Book an appointment so the team can keep the time free for your measurements.</p>
                    <div class="btn-row">
                        <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book a Measurement</a>
                        <a class="btn btn--outline" href="{{ $site->directionsUrl() }}" target="_blank" rel="noopener">
                            <x-icon name="map-pin" />
                            Get Directions
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-band">
        <div class="cta-band__bg" style="background-image: url('{{ asset('assets/images/bespoke-suit.jpg') }}')"></div>
        <div class="container">
            <div class="cta-band__inner">
                <div>
                    <span class="eyebrow">Start here</span>
                    <h2>LET'S CREATE YOUR PERFECT FIT.</h2>
                    <p>Book a measurement appointment or send your requirement for a quotation.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book Your Appointment</a>
                    <a class="btn btn--outline-light" href="{{ route('contact') }}">Contact Us</a>
                </div>
            </div>
        </div>
    </section>
@endsection
