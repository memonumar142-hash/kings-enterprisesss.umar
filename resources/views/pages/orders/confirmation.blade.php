@extends('layouts.app')

@section('title', 'Order Placed')
@section('description', 'Your Kings Enterprises order has been received and sent to our team.')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            <h1>Order Placed</h1>
            <p>Thank you. Your order has been received and saved. Our team will confirm it.</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container container--narrow">
            @if (session('shop_status'))
                <div class="alert alert--success" role="status">
                    <x-icon name="check" />
                    <span>{{ session('shop_status') }}</span>
                </div>
            @endif

            <div class="form-card">
                <span class="eyebrow">Order {{ $order->reference }}</span>
                <h2>We have your order, {{ $order->customer_name }}.</h2>
                <p>Our team will review and confirm it. We will contact you if we need more detail. You can follow the progress on the tracking page at any time.</p>

                <dl class="summary-list">
                    <div><dt>Order number</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>Placed</dt><dd>{{ $order->placed_at?->format('j F Y, g:i A') }}</dd></div>
                    <div><dt>Payment</dt><dd>{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</dd></div>
                    <div><dt>Status</dt><dd>{{ $order->statusLabel() }}</dd></div>
                    <div><dt>Subtotal</dt><dd>₹{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                    <div><dt>Delivery</dt><dd>{{ (float) $order->delivery_fee > 0 ? '₹'.number_format((float) $order->delivery_fee, 2) : 'Free' }}</dd></div>
                    <div class="summary-list__total"><dt>Total</dt><dd>₹{{ number_format((float) $order->total, 2) }}</dd></div>
                </dl>

                <h3>Items</h3>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr><th>Item</th><th>Company</th><th>Size</th><th>Qty</th><th>Unit price</th><th>Total</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>{{ $item->name }}</td>
                                    <td>{{ $item->companyName() }}</td>
                                    <td>{{ $item->size ?: '—' }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>₹{{ number_format((float) $item->unit_price, 2) }}</td>
                                    <td>₹{{ number_format((float) $item->line_total, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h3 class="mt-lg">Delivery address</h3>
                <p>
                    @if ($order->house_number)
                        {{ $order->house_number }}<br>
                    @endif
                    {{ $order->street_area ?: $order->address_line }}<br>
                    {{ $order->city }}, {{ $order->state }} {{ $order->pincode }}<br>
                    {{ $order->customer_name }} · {{ $order->phone }} · {{ $order->email }}
                </p>

                @if ($order->instructions)
                    <p class="small"><strong>Delivery instructions:</strong> {{ $order->instructions }}</p>
                @endif

                <h3 class="mt-lg">Payment</h3>
                <p>
                    {{ $order->paymentMethodLabel() }} · <strong>{{ $order->paymentStatusLabel() }}</strong>
                    @if ($order->paidPayment())
                        · Transaction {{ $order->paidPayment()->transaction_id }}
                    @endif
                </p>
                @if ($order->payment_method !== 'cod' && $order->canRetryPayment())
                    <p class="small">This online payment is not complete. The order is saved, and you can try the payment again.</p>
                @endif

                <div class="btn-row mt-md">
                    <a class="btn btn--gold" href="{{ route('shop-orders.invoice', $order) }}" target="_blank" rel="noopener">Download invoice</a>

                    @if ($order->paidPayment())
                        <a class="btn btn--gold" href="{{ route('payments.receipt', $order->paidPayment()) }}">Payment receipt</a>
                    @endif

                    @if ($order->canRetryPayment())
                        <form method="POST" action="{{ route('payments.retry', $order) }}">
                            @csrf
                            <button class="btn btn--gold" type="submit">Pay now</button>
                        </form>
                    @endif

                    <a class="btn btn--outline" href="{{ route('track.show', $order) }}">Track Order</a>
                    <a class="btn btn--outline" href="{{ route('fuel.index') }}">Continue Shopping</a>
                </div>

                <p class="small mt-md">
                    If you need help, call <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>
                    or email <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
