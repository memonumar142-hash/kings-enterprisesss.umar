@php
    $suggestions = [
        'I need school uniforms.',
        'I want hotel staff uniforms.',
        'I need hospital uniforms.',
        'I want corporate uniforms.',
        'I need a custom-tailored suit.',
        'I want to book a measurement.',
        'I want a bulk order quotation.',
        'How can I contact you?',
    ];
@endphp

<div class="assistant" id="kingsAssistant"
     data-endpoint="{{ route('assistant.message') }}"
     data-phone="{{ phone_tel($site->phonePrimary()) }}"
     data-phone-label="{{ $site->phonePrimary() }}">
    <div class="assistant__panel" data-assistant-panel role="dialog" aria-modal="false" aria-label="Kings Assistant" aria-hidden="true">
        <div class="assistant__head">
            <span class="assistant__avatar" aria-hidden="true">KE</span>
            <div>
                <strong>Kings Assistant</strong>
                <small>Online help</small>
            </div>
            <button class="assistant__close" type="button" data-assistant-close aria-label="Close assistant">
                <x-icon name="close" />
            </button>
        </div>

        <div class="assistant__body" data-assistant-body aria-live="polite">
            <div class="assistant-msg assistant-msg--bot">
                Welcome to Kings Enterprises! I'm Kings Assistant. How can I help you today?
            </div>

            <div class="assistant-quick">
                @foreach ($suggestions as $suggestion)
                    <button type="button" data-assistant-suggest="{{ $suggestion }}">{{ $suggestion }}</button>
                @endforeach
            </div>
        </div>

        <form class="assistant__form" data-assistant-form>
            <label class="visually-hidden" for="assistantInput">Type your question for Kings Assistant</label>
            <input id="assistantInput" type="text" name="message" placeholder="Ask about uniforms, booking or contact…" maxlength="500" autocomplete="off" data-assistant-input>
            <button type="submit" aria-label="Send message">
                <x-icon name="send" />
            </button>
        </form>
        <p class="assistant__disclaimer">Kings Assistant shares service and contact guidance only. Final prices and appointments are confirmed by our team.</p>
    </div>

    <button class="assistant__toggle" type="button" data-assistant-toggle aria-expanded="false" aria-controls="kingsAssistantPanel">
        <x-icon name="chat" />
        <span>Kings Assistant</span>
    </button>
</div>

<a class="wa-float" href="{{ $site->whatsappUrl() }}" target="_blank" rel="noopener" aria-label="Chat with Kings Enterprises on WhatsApp">
    <x-icon name="whatsapp" />
</a>
