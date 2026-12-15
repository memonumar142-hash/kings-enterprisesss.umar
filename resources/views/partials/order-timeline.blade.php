@php
    $entries = $timeline ?? $order->timelineEntries();
@endphp

<div class="order-timeline" aria-label="Order progress timeline">
    <h3 style="margin-bottom:12px;">Order timeline</h3>
    <ol class="order-timeline__list">
        @foreach ($entries as $entry)
            <li class="order-timeline__item">
                <span class="order-timeline__dot" aria-hidden="true"></span>
                <div>
                    <strong>{{ config('shop.statuses.'.$entry->status.'.label') ?? \Illuminate\Support\Str::headline($entry->status) }}</strong>
                    <span class="small"> · {{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('j M Y, g:i A') }}</span>
                    @if (! empty($entry->note))
                        <p class="small" style="margin:4px 0 0;">{{ $entry->note }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</div>
