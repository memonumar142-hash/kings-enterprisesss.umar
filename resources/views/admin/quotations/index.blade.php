@extends('layouts.admin')

@section('title', 'Quotations')
@section('heading', 'Quotations')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Commercial</span>
            <h1>Quotations</h1>
            <p>Itemised quotations with administrator-confirmed unit prices.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.quotations.create') }}"><x-icon name="plus" /> New quotation</a>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.quotations.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, customer, organisation, phone">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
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
                <a class="btn btn--outline" href="{{ route('admin.quotations.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($quotations->isEmpty())
            <div class="table-empty">
                <strong>No quotations found</strong>
                Prepare a quotation from an order, an institution or a bulk enquiry.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Reference</th><th>Customer</th><th>Total</th><th>Valid until</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($quotations as $quotation)
                            <tr>
                                <td class="nowrap"><span class="strong">{{ $quotation->reference }}</span><span class="sub">{{ $quotation->created_at->format('d M Y') }}</span></td>
                                <td>{{ $quotation->customer_name }}<span class="sub">{{ $quotation->organisation ?: ($quotation->phone ?: 'Individual') }}</span></td>
                                <td class="nowrap">{{ money_inr($quotation->total) }}</td>
                                <td class="nowrap">{{ $quotation->valid_until?->format('d M Y') ?: '—' }}</td>
                                <td><span class="badge badge--{{ $quotation->status === 'accepted' ? 'completed' : ($quotation->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $quotation->statusLabel() }}</span></td>
                                <td class="nowrap"><a class="btn btn--outline btn--sm" href="{{ route('admin.quotations.show', $quotation) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $quotations])
        @endif
    </div>
@endsection
