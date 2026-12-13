@extends('layouts.app')

@section('title', 'Gallery')
@section('description', 'Examples of school uniforms, corporate uniforms, hotel uniforms, hospital uniforms, tailored suits and tailoring work from Kings Enterprises, Pune.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>Gallery</span>
            </nav>
            <h1>Gallery</h1>
            <p>{{ $site->galleryNote() }}</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="filter-bar" role="group" aria-label="Filter gallery by category">
                <a class="filter-chip {{ $activeCategory ? '' : 'is-active' }}" href="{{ route('gallery') }}">
                    All work
                    <small>{{ $counts->sum() }}</small>
                </a>
                @foreach ($categories as $category)
                    <a class="filter-chip {{ $activeCategory === $category ? 'is-active' : '' }}"
                       href="{{ route('gallery', ['category' => $category]) }}">
                        {{ $category }}
                        <small>{{ $counts[$category] ?? 0 }}</small>
                    </a>
                @endforeach
            </div>

            @if ($items->isEmpty())
                <div class="alert alert--info">
                    <x-icon name="info" />
                    <div>
                        No images are published in this category yet. Please <a href="{{ route('contact') }}">contact us</a> and our team will share the relevant work.
                    </div>
                </div>
            @else
                <div class="gallery-grid">
                    @foreach ($items as $item)
                        <button class="gallery-card"
                                type="button"
                                data-lightbox
                                data-full="{{ $item->imageUrl() }}"
                                data-title="{{ $item->title }}"
                                data-caption="{{ $item->caption }}"
                                aria-label="Enlarge image: {{ $item->title }}">
                            <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" loading="lazy">
                            <span class="gallery-card__caption">
                                <span>{{ $item->category }}</span>
                                <strong>{{ $item->title }}</strong>
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="mt-lg btn-row">
                <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book an Appointment</a>
                <a class="btn btn--outline" href="{{ route('quotes.create') }}">Request a Quotation</a>
            </div>
        </div>
    </section>

    <div class="lightbox" id="lightbox" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Gallery image">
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
