@extends('layouts.app')

@section('title', $product->name.' · '.$company['name'])
@section('description', Str::limit(strip_tags((string) $product->description), 150) ?: $product->name.' from the '.$company['legal_name'].' uniform collection.')

@php
    $photos = $product->photoUrls();
    $whatsappMessage = \App\Services\WhatsAppMessage::build([
        'service' => $product->name,
        'organisation' => $company['name'].' ('.$company['legal_name'].')',
    ]);
@endphp

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Petrol Pump Uniforms', 'url' => route('fuel.index')],
                ['label' => $company['name'], 'url' => route('fuel.show', $company['slug'])],
                ['label' => $product->name],
            ]])
            <h1>{{ $product->name }}</h1>
            <p>{{ $company['legal_name'] }} uniform collection</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="product-detail">
                <div class="product-detail__gallery">
                    <div class="product-detail__media" style="--fuel-brand: {{ $company['brand_colour'] }}; --fuel-accent: {{ $company['accent_colour'] }};">
                        @if ($photos)
                            <img id="productMainPhoto" src="{{ $photos[0] }}" alt="{{ $product->name }}" width="900" height="900">
                        @else
                            <span class="product-detail__placeholder">{{ $company['name'] }}</span>
                        @endif
                    </div>

                    @if (count($photos) > 1)
                        <div class="product-thumbs" role="group" aria-label="Product photos">
                            @foreach ($photos as $index => $url)
                                <button class="product-thumbs__item {{ $index === 0 ? 'is-active' : '' }}"
                                        type="button"
                                        data-photo="{{ $url }}"
                                        aria-label="Show photo {{ $index + 1 }}"
                                        @if ($index === 0) aria-current="true" @endif>
                                    <img src="{{ $url }}" alt="" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="product-detail__body">
                    <span class="fuel-product__category">
                        {{ $product->categoryLabel() }} · {{ $company['name'] }}
                        @if ($product->is_featured)
                            · Featured
                        @endif
                    </span>
                    <h2>{{ $product->name }}</h2>

                    @if ($product->description)
                        <div class="prose">{!! nl2br(e($product->description)) !!}</div>
                    @else
                        <p>Details for this product are being prepared. Contact our team for the fabric, size and quantity options.</p>
                    @endif

                    <dl class="product-specs">
                        @if ($product->fabric)
                            <div>
                                <dt>Fabric</dt>
                                <dd>{{ $product->fabric }}</dd>
                            </div>
                        @endif
                        @if (! empty($product->colours))
                            <div>
                                <dt>Colours</dt>
                                <dd>{{ implode(', ', $product->colours) }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt>Company</dt>
                            <dd>{{ $company['legal_name'] }}</dd>
                        </div>
                    </dl>

                    @if (! empty($product->sizes))
                        <h3 class="product-detail__label">Available sizes</h3>
                        <ul class="size-list size-list--lg" aria-label="Available sizes">
                            @foreach ($product->sizes as $size)
                                <li>{{ $size }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="small">Sizes for this product will be listed when the company confirms them.</p>
                    @endif

                    @if ($product->canBeOrdered())
                        <form class="product-buy" method="POST" action="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            <div class="product-buy__row">
                                @if (! empty($product->sizes))
                                    <div class="field">
                                        <label for="size">Size</label>
                                        <select class="select" id="size" name="size" required>
                                            @foreach ($product->sizes as $size)
                                                <option value="{{ $size }}">{{ $size }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="field">
                                    <label for="quantity">Quantity</label>
                                    <input class="input" type="number" id="quantity" name="quantity" value="1" min="1" max="99" required>
                                </div>
                            </div>

                            <div class="product-buy__foot">
                                <span class="product-buy__price">₹{{ number_format((float) $product->price, 2) }}</span>
                                <button class="btn btn--gold" type="submit">
                                    <x-icon name="cart" />
                                    Add to Cart
                                </button>
                            </div>
                        </form>
                    @elseif ($product->hasPrice())
                        <p class="small"><strong>Not available online right now.</strong> {{ $product->is_available ? 'This item is out of stock.' : 'This item is marked unavailable.' }} Send an enquiry and our team will help.</p>
                    @endif

                    <div class="btn-row mt-md">
                        <a class="btn {{ $product->hasPrice() ? 'btn--outline' : 'btn--gold' }}" href="{{ route('quotes.create', ['category' => 'corporate', 'service' => $company['slug']]) }}">Request a Quote</a>
                        <a class="btn btn--outline" href="{{ $site->whatsappUrl($whatsappMessage) }}" target="_blank" rel="noopener">
                            <x-icon name="whatsapp" />
                            Enquire on WhatsApp
                        </a>
                    </div>

                    <p class="small mt-sm">
                        @if ($product->hasPrice())
                            Price is for the garment. Delivery is shown at checkout. Need a bulk quantity or a different fabric? Request a quotation.
                        @else
                            No online prices are published. Our team confirms the amount after reviewing the quantity and requirement.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="section section--warm">
            <div class="container">
                <div class="section-head reveal">
                    <span class="eyebrow">More from {{ $company['name'] }}</span>
                    <h2>Other products in this collection.</h2>
                </div>

                <div class="fuel-products fuel-products--related">
                    @foreach ($related as $item)
                        <article class="fuel-product">
                            <a class="fuel-product__media" href="{{ route('fuel.product', [$company['slug'], $item]) }}" tabindex="-1" aria-hidden="true">
                                @if ($item->image_path)
                                    <img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}" loading="lazy">
                                @else
                                    <span class="fuel-product__placeholder">KE</span>
                                @endif
                            </a>
                            <div class="fuel-product__body">
                                <span class="fuel-product__category">{{ $item->categoryLabel() }}</span>
                                <h3><a href="{{ route('fuel.product', [$company['slug'], $item]) }}">{{ $item->name }}</a></h3>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        // Swap the main photo when a thumbnail is chosen.
        const mainPhoto = document.getElementById('productMainPhoto');
        document.querySelectorAll('.product-thumbs__item').forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                if (!mainPhoto) return;
                mainPhoto.src = thumb.dataset.photo;
                document.querySelectorAll('.product-thumbs__item').forEach(function (item) {
                    item.classList.remove('is-active');
                    item.removeAttribute('aria-current');
                });
                thumb.classList.add('is-active');
                thumb.setAttribute('aria-current', 'true');
            });
        });
    </script>
@endpush
