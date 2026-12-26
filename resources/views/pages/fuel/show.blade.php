@extends('layouts.app')

@section('title', $company['name'].' Uniform Collection')
@section('description', 'Uniform clothing collection for '.$company['legal_name'].' petrol pump teams, by Kings Enterprises, Pune.')

@php
    // Model photographs come from public/assets/collections/<COMPANY>/model/.
    $modelPhotos = \App\Support\CollectionMedia::modelPhotos($company['slug']);
    $winterPhotos = \App\Support\CollectionMedia::winterPhotos($company['slug']);
    $intro = $company['intro'] ?? null;
    $quoteUrl = route('quotes.create', ['category' => 'corporate', 'collection' => $company['slug'] === 'indianoil' ? 'iocl' : $company['slug'], 'service' => $company['slug'], 'product' => $company['name'].' uniforms']);
    $enquiryMessage = \App\Services\WhatsAppMessage::build([
        'service' => $company['name'].' uniform collection',
        'organisation' => $company['legal_name'],
    ]);
@endphp

@section('content')
    <section class="page-hero page-hero--company" style="--fuel-brand: {{ $company['brand_colour'] }}; --fuel-accent: {{ $company['accent_colour'] }};">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Petrol Pump Collections', 'url' => route('fuel.index')],
                ['label' => $company['name']],
            ]])

            <div class="company-hero">
                <div class="company-hero__logo">
                    <img src="{{ asset($company['logo']) }}" alt="{{ $company['legal_name'] }} logo" width="160" height="84" decoding="async">
                </div>
                <div class="company-hero__text">
                    <span class="eyebrow">{{ $company['legal_name'] }}</span>
                    <h1>{{ $company['name'] }} Uniforms</h1>
                    <p>
                        {{ $company['tagline'] }}.
                        @if (($company['product_count'] ?? 0) > 0)
                            {{ $company['product_count'] }} {{ Str::plural('product', $company['product_count']) }} in this collection.
                        @else
                            Tailored uniforms are made to order. Send your staff count and size list for a quotation.
                        @endif
                    </p>
                    <div class="company-hero__actions">
                        <a class="btn btn--gold btn--sm" href="{{ $quoteUrl }}">Request a Quote</a>
                        <a class="btn btn--outline-light btn--sm" href="{{ $site->whatsappUrl($enquiryMessage) }}" target="_blank" rel="noopener">
                            <x-icon name="whatsapp" />
                            WhatsApp Enquiry
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($intro || $modelPhotos)
        <section class="section section--white collection-intro">
            <div class="container">
                <div @class(['collection-intro__grid', 'collection-intro__grid--text-only' => empty($modelPhotos)])>
                    <div class="collection-intro__text reveal">
                        <span class="eyebrow">{{ $company['name'] }} uniform collection</span>
                        <h2>Uniforms for {{ $company['legal_name'] }} personnel.</h2>

                        @if ($intro)
                            <p class="collection-intro__lede">{{ $intro }}</p>
                        @endif

                        <ul class="collection-highlights">
                            <li>
                                <x-icon name="ruler" />
                                <span><strong>Made to measure</strong> Each staff member is measured for a neat fit.</span>
                            </li>
                            <li>
                                <x-icon name="users" />
                                <span><strong>Bulk orders</strong> Clear pricing for teams of every size.</span>
                            </li>
                            <li>
                                <x-icon name="setup" />
                                <span><strong>Repeat supply</strong> Easy reorders when new staff join.</span>
                            </li>
                        </ul>

                        <div class="btn-row mt-md">
                            <a class="btn btn--gold" href="{{ $quoteUrl }}">
                                Product enquiry
                            </a>
                            <a class="btn btn--outline" href="{{ $site->whatsappUrl($enquiryMessage) }}" target="_blank" rel="noopener">
                                <x-icon name="whatsapp" />
                                Enquire on WhatsApp
                            </a>
                        </div>
                    </div>

                    @if ($modelPhotos)
                        <div class="collection-intro__media reveal">
                            <figure class="model-showcase">
                                <button class="model-showcase__main"
                                        type="button"
                                        data-lightbox
                                        data-full="{{ $modelPhotos[0]['url'] }}"
                                        data-title="{{ $company['name'] }} uniform"
                                        data-caption="{{ $company['legal_name'] }} uniform collection by Kings Enterprises"
                                        aria-label="Open a larger view of this {{ $company['name'] }} uniform photograph">
                                    <img id="modelMainPhoto"
                                         src="{{ $modelPhotos[0]['url'] }}"
                                         alt="{{ $company['name'] }} uniform worn by a model"
                                         @if ($modelPhotos[0]['width']) width="{{ $modelPhotos[0]['width'] }}" height="{{ $modelPhotos[0]['height'] }}" @endif
                                         decoding="async">
                                    <span class="model-showcase__zoom">
                                        <x-icon name="search" />
                                        View larger image
                                    </span>
                                </button>

                                @if (count($modelPhotos) > 1)
                                    <div class="model-thumbs" role="group" aria-label="{{ $company['name'] }} model photographs">
                                        @foreach ($modelPhotos as $index => $photo)
                                            <button class="model-thumbs__item {{ $index === 0 ? 'is-active' : '' }}"
                                                    type="button"
                                                    data-model-thumb
                                                    data-photo="{{ $photo['url'] }}"
                                                    @if ($index === 0) aria-current="true" @endif
                                                    aria-label="Show model photograph {{ $index + 1 }}">
                                                <img src="{{ $photo['url'] }}" alt="" loading="lazy" decoding="async">
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </figure>
                            <p class="model-showcase__note small">Model photographs of the {{ $company['name'] }} uniform collection. Product details appear in the catalogue below.</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($winterProducts->isNotEmpty() || $winterPhotos)
        <section class="section section--warm collection-winter" id="winter-collection">
            <div class="container">
                <div class="section-head reveal">
                    <span class="eyebrow">{{ $company['name'] }} winter collection</span>
                    <h2>Winter wear for {{ $company['name'] }} teams.</h2>
                    <p>Jackets and warm clothing for cold mornings and night shifts. Open a picture for a larger view.</p>
                </div>

                @if ($winterProducts->isNotEmpty())
                    <div class="fuel-products">
                        @foreach ($winterProducts as $product)
                            @include('partials.fuel-product-card', ['product' => $product, 'company' => $company])
                        @endforeach
                    </div>
                @endif

                @if ($winterPhotos)
                <div class="winter-grid" style="margin-top: 24px">
                    @foreach ($winterPhotos as $index => $photo)
                        <button class="winter-grid__item"
                                type="button"
                                data-lightbox
                                data-full="{{ $photo['url'] }}"
                                data-title="{{ $company['name'] }} winter collection"
                                data-caption="Winter uniform photograph {{ $index + 1 }}"
                                aria-label="Open a larger view of winter photograph {{ $index + 1 }}">
                            <img src="{{ $photo['url'] }}"
                                 alt="{{ $company['name'] }} winter uniform worn by a model"
                                 @if ($photo['width']) width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" @endif
                                 loading="lazy"
                                 decoding="async">
                            <span class="winter-grid__zoom">
                                <x-icon name="search" />
                                View larger
                            </span>
                        </button>
                    @endforeach
                </div>
                @endif
            </div>
        </section>
    @endif

    <section class="section section--white">
        <div class="container">
            <div class="fuel-toolbar">
                <form class="fuel-search" method="GET" action="{{ route('fuel.show', $company['slug']) }}" role="search" data-loading-form>
                    <label class="visually-hidden" for="fuel-search-input">Search the {{ $company['name'] }} collection</label>
                    <input class="fuel-search__input" type="search" id="fuel-search-input" name="q" value="{{ $search }}" placeholder="Search this collection">
                    @if ($category !== '')
                        <input type="hidden" name="category" value="{{ $category }}">
                    @endif
                    <button class="btn btn--navy btn--sm" type="submit" data-loading-label="Searching…">
                        <x-icon name="search" />
                        Search
                    </button>
                </form>

                <p class="fuel-toolbar__count" aria-live="polite">
                    Showing {{ $products->count() }} of {{ $company['product_count'] ?? 0 }} {{ Str::plural('product', $company['product_count'] ?? 0) }}
                </p>
            </div>

            <div class="filter-bar" role="group" aria-label="Filter by clothing category">
                <a class="filter-chip {{ $category === '' ? 'is-active' : '' }}"
                   href="{{ route('fuel.show', array_filter(['company' => $company['slug'], 'q' => $search])) }}"
                   @if ($category === '') aria-current="true" @endif>
                    All clothing
                    <small>{{ $company['product_count'] ?? 0 }}</small>
                </a>
                @foreach (config('fuel_companies.product_categories') as $value => $label)
                    @if (($categoryCounts[$value] ?? 0) > 0)
                        <a class="filter-chip {{ $category === $value ? 'is-active' : '' }}"
                           href="{{ route('fuel.show', array_filter(['company' => $company['slug'], 'category' => $value, 'q' => $search])) }}"
                           @if ($category === $value) aria-current="true" @endif>
                            {{ $label }}
                            <small>{{ $categoryCounts[$value] }}</small>
                        </a>
                    @endif
                @endforeach
            </div>

            @if ($products->isEmpty() && $winterProducts->isEmpty())
                <div class="empty-collection reveal">
                    <div class="empty-collection__logo">
                        <img src="{{ asset($company['logo']) }}" alt="{{ $company['legal_name'] }} logo" width="160" height="84" loading="lazy" decoding="async">
                    </div>
                    @if ($search !== '' || $category !== '')
                        <h2>No items match this filter.</h2>
                        <p>Try a different word, or clear the filter to see the full {{ $company['name'] }} collection.</p>
                        <a class="btn btn--outline" href="{{ route('fuel.show', $company['slug']) }}">Clear filter</a>
                    @else
                        <span class="eyebrow">Collection in preparation</span>
                        <h2>New Collection Coming Soon</h2>
                        <p>The {{ $company['name'] }} clothing collection is being prepared. Uniform photographs, sizes and details will appear here once the company approves them.</p>
                        <p class="empty-collection__note">Need uniforms now? We tailor shirts, trousers, jackets and full uniform sets for petrol pump teams. Share your staff count, size list and company name for a quotation.</p>
                        <div class="btn-row empty-collection__actions">
                            <a class="btn btn--gold" href="{{ $quoteUrl }}">Request a Quote</a>
                            <a class="btn btn--outline" href="{{ $site->whatsappUrl($enquiryMessage) }}" target="_blank" rel="noopener">
                                <x-icon name="whatsapp" />
                                WhatsApp Enquiry
                            </a>
                            <a class="btn btn--outline" href="{{ phone_tel($site->phonePrimary()) }}">
                                <x-icon name="phone" />
                                Call Now
                            </a>
                        </div>
                        <a class="link-arrow empty-collection__link" href="{{ route('fuel.index') }}">
                            Browse other companies
                            <x-icon name="arrow-right" />
                        </a>
                    @endif
                </div>
            @elseif ($products->isNotEmpty())
                <div class="fuel-products" id="collection">
                    @foreach ($products as $product)
                        @include('partials.fuel-product-card', ['product' => $product, 'company' => $company])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Other companies</span>
                <h2>Switch to another collection.</h2>
                <p>Each company collection is independent. An item added here will not appear under another company.</p>
            </div>

            <div class="fuel-switcher">
                @foreach ($companies as $item)
                    <a class="fuel-switcher__item {{ $item['slug'] === $company['slug'] ? 'is-current' : '' }}"
                       href="{{ route('fuel.show', $item['slug']) }}"
                       style="--fuel-brand: {{ $item['brand_colour'] }};"
                       @if ($item['slug'] === $company['slug']) aria-current="page" @endif>
                        <img src="{{ asset($item['logo']) }}" alt="{{ $item['legal_name'] }} logo" loading="lazy" decoding="async">
                        <span>
                            <strong>{{ $item['name'] }}</strong>
                            <small>{{ $item['product_count'] > 0 ? $item['product_count'].' '.Str::plural('product', $item['product_count']) : 'Coming soon' }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    <div class="lightbox" id="lightbox" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Enlarged photograph">
        <button class="lightbox__backdrop" type="button" data-lightbox-close aria-label="Close image"></button>
        <figure class="lightbox__figure">
            <button class="lightbox__close" type="button" data-lightbox-close aria-label="Close image">
                <x-icon name="close" />
            </button>
            <img src="" alt="" data-lightbox-image>
            <figcaption class="lightbox__caption">
                <strong data-lightbox-title></strong>
                <span data-lightbox-caption></span>
            </figcaption>
        </figure>
    </div>
@endsection

@push('scripts')
    <script>
        // Swap the main model photograph when a thumbnail is chosen.
        (function () {
            const main = document.getElementById('modelMainPhoto');
            const trigger = main ? main.closest('[data-lightbox]') : null;
            const thumbs = document.querySelectorAll('[data-model-thumb]');

            thumbs.forEach(function (thumb) {
                thumb.addEventListener('click', function () {
                    if (!main || !trigger) return;
                    const url = thumb.dataset.photo;
                    main.src = url;
                    trigger.dataset.full = url;
                    thumbs.forEach(function (item) {
                        item.classList.remove('is-active');
                        item.removeAttribute('aria-current');
                    });
                    thumb.classList.add('is-active');
                    thumb.setAttribute('aria-current', 'true');
                });
            });
        })();

        // Show a loading state on the collection search.
        document.querySelectorAll('[data-loading-form]').forEach(function (form) {
            form.addEventListener('submit', function () {
                const button = form.querySelector('[data-loading-label]');
                if (!button) return;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                button.disabled = true;
            });
        });
    </script>
@endpush
