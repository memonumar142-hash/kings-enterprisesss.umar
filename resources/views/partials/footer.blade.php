@php
    $footerServices = collect([
        ['label' => 'School Uniforms', 'url' => route('services.school')],
        ['label' => 'Complete School Uniform Setup', 'url' => route('services.show', 'complete-school-uniform-setup')],
        ['label' => 'Corporate Staff Uniforms', 'url' => route('services.corporate')],
        ['label' => 'Hotel Staff Uniforms', 'url' => route('services.hotel')],
        ['label' => 'Hospital Staff Uniforms', 'url' => route('services.hospital')],
        ['label' => 'Custom Tailored Suits', 'url' => route('services.suits')],
        ['label' => 'Petrol Pump Uniforms', 'url' => route('fuel.index')],
    ]);

    $footerFuelCompanies = collect(config('fuel_companies.companies'))
        ->map(fn ($company, $slug) => ['label' => $company['name'], 'url' => route('fuel.show', $slug)]);
@endphp

<footer class="footer">
    <div class="container">
        <div class="footer__top">
            <div>
                @include('partials.brand')
                <p class="footer__about">
                    Custom tailoring, institutional uniforms and bespoke clothing for schools, hospitals, hotels,
                    corporate offices and individual customers in Pune.
                </p>
                <a class="btn btn--gold btn--sm" href="{{ route('appointments.create') }}">Book Measurement</a>
            </div>

            <div>
                <h4>Our Services</h4>
                <ul class="footer__links">
                    @foreach ($footerServices as $service)
                        <li><a href="{{ $service['url'] }}">{{ $service['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h4>Petrol Pump Uniforms</h4>
                <ul class="footer__links">
                    @foreach ($footerFuelCompanies as $company)
                        <li><a href="{{ $company['url'] }}">{{ $company['label'] }}</a></li>
                    @endforeach
                    <li><a href="{{ route('fuel.winter') }}">Winter Collection</a></li>
                </ul>
            </div>

            <div>
                <h4>Company</h4>
                <ul class="footer__links">
                    <li><a href="{{ route('about') }}">About Us</a></li>
                    <li><a href="{{ route('gallery') }}">Gallery</a></li>
                    <li><a href="{{ route('appointments.create') }}">Book Appointment</a></li>
                    <li><a href="{{ route('quotes.create') }}">Request a Quotation</a></li>
                    <li><a href="{{ route('cart.index') }}">Shopping Cart</a></li>
                    <li><a href="{{ route('track.index') }}">Track Order</a></li>
                    <li><a href="{{ route('contact') }}">Contact Us</a></li>
                    <li><a href="{{ route('legal.appointments') }}">Appointment Policy</a></li>
                </ul>
            </div>

            <div>
                <h4>Visit Our Shop</h4>
                <div class="footer__contact">
                    <a href="{{ $site->mapUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="map-pin" />
                        <span>{{ $site->address() }}</span>
                    </a>
                    <a href="{{ phone_tel($site->phonePrimary()) }}">
                        <x-icon name="phone" />
                        <span>{{ $site->phonePrimary() }}</span>
                    </a>
                    <a href="{{ phone_tel($site->phoneSecondary()) }}">
                        <x-icon name="phone" />
                        <span>{{ $site->phoneSecondary() }}</span>
                    </a>
                    <a href="mailto:{{ $site->email() }}">
                        <x-icon name="mail" />
                        <span>{{ $site->email() }}</span>
                    </a>
                    <a href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="whatsapp" />
                        <span>Chat on WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="footer__bottom">
            <span>&copy; {{ date('Y') }} Kings Enterprises. All rights reserved.</span>
            <div class="footer__legal">
                <a href="{{ route('legal.privacy') }}">Privacy Policy</a>
                <a href="{{ route('legal.terms') }}">Terms &amp; Conditions</a>
                <a href="{{ route('legal.appointments') }}">Appointment Policy</a>
                <a class="footer__staff" href="{{ route('admin.login') }}">Staff Login</a>
            </div>
        </div>
    </div>
</footer>
