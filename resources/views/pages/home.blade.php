@extends('layouts.app')

@section('title', 'Custom Tailoring & Uniform Solutions in Pune')
@section('description', 'Kings Enterprises, Kondhwa Khurd, Pune: custom tailoring, school uniforms, corporate, hotel and hospital staff uniforms, and bespoke suits. Book a measurement appointment or request a quotation.')

@push('head')
    <link rel="preload" as="image" href="{{ asset('assets/images/school-uniform.jpg') }}" fetchpriority="high">
@endpush

@php($hpclCover = collect($fuelCompanies)->firstWhere('slug', 'hpcl')['cover_image'] ?? null)

@section('content')
    <section class="ph" aria-labelledby="homeHeroTitle">
        <div class="ph__decor" aria-hidden="true">
            <span class="ph__glow ph__glow--gold"></span>
            <span class="ph__glow ph__glow--blue"></span>
            <span class="ph__grid"></span>
        </div>

        <div class="container">
            <div class="ph__inner">
                <div class="ph__copy">
                    <span class="ph__eyebrow"><span class="ph__pulse" aria-hidden="true"></span> Specialist Customized Tailoring · Since 2010</span>
                    <h1 class="ph__title" id="homeHeroTitle">Kings <span>Enterprises</span></h1>
                    <p class="ph__tagline">Specialist Customized Tailoring</p>
                    <p class="ph__lead">Professional uniform manufacturing and customized tailoring since 2010.</p>
                    <p class="ph__text">We specialize in premium customized uniforms for petroleum companies, schools, hotels, hospitals, corporate organizations and individuals.</p>

                    <div class="ph__actions">
                        <a class="btn btn--gold ph__btn" href="{{ route('fuel.index') }}">
                            Explore Our Collections
                            <x-icon name="arrow-right" />
                        </a>
                        <a class="btn btn--ghost-light ph__btn" href="{{ route('enquiry.create') }}">
                            Request a Quote
                            <x-icon name="arrow-right" />
                        </a>
                    </div>

                    <dl class="ph__proof">
                        <div>
                            <dt>Since 2010</dt>
                            <dd>Tailoring legacy in Pune</dd>
                        </div>
                        <div>
                            <dt>4 Brands</dt>
                            <dd>Petrol pump collections</dd>
                        </div>
                        <div>
                            <dt>Made to fit</dt>
                            <dd>Every uniform, every wearer</dd>
                        </div>
                    </dl>
                </div>

                <div class="ph__visual">
                    <span class="ph__ring ph__ring--one" aria-hidden="true"></span>
                    <span class="ph__ring ph__ring--two" aria-hidden="true"></span>

                    <div class="ph__cards">
                        <a class="ph-card ph-card--petrol" href="{{ route('fuel.index') }}" data-tilt>
                            <div class="ph-card__media">
                                <img src="{{ $hpclCover ?: asset('assets/images/corporate-uniform.jpg') }}" alt="{{ $hpclCover ? 'HPCL uniform photo' : 'Tailored navy uniform shirts and trousers for petrol pump teams' }}" width="1184" height="880" decoding="async">
                            </div>
                            <div class="ph-card__body">
                                <span class="ph-card__kicker">HPCL · BPCL · IndianOil · MNGL</span>
                                <h2>Petrol Pump Uniforms</h2>
                                <span class="ph-card__link">Explore collection <x-icon name="arrow-right" /></span>
                            </div>
                        </a>

                        <a class="ph-card ph-card--hotel" href="{{ route('services.hotel') }}" data-tilt>
                            <div class="ph-card__media">
                                <img src="{{ asset('assets/images/hotel-uniform.jpg') }}" alt="Navy hotel uniform waistcoat with gold trim" width="1184" height="880" loading="lazy" decoding="async">
                            </div>
                            <div class="ph-card__body">
                                <span class="ph-card__kicker">Hospitality</span>
                                <h2>Hotel Uniforms</h2>
                                <span class="ph-card__link">View collection <x-icon name="arrow-right" /></span>
                            </div>
                        </a>

                        <article class="ph-card ph-card--institutional" data-tilt>
                            <div class="ph-card__media">
                                <img src="{{ asset('assets/images/school-uniform.jpg') }}" alt="School blazer and striped tie uniform set" width="1184" height="880" decoding="async">
                            </div>
                            <div class="ph-card__body">
                                <span class="ph-card__kicker">Institutional &amp; corporate</span>
                                <h2>School &amp; Corporate Uniforms</h2>
                                <span class="ph-card__link ph-card__link--split">
                                    <a href="{{ route('services.school') }}">School <x-icon name="arrow-right" /></a>
                                    <a href="{{ route('services.corporate') }}">Corporate <x-icon name="arrow-right" /></a>
                                </span>
                            </div>
                        </article>

                        <a class="ph-card ph-card--ethnic" href="{{ route('services.suits') }}" data-tilt>
                            <div class="ph-card__media">
                                <img src="{{ asset('assets/images/bespoke-suit.jpg') }}" alt="Close-up of navy bespoke tailoring with a gold pocket square" width="1184" height="880" loading="lazy" decoding="async">
                            </div>
                            <div class="ph-card__body">
                                <span class="ph-card__kicker">Bespoke tailoring</span>
                                <h2>Custom Pathani &amp; Ethnic Wear</h2>
                                <span class="ph-card__link">View bespoke <x-icon name="arrow-right" /></span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="ph__meta hero__meta">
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
                    <h2>{{ $site->heroHeadline() }}</h2>
                    <p>{{ $site->heroSupport() }}</p>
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
                <a class="btn btn--outline" href="{{ route('services.index') }}">Explore Our Services</a>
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

            <div class="gallery-featured reveal">
                @foreach ($gallery as $item)
                    <a class="gallery-featured__item" href="{{ route('gallery', ['category' => $item->category]) }}">
                        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" loading="lazy" decoding="async">
                        <span class="gallery-featured__label">{{ $item->category }}</span>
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
