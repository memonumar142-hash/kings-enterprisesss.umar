@extends('layouts.app')

@section('title', 'Secure UPI Payment')
@section('description', 'Complete the Google Pay UPI payment through Razorpay secure checkout.')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            <h1>Secure UPI payment</h1>
            <p>Order {{ $order->reference }} · {{ money_inr((float) $order->total) }}</p>
        </div>
    </section>

    <section class="section section--warm">
        <div class="container container--narrow">
            <div class="form-card">
                <span class="eyebrow">Google Pay through Razorpay</span>
                <h2>Complete your payment</h2>
                <p>
                    The secure Razorpay window opens in a moment. Choose Google Pay or another UPI app there.
                    Do not close this page until the payment is done.
                </p>

                <dl class="summary-list">
                    <div><dt>Order</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>Name</dt><dd>{{ $order->customer_name }}</dd></div>
                    <div><dt>Amount</dt><dd>{{ money_inr((float) $order->total) }}</dd></div>
                    <div><dt>Payment ID</dt><dd>#{{ $payment->id }}</dd></div>
                </dl>

                <div class="btn-row mt-md">
                    <button class="btn btn--gold" type="button" id="rzp-open">Open payment window</button>
                    <a class="btn btn--outline" href="{{ route('payments.result', $payment) }}">Payment result</a>
                </div>

                <p class="small mt-md">
                    If money leaves your account but this page shows no success, do not pay again.
                    Open the order and call us with the order number. We check every payment with the gateway.
                </p>
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('payments.razorpay.callback', $payment) }}" id="rzp-callback" hidden>
        @csrf
        <input type="hidden" name="razorpay_order_id" id="razorpay_order_id">
        <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
        <input type="hidden" name="razorpay_signature" id="razorpay_signature">
    </form>
@endsection

@push('scripts')
    <script src="{{ $checkout['checkout_url'] }}"></script>
    <script>
        (function () {
            var form = document.getElementById('rzp-callback');
            var options = {
                key: @json($checkout['key']),
                amount: {{ (int) $checkout['amount'] }},
                currency: 'INR',
                name: @json($site->name ?? 'Kings Enterprises'),
                description: @json('Order '.$order->reference),
                order_id: @json($checkout['id']),
                prefill: {
                    name: @json($order->customer_name),
                    email: @json($order->email),
                    contact: @json($order->phone)
                },
                notes: { order: @json($order->reference) },
                theme: { color: '#c9a45c' },
                handler: function (response) {
                    document.getElementById('razorpay_order_id').value = response.razorpay_order_id || '';
                    document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id || '';
                    document.getElementById('razorpay_signature').value = response.razorpay_signature || '';
                    form.submit();
                },
                modal: {
                    ondismiss: function () {
                        window.location.href = @json(route('payments.result', $payment));
                    }
                }
            };

            var button = document.getElementById('rzp-open');

            if (typeof Razorpay !== 'undefined') {
                var checkout = new Razorpay(options);
                checkout.on('payment.failed', function () {
                    window.location.href = @json(route('payments.result', $payment));
                });
                button.addEventListener('click', function () { checkout.open(); });
                checkout.open();
            } else {
                button.addEventListener('click', function () { window.location.reload(); });
                button.textContent = 'Payment window did not load. Reload.';
            }
        })();
    </script>
@endpush
