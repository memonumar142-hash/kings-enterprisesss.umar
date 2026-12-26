@extends('layouts.app')

@section('title', 'Frequently Asked Questions')
@section('description', 'Answers about Kings Enterprises uniforms, quotations, bulk orders, custom tailoring, appointments, payments, delivery and contact details.')

@php
    $faqs = [
        [
            'question' => 'How do I request a quotation?',
            'answer' => 'Open the quotation request page and share your name, organisation, email, phone, product collection, product name (if known), estimated quantity and requirements. Choose HPCL, BPCL, IOCL, MNGL, winter collections, corporate uniforms, bulk orders or custom tailoring. You receive a reference number after submitting. The team reviews every request and prepares the quotation personally.',
            'link' => ['label' => 'Request a quotation', 'url' => route('quotes.create')],
        ],
        [
            'question' => 'Are prices shown on the website final?',
            'answer' => 'No. The website does not publish final quotation prices for custom or bulk work. Prices depend on fabric, quantity, sizing, logo work and finishing. The team reviews your requirement and sends the confirmed quotation. Enquiries are kept separate from confirmed paid orders.',
        ],
        [
            'question' => 'What happens after I submit an enquiry?',
            'answer' => 'Your enquiry is saved with a reference number. The team can mark it New, Under Review, Quotation Sent, Accepted or Closed, add private notes, and send you a reply or status email when you provided an email address. Only the Kings Enterprises team sees private notes.',
        ],
        [
            'question' => 'Which uniform collections do you offer?',
            'answer' => 'We offer dedicated collections for HPCL, BPCL, IndianOil (IOCL) and MNGL petrol pump teams, plus a winter collection, corporate uniforms, bulk institutional orders and custom tailoring. Each company collection is kept separate.',
        ],
        [
            'question' => 'Can I order a single uniform or only bulk quantities?',
            'answer' => 'You can ask about a single requirement or a bulk order for a school, hotel, hospital, corporate organisation or petrol pump team. Kings Enterprises is a uniform tailoring and stitching service. Every requirement is discussed personally and confirmed through a quotation after measurements are planned.',
        ],
        [
            'question' => 'How can I contact Kings Enterprises?',
            'answer' => 'Call or WhatsApp +91 9975165154 or +91 8329421941, or email naved.kings5154@gmail.com. You can also send the contact form on this website. For a shop visit, book a measurement appointment so the team can keep the time free.',
            'actions' => [
                ['label' => 'Call ' . $site->phonePrimary(), 'url' => phone_tel($site->phonePrimary())],
                ['label' => 'WhatsApp enquiry', 'url' => $site->whatsappUrl()],
                ['label' => 'Email us', 'url' => 'mailto:' . $site->email()],
            ],
        ],
        [
            'question' => 'Where is the Kings Enterprises shop?',
            'answer' => 'Our shop is located at Shop No. 234, 1st Floor, UNITAS Fashion Center, NIBM–Kondhwa Link Road, near Parge Lawns, Kondhwa, Pune – 411048. Enter UNITAS Fashion Center and go up to the 1st Floor. Use the Get Directions button to open Google Maps navigation to the shop.',
            'actions' => [
                ['label' => 'Get Directions', 'url' => $site->directionsUrl()],
                ['label' => 'Contact Us', 'url' => route('contact')],
            ],
        ],
        [
            'question' => 'How do I track my order?',
            'answer' => 'Use the Track Order page with your order reference, or sign in to your customer account to see your own orders and their current stage. Our team updates the stage as the work moves forward.',
            'link' => ['label' => 'Track an order', 'url' => route('track.index')],
        ],
        [
            'question' => 'What payment methods can I use?',
            'answer' => 'Online shop checkout shows the payment methods available at that time, including cash on delivery (COD) where offered and online payment options enabled by the team. Never share your UPI PIN, card number or bank password with anyone. Kings Enterprises does not see or store those details.',
        ],
        [
            'question' => 'Is a submitted appointment confirmed?',
            'answer' => 'No. A submitted appointment is a request. The team reviews it and confirms the date and time with you. See the appointment policy for details.',
            'link' => ['label' => 'Read the appointment policy', 'url' => route('legal.appointments')],
        ],
        [
            'question' => 'What information does KINGS AI ASSISTANT provide?',
            'answer' => 'The assistant shares service, collection and contact guidance only. It does not quote prices, promise delivery dates or confirm appointments. Final details always come from the Kings Enterprises team.',
        ],
        [
            'question' => 'How is my personal information protected?',
            'answer' => 'Your details are used only to answer your enquiry, prepare a quotation or manage your order. Customer accounts can see only their own information. Admin pages are protected and only authorised staff can manage business records. Read the privacy policy for details.',
            'link' => ['label' => 'Read the privacy policy', 'url' => route('legal.privacy')],
        ],
    ];
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'FAQ'],
            ]])
            <h1>Frequently Asked Questions</h1>
            <p>Quick answers about quotations, uniform collections, orders, payments, appointments and support.</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container">
            <div class="contact-grid contact-grid--faq">
                <div class="contact-card">
                    <h2>Still need help?</h2>
                    <p>Talk to the Kings Enterprises team directly. We can help with product selection, bulk quantities, sizing and quotation requests.</p>
                    <div class="btn-row">
                        <a class="btn btn--gold btn--sm" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener">
                            <x-icon name="whatsapp" /> WhatsApp Enquiry
                        </a>
                        <a class="btn btn--outline-light btn--sm" href="{{ phone_tel($site->phonePrimary()) }}">
                            <x-icon name="phone" /> {{ $site->phonePrimary() }}
                        </a>
                        <a class="btn btn--outline-light btn--sm" href="{{ phone_tel($site->phoneSecondary()) }}">
                            <x-icon name="phone" /> {{ $site->phoneSecondary() }}
                        </a>
                        <a class="btn btn--outline-light btn--sm" href="mailto:{{ $site->email() }}">
                            <x-icon name="mail" /> Email us
                        </a>
                    </div>
                    <p class="small" style="margin-top:18px"><a href="{{ route('contact') }}" style="color:var(--gold-light)">Open the contact page</a> for the contact form, shop address and map.</p>
                </div>

                <div>
                    <div class="faq-list">
                        @foreach ($faqs as $faq)
                            <details class="faq-item" @if ($loop->first) open @endif>
                                <summary>{{ $faq['question'] }}</summary>
                                <div class="faq-item__body">
                                    <p>{{ $faq['answer'] }}</p>
                                    @if (! empty($faq['link']))
                                        <a class="link-arrow" href="{{ $faq['link']['url'] }}">{{ $faq['link']['label'] }} <x-icon name="arrow-right" /></a>
                                    @endif
                                    @if (! empty($faq['actions']))
                                        <div class="btn-row" style="margin-top:12px">
                                            @foreach ($faq['actions'] as $action)
                                                <a class="btn btn--outline btn--sm" href="{{ $action['url'] }}" @if (str_starts_with($action['url'], 'http')) target="_blank" rel="noopener" @endif>{{ $action['label'] }}</a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
