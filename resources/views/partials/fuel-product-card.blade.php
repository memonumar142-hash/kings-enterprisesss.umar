@php
    /** One product card in a company catalogue. */
    $company = $company ?? null;
    $route = $company ? route('fuel.product', [$company['slug'], $product]) : '#';
    $companyName = $company['name'] ?? ($product->companyDetails()['name'] ?? null);
    $companySlug = $company['slug'] ?? $product->company;
    $enquiryCollection = $product->collection === 'winter' ? 'winter' : ($companySlug === 'indianoil' ? 'iocl' : $companySlug);
@endphp

<article class="fuel-product">
    <a class="fuel-product__media" href="{{ $route }}" tabindex="-1" aria-hidden="true">
        @if ($product->image_path)
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" width="640" height="480">
        @else
            <span class="fuel-product__placeholder">KE</span>
        @endif
    </a>
    <div class="fuel-product__body">
        <span class="fuel-product__category">
            @if ($companyName){{ $companyName }} · @endif{{ $product->categoryLabel() }}
            @if ($product->is_featured)
                · Featured
            @endif
        </span>
        <h3><a href="{{ $route }}">{{ $product->name }}</a></h3>
        @if ($product->short_description || $product->description)
            <p>{{ Str::limit($product->short_description ?: $product->description, 110) }}</p>
        @endif
        @if (! empty($product->sizes))
            <ul class="size-list" aria-label="Available sizes">
                @foreach ($product->sizes as $size)
                    <li>{{ $size }}</li>
                @endforeach
            </ul>
        @endif

        @if ($product->hasPrice())
            <div class="fuel-product__foot">
                <span class="fuel-product__price">{{ $product->formattedPrice() }}</span>

                @if ($product->canBeOrdered())
                    @if (! empty($product->sizes))
                        <a class="btn btn--gold btn--sm" href="{{ $route }}">Choose size</a>
                    @else
                        <form method="POST" action="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="quantity" value="1">
                            <button class="btn btn--gold btn--sm" type="submit">Add to Cart</button>
                        </form>
                    @endif
                @else
                    <span class="fuel-product__badge">{{ $product->is_available ? 'Out of stock' : 'Unavailable' }}</span>
                @endif
            </div>

            @if ($product->canBeOrdered() && $product->tracksStock() && $product->isLowStock())
                <span class="fuel-product__stock">Only {{ $product->stock_quantity }} left</span>
            @endif
        @endif

        <a class="link-arrow" href="{{ $route }}">
            View details
            <x-icon name="arrow-right" />
        </a>
        <a class="link-arrow" href="{{ route('quotes.create', ['category' => 'corporate', 'collection' => $enquiryCollection, 'product' => $product->name, 'company' => $companyName]) }}">
            Enquire about this product
            <x-icon name="arrow-right" />
        </a>
    </div>
</article>
