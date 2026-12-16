@extends('layouts.app')

@section('title', $serviceLine['name'].' in Pune')
@section('description', Str::limit($serviceLine['summary'], 155))

@php
    $quoteUrl = route('enquiry.create', ['service' => $serviceLine['slug']]);
    $whatsappMessage = \App\Services\WhatsAppMessage::build([
        'service' => $serviceLine['name'],
        'organisation' => auth()->user()?->organisation,
    ]);
    $infoPanels = [
        ['icon' => 'scissors', 'data' => $serviceLine['tailoring']],
        ['icon' => 'ruler', 'data' => $serviceLine['measurement']],
        ['icon' => 'suit', 'data' => $serviceLine['fitting']],
    ];
@endphp

@section('content')
    <section class="service-banner" style="background-image: url('{{ asset($serviceLine['banner_image']) }}')">
        <div class="service-banner__shade" aria-hidden="true"></div>
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <a href="{{ route('services.index') }}">Our Services</a>
                <x-icon name="chevron-right" />
                <span>{{ $serviceLine['name'] }}</span>
            </nav>
            <div class="service-banner__content">
                <span class="eyebrow">{{ $serviceLine['category_label'] }} · Kings Enterprises</span>
                <h1>{{ $serviceLine['name'] }}</h1>
                <p>{{ $serviceLine['tagline'] }}</p>
                <div class="btn-row">
                    <a class="btn btn--gold" href="{{ $quoteUrl }}">Request a Quote</a>
                    <a class="btn btn--outline-light" href="{{ phone_tel($site->phonePrimary()) }}">
                        <x-icon name="phone" /> Call Now
                    </a>
                    <a class="btn btn--outline-light" href="mailto:{{ $site->email() }}?subject={{ rawurlencode($serviceLine['name'].' enquiry') }}">
                        <x-icon name="mail" /> Email Us
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="service-hero">
                <div class="service-hero__media reveal">
                    <img src="{{ asset($serviceLine['banner_image']) }}" alt="{{ $serviceLine['banner_alt'] }}" width="1184" height="880">
                </div>
                <div class="split__body reveal">
                    <span class="eyebrow">Tailoring service</span>
                    <h2>{{ $serviceLine['name'] }} at Kings Enterprises</h2>
                    @foreach ($serviceLine['description'] as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                    <p class="small">
                        We are a tailoring and stitching service provider. We do not operate as an online ready-made clothing store.
                        Every uniform is made after we discuss your requirement and record individual measurements.
                    </p>
                    <div class="btn-row mt-md">
                        <a class="btn btn--gold" href="{{ $quoteUrl }}">Request a Quote</a>
                        <a class="btn btn--outline" href="{{ $site->whatsappUrl($whatsappMessage) }}" target="_blank" rel="noopener">
                            <x-icon name="whatsapp" /> WhatsApp Enquiry
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Uniform categories</span>
                <h2>What we tailor for {{ Str::lower($serviceLine['short_name']) }}.</h2>
                <p>Tell us which roles, classes or departments you need uniforms for. We prepare the quotation around your list.</p>
            </div>

            <div class="uniform-grid">
                @foreach ($serviceLine['uniform_categories'] as $category)
                    <article class="uniform-card reveal">
                        <span class="uniform-card__mark"><x-icon name="check" /></span>
                        <h3>{{ $category['name'] }}</h3>
                        <p>{{ $category['detail'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Our craft</span>
                <h2>Tailoring, measurement and custom fitting.</h2>
                <p>Every garment is made to the person who wears it. Here is how we handle stitching, measurements and fit.</p>
            </div>

            <div class="info-panel-grid">
                @foreach ($infoPanels as $panel)
                    <article class="info-panel reveal">
                        <span class="info-panel__icon"><x-icon :name="$panel['icon']" /></span>
                        <h3>{{ $panel['data']['title'] }}</h3>
                        <p>{{ $panel['data']['intro'] }}</p>
                        <ul class="stat-list stat-list--stack">
                            @foreach ($panel['data']['points'] as $point)
                                <li><x-icon name="check" /> {{ $point }}</li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Reference gallery</span>
                <h2>{{ $serviceLine['short_name'] }} work reference.</h2>
                <p>Reference images for this service only. Open an image for a larger view.</p>
            </div>

            <div class="reference-gallery reference-gallery--{{ count($serviceLine['gallery']) }}">
                @foreach ($serviceLine['gallery'] as $item)
                    <a class="reference-gallery__item reveal" href="{{ asset($item['image']) }}" target="_blank" rel="noopener">
                        <img src="{{ asset($item['image']) }}" alt="{{ $item['title'] }} – {{ $serviceLine['name'] }}" loading="lazy">
                        <span class="reference-gallery__caption">
                            <strong>{{ $item['title'] }}</strong>
                            <small>{{ $item['caption'] }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Our working process</span>
                <h2>From first contact to final fitting.</h2>
                <p>Six clear steps. No online cart and no automatic purchase order. Every order is discussed and confirmed personally.</p>
            </div>

            @include('partials.service-process')
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="section section--warm">
            <div class="container">
                <div class="section-head reveal">
                    <span class="eyebrow">Also explore</span>
                    <h2>Other tailoring services</h2>
                </div>
                <div class="service-grid">
                    @foreach ($related as $line)
                        @include('partials.tailoring-service-card', ['line' => $line])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="cta-band">
        <div class="cta-band__bg" style="background-image: url('{{ asset($serviceLine['banner_image']) }}')"></div>
        <div class="container">
            <div class="cta-band__inner">
                <div>
                    <span class="eyebrow">{{ $serviceLine['name'] }}</span>
                    <h2>LET'S CREATE YOUR PERFECT FIT.</h2>
                    <p>Send your requirement for {{ Str::lower($serviceLine['short_name']) }} or talk to our team directly. We will discuss the design, quantity and measurements with you.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ $quoteUrl }}">Request a Quote</a>
                    <a class="btn btn--outline-light" href="{{ phone_tel($site->phonePrimary()) }}">
                        <x-icon name="phone" /> Call Now
                    </a>
                    <a class="btn btn--outline-light" href="mailto:{{ $site->email() }}">
                        <x-icon name="mail" /> Email Us
                    </a>
                    <a class="btn btn--outline-light" href="{{ $site->whatsappUrl($whatsappMessage) }}" target="_blank" rel="noopener">
                        <x-icon name="whatsapp" /> WhatsApp Enquiry
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
