@php
    /** One product card in a company catalogue. */
    $company = $company ?? null;
    $route = $company ? route('fuel.product', [$company['slug'], $product]) : '#';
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
            {{ $product->categoryLabel() }}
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
        <a class="link-arrow" href="{{ $route }}">
            View details
            <x-icon name="arrow-right" />
        </a>
    </div>
</article>
