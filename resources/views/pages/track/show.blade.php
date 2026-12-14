@extends('layouts.app')

@section('title', 'Order '.$order->reference.' Status')
@section('description', 'Current status of your Kings Enterprises order.')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Track Order', 'url' => route('track.index')],
                ['label' => $order->reference],
            ]])
            <h1>Order {{ $order->reference }}</h1>
            <p>{{ $order->statusLabel() }} · {{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container container--narrow">
            @include('partials.order-progress', ['order' => $order])

            <div class="form-card mt-lg">
                <h2>Order details</h2>
                <p class="small">Placed {{ $order->placed_at?->format('j F Y, g:i A') }}</p>

                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Item</th><th>Company</th><th>Size</th><th>Qty</th><th>Total</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>{{ $item->name }}</td>
                                    <td>{{ $item->companyName() }}</td>
                                    <td>{{ $item->size ?: '—' }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>₹{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <dl class="summary-list mt-md">
                    <div><dt>Total</dt><dd>₹{{ number_format((float) $order->total, 2) }}</dd></div>
                    @if ($order->courier_name || $order->tracking_number)
                        <div><dt>Courier</dt><dd>{{ $order->courier_name ?: '—' }}</dd></div>
                        <div><dt>Tracking number</dt><dd>{{ $order->tracking_number ?: '—' }}</dd></div>
                    @endif
                </dl>

                <p class="small">Need help? Call <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a> or email <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>.</p>
            </div>
        </div>
    </section>
@endsection
