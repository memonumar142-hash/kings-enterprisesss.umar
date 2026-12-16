@extends('layouts.app')

@section('title', 'Service Enquiry')
@section('description', 'Send a uniform tailoring enquiry to Kings Enterprises for school, hotel, hospital or corporate uniforms. Share the service, number of people and preferred measurement appointment date.')

@php
    $selectedService = old('service_line', $preselectedLine['name'] ?? '');
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>Service Enquiry</span>
            </nav>
            <h1>Request a uniform tailoring enquiry.</h1>
            <p>Tell us about your school, hotel, hospital or organisation. Our team will review the requirement and contact you.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            @include('partials.quote-contact-panel', [
                'quoteContact' => $quoteContact,
                'formDescription' => 'Prefer to write in detail? Open the enquiry form below and share your name, organisation, phone number, email, service category, quantity, requirements and preferred measurement date.',
            ])

            <div class="booking-shell">
                <div class="form-card" id="quote-form">
                    @if ($errors->any())
                        <div class="alert alert--error" role="alert">
                            <x-icon name="alert" />
                            <div>
                                <strong>We could not send this enquiry. Please check the fields below.</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    @if ($preselectedLine)
                        <div class="alert alert--info" role="status">
                            <x-icon name="info" />
                            <div>
                                <strong>{{ $preselectedLine['name'] }}</strong>
                                You opened this form from the {{ $preselectedLine['name'] }} page. The service category is already selected for you.
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('enquiry.store') }}" data-loading id="serviceEnquiryForm">
                        @csrf
                        <input type="hidden" name="service_line" value="{{ $selectedService }}">

                        <div style="position:absolute;left:-9999px" aria-hidden="true">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="form-grid">
                            <div class="field @error('contact_person') has-error @enderror">
                                <label for="contact_person">Customer Full Name <span class="req">*</span></label>
                                <input class="input" type="text" id="contact_person" name="contact_person" value="{{ old('contact_person') }}" required maxlength="150" autocomplete="name" placeholder="Your full name">
                                @error('contact_person') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('organisation') has-error @enderror">
                                <label for="organisation">School / Hotel / Hospital / Organisation Name <span class="req">*</span></label>
                                <input class="input" type="text" id="organisation" name="organisation" value="{{ old('organisation') }}" required maxlength="150" autocomplete="organization" placeholder="Name of your school, hotel, hospital or organisation">
                                @error('organisation') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('phone') has-error @enderror">
                                <label for="phone">Contact Phone Number <span class="req">*</span></label>
                                <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" placeholder="+91 9975165154">
                                @error('phone') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('email') has-error @enderror">
                                <label for="email">Email Address <span class="req">*</span></label>
                                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" placeholder="you@example.com">
                                @error('email') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('category') has-error @enderror">
                                <label for="category">Select Service Category <span class="req">*</span></label>
                                <select class="select" id="category" name="category" required>
                                    <option value="">Select a service category</option>
                                    @foreach ($categories as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category', $preselectedCategory) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('category') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('quantity') has-error @enderror">
                                <label for="quantity">Approximate Number of People Requiring Uniforms <span class="req">*</span></label>
                                <input class="input" type="number" id="quantity" name="quantity" value="{{ old('quantity') }}" required min="1" max="100000" step="1" inputmode="numeric" placeholder="For example 120">
                                @error('quantity') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field field--full @error('requirements') has-error @enderror">
                                <label for="requirements">Uniform Requirements <span class="req">*</span></label>
                                <textarea class="textarea" id="requirements" name="requirements" rows="4" required maxlength="3000" placeholder="Roles or classes, garment types, colours, fabric preference and any design details.">{{ old('requirements') }}</textarea>
                                @error('requirements') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field field--full @error('additional_instructions') has-error @enderror">
                                <label for="additional_instructions">Additional Instructions <span class="small">(optional)</span></label>
                                <textarea class="textarea" id="additional_instructions" name="additional_instructions" rows="3" maxlength="3000" placeholder="Delivery location, preferred time to call or anything else we should know.">{{ old('additional_instructions') }}</textarea>
                                @error('additional_instructions') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field @error('preferred_measurement_date') has-error @enderror">
                                <label for="preferred_measurement_date">Preferred Measurement Appointment Date <span class="small">(optional)</span></label>
                                <input class="input" type="date" id="preferred_measurement_date" name="preferred_measurement_date" value="{{ old('preferred_measurement_date') }}" min="{{ now()->toDateString() }}">
                                <span class="small">Our team will contact you to confirm the measurement arrangement.</span>
                                @error('preferred_measurement_date') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <label class="check mt-md @error('consent') has-error @enderror">
                            <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                            <span>
                                I agree that Kings Enterprises may contact me about this enquiry, and I accept the
                                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">privacy policy</a>. <span class="req">*</span>
                            </span>
                        </label>
                        @error('consent') <p class="error-text mt-sm">{{ $message }}</p> @enderror

                        <div class="mt-md">
                            <button class="btn btn--gold" type="submit">Submit Enquiry</button>
                            <p class="small mt-sm">Your enquiry is saved in our system with a reference number. Our team reviews every enquiry and contacts you personally. No price is confirmed automatically.</p>
                        </div>
                    </form>
                </div>

                <aside class="booking-aside">
                    <h3>Talk to Kings Enterprises</h3>
                    <p>Prefer to speak directly? Use any of these contact options.</p>
                    <div class="aside-contact">
                        <a href="{{ phone_tel($site->phonePrimary()) }}"><x-icon name="phone" /> Call Now · {{ $site->phonePrimary() }}</a>
                        <a href="{{ phone_tel($site->phoneSecondary()) }}"><x-icon name="phone" /> Alternate · {{ $site->phoneSecondary() }}</a>
                        <a href="mailto:{{ $site->email() }}"><x-icon name="mail" /> Email Us · {{ $site->email() }}</a>
                        <a href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener"><x-icon name="whatsapp" /> WhatsApp Enquiry</a>
                    </div>
                    <h3 style="margin-top:28px">What happens next</h3>
                    <ul>
                        <li><x-icon name="check" /> Your enquiry is saved with a reference number.</li>
                        <li><x-icon name="check" /> The team reviews the service, quantity and requirements.</li>
                        <li><x-icon name="check" /> We contact you to discuss designs and specifications.</li>
                        <li><x-icon name="check" /> Measurements are coordinated after the details are agreed.</li>
                    </ul>
                    <p class="small">Address: {{ $site->address() }}</p>
                </aside>
            </div>
        </div>
    </section>
@endsection
