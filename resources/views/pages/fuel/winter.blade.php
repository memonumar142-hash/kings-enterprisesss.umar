@extends('layouts.app')

@section('title', 'Winter Collection')
@section('description', 'Winter uniform collection for HPCL, BPCL, IndianOil and MNGL teams. Padded jackets, hooded jackets and insulated workwear by Kings Enterprises, Pune.')

@section('content')
    <section class="page-hero page-hero--fuel">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Petrol Pump Uniforms', 'url' => route('fuel.index')],
                ['label' => 'Winter Collection'],
            ]])
            <h1>Winter Collection</h1>
            <p>Cold-morning and night-shift clothing for forecourt teams. Every company keeps its own winter range, so an item added for one company never appears under another.</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="section-head reveal">
                <span class="eyebrow">Winter wear by company</span>
                <h2>Warm clothing, kept with the correct company.</h2>
                <p>Padded jackets, hooded jackets and insulated workwear. Open a company to see its full catalogue, or ask the team for the items that are currently available.</p>
            </div>

            @foreach ($companies as $company)
                @php($items = $products->get($company['slug'], collect()))

                <div class="winter-company" @if ($loop->first) id="winter" @endif>
                    <div class="winter-company__head">
                        <div class="winter-company__brand">
                            <img src="{{ asset($company['logo']) }}" alt="{{ $company['legal_name'] }} logo" loading="lazy">
                            <div>
                                <span class="eyebrow">{{ $company['legal_name'] }}</span>
                                <h2>{{ $company['name'] }} Winter Collection</h2>
                            </div>
                        </div>

                        <a class="link-arrow" href="{{ route('fuel.show', $company['slug']) }}#winter-collection">
                            Open the {{ $company['name'] }} collection
                            <x-icon name="arrow-right" />
                        </a>
                    </div>

                    @if ($items->isNotEmpty())
                        <div class="fuel-products">
                            @foreach ($items as $product)
                                @include('partials.fuel-product-card', ['product' => $product, 'company' => $company])
                            @endforeach
                        </div>
                    @else
                        <p class="winter-company__empty">
                            The {{ $company['name'] }} winter range is being prepared. Photographs and details appear once the company approves them.
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <section class="cta-band">
        <div class="cta-band__bg" style="background-image: url('{{ asset('assets/images/hero-atelier.jpg') }}')"></div>
        <div class="container">
            <div class="cta-band__inner">
                <div>
                    <span class="eyebrow">Winter orders</span>
                    <h2>NEED WINTER UNIFORMS FOR YOUR TEAM?</h2>
                    <p>Send the company, staff count and the garments you need. Our team will confirm the details and prepare the quotation.</p>
                </div>
                <div class="cta-band__actions">
                    <a class="btn btn--gold" href="{{ route('quotes.create', ['category' => 'corporate', 'collection' => 'winter', 'product' => 'Winter collection']) }}">Request a Quote</a>
                    <a class="btn btn--outline-light" href="{{ route('contact') }}">Talk to the team</a>
                </div>
            </div>
        </div>
    </section>
@endsection
