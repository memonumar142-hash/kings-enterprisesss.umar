@php
    $footerServices = collect([
        ['label' => 'School Uniform Tailoring', 'url' => route('services.school')],
        ['label' => 'Hotel Staff Uniform Tailoring', 'url' => route('services.hotel')],
        ['label' => 'Hospital Staff Uniform Tailoring', 'url' => route('services.hospital')],
        ['label' => 'Corporate Staff Uniforms', 'url' => route('services.corporate')],
        ['label' => 'Custom Tailored Suits', 'url' => route('services.suits')],
        ['label' => 'Petrol Pump Uniforms', 'url' => route('fuel.index')],
    ]);

    $footerFuelCompanies = collect(config('fuel_companies.companies'))
        ->map(fn ($company, $slug) => ['label' => $company['name'], 'url' => route('fuel.show', $slug), 'logo' => $company['logo']]);

    $footerAddressLines = $site->addressLines();
    $footerAddressRest = implode(', ', array_slice($footerAddressLines, 1));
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
                        <li>
                            <a class="footer__fuel-link" href="{{ $company['url'] }}">
                                <img src="{{ asset($company['logo']) }}" alt="" width="34" height="22" loading="lazy" decoding="async">
                                <span>{{ $company['label'] }}</span>
                            </a>
                        </li>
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
                    <li><a href="{{ route('enquiry.create') }}">Service Enquiry</a></li>
                    <li><a href="{{ route('quotes.create') }}">Request a Quotation</a></li>
                    <li><a href="{{ route('track.index') }}">Track Order</a></li>
                    <li><a href="{{ route('faq') }}">FAQ</a></li>
                    <li><a href="{{ route('contact') }}">Contact Us</a></li>
                    <li><a href="{{ route('legal.appointments') }}">Appointment Policy</a></li>
                </ul>
            </div>

            <div>
                <h4>Visit Our Shop</h4>
                <div class="footer__contact">
                    <a href="{{ $site->directionsUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="map-pin" />
                        <div class="footer__address">
                            <strong class="footer__shop-no">{{ $footerAddressLines[0] ?? $site->address() }}</strong>
                            @if ($footerAddressRest !== '')
                                <div class="footer__shop-rest">{{ $footerAddressRest }}</div>
                            @endif
                        </div>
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
                        <span>WhatsApp Enquiry</span>
                    </a>
                </div>
                <div class="btn-row" style="margin-top:16px">
                    <a class="btn btn--gold btn--sm" href="{{ $site->directionsUrl() }}" target="_blank" rel="noopener"><x-icon name="map-pin" /> Get Directions</a>
                    <a class="btn btn--outline-light btn--sm" href="{{ phone_tel($site->phonePrimary()) }}"><x-icon name="phone" /> Call Now</a>
                    <a class="btn btn--outline-light btn--sm" href="mailto:{{ $site->email() }}"><x-icon name="mail" /> Email Us</a>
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
