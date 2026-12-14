@extends('layouts.admin')

@section('title', 'Payments')
@section('heading', 'Payments')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Online shop</span>
            <h1>Payments</h1>
            <p>Every payment record saved with a shop order. Cash on Delivery payments start as pending.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.shop-orders.index') }}">Shop orders</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card stat-card--ink"><span>Total collected</span><strong style="font-size:24px">{{ money_inr($totals['paid']) }}</strong><small>Marked as paid</small></div>
        <div class="stat-card"><span>Pending amount</span><strong style="font-size:24px">{{ money_inr($totals['pending']) }}</strong><small>Waiting for payment</small></div>
        <div class="stat-card"><span>Failed payments</span><strong>{{ $totals['failed'] }}</strong><small>Need attention</small></div>
        <div class="stat-card"><span>Payment records</span><strong>{{ $totals['count'] }}</strong><small>All methods</small></div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.shop-payments.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}" placeholder="Transaction, order, customer or phone">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All</option>
                    @foreach (config('shop.payment_statuses') as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="provider">Method</label>
                <select class="select" id="provider" name="provider">
                    <option value="">All</option>
                    @foreach (config('shop.payment_methods') as $key => $label)
                        <option value="{{ $key }}" @selected($provider === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.shop-payments.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($payments->isEmpty())
            <div class="table-empty">
                <strong>No payment records</strong>
                Payments appear here when a customer places a shop order.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Order</th><th>Customer</th><th>Method</th><th>Gateway order</th><th>Transaction</th><th>Amount</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="nowrap">
                                    <span class="strong">{{ $payment->order?->reference ?? 'Order removed' }}</span>
                                    <span class="sub">{{ $payment->created_at->format('d M Y, H:i') }}</span>
                                </td>
                                <td>
                                    {{ $payment->order?->customer_name ?? '—' }}
                                    <span class="sub">{{ $payment->order?->phone }}</span>
                                </td>
                                <td>{{ $payment->methodLabel() }}</td>
                                <td><span class="sub">{{ $payment->provider_order_id ?: '—' }}</span></td>
                                <td>{{ $payment->transaction_id ?: '—' }}</td>
                                <td class="nowrap">{{ money_inr((float) $payment->amount) }}</td>
                                <td>
                                    <span class="badge badge--{{ $payment->status === 'paid' ? 'completed' : ($payment->status === 'failed' ? 'cancelled' : 'pending') }}">{{ config('shop.payment_statuses.'.$payment->status) ?? ucfirst($payment->status) }}</span>
                                    @if ($payment->verified_at)
                                        <span class="sub">{{ $payment->verified_at->format('d M Y, H:i') }}</span>
                                    @endif
                                </td>
                                <td class="nowrap">
                                    @if ($payment->order)
                                        <a class="btn btn--outline btn--sm" href="{{ route('admin.shop-orders.show', $payment->order) }}">Open order</a>
                                    @endif
                                    @if ($payment->isPaid())
                                        <a class="btn btn--outline btn--sm" href="{{ route('payments.receipt', $payment) }}">Receipt</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $payments])
        @endif
    </div>
@endsection
