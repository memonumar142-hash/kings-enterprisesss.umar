@extends('layouts.account')

@section('title', 'My account')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">My account</span>
            <h1>Hello, {{ auth()->user()->name }}</h1>
            <p>Track your orders, appointments and documents.</p>
        </div>
        <div class="row-actions">
            <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book appointment</a>
            <a class="btn btn--outline" href="{{ route('quotes.create') }}">Request quotation</a>
        </div>
    </div>

    <div class="stats-grid">
        <a class="stat-card stat-card--ink" href="{{ route('account.orders.index') }}">
            <span>Orders</span>
            <strong>{{ $stats['orders'] }}</strong>
            <small>{{ $stats['active_orders'] }} active</small>
        </a>
        <a class="stat-card" href="{{ route('account.appointments.index') }}">
            <span>Appointments</span>
            <strong>{{ $stats['appointments'] }}</strong>
            <small>Booked with the team</small>
        </a>
        <a class="stat-card" href="{{ route('account.quotations.index') }}">
            <span>Quotations</span>
            <strong>{{ $stats['quotations'] }}</strong>
            <small>Prepared for you</small>
        </a>
        <a class="stat-card" href="{{ route('account.invoices.index') }}">
            <span>Invoices due</span>
            <strong>{{ $stats['outstanding'] }}</strong>
            <small>{{ $stats['unread'] }} unread notifications</small>
        </a>
    </div>

    <div class="split-lists">
        <div>
            <div class="card card--flush">
                <div class="card__head">
                    <h2>Recent orders</h2>
                    <a class="btn btn--outline btn--sm" href="{{ route('account.orders.index') }}">View all</a>
                </div>
                @if ($orders->isEmpty())
                    <div class="empty-note">No orders yet. An order appears here after the team records it.</div>
                @else
                    @foreach ($orders as $order)
                        <a class="list-row" href="{{ route('account.orders.show', $order) }}">
                            <div class="stretch">
                                <strong>{{ $order->reference }} · {{ $order->categoryLabel() }}</strong>
                                <small>{{ $order->statusLabel() }}{{ $order->expected_completion_date ? ' · expected '.$order->expected_completion_date->format('d M Y') : '' }}</small>
                            </div>
                            <span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span>
                        </a>
                    @endforeach
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head">
                    <h2>Appointments</h2>
                    <a class="btn btn--outline btn--sm" href="{{ route('account.appointments.index') }}">View all</a>
                </div>
                @if ($appointments->isEmpty())
                    <div class="empty-note">No appointments yet.</div>
                @else
                    @foreach ($appointments as $appointment)
                        <div class="list-row">
                            <div class="stretch">
                                <strong>{{ $appointment->service_name }}</strong>
                                <small>{{ $appointment->appointment_date->format('d M Y') }} at {{ $appointment->time_label }}</small>
                            </div>
                            <span class="badge badge--{{ $appointment->status }}">{{ $appointment->statusLabel() }}</span>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        <div class="card card--flush">
            <div class="card__head">
                <h2>Notifications</h2>
                <a class="btn btn--outline btn--sm" href="{{ route('account.notifications.index') }}">View all</a>
            </div>
            @if ($notifications->isEmpty())
                <div class="empty-note">No notifications yet.</div>
            @else
                @foreach ($notifications as $notification)
                    <div class="list-row">
                        <div class="stretch">
                            <strong>{{ $notification->title }}</strong>
                            <small>{{ $notification->message }}</small>
                        </div>
                        @if (! $notification->read_at)
                            <span class="badge badge--new">New</span>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection
