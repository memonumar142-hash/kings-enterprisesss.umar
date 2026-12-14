@extends('layouts.app')

@section('title', 'Payment Result')
@section('description', 'The verified result of your Kings Enterprises payment.')
@section('robots', 'noindex, nofollow')

@section('content')
    @php
        $paid = $payment->isPaid();
        $failed = $payment->isFailed();
    @endphp

    <section class="page-hero page-hero--slim">
        <div class="container">
            <h1>{{ $paid ? 'Payment received' : ($failed ? 'Payment did not complete' : 'Payment pending') }}</h1>
            <p>Order {{ $order->reference }} · {{ money_inr((float) $payment->amount) }}</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container container--narrow">
            @if (session('payment_error'))
                <div class="alert alert--error" role="alert">
                    <x-icon name="alert" />
                    <span>{{ session('payment_error') }}</span>
                </div>
            @endif

            <div class="form-card">
                @if ($paid)
                    <span class="eyebrow">Verified with {{ $payment->methodLabel() }}</span>
                    <h2>Thank you. Your payment is complete.</h2>
                    <p>We checked this payment with the gateway. Your order is now in our team's queue.</p>
                @elseif ($failed)
                    <span class="eyebrow">Payment failed</span>
                    <h2>No money was collected for this attempt.</h2>
                    <p>
                        {{ $payment->failure_reason ?: 'The gateway did not complete the payment.' }}
                        Your order is saved. You can try the payment again.
                    </p>
                @else
                    <span class="eyebrow">Waiting for the gateway</span>
                    <h2>We are checking the payment.</h2>
                    <p>
                        The gateway has not confirmed this payment yet. Refresh this page after a minute.
                        If money left your account, call us with the order number before you pay again.
                    </p>
                @endif

                <dl class="summary-list">
                    <div><dt>Order</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>Method</dt><dd>{{ $payment->methodLabel() }}</dd></div>
                    <div><dt>Amount</dt><dd>{{ money_inr((float) $payment->amount) }}</dd></div>
                    <div><dt>Status</dt><dd>{{ config('shop.payment_statuses.'.$payment->status) ?? ucfirst($payment->status) }}</dd></div>
                    @if ($payment->transaction_id)
                        <div><dt>Transaction ID</dt><dd>{{ $payment->transaction_id }}</dd></div>
                    @endif
                </dl>

                <div class="btn-row mt-md">
                    @if ($paid)
                        <a class="btn btn--gold" href="{{ route('payments.receipt', $payment) }}">View receipt</a>
                    @endif

                    @if (! $paid && $order->canRetryPayment())
                        <form method="POST" action="{{ route('payments.retry', $order) }}">
                            @csrf
                            <button class="btn btn--gold" type="submit">{{ $failed ? 'Try payment again' : 'Start a new payment' }}</button>
                        </form>
                    @endif

                    <a class="btn btn--outline" href="{{ route('shop-orders.confirmation', $order) }}">Order details</a>
                </div>

                <p class="small mt-md">
                    For help, call <a href="{{ phone_tel($site->phonePrimary()) }}">{{ $site->phonePrimary() }}</a>
                    or email <a href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
