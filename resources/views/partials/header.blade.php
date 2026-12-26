@php
    $currentPath = '/'.ltrim(request()->path(), '/');
    $fuelChildren = collect(config('fuel_companies.display_order'))
        ->map(function (array $row) {
            $company = config('fuel_companies.companies.'.$row['company']);

            return [
                'label' => $row['label'] ?? $company['name'],
                'url' => route('fuel.show', $company['slug']),
                'logo' => $company['logo'],
            ];
        })
        ->all();
    $navLinks = [
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'About Us', 'url' => route('about')],
        ['label' => 'Our Services', 'url' => route('services.index')],
        [
            'label' => 'Petrol Pump Uniforms',
            'url' => route('fuel.index'),
            'active_pattern' => 'fuel.*',
            'children' => $fuelChildren,
        ],
        ['label' => 'Winter Collection', 'url' => route('fuel.winter')],
        ['label' => 'School Uniforms', 'url' => route('services.school')],
        ['label' => 'Corporate Uniforms', 'url' => route('services.corporate')],
        ['label' => 'Hotel Uniforms', 'url' => route('services.hotel')],
        ['label' => 'Hospital Uniforms', 'url' => route('services.hospital')],
        ['label' => 'Custom Suits', 'url' => route('services.suits')],
        ['label' => 'Gallery', 'url' => route('gallery')],
        ['label' => 'Book Appointment', 'url' => route('appointments.create')],
        ['label' => 'Contact Us', 'url' => route('contact')],
    ];
    $isActive = fn (string $url) => rtrim(parse_url($url, PHP_URL_PATH), '/') === rtrim($currentPath, '/');
    $cartCount = app(\App\Services\Cart::class)->count();
@endphp

<header class="site-header">
    <div class="topbar">
        <div class="container topbar__inner">
            <div class="topbar__contact">
                <a href="{{ phone_tel($site->phonePrimary()) }}">
                    <x-icon name="phone" />
                    {{ $site->phonePrimary() }}
                </a>
                <a href="mailto:{{ $site->email() }}">
                    <x-icon name="mail" />
                    {{ $site->email() }}
                </a>
            </div>
            <div class="topbar__note">Shop No. 234, 1st Floor, UNITAS Fashion Center, Kondhwa · Measurements by appointment</div>
        </div>
    </div>

    <div class="masthead">
        <div class="container masthead__inner">
            @include('partials.brand')

            <div class="masthead__actions">
                <a class="masthead__call" href="{{ phone_tel($site->phonePrimary()) }}">
                    <span>Speak to us</span>
                    <strong>{{ $site->phonePrimary() }}</strong>
                </a>
                <a class="masthead__quick masthead__quick--call" href="{{ phone_tel($site->phonePrimary()) }}" aria-label="Call Kings Enterprises at {{ $site->phonePrimary() }}">
                    <x-icon name="phone" />
                </a>
                <a class="masthead__quick masthead__quick--wa" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener" aria-label="Chat with Kings Enterprises on WhatsApp">
                    <x-icon name="whatsapp" />
                </a>
                <a class="masthead__cart" href="{{ route('cart.index') }}" aria-label="Shopping cart with {{ $cartCount }} {{ Str::plural('item', $cartCount) }}">
                    <x-icon name="cart" />
                    <span class="masthead__cart-count">{{ $cartCount }}</span>
                </a>
                <a class="btn btn--gold btn--sm masthead__quote" href="{{ route('enquiry.create') }}">Request a Quote</a>
                <button class="nav-toggle" type="button" data-menu-open aria-label="Open menu" aria-controls="mobileMenu" aria-expanded="false">
                    <x-icon name="menu" />
                </button>
            </div>
        </div>
    </div>

    <nav class="navbar" aria-label="Main navigation">
        <div class="container navbar__inner">
            <ul class="nav-list">
                @foreach ($navLinks as $link)
                    @php
                        $linkActive = $isActive($link['url']) || (! empty($link['active_pattern']) && request()->routeIs($link['active_pattern']));
                    @endphp
                    <li @class(['nav-item', 'nav-item--has-children' => ! empty($link['children'])])>
                        <a href="{{ $link['url'] }}" @class(['is-active' => $linkActive]) @if ($linkActive) aria-current="page" @endif>
                            {{ $link['label'] }}
                            @if (! empty($link['children']))
                                <x-icon name="chevron-down" class="nav-caret" />
                            @endif
                        </a>

                        @if (! empty($link['children']))
                            <ul class="nav-dropdown" aria-label="{{ $link['label'] }}">
                                @foreach ($link['children'] as $child)
                                    <li>
                                        <a href="{{ $child['url'] }}">
                                            @if (! empty($child['logo']))
                                                <img src="{{ asset($child['logo']) }}" alt="" width="34" height="22" loading="lazy" decoding="async">
                                            @endif
                                            <span>{{ $child['label'] }}</span>
                                            @if (! empty($child['note']))
                                                <small>{{ $child['note'] }}</small>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>
</header>

<div class="mobile-menu" id="mobileMenu" aria-hidden="true">
    <button class="mobile-menu__backdrop" type="button" data-menu-dismiss aria-label="Close menu"></button>
    <div class="mobile-menu__panel" role="dialog" aria-modal="true" aria-label="Site menu">
        <div class="mobile-menu__head">
            @include('partials.brand')
            <button class="mobile-menu__close" type="button" data-menu-close aria-label="Close menu">
                <x-icon name="close" />
            </button>
        </div>

        <nav class="mobile-menu__nav" aria-label="Mobile navigation">
            @foreach ($navLinks as $link)
                <a href="{{ $link['url'] }}" @class(['is-active' => $isActive($link['url'])])>
                    {{ $link['label'] }}
                    <x-icon name="chevron-right" />
                </a>
                @if (! empty($link['children']))
                    <div class="mobile-menu__sub">
                        @foreach ($link['children'] as $child)
                            <a href="{{ $child['url'] }}">
                                @if (! empty($child['logo']))
                                    <img src="{{ asset($child['logo']) }}" alt="" width="34" height="22" loading="lazy" decoding="async">
                                @endif
                                <span>{{ $child['label'] }}</span>
                                @if (! empty($child['note']))
                                    <small>{{ $child['note'] }}</small>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="mobile-menu__foot">
            <a class="btn btn--gold btn--block" href="{{ route('enquiry.create') }}">Request a Quote</a>
            <a class="btn btn--outline btn--block" href="{{ route('appointments.create') }}">Book Measurement</a>
            <a class="btn btn--outline btn--block" href="{{ route('cart.index') }}">
                <x-icon name="cart" />
                Shopping Cart ({{ $cartCount }})
            </a>
            <a class="btn btn--whatsapp btn--block" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener">
                <x-icon name="whatsapp" />
                WhatsApp Enquiry
            </a>
            <div class="mobile-menu__contact">
                <a href="{{ phone_tel($site->phonePrimary()) }}"><x-icon name="phone" /> {{ $site->phonePrimary() }}</a>
                <a href="{{ phone_tel($site->phoneSecondary()) }}"><x-icon name="phone" /> {{ $site->phoneSecondary() }}</a>
                <a href="mailto:{{ $site->email() }}"><x-icon name="mail" /> {{ $site->email() }}</a>
            </div>
        </div>
    </div>
</div>
