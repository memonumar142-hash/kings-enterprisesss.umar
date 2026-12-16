<article class="service-card service-card--premium reveal">
    <div class="service-card__media">
        <img src="{{ asset($line['banner_image']) }}" alt="{{ $line['banner_alt'] }}" loading="lazy" width="640" height="400">
        <span class="service-card__icon"><x-icon :name="$line['icon'] ?: 'scissors'" /></span>
    </div>
    <div class="service-card__body">
        <span class="service-card__eyebrow">{{ $line['category_label'] }} · Tailoring service</span>
        <h3>{{ $line['name'] }}</h3>
        <p>{{ $line['summary'] }}</p>
        <ul class="service-card__list">
            @foreach (array_slice($line['uniform_categories'], 0, 3) as $category)
                <li>{{ $category['name'] }}</li>
            @endforeach
        </ul>
        <div class="service-card__actions">
            <a class="btn btn--gold btn--sm" href="{{ route('services.show', $line['slug']) }}">Explore Service</a>
            <a class="btn btn--outline btn--sm" href="{{ route('enquiry.create', ['service' => $line['slug']]) }}">Request a Quote</a>
        </div>
    </div>
</article>
