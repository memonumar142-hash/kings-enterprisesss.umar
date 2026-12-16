@extends('layouts.account')

@section('title', 'My orders')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Orders</span>
            <h1>My orders</h1>
            <p>Follow each tailoring order and each online shop order from one place.</p>
        </div>
    </div>

    <div class="card card--flush">
        <div class="card__head">
            <h2>Online shop orders</h2>
            <a class="link-arrow" href="{{ route('shop-orders.index') }}">View all shop orders</a>
        </div>
        @if ($shopOrders->isEmpty())
            <div class="empty-note">No online shop orders yet. <a href="{{ route('shop.index') }}">Browse the shop</a>.</div>
        @else
            @foreach ($shopOrders as $shopOrder)
                <a class="list-row" href="{{ route('shop-orders.show', $shopOrder) }}">
                    <div class="stretch">
                        <strong>{{ $shopOrder->reference }} · {{ $shopOrder->items_count }} {{ \Illuminate\Support\Str::plural('item', $shopOrder->items_count) }}</strong>
                        <small>{{ money_inr($shopOrder->total) }} · {{ $shopOrder->placed_at?->format('d M Y') ?? $shopOrder->created_at->format('d M Y') }} · {{ $shopOrder->paymentMethodLabel() }}</small>
                    </div>
                    <span class="badge badge--{{ $shopOrder->status === 'delivered' ? 'completed' : ($shopOrder->status === 'cancelled' ? 'rejected' : 'pending') }}">{{ $shopOrder->statusLabel() }}</span>
                </a>
            @endforeach
        @endif
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Tailoring orders</h2></div>
        @if ($orders->isEmpty())
            <div class="empty-note">No tailoring orders yet. The team records an order after your requirement is confirmed.</div>
        @else
            @foreach ($orders as $order)
                <a class="list-row" href="{{ route('account.orders.show', $order) }}">
                    <div class="stretch">
                        <strong>{{ $order->reference }} · {{ $order->categoryLabel() }}</strong>
                        <small>{{ $order->quantity }} items{{ $order->expected_completion_date ? ' · expected '.$order->expected_completion_date->format('d M Y') : '' }}</small>
                    </div>
                    <span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span>
                </a>
            @endforeach
            @include('partials.pagination', ['paginator' => $orders])
        @endif
    </div>
@endsection
