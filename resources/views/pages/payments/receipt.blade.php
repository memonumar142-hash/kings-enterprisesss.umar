@extends('layouts.app')

@section('title', 'Payment Receipt '.$payment->receiptNumber())
@section('description', 'Payment receipt for Kings Enterprises order '.$order->reference.'.')
@section('robots', 'noindex, nofollow')

@push('head')
    <style>
        @media print {
            .site-topbar, .site-header, .site-footer, .assistant-launcher, .btn-row, .no-print { display: none !important; }
            .page-hero { background: #fff !important; color: #111 !important; padding: 0 0 12px !important; }
            .page-hero h1, .page-hero p { color: #111 !important; }
            body { background: #fff !important; }
            .receipt { border: 0 !important; box-shadow: none !important; }
        }
    </style>
@endpush

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            <h1>Payment receipt</h1>
            <p>{{ $payment->receiptNumber() }} · {{ $payment->verified_at?->format('j F Y, g:i A') }}</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container container--narrow">
            <div class="form-card receipt">
                <div style="display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;">
                    <div>
                        <span class="eyebrow">Kings Enterprises</span>
                        <h2 style="margin:4px 0;">Payment receipt</h2>
                        <p class="small">{{ $site->address() }}</p>
                    </div>
                    <div style="text-align:right;">
                        <strong>{{ money_inr((float) $payment->amount) }}</strong>
                        <p class="small">Paid</p>
                    </div>
                </div>

                <dl class="summary-list">
                    <div><dt>Receipt number</dt><dd>{{ $payment->receiptNumber() }}</dd></div>
                    <div><dt>Payment date</dt><dd>{{ $payment->verified_at?->format('j F Y, g:i A') }}</dd></div>
                    <div><dt>Order number</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>Customer</dt><dd>{{ $order->customer_name }}</dd></div>
                    <div><dt>Mobile</dt><dd>{{ $order->phone }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $order->email }}</dd></div>
                    <div><dt>Payment method</dt><dd>{{ $payment->methodLabel() }}</dd></div>
                    <div><dt>Status</dt><dd>Paid and verified</dd></div>
                    @if ($payment->provider_order_id)
                        <div><dt>Gateway order ID</dt><dd>{{ $payment->provider_order_id }}</dd></div>
                    @endif
                    @if ($payment->transaction_id)
                        <div><dt>Transaction ID</dt><dd>{{ $payment->transaction_id }}</dd></div>
                    @endif
                    <div class="summary-list__total"><dt>Amount paid</dt><dd>{{ money_inr((float) $payment->amount) }}</dd></div>
                </dl>

                <h3>Items in this order</h3>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Item</th><th>Size</th><th>Qty</th><th>Total</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>{{ $item->name }}<span class="sub">{{ $item->companyName() }}</span></td>
                                    <td>{{ $item->size ?: '—' }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ money_inr((float) $item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="small mt-md">
                    This receipt confirms a payment verified by {{ $payment->methodLabel() === 'PhonePe' ? 'PhonePe' : 'Razorpay' }}.
                    It is not a tax invoice. For help, call {{ $site->phonePrimary() }} or email {{ $site->email() }}.
                </p>

                <div class="btn-row mt-md no-print">
                    <button class="btn btn--gold" type="button" onclick="window.print()">Print receipt</button>
                    <a class="btn btn--outline" href="{{ route('shop-orders.confirmation', $order) }}">Order details</a>
                </div>
            </div>
        </div>
    </section>
@endsection
