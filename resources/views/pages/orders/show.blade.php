@extends('layouts.app')

@section('title', 'Order '.$order->reference)
@section('description', 'Details and progress of your Kings Enterprises order.')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'My Orders', 'url' => route('shop-orders.index')],
                ['label' => $order->reference],
            ]])
            <h1>Order {{ $order->reference }}</h1>
            <p>{{ $order->placed_at?->format('j F Y, g:i A') }} · {{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container container--narrow">
            @include('partials.order-progress', ['order' => $order])

            <div class="form-card mt-lg">
                <h2>Items</h2>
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
                        <tfoot>
                            <tr><th colspan="4">Subtotal</th><td>₹{{ number_format((float) $order->subtotal, 2) }}</td></tr>
                            <tr><th colspan="4">Delivery</th><td>{{ (float) $order->delivery_fee > 0 ? '₹'.number_format((float) $order->delivery_fee, 2) : 'Free' }}</td></tr>
                            <tr><th colspan="4">Total</th><td>₹{{ number_format((float) $order->total, 2) }}</td></tr>
                        </tfoot>
                    </table>
                </div>

                <h3 class="mt-lg">Delivery address</h3>
                <p>{{ $order->address_line }}<br>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}<br>{{ $order->phone }}</p>

                <h3>Shipping</h3>
                @if ($order->tracking_number || $order->courier_name)
                    <p>{{ $order->courier_name }} @if ($order->tracking_number) · Tracking {{ $order->tracking_number }} @endif</p>
                @else
                    <p class="small">Tracking details appear here after the order is shipped.</p>
                @endif

                @include('partials.order-timeline', ['order' => $order, 'timeline' => $timeline])

                <h3>Payment</h3>
                <p>{{ $order->paymentMethodLabel() }} · <strong>{{ $order->paymentStatusLabel() }}</strong></p>

                @if ($order->payments->isNotEmpty())
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Attempt</th><th>Method</th><th>Transaction</th><th>Amount</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($order->payments as $payment)
                                    <tr>
                                        <td>{{ $payment->created_at->format('j M Y, H:i') }}</td>
                                        <td>{{ $payment->methodLabel() }}</td>
                                        <td>{{ $payment->transaction_id ?: '—' }}</td>
                                        <td>{{ money_inr((float) $payment->amount) }}</td>
                                        <td>{{ config('shop.payment_statuses.'.$payment->status) ?? ucfirst($payment->status) }}</td>
                                        <td>
                                            @if ($payment->isPaid())
                                                <a class="btn btn--outline btn--sm" href="{{ route('payments.receipt', $payment) }}">Receipt</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($order->canRetryPayment())
                    <form method="POST" action="{{ route('payments.retry', $order) }}" class="mt-md">
                        @csrf
                        <button class="btn btn--gold" type="submit">Pay now</button>
                    </form>
                @endif

                <div class="btn-row mt-md">
                    <a class="btn btn--gold" href="{{ route('shop-orders.invoice', $order) }}" target="_blank" rel="noopener">Download invoice</a>
                    <a class="btn btn--outline" href="{{ route('track.show', $order) }}">Tracking page</a>
                    <a class="btn btn--outline" href="{{ route('shop-orders.index') }}">All orders</a>
                </div>
            </div>
        </div>
    </section>
@endsection
