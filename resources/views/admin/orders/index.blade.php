@extends('layouts.admin')

@section('title', 'Orders')
@section('heading', 'Orders')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Production</span>
            <h1>Orders</h1>
            <p>Every institutional and individual order, with its current production stage.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.orders.create') }}">
            <x-icon name="plus" /> New order
        </a>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.orders.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, customer, phone, organisation">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $status)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $status['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="category">Category</label>
                <select class="select" id="category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="institution">Institution</label>
                <select class="select" id="institution" name="institution">
                    <option value="">All institutions</option>
                    @foreach ($institutions as $institution)
                        <option value="{{ $institution->id }}" @selected((string) ($filters['institution'] ?? '') === (string) $institution->id)>{{ $institution->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date_from">From</label>
                <input class="input" type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="date_to">To</label>
                <input class="input" type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.orders.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($orders->isEmpty())
            <div class="table-empty">
                <strong>No orders found</strong>
                Change the filters or create the first order.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Expected</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="nowrap">
                                    <span class="strong">{{ $order->reference }}</span>
                                    <span class="sub">{{ $order->created_at->format('d M Y') }}</span>
                                </td>
                                <td>
                                    {{ $order->customer_name }}
                                    <span class="sub">{{ $order->organisation_name ?: $order->phone }}</span>
                                </td>
                                <td>{{ $order->categoryLabel() }}</td>
                                <td>{{ $order->quantity }}</td>
                                <td class="nowrap">{{ $order->expected_completion_date?->format('d M Y') ?: 'Not set' }}</td>
                                <td><span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span></td>
                                <td class="nowrap"><a class="btn btn--outline btn--sm" href="{{ route('admin.orders.show', $order) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $orders])
        @endif
    </div>
@endsection
