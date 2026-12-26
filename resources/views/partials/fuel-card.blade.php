<article class="fuel-card" style="--fuel-brand: {{ $entry['brand_colour'] }}; --fuel-accent: {{ $entry['accent_colour'] }};" data-tilt>
    @if (! empty($entry['cover_image']))
        <div class="fuel-card__media">
            <img src="{{ $entry['cover_image'] }}" alt="{{ $entry['label'] }} uniform photo" loading="lazy" decoding="async">
        </div>
    @endif

    <div class="fuel-card__top">
        <div class="fuel-card__logo">
            <img src="{{ asset($entry['logo']) }}"
                 alt="{{ $entry['legal_name'] }} logo"
                 width="160" height="84"
                 loading="lazy" decoding="async">
        </div>
        @if (! empty($entry['note']))
            <span class="fuel-card__note">{{ $entry['note'] }}</span>
        @endif
    </div>

    <div class="fuel-card__body">
        <span class="fuel-card__legal">{{ $entry['legal_name'] }}</span>
        <h3><span class="fuel-card__brandline" aria-hidden="true"></span>{{ $entry['label'] }}</h3>
        <p>{{ $entry['description'] }}</p>

        <span @class(['fuel-card__count', 'fuel-card__count--live' => $entry['product_count'] > 0])>
            <span class="fuel-card__dot" aria-hidden="true"></span>
            @if ($entry['product_count'] > 0)
                {{ $entry['product_count'] }} {{ Str::plural('product', $entry['product_count']) }} in the collection
            @else
                New collection coming soon
            @endif
        </span>

        <a class="btn btn--outline fuel-card__cta"
           href="{{ $entry['url'] }}"
           aria-label="Explore the {{ $entry['label'] }} uniform collection">
            {{ $entry['cta'] ?? 'Explore Collection' }}
            <x-icon name="arrow-right" />
        </a>
    </div>
</article>
