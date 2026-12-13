<article class="service-card reveal">
    <div class="service-card__media">
        <img src="{{ $service->imageUrl() }}" alt="{{ $service->name }} by Kings Enterprises" loading="lazy" width="640" height="400">
        <span class="service-card__icon"><x-icon :name="$service->icon ?: 'scissors'" /></span>
    </div>
    <div class="service-card__body">
        <span class="service-card__eyebrow">{{ $service->category_label ?: 'Service' }}</span>
        <h3>{{ $service->name }}</h3>
        <p>{{ $service->summary }}</p>
        @if (! empty($service->features))
            <ul class="service-card__list">
                @foreach (array_slice($service->features, 0, 3) as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>
        @endif
        <div class="service-card__foot">
            <a class="link-arrow" href="{{ route('services.show', $service) }}">
                Explore service
                <x-icon name="arrow-right" />
            </a>
        </div>
    </div>
</article>
