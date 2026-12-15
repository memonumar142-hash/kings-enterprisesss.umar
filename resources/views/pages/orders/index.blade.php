@extends('layouts.app')

@section('title', 'My Orders')
@section('description', 'Your Kings Enterprises online orders.')

@section('content')
    <section class="page-hero page-hero--slim">
        <div class="container">
            @include('partials.breadcrumbs', ['items' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'My Orders'],
            ]])
            <h1>My Orders</h1>
            <p>Orders placed with this account or email address.</p>
        </div>
    </section>

    <section class="section section--white">
        <div class="container container--narrow">
            @unless ($verified ?? true)
                <div class="alert alert--error" role="status">
                    <x-icon name="mail" />
                    <div>
                        <strong>Verify your email address to see guest orders placed with it.</strong>
                        <p class="small">Orders linked to this account are shown below. Use the resend button on your account page.</p>
                    </div>
                </div>
            @endunless

            @if ($orders->isEmpty())
                <div class="empty-collection">
                    <div class="empty-collection__mark" aria-hidden="true">ORDERS</div>
                    <h2>No orders yet.</h2>
                    <p>Your online orders will appear here after you place one.</p>
                    <a class="btn btn--gold" href="{{ route('fuel.index') }}">Browse Collections</a>
                </div>
            @else
                <div class="order-list">
                    @foreach ($orders as $order)
                        <a class="order-card" href="{{ route('shop-orders.show', $order) }}">
                            <div>
                                <span class="small">{{ $order->placed_at?->format('j M Y') }}</span>
                                <h3>{{ $order->reference }}</h3>
                                <p class="small">{{ $order->items_count }} {{ Str::plural('item', $order->items_count) }} · ₹{{ number_format((float) $order->total, 2) }}</p>
                            </div>
                            <div class="order-card__state">
                                <span class="status-pill status-pill--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                                <span class="small">{{ $order->paymentMethodLabel() }} · {{ $order->paymentStatusLabel() }}</span>
                                <span class="small">{{ $order->tracking_number ? 'Tracking '.$order->tracking_number : 'View order and timeline' }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="mt-md">{{ $orders->links() }}</div>
            @endif
        </div>
    </section>
@endsection
