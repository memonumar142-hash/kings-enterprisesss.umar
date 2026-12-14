@php
    $steps = \App\Models\ShopOrder::progressSteps();
    $currentIndex = array_search($order->status, $steps, true);
@endphp

<div class="order-progress">
    @if ($order->isCancelled())
        <div class="alert alert--error" style="margin-bottom:20px">
            <x-icon name="alert" />
            <span>This order was cancelled. Call us if you need help.</span>
        </div>
    @endif

    <ol class="order-steps" style="grid-template-columns: repeat({{ count($steps) }}, minmax(0, 1fr));">
        @foreach ($steps as $index => $step)
            @php
                $state = $order->isCancelled()
                    ? 'is-pending'
                    : ($currentIndex !== false && $index < $currentIndex ? 'is-done' : ($index === $currentIndex ? 'is-current' : 'is-pending'));
            @endphp
            <li class="order-step {{ $state }}">
                <span class="order-step__dot" aria-hidden="true">
                    @if ($state === 'is-done')
                        <x-icon name="check" />
                    @else
                        {{ $index + 1 }}
                    @endif
                </span>
                <span class="order-step__label">{{ config('shop.statuses.'.$step.'.label') }}</span>
            </li>
        @endforeach
    </ol>
</div>
