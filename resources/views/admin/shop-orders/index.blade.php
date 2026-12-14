@extends('layouts.admin')

@section('title', 'Shop Orders')
@section('heading', 'Shop Orders')

@php
    $tones = ['placed' => 'new', 'confirmed' => 'new', 'processing' => 'progress', 'packed' => 'progress', 'shipped' => 'progress', 'delivered' => 'done', 'cancelled' => 'danger'];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Online shop</span>
            <h1>Shop orders</h1>
            <p>Every order placed through the website. Change a status to notify the customer.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.company-products.index') }}">Manage products</a>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.shop-orders.index') }}" class="filter-bar" style="align-items:flex-end">
            <div class="field">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}" placeholder="Order, name, phone or email">
            </div>
            <div class="field">
                <label for="from">From</label>
                <input class="input" type="date" id="from" name="from" value="{{ $from }}">
            </div>
            <div class="field">
                <label for="to">To</label>
                <input class="input" type="date" id="to" name="to" value="{{ $to }}">
            </div>
            <div class="field">
                <label for="status">Order status</label>
                <select class="select" id="status" name="status">
                    <option value="">All</option>
                    @foreach (config('shop.statuses') as $key => $item)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $item['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="payment_status">Payment status</label>
                <select class="select" id="payment_status" name="payment_status">
                    <option value="">All</option>
                    @foreach (config('shop.payment_statuses') as $key => $label)
                        <option value="{{ $key }}" @selected($paymentStatus === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="payment_method">Method</label>
                <select class="select" id="payment_method" name="payment_method">
                    <option value="">All</option>
                    @foreach (config('shop.payment_methods') as $key => $label)
                        <option value="{{ $key }}" @selected($method === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="company">Collection</label>
                <select class="select" id="company" name="company">
                    <option value="">All</option>
                    @foreach (config('fuel_companies.companies') as $key => $company)
                        <option value="{{ $key }}" @selected($company === $key)>{{ $company['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.shop-orders.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($orders->isEmpty())
            <div class="table-empty">
                <strong>No shop orders found</strong>
                Orders appear here as soon as a customer checks out.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="nowrap">
                                    <span class="strong">{{ $order->reference }}</span>
                                    <span class="sub">{{ $order->placed_at?->format('d M Y, H:i') }}</span>
                                </td>
                                <td>
                                    {{ $order->customer_name }}
                                    <span class="sub">{{ $order->phone }}</span>
                                </td>
                                <td>{{ $order->items_count }}</td>
                                <td class="nowrap">₹{{ number_format((float) $order->total, 2) }}</td>
                                <td>
                                    {{ $order->paymentMethodLabel() }}
                                    <span class="sub">{{ $order->paymentStatusLabel() }}</span>
                                </td>
                                <td><span class="badge badge--{{ $tones[$order->status] ?? 'new' }}">{{ $order->statusLabel() }}</span></td>
                                <td class="nowrap"><a class="btn btn--outline btn--sm" href="{{ route('admin.shop-orders.show', $order) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $orders])
        @endif
    </div>
@endsection
