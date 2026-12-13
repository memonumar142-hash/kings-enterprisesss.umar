@extends('layouts.app')

@section('title', $service->name.' in Pune')
@section('description', Str::limit(strip_tags($service->summary), 150))

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <a href="{{ route('services.index') }}">Our Services</a>
                <x-icon name="chevron-right" />
                <span>{{ $service->name }}</span>
            </nav>
            <h1>{{ $service->name }}</h1>
            @if ($service->tagline)
                <p>{{ $service->tagline }}</p>
            @endif
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="service-hero">
                <div class="service-hero__media reveal">
                    <img src="{{ $service->imageUrl() }}" alt="{{ $service->name }} prepared by Kings Enterprises" width="1184" height="880">
                </div>
                <div class="split__body reveal">
                    <span class="eyebrow">{{ $service->category_label ?: 'Kings Enterprises' }}</span>
                    <h2>{{ $service->name }}</h2>
                    <p>{{ $service->summary }}</p>

                    @if (! empty($service->audience))
                        <div class="chip-row">
                            @foreach ($service->audience as $audience)
                                <span class="chip">{{ $audience }}</span>
                            @endforeach
                        </div>
                    @endif

                    <div class="btn-row mt-md">
                        <a class="btn btn--gold" href="{{ $service->ctaUrl() }}">{{ $service->cta_label }}</a>
                        <a class="btn btn--outline" href="{{ $site->whatsappUrl(\App\Services\WhatsAppMessage::build(['service' => $service->name, 'organisation' => auth()->user()?->organisation])) }}" target="_blank" rel="noopener">
                            <x-icon name="whatsapp" />
                            WhatsApp Enquiry
                        </a>
                        @auth
                            <form method="POST" action="{{ route('account.favourites.toggle', $service) }}">
                                @csrf
                                <button class="btn btn--text" type="submit">
                                    {{ auth()->user()->favouriteServices()->whereKey($service->id)->exists() ? 'Remove from favourites' : 'Save to favourites' }}
                                </button>
                            </form>
                        @else
                            <a class="btn btn--text" href="{{ route('account.login') }}">Save to favourites</a>
                        @endauth
                    </div>
                    <p class="small mt-sm">No online prices are published. Our team prepares the quotation after reviewing your requirement.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="split" style="align-items:start">
                <div class="reveal">
                    <span class="eyebrow">What we make</span>
                    <h2>{{ $service->name }} at Kings Enterprises</h2>
                    @if ($service->body)
                        <div class="prose">
                            {!! nl2br(e($service->body)) !!}
                        </div>
                    @endif
                </div>

                @if (! empty($service->features))
                    <div class="reveal">
                        <ul class="feature-list" style="grid-template-columns: 1fr">
                            @foreach ($service->features as $feature)
                                <li>
                                    <x-icon name="check" />
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">How it works</span>
                <h2>From your requirement to the fitting.</h2>
            </div>

            <div class="process-grid">
                <div class="process-step reveal">
                    <span>01</span>
                    <h3>Share the requirement</h3>
                    <p>Use the quotation form or book a measurement appointment. Include quantity, roles or classes, and any fabric or design preference.</p>
                </div>
                <div class="process-step reveal">
                    <span>02</span>
                    <h3>Review with our team</h3>
                    <p>We review the details, confirm what is possible, and prepare the quotation from the business.</p>
                </div>
                <div class="process-step reveal">
                    <span>03</span>
                    <h3>Measure and fit</h3>
                    <p>Measurements are taken at the shop, or you can request an arrangement outside the shop. Outside arrangements need the approval of Kings Enterprises.</p>
                </div>
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="section section--warm">
            <div class="container">
                <div class="section-head reveal">
                    <span class="eyebrow">Also explore</span>
                    <h2>Other service categories</h2>
                </div>
                <div class="related-grid">
                    @foreach ($related as $item)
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
        <div class="cta-band__bg" style="background-image: url('{{ $service->imageUrl() }}')"></div>
        <div class="container">
            <div class="cta-band__inner">
                <div>
                    <span class="eyebrow">{{ $service->name }}</span>
                    <h2>LET'S CREATE YOUR PERFECT FIT.</h2>
                    <p>Send your requirement or book a measurement. Our team will review and confirm the details with you.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ $service->ctaUrl() }}">{{ $service->cta_label }}</a>
                    <a class="btn btn--outline-light" href="{{ route('contact') }}">Contact Us</a>
                </div>
            </div>
        </div>
    </section>
@endsection
