@extends('layouts.admin')

@section('title', 'Invoices')
@section('heading', 'Invoices')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Accounts</span>
            <h1>Invoices</h1>
            <p>Itemised invoices with payment status recorded by the administrator.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.invoices.create') }}"><x-icon name="plus" /> New invoice</a>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.invoices.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Invoice number, customer, organisation, phone">
            </div>
            <div class="field">
                <label for="payment">Payment status</label>
                <select class="select" id="payment" name="payment">
                    <option value="">All statuses</option>
                    @foreach ($paymentStatuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['payment'] ?? '') === $value)>{{ $label }}</option>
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
                <a class="btn btn--outline" href="{{ route('admin.invoices.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($invoices->isEmpty())
            <div class="table-empty">
                <strong>No invoices found</strong>
                Create an invoice directly or convert an accepted quotation.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Paid</th><th>Balance</th><th>Payment</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td class="nowrap"><span class="strong">{{ $invoice->number }}</span><span class="sub">{{ $invoice->invoice_date->format('d M Y') }}</span></td>
                                <td>{{ $invoice->customer_name }}<span class="sub">{{ $invoice->organisation ?: 'Individual' }}</span></td>
                                <td class="nowrap">{{ money_inr($invoice->total) }}</td>
                                <td class="nowrap">{{ money_inr($invoice->amount_paid) }}</td>
                                <td class="nowrap">{{ money_inr($invoice->balance()) }}</td>
                                <td><span class="badge badge--{{ $invoice->payment_status === 'paid' ? 'completed' : ($invoice->payment_status === 'partial' ? 'pending' : 'rejected') }}">{{ $invoice->paymentLabel() }}</span></td>
                                <td class="nowrap"><a class="btn btn--outline btn--sm" href="{{ route('admin.invoices.show', $invoice) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $invoices])
        @endif
    </div>
@endsection
