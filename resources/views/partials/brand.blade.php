@php
    /**
     * Brand logo file. Falls back to the KE monogram when the file is absent.
     * The size comes from the real picture, so any shape keeps its proportions.
     */
    $brandLogo = $brandLogo ?? \App\Support\CollectionMedia::logo();
@endphp

<a @class(['brand', 'brand--logo' => $brandLogo]) href="{{ route('home') }}" aria-label="Kings Enterprises home">
    @if ($brandLogo)
        <img class="brand__logo"
             src="{{ $brandLogo['url'] }}"
             alt="Kings Enterprises — Quality &amp; Service since 2010"
             @if ($brandLogo['width']) width="{{ $brandLogo['width'] }}" height="{{ $brandLogo['height'] }}" @endif
             decoding="async">
    @else
        <span class="brand__monogram" aria-hidden="true">KE</span>
        <span>
            <span class="brand__name">Kings Enterprises</span>
            <span class="brand__tag">Tailoring &amp; Uniform Solutions</span>
        </span>
    @endif
</a>
