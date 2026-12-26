@extends('layouts.app')

@section('title', 'Custom Tailoring & Uniform Solutions in Pune')
@section('description', 'Kings Enterprises, Kondhwa Khurd, Pune: custom tailoring, school uniforms, corporate, hotel and hospital staff uniforms, and bespoke suits. Book a measurement appointment or request a quotation.')

@php($socialPreview = config('kings.social_preview'))

@push('head')
    <link rel="preload" as="image" href="{{ asset($socialPreview['image_path']) }}" type="{{ $socialPreview['type'] }}" fetchpriority="high">
@endpush

@section('content')
    <section class="hero hero--official">
        <div class="hero__stage">
            <div class="hero__bg" role="img" aria-label="{{ $socialPreview['alt'] }} Kings Enterprises: Specialist Customized Tailoring, Shop no 234, UNITAS Fashion Center, Pargenagar, NIBM-Kondhwa Link Road, Pune 48. Phone 9975165154 or 9822895154." style="background-image: url('{{ asset($socialPreview['image_path']) }}')"></div>
            <img class="hero__banner-img" src="{{ asset($socialPreview['image_path']) }}"
                 alt="Kings Enterprises official blue and gold banner: Specialist Customized Tailoring, petrol pump, hotel, school, corporate and industrial uniforms, custom Pathani and ethnic wear."
                 width="{{ $socialPreview['width'] }}" height="{{ $socialPreview['height'] }}"
                 fetchpriority="high" decoding="async">
        </div>
        <div class="hero__actions">
            <div class="container">
                <div class="hero__inner">
                    <div class="hero__copy">
                        <span class="eyebrow">Professional uniform tailoring · Pune</span>
                        <h1>{{ $site->heroHeadline() }}</h1>
                        <p>{{ $site->heroSupport() }}</p>
                    </div>
                    <div class="btn-row">
                        <a class="btn btn--gold" href="{{ route('services.index') }}">
                            Explore Our Services
                            <x-icon name="arrow-right" />
                        </a>
                        <a class="btn btn--outline-light" href="{{ route('contact') }}">Contact Us</a>
                        <a class="btn btn--text" style="color:#fff" href="{{ route('enquiry.create') }}">
                            Request a Quote
                            <x-icon name="arrow-right" />
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="hero__meta">
            <div class="container">
                <div class="hero__meta-inner">
                    <a class="hero__meta-item" href="{{ phone_tel($site->phonePrimary()) }}">
                        <x-icon name="phone" />
                        <span>
                            <strong>Talk to our team</strong>
                            {{ $site->phonePrimary() }}<br>{{ $site->phoneSecondary() }}
                        </span>
                    </a>
                    <a class="hero__meta-item" href="{{ $site->directionsUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="map-pin" />
                        <span>
                            <strong>Shop No. 234, 1st Floor</strong>
                            UNITAS Fashion Center, Kondhwa, Pune 411048
                        </span>
                    </a>
                    <a class="hero__meta-item" href="{{ route('appointments.create') }}">
                        <x-icon name="calendar" />
                        <span>
                            <strong>Measurements</strong>
                            Book a time and our team confirms it
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--navy fuel-spotlight" id="petrol-pump-uniforms">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Petrol pump collections</span>
                <h2>Uniforms for every major petrol pump company.</h2>
                <p>HPCL, BPCL, IndianOil and MNGL each have their own collection. Pick a company to see its uniforms, photographs and enquiry options.</p>
            </div>

            <div class="fuel-grid">
                @foreach ($fuelCompanies as $entry)
                    @include('partials.fuel-card', ['entry' => $entry])
                @endforeach
            </div>

            <div class="mt-md fuel-spotlight__footer">
                <a class="link-arrow" href="{{ route('fuel.index') }}">
                    Open all petrol pump uniform collections
                    <x-icon name="arrow-right" />
                </a>
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="split">
                <div class="split__media split__media--framed reveal">
                    <img src="{{ asset('assets/images/atelier-workshop.jpg') }}" alt="Cutting table with fabric and tailoring tools at Kings Enterprises" width="1184" height="880" loading="lazy">
                    <div class="split__badge">
                        <span>Based in Pune</span>
                        <strong>Uniform programmes &amp; bespoke tailoring</strong>
                    </div>
                </div>
                <div class="split__body reveal">
                    @php($homeLogo = \App\Support\CollectionMedia::logo())
                    @if ($homeLogo)
                        <img class="home-emblem" src="{{ $homeLogo['url'] }}" alt="Kings Enterprises crest — Quality &amp; Service since 2010"
                             @if ($homeLogo['width']) width="{{ $homeLogo['width'] }}" height="{{ $homeLogo['height'] }}" @endif
                             loading="lazy" decoding="async">
                    @endif
                    <span class="eyebrow">The house of Kings</span>
                    <h2>Tailoring built around the person who wears it.</h2>
                    <p>{{ $site->aboutIntro() }}</p>
                    <ul class="stat-list">
                        <li><x-icon name="check" /> Individual customers and institutions</li>
                        <li><x-icon name="check" /> Complete school uniform setups</li>
                        <li><x-icon name="check" /> Staff uniforms for every sector</li>
                        <li><x-icon name="check" /> Bespoke suits with personal fitting</li>
                    </ul>
                    <div class="btn-row">
                        <a class="btn btn--navy" href="{{ route('about') }}">About Us</a>
                        <a class="btn btn--outline" href="{{ route('contact') }}">Talk to the team</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="section-head section-head--center reveal">
                <span class="eyebrow">Our services</span>
                <h2>Professional uniform tailoring for schools, hotels and hospitals.</h2>
                <p>Kings Enterprises is a uniform tailoring and stitching service provider. We measure each person, stitch every uniform to your specification, and coordinate fitting, collection and delivery with you. We do not sell ready-made clothing online.</p>
            </div>

            <div class="service-grid">
                @foreach ($serviceLines as $line)
                    @include('partials.tailoring-service-card', ['line' => $line])
                @endforeach
            </div>

            <div class="text-center mt-lg">
                <a class="btn btn--outline" href="{{ route('services.index') }}">View All Services</a>
            </div>

            <div style="margin-top:clamp(48px, 7vw, 84px)">
                <div class="section-head section-head--center reveal">
                    <span class="eyebrow">Our working process</span>
                    <h2>From your first call to the final fitting.</h2>
                    <p>Every uniform goes through the same clear process. Nothing is ordered automatically online.</p>
                </div>
                @include('partials.service-process')
            </div>
        </div>
    </section>

    <section class="section section--navy">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Why Kings Enterprises</span>
                <h2>The values behind every measurement.</h2>
                <p>These are the service principles we work to. They are not statistics; they describe how we handle your order.</p>
            </div>

            <div class="values-grid">
                <div class="value-card reveal">
                    <div class="value-card__icon"><x-icon name="scissors" /></div>
                    <h3>Customised tailoring</h3>
                    <p>Every item is tailored to the measurements and requirements of the customer or institution.</p>
                </div>
                <div class="value-card reveal">
                    <div class="value-card__icon"><x-icon name="ruler" /></div>
                    <h3>Attention to fitting</h3>
                    <p>Measurements are taken carefully and the fit is checked around the person who will wear the uniform.</p>
                </div>
                <div class="value-card reveal">
                    <div class="value-card__icon"><x-icon name="users" /></div>
                    <h3>Institutional &amp; bulk orders</h3>
                    <p>Schools, hospitals, hotels and companies can send their quantity and requirement for a quotation.</p>
                </div>
                <div class="value-card reveal">
                    <div class="value-card__icon"><x-icon name="chat" /></div>
                    <h3>Personal assistance</h3>
                    <p>Speak to the team directly by phone, WhatsApp, email or at the shop in Kondhwa Khurd.</p>
                </div>
                <div class="value-card reveal">
                    <div class="value-card__icon"><x-icon name="setup" /></div>
                    <h3>Multiple categories</h3>
                    <p>School, corporate, hotel and hospital uniforms, plus bespoke suits, handled by one team.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Gallery</span>
                <h2>Inside the workroom and the wardrobe.</h2>
                <p>Uniform categories and tailoring detail from our work. Open the gallery to see more.</p>
            </div>

            <div class="gallery-strip reveal">
                @foreach ($gallery->take(5) as $item)
                    <a class="gallery-strip__item" href="{{ route('gallery', ['category' => $item->category]) }}">
                        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" loading="lazy">
                        <span>{{ $item->category }}</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-md">
                <a class="link-arrow" href="{{ route('gallery') }}">
                    View the full gallery
                    <x-icon name="arrow-right" />
                </a>
            </div>
        </div>
    </section>

    @if ($feedback->isNotEmpty())
        <section class="section section--white">
            <div class="container">
                <div class="section-head reveal">
                    <span class="eyebrow">Customer feedback</span>
                    <h2>In the words of our customers.</h2>
                    <p>Feedback from verified customers, reviewed and approved by Kings Enterprises before publication.</p>
                </div>

                <div class="values-grid">
                    @foreach ($feedback as $item)
                        <div class="value-card reveal">
                            <div class="value-card__icon"><x-icon name="chat" /></div>
                            <p style="color:#fff">“{{ $item->comments }}”</p>
                            <h3>{{ $item->name }}</h3>
                            <p class="small">{{ $item->service ?: 'Kings Enterprises customer' }} · {{ $item->rating }}/5 · Verified customer</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="cta-band">
        <div class="cta-band__bg" style="background-image: url('{{ asset('assets/images/suit-rail.jpg') }}')"></div>
        <div class="container">
            <div class="cta-band__inner">
                <div>
                    <span class="eyebrow">Appointments</span>
                    <h2>LET'S CREATE YOUR PERFECT FIT.</h2>
                    <p>Choose a service, pick an open date and time, and our team will confirm your appointment.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book Your Appointment</a>
                    <a class="btn btn--outline-light" href="{{ route('quotes.create') }}">Request a Quote</a>
                </div>
            </div>
        </div>
    </section>
@endsection
