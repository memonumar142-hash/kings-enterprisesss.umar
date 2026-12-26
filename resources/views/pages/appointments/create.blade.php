@extends('layouts.app')

@section('title', 'Book a Measurement Appointment')
@section('description', 'Book a school uniform, corporate, hotel, hospital or custom suit measurement appointment with Kings Enterprises, Kondhwa Khurd, Pune. Requests are confirmed by our team.')
@section('robots', 'index, follow')

@php
    $lastDate = ! empty($calendar) ? end($calendar)['date'] : now()->toDateString();
    $selectedDate = old('appointment_date', '');
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Home</a>
                <x-icon name="chevron-right" />
                <span>Book Appointment</span>
            </nav>
            <h1>Book a measurement appointment.</h1>
            <p>Choose a service and an open time slot. Our team reviews every request and confirms it before the appointment is final.</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container">
            @if ($errors->any())
                <div class="alert alert--error" role="alert">
                    <x-icon name="alert" />
                    <div>
                        <strong>We could not save this request. Please check the highlighted fields.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if (empty($calendar))
                <div class="alert alert--info">
                    <x-icon name="info" />
                    <div>
                        No appointment dates are open right now. Please <a href="{{ route('contact') }}">contact us</a> or call
                        <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a> to arrange a measurement.
                    </div>
                </div>
            @endif

            <div class="booking-shell">
                <div class="form-card">
                    <div class="wizard-steps" aria-hidden="true">
                        <div class="wizard-step is-active"><span>1</span> Service</div>
                        <div class="wizard-step"><span>2</span> Your details</div>
                        <div class="wizard-step"><span>3</span> Date &amp; time</div>
                        <div class="wizard-step"><span>4</span> Review</div>
                    </div>

                    <form id="bookingForm" method="POST" action="{{ route('appointments.store') }}" data-loading>
                        @csrf

                        <div class="booking-step is-active" data-step="0">
                            <div class="step-title">
                                <span>01</span>
                                <h2>Select your service</h2>
                            </div>
                            <p class="step-intro">Choose the measurement or consultation that matches your requirement.</p>

                            <div class="option-grid">
                                @foreach ($serviceOptions as $option)
                                    <label class="option-card">
                                        <input type="radio" name="service" value="{{ $option['slug'] }}"
                                               @checked(old('service', $preselected) === $option['slug']) required>
                                        <span class="option-card__mark"></span>
                                        <span class="option-card__text">
                                            <strong>{{ $option['label'] }}</strong>
                                            <small>{{ $option['detail'] }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('service')
                                <p class="error-text mt-sm">{{ $message }}</p>
                            @enderror

                            <div class="wizard-nav">
                                <span></span>
                                <button class="btn btn--navy" type="button" data-step-next>
                                    Continue
                                    <x-icon name="arrow-right" />
                                </button>
                            </div>
                        </div>

                        <div class="booking-step" data-step="1">
                            <div class="step-title">
                                <span>02</span>
                                <h2>Your details</h2>
                            </div>
                            <p class="step-intro">We use these details only to manage this appointment and your enquiry.</p>

                            <div class="form-grid">
                                <div class="field @error('name') has-error @enderror">
                                    <label for="name">Full name <span class="req">*</span></label>
                                    <input class="input" type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name">
                                    @error('name') <span class="error-text">{{ $message }}</span> @enderror
                                </div>

                                <div class="field @error('phone') has-error @enderror">
                                    <label for="phone">Mobile number <span class="req">*</span></label>
                                    <input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" placeholder="+91 99751 65154">
                                    @error('phone') <span class="error-text">{{ $message }}</span> @enderror
                                </div>

                                <div class="field @error('email') has-error @enderror">
                                    <label for="email">Email address <span class="small">(optional)</span></label>
                                    <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="email">
                                    @error('email') <span class="error-text">{{ $message }}</span> @enderror
                                </div>

                                <div class="field @error('organisation') has-error @enderror">
                                    <label for="organisation">Organisation name <span class="small">(optional)</span></label>
                                    <input class="input" type="text" id="organisation" name="organisation" value="{{ old('organisation') }}" maxlength="150" autocomplete="organization">
                                    @error('organisation') <span class="error-text">{{ $message }}</span> @enderror
                                </div>

                                <div class="field @error('people_count') has-error @enderror">
                                    <label for="people_count">Number of people requiring measurement <span class="req">*</span></label>
                                    <input class="input" type="number" id="people_count" name="people_count" value="{{ old('people_count', 1) }}" min="1" max="500" step="1" required inputmode="numeric">
                                    @error('people_count') <span class="error-text">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="wizard-nav">
                                <button class="btn btn--outline" type="button" data-step-prev>Back</button>
                                <button class="btn btn--navy" type="button" data-step-next>
                                    Continue
                                    <x-icon name="arrow-right" />
                                </button>
                            </div>
                        </div>

                        <div class="booking-step" data-step="2">
                            <div class="step-title">
                                <span>03</span>
                                <h2>Choose a date and time</h2>
                            </div>
                            <p class="step-intro">Only the dates and slots opened by our team are shown. A slot holds one appointment.</p>

                            <div class="field @error('appointment_date') has-error @enderror">
                                <label for="appointment_date">Appointment date <span class="req">*</span></label>
                                <input class="input" type="date" id="appointment_date" name="appointment_date"
                                       value="{{ $selectedDate }}" min="{{ now()->toDateString() }}" max="{{ $lastDate }}"
                                       required>
                                @error('appointment_date') <span class="error-text">{{ $message }}</span> @enderror
                                <span class="hint">Times are shown in India Standard Time (Asia/Kolkata).</span>
                            </div>

                            <div class="date-strip" id="dateStrip" aria-label="Open appointment dates"></div>

                            <div class="field @error('time_slot_id') has-error @enderror">
                                <span class="field-label">Available time slot <span class="req">*</span></span>
                                <div class="slot-grid" id="slotGrid" data-selected="{{ old('time_slot_id') }}">
                                    <div class="slot-empty">Select a date to see the available times.</div>
                                </div>
                                @error('time_slot_id') <span class="error-text">{{ $message }}</span> @enderror
                                <noscript>
                                    <span class="hint">Enable JavaScript to load the available time slots, or call us to book.</span>
                                </noscript>
                            </div>

                            <div class="field mt-md @error('appointment_type') has-error @enderror">
                                <span class="field-label">Appointment type <span class="req">*</span></span>
                                <div class="option-grid">
                                    @foreach ($appointmentTypes as $value => $label)
                                        <label class="option-card">
                                            <input type="radio" name="appointment_type" value="{{ $value }}"
                                                   @checked(old('appointment_type') === $value) required>
                                            <span class="option-card__mark"></span>
                                            <span class="option-card__text">
                                                <strong>{{ $value === 'shop' ? 'Visit the shop' : 'Measurement outside the shop' }}</strong>
                                                <small>
                                                    {{ $value === 'shop'
                                                        ? 'Come to our shop at Shop No. 234, 1st Floor, UNITAS Fashion Center, Kondhwa, Pune.'
                                                        : 'A request only. Outside visits need the approval of Kings Enterprises.' }}
                                                </small>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('appointment_type') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="field mt-md @error('notes') has-error @enderror">
                                <label for="notes">Additional requirements <span class="small">(optional)</span></label>
                                <textarea class="textarea" id="notes" name="notes" maxlength="2000" rows="4"
                                          placeholder="Classes or roles, fabric preference, existing uniform, or any other detail.">{{ old('notes') }}</textarea>
                                @error('notes') <span class="error-text">{{ $message }}</span> @enderror
                            </div>

                            <div class="wizard-nav">
                                <button class="btn btn--outline" type="button" data-step-prev>Back</button>
                                <button class="btn btn--navy" type="button" data-step-next>
                                    Review request
                                    <x-icon name="arrow-right" />
                                </button>
                            </div>
                        </div>

                        <div class="booking-step" data-step="3">
                            <div class="step-title">
                                <span>04</span>
                                <h2>Review and submit</h2>
                            </div>
                            <p class="step-intro">Check the details below. You will receive a booking reference after you submit.</p>

                            <div class="review-list" id="reviewList">
                                <div class="review-row">
                                    <dt>Summary</dt>
                                    <dd>Your selected details will appear here.</dd>
                                </div>
                            </div>

                            <label class="check @error('consent') has-error @enderror">
                                <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                                <span>
                                    I understand that this is a request. Kings Enterprises will confirm the appointment,
                                    and I accept the <a href="{{ route('legal.appointments') }}" target="_blank" rel="noopener">appointment policy</a>
                                    and <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">privacy policy</a>.
                                </span>
                            </label>
                            @error('consent') <p class="error-text mt-sm">{{ $message }}</p> @enderror

                            <div class="wizard-nav">
                                <button class="btn btn--outline" type="button" data-step-prev>Back</button>
                                <button class="btn btn--gold" type="submit">Submit Appointment Request</button>
                            </div>
                        </div>
                    </form>
                </div>

                <aside class="booking-aside">
                    <h3>Before you book</h3>
                    <p>Appointments are reviewed by our team. The slot is held while we confirm it with you.</p>
                    <ul>
                        <li><x-icon name="check" /> Bring the student, staff member or person to be measured.</li>
                        <li><x-icon name="check" /> Bring any existing uniform or fabric reference.</li>
                        <li><x-icon name="check" /> Outside-shop visits are requests and need business approval.</li>
                        <li><x-icon name="check" /> We never quote prices online. Quotations come from the team.</li>
                    </ul>
                    <div class="aside-contact">
                        <a href="{{ phone_tel($site->phonePrimary()) }}"><x-icon name="phone" /> {{ $site->phonePrimary() }}</a>
                        <a href="{{ phone_tel($site->phoneSecondary()) }}"><x-icon name="phone" /> {{ $site->phoneSecondary() }}</a>
                        <a href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener"><x-icon name="whatsapp" /> WhatsApp us</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <script type="application/json" id="bookingCalendar">@json($calendar)</script>
@endsection
