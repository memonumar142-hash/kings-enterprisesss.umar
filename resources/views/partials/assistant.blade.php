@php
    $suggestions = [
        'Show me the HPCL collection.',
        'Tell me about BPCL uniforms.',
        'What do you make for IndianOil?',
        'Do you supply MNGL uniforms?',
        'Show me the winter collection.',
        'I want a bulk order quotation.',
        'What are your frequently asked questions?',
        'How can I contact you?',
        'I want to book a measurement.',
    ];
@endphp

<div class="assistant" id="kingsAssistant"
     data-endpoint="{{ route('assistant.message') }}"
     data-phone="{{ phone_tel($site->phonePrimary()) }}"
     data-phone-label="{{ $site->phonePrimary() }}">
    <div class="assistant__panel" data-assistant-panel role="dialog" aria-modal="false" aria-label="Kings AI Assistant" aria-hidden="true">
        <div class="assistant__head">
            <span class="assistant__avatar" aria-hidden="true">KE</span>
            <div>
                <strong>Kings AI Assistant</strong>
                <small>Uniform specialist</small>
            </div>
            <button class="assistant__close" type="button" data-assistant-close aria-label="Close assistant">
                <x-icon name="close" />
            </button>
        </div>

        <div class="assistant__body" data-assistant-body aria-live="polite">
            <div class="assistant-msg assistant-msg--bot">
                Welcome to Kings Enterprises! I'm the Kings AI Assistant. Ask me about our uniform collections, winter wear, quotation requests or contact details.
            </div>

            <div class="assistant-quick">
                @foreach ($suggestions as $suggestion)
                    <button type="button" data-assistant-suggest="{{ $suggestion }}">{{ $suggestion }}</button>
                @endforeach
            </div>
        </div>

        <form class="assistant__form" data-assistant-form>
            <label class="visually-hidden" for="assistantInput">Type your question for the Kings AI Assistant</label>
            <input id="assistantInput" type="text" name="message" placeholder="Ask about uniforms, quotations, booking or contact…" maxlength="500" autocomplete="off" data-assistant-input>
            <button type="submit" aria-label="Send message">
                <x-icon name="send" />
            </button>
        </form>
        <p class="assistant__disclaimer">Kings AI Assistant shares service and contact guidance only. Final prices and appointments are confirmed by our team.</p>
    </div>

    <button class="assistant__toggle" type="button" data-assistant-toggle aria-expanded="false" aria-controls="kingsAssistantPanel">
        <x-icon name="chat" />
        <span>Kings AI Assistant</span>
    </button>
</div>

<a class="wa-float" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener" aria-label="Chat with Kings Enterprises on WhatsApp">
    <x-icon name="whatsapp" />
    <span>WhatsApp Enquiry</span>
</a>
