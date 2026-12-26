@extends('layouts.app')

@section('title', 'Contact Us')
@section('description', 'Contact KINGS ENTERPRISES at Shop No. 234, 1st Floor, UNITAS Fashion Center, NIBM–Kondhwa Link Road, Kondhwa, Pune 411048. Call +91 9975165154 or email naved.kings5154@gmail.com.')

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>Contact Us</span>
            </nav>
            <h1>Contact Kings Enterprises</h1>
            <p>Call, email, message us on WhatsApp or visit the shop. For measurements, please book an appointment so the team can keep the time free.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            <div class="contact-grid">
                <div class="contact-card">
                    <span class="eyebrow">KINGS ENTERPRISES</span>
                    <h2>Visit our shop</h2>
                    <p>Our shop is inside UNITAS Fashion Center. Look for the Kings Enterprises crest at the shop entrance on the 1st Floor.</p>

                    <div class="shop-location">
                        <span class="shop-location__badge">{{ $site->shopNumber() }} &middot; {{ $site->floor() }}</span>
                        <address class="shop-location__address">
                            @foreach ($site->addressLines() as $line)
                                @if ($loop->first)
                                    <strong>{{ $line }}</strong><br>
                                @else
                                    {{ $line }}@if (! $loop->last)<br>@endif
                                @endif
                            @endforeach
                        </address>
                        <small>Enter UNITAS Fashion Center and go up to the 1st Floor. The Google map pin can stop at the building, so ask for Shop No. 234.</small>
                    </div>

                    <div class="shop-directions">
                        <a class="btn btn--gold btn--block" href="{{ $site->directionsUrl() }}" target="_blank" rel="noopener">
                            <x-icon name="map-pin" /> GET DIRECTIONS TO OUR SHOP
                        </a>
                    </div>

                    <div class="contact-list">
                        <div class="contact-list__item">
                            <span class="contact-list__icon"><x-icon name="phone" /></span>
                            <div class="contact-list__body">
                                <span>Phone</span>
                                <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>
                                <a href="{{ phone_tel($site->phoneSecondary()) }}">{{ $site->phoneSecondary() }}</a>
                            </div>
                        </div>

                        <div class="contact-list__item">
                            <span class="contact-list__icon"><x-icon name="mail" /></span>
                            <div class="contact-list__body">
                                <span>Email</span>
                                <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>
                            </div>
                        </div>

                        <div class="contact-list__item">
                            <span class="contact-list__icon"><x-icon name="clock" /></span>
                            <div class="contact-list__body">
                                <span>Opening hours</span>
                                @if ($site->openingHours())
                                    @foreach ($site->openingHours() as $row)
                                        <p>{{ $row['label'] }}: {{ $row['hours'] }}</p>
                                    @endforeach
                                @else
                                    <p>Opening hours are not published yet.</p>
                                    <small>Please call or WhatsApp before you travel to the shop.</small>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="contact-actions mt-md">
                        <a class="btn btn--gold btn--sm" href="{{ phone_tel($site->phonePrimary()) }}">
                            <x-icon name="phone" /> Call Us
                        </a>
                        <a class="btn btn--gold btn--sm" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener">
                            <x-icon name="whatsapp" /> WhatsApp Us
                        </a>
                        <a class="btn btn--outline-light btn--sm" href="mailto:{{ $site->email() }}">
                            <x-icon name="mail" /> Email Us
                        </a>
                        <a class="btn btn--outline-light btn--sm" href="{{ $site->directionsUrl() }}" target="_blank" rel="noopener">
                            <x-icon name="map-pin" /> Get Directions
                        </a>
                        <a class="btn btn--outline-light btn--sm" href="{{ route('enquiry.create') }}">Request a Quote</a>
                        <a class="btn btn--outline-light btn--sm" href="{{ route('appointments.create') }}">Book Appointment</a>
                    </div>
                </div>

                <div class="form-card">
                    @if (session('contact_sent'))
                        <div class="alert alert--success" role="status">
                            <x-icon name="check" />
                            <div>
                                <strong>Thank you. Your message has been sent.</strong>
                                Our team will get back to you. For an urgent requirement, please call
                                <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>.
                            </div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert--error" role="alert">
                            <x-icon name="alert" />
                            <div>
                                <strong>Please check the form.</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <span class="eyebrow">Send a message</span>
                    <h2>How can we help?</h2>
                    <p class="small">We use these details only to answer your message. See the <a href="{{ route('legal.privacy') }}">privacy policy</a>.</p>

                    <form method="POST" action="{{ route('contact.store') }}" data-loading>
                        @csrf
                        <div style="position:absolute;left:-9999px" aria-hidden="true">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="form-grid">
                            <div class="field @error('name') has-error @enderror">
                                <label for="name">Your name <span class="req">*</span></label>
                                <input class="input" type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name">
                                @error('name') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('email') has-error @enderror">
                                <label for="email">Email <span class="req">*</span></label>
                                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
                                @error('email') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('phone') has-error @enderror">
                                <label for="phone">Phone <span class="small">(optional)</span></label>
                                <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" autocomplete="tel">
                                @error('phone') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('subject') has-error @enderror">
                                <label for="subject">Subject <span class="small">(optional)</span></label>
                                <input class="input" type="text" id="subject" name="subject" value="{{ old('subject') }}" maxlength="150">
                                @error('subject') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field field--full @error('message') has-error @enderror">
                                <label for="message">Message <span class="req">*</span></label>
                                <textarea class="textarea" id="message" name="message" rows="5" required maxlength="3000">{{ old('message') }}</textarea>
                                @error('message') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="mt-md">
                            <button class="btn btn--navy" type="submit">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="map-frame" id="shop-map">
                <div class="map-frame__head">
                    <div>
                        <span class="eyebrow">Google Maps</span>
                        <strong>KINGS ENTERPRISES &mdash; Shop No. 234, 1st Floor, UNITAS Fashion Center</strong>
                        <p>NIBM–Kondhwa Link Road, Near Parge Lawns, Pargenagar, Kondhwa, Pune – 411048.</p>
                    </div>
                    <a class="btn btn--navy btn--sm" href="{{ $site->directionsUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="map-pin" /> Get Directions
                    </a>
                </div>
                <iframe
                    src="{{ $site->mapEmbedUrl() }}"
                    title="Google Map showing KINGS ENTERPRISES, Shop No. 234, 1st Floor, UNITAS Fashion Center, Kondhwa, Pune"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    allowfullscreen></iframe>
                <div class="map-frame__foot">
                    <p><strong>Finding the shop inside the building:</strong> enter UNITAS Fashion Center and go up to the 1st Floor. Our shop is Shop No. 234. The map pin can stop at the building, so look for the Kings Enterprises crest on the 1st Floor.</p>
                    <a class="map-link" href="{{ $site->mapsListingUrl() }}" target="_blank" rel="noopener">
                        Open the KINGS ENTERPRISES listing in Google Maps
                        <x-icon name="external" />
                    </a>
                </div>
            </div>

            <div class="section-head" style="margin-top:48px">
                <span class="eyebrow">Quick answers</span>
                <h2>Frequently asked questions.</h2>
                <p>Short answers about quotations, payments, appointments and collections.</p>
            </div>

            <div class="faq-list">
                <details class="faq-item" open>
                    <summary>How do I request a quotation?</summary>
                    <div class="faq-item__body">
                        <p>Use the quotation request form and share your organisation, contact details, product collection, estimated quantity and requirements. You receive a reference number. The team reviews the request and prepares the quotation personally.</p>
                        <a class="link-arrow" href="{{ route('enquiry.create') }}">Send a service enquiry <x-icon name="arrow-right" /></a>
                    </div>
                </details>
                <details class="faq-item">
                    <summary>Which uniform collections can I enquire about?</summary>
                    <div class="faq-item__body">
                        <p>HPCL, BPCL, IOCL, MNGL, winter collections, corporate uniforms, bulk orders and custom tailoring. Each enquiry keeps the selected collection and product name so the team can respond correctly.</p>
                    </div>
                </details>
                <details class="faq-item">
                    <summary>Are prices on the website final?</summary>
                    <div class="faq-item__body">
                        <p>No. Final prices depend on fabric, quantity, sizing and finishing. The team sends the confirmed quotation after reviewing your requirement. An enquiry is not a confirmed paid order.</p>
                    </div>
                </details>
                <details class="faq-item">
                    <summary>How can I pay for an order?</summary>
                    <div class="faq-item__body">
                        <p>Available payment methods are shown at checkout, including cash on delivery where offered and enabled online payment options. Kings Enterprises never asks for your UPI PIN, card number or bank password.</p>
                    </div>
                </details>
            </div>
            <p style="margin-top:16px"><a class="link-arrow" href="{{ route('faq') }}">Read all frequently asked questions <x-icon name="arrow-right" /></a></p>
        </div>
    </section>
@endsection
