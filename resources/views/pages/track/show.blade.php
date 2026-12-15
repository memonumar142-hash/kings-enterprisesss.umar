@extends('layouts.app')

@section('title', 'Order '.$order->reference.' Status')
@section('description', 'Current status and progress of your Kings Enterprises order.')
@section('robots', 'noindex, nofollow')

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
                <h2>Order summary</h2>

                <dl class="summary-list">
                    <div><dt>Order ID</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>Order date</dt><dd>{{ $order->placed_at?->format('j F Y, g:i A') }}</dd></div>
                    <div><dt>Current status</dt><dd><strong>{{ $order->statusLabel() }}</strong></dd></div>
                    <div><dt>Payment method</dt><dd>{{ $order->paymentMethodLabel() }}</dd></div>
                    <div><dt>Payment status</dt><dd>{{ $order->paymentStatusLabel() }}</dd></div>
                    @if ($order->tracking_number || $order->courier_name)
                        <div><dt>Courier</dt><dd>{{ $order->courier_name ?: '—' }}</dd></div>
                        <div><dt>Tracking number</dt><dd><strong>{{ $order->tracking_number ?: 'Not added yet' }}</strong></dd></div>
                    @else
                        <div><dt>Shipping tracking</dt><dd>Available after the order is shipped</dd></div>
                    @endif
                    <div class="summary-list__total"><dt>Total</dt><dd>₹{{ number_format((float) $order->total, 2) }}</dd></div>
                </dl>

                <h3 class="mt-lg">Products purchased</h3>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Product</th><th>Company</th><th>Size</th><th>Qty</th><th>Total</th></tr></thead>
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

                @include('partials.order-timeline', ['order' => $order, 'timeline' => $timeline])

                <p class="small mt-md">
                    Need help? Call <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>
                    or <a href="{{ phone_tel($site->phoneSecondary()) }}">{{ $site->phoneSecondary() }}</a>,
                    or email <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
