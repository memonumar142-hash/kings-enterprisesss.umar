@php
    $contactService = $quoteContact['service'];
    $contactDetail = $quoteContact['detail'] ?? null;
    $whatsappUrl = $site->whatsappUrl($quoteContact['whatsapp_message']);
    $mailtoUrl = 'mailto:'.$site->email()
        .'?subject='.rawurlencode($quoteContact['email_subject'])
        .'&body='.rawurlencode($quoteContact['email_body']);
    $formDescription = $formDescription ?? 'Prefer to write in detail? Open the enquiry form below and share your name, organisation, phone number, email, service category, quantity, requirements and preferred measurement date.';
@endphp

<section class="quote-contact reveal"
         aria-labelledby="quoteContactHeading"
         data-quote-contact
         data-wa-base="https://wa.me/{{ $site->whatsappNumber() }}">
    <div class="quote-contact__head">
        <span class="eyebrow">Request a Quote</span>
        <h2 id="quoteContactHeading">Choose how you want to contact us.</h2>
        <p>Contact us directly on WhatsApp, call us or send an email. No form is needed. If you prefer to share full details, use the enquiry form below.</p>
        <p class="quote-contact__context">
            <x-icon name="check" />
            <span>
                Selected service: <strong>{{ $contactService }}</strong>
                @if ($contactDetail)
                    · {{ $contactDetail }}
                @endif
            </span>
        </p>
    </div>

    <div class="quote-contact__grid">
        <article class="quote-contact__card quote-contact__card--whatsapp">
            <span class="quote-contact__badge">Option 1 · Fastest reply</span>
            <h3><x-icon name="whatsapp" /> Chat on WhatsApp</h3>
            <p>Opens WhatsApp with a ready message about {{ $contactService }}. You can edit the message before you send it. We reply on WhatsApp at {{ $site->phonePrimary() }}.</p>

            <label class="quote-contact__label" for="quoteWhatsappMessage">Your message (you can edit it)</label>
            <textarea class="quote-contact__message"
                      id="quoteWhatsappMessage"
                      name="quote_whatsapp_message"
                      rows="4"
                      maxlength="700"
                      data-quote-message>{{ $quoteContact['whatsapp_message'] }}</textarea>

            <a class="quote-contact__wa-btn" href="{{ $whatsappUrl }}" target="_blank" rel="noopener" data-quote-whatsapp>
                <x-icon name="whatsapp" />
                <span>Start WhatsApp Chat</span>
                <x-icon name="arrow-right" />
            </a>
            <p class="quote-contact__hint">The prepared message opens in WhatsApp. Change it in the box above or in WhatsApp before you press send.</p>
        </article>

        <article class="quote-contact__card">
            <span class="quote-contact__badge">Option 2</span>
            <h3><x-icon name="phone" /> Call Us</h3>
            <p>Speak to our team directly. Tap a number to open your phone dialler.</p>

            <div class="quote-contact__actions">
                <a class="quote-contact__btn quote-contact__btn--call" href="{{ phone_tel($site->phonePrimary()) }}">
                    <x-icon name="phone" />
                    <span>
                        <strong>Call Now</strong>
                        <small>{{ $site->phonePrimary() }}</small>
                    </span>
                </a>
                <a class="quote-contact__btn quote-contact__btn--call" href="{{ phone_tel($site->phoneSecondary()) }}">
                    <x-icon name="phone" />
                    <span>
                        <strong>Alternate Number</strong>
                        <small>{{ $site->phoneSecondary() }}</small>
                    </span>
                </a>
            </div>
        </article>

        <article class="quote-contact__card">
            <span class="quote-contact__badge">Option 3</span>
            <h3><x-icon name="mail" /> Email Us</h3>
            <p>Opens your email app with the subject and a suggested message about {{ $contactService }}. You can edit it before you send it.</p>

            <div class="quote-contact__actions">
                <a class="quote-contact__btn" href="{{ $mailtoUrl }}">
                    <x-icon name="mail" />
                    <span>
                        <strong>Write an email</strong>
                        <small>{{ $site->email() }}</small>
                    </span>
                </a>
            </div>
            <p class="quote-contact__hint">Subject: {{ $quoteContact['email_subject'] }}</p>
        </article>

        <article class="quote-contact__card">
            <span class="quote-contact__badge">Option 4</span>
            <h3><x-icon name="edit" /> Fill Enquiry Form</h3>
            <p>{{ $formDescription }}</p>

            <div class="quote-contact__actions">
                <a class="quote-contact__btn quote-contact__btn--form" href="#quote-form">
                    <x-icon name="edit" />
                    <span>
                        <strong>Open Enquiry Form</strong>
                        <small>Share full details below</small>
                    </span>
                </a>
            </div>
        </article>
    </div>
</section>
