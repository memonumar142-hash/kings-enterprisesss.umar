@extends('layouts.admin')

@section('title', 'Measurements')
@section('heading', 'Measurements')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Private customer data</span>
            <h1>Measurements</h1>
            <p>Measurement records are visible only to administrators and the customer they belong to.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.measurements.create') }}">
            <x-icon name="plus" /> Record measurement
        </a>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.measurements.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Customer name or phone">
            </div>
            <div class="field">
                <label for="garment">Garment</label>
                <select class="select" id="garment" name="garment">
                    <option value="">All garments</option>
                    @foreach ($garments as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['garment'] ?? '') === $value)>{{ $label }}</option>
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
                <a class="btn btn--outline" href="{{ route('admin.measurements.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($measurements->isEmpty())
            <div class="table-empty">
                <strong>No measurements found</strong>
                Record a measurement from an order, or add one here.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Customer</th><th>Garment</th><th>Order</th><th>Measured</th><th>Values</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($measurements as $measurement)
                            <tr>
                                <td>
                                    <span class="strong">{{ $measurement->customer_name }}</span>
                                    <span class="sub">{{ $measurement->phone ?: 'No phone' }}</span>
                                </td>
                                <td>{{ $measurement->garmentLabel() }}</td>
                                <td>
                                    @if ($measurement->order)
                                        <a href="{{ route('admin.orders.show', $measurement->order) }}">{{ $measurement->order->reference }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="nowrap">{{ $measurement->measured_on->format('d M Y') }}</td>
                                <td>{{ count($measurement->filledValues()) }}</td>
                                <td class="nowrap"><a class="btn btn--outline btn--sm" href="{{ route('admin.measurements.show', $measurement) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $measurements])
        @endif
    </div>
@endsection
