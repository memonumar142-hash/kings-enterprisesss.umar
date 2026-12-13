@extends('layouts.account')

@section('title', 'My orders')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Orders</span>
            <h1>My orders</h1>
            <p>Follow each order through the production workflow.</p>
        </div>
    </div>

    <div class="card card--flush">
        @if ($orders->isEmpty())
            <div class="empty-note">No orders yet. The team records an order after your requirement is confirmed.</div>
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
