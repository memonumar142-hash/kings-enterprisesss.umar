@extends('layouts.admin')

@section('title', 'Reports')
@section('heading', 'Reports')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Business analytics</span>
            <h1>Reports</h1>
            <p>Real records from the database for the selected date range. No estimates or invented figures.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">Export CSV</a>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.reports.index') }}">
            <div class="field">
                <label for="from">From</label>
                <input class="input" type="date" id="from" name="from" value="{{ $from->toDateString() }}">
            </div>
            <div class="field">
                <label for="to">To</label>
                <input class="input" type="date" id="to" name="to" value="{{ $to->toDateString() }}">
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Apply range</button>
                <a class="btn btn--outline" href="{{ route('admin.reports.index') }}">This month</a>
            </div>
        </form>
    </div>

    <div class="stats-grid">
        <div class="stat-card stat-card--ink"><span>Enquiries</span><strong>{{ $summary['enquiries'] }}</strong><small>{{ $from->format('d M') }} – {{ $to->format('d M Y') }}</small></div>
        <div class="stat-card"><span>Appointments</span><strong>{{ $summary['appointments'] }}</strong><small>Requests in the range</small></div>
        <div class="stat-card"><span>Orders</span><strong>{{ $summary['orders'] }}</strong><small>{{ $summary['completed_orders'] }} delivered · {{ $summary['pending_orders'] }} pending</small></div>
        <div class="stat-card"><span>Revenue recorded</span><strong style="font-size:22px">{{ money_inr($summary['revenue']) }}</strong><small>Invoice totals in the range</small></div>
    </div>

    <div class="mini-stats">
        <div class="mini-stat"><x-icon name="folder" /><span><strong>{{ money_inr($summary['collected']) }}</strong><span>Collected from invoices</span></span></div>
        <div class="mini-stat"><x-icon name="alert" /><span><strong>{{ money_inr($summary['outstanding']) }}</strong><span>Outstanding invoice balance</span></span></div>
        <div class="mini-stat"><x-icon name="grid" /><span><strong>{{ $summary['pending_quotations'] }}</strong><span>Pending quotations ({{ $summary['quotations'] }} total)</span></span></div>
        <div class="mini-stat"><x-icon name="users" /><span><strong>{{ $summary['invoices'] }}</strong><span>Invoices issued</span></span></div>
    </div>

    <div class="split-lists">
        <div class="card card--flush">
            <div class="card__head"><h2>Monthly trend</h2></div>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Month</th><th>Enquiries</th><th>Appointments</th><th>Orders</th><th>Revenue</th></tr></thead>
                    <tbody>
                        @foreach ($summary['monthly'] as $row)
                            <tr>
                                <td class="strong">{{ $row['label'] }}</td>
                                <td>{{ $row['enquiries'] }}</td>
                                <td>{{ $row['appointments'] }}</td>
                                <td>{{ $row['orders'] }}</td>
                                <td>{{ money_inr($row['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <div class="card card--flush">
                <div class="card__head"><h2>Order categories</h2></div>
                @if ($summary['order_categories']->isEmpty())
                    <div class="empty-note">No orders in this range.</div>
                @else
                    @foreach ($summary['order_categories'] as $category => $count)
                        <div class="list-row">
                            <div class="stretch"><strong>{{ $categories[$category] ?? $category }}</strong></div>
                            <span class="badge badge--completed">{{ $count }}</span>
                        </div>
                    @endforeach
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Most requested services</h2></div>
                @if ($summary['top_services']->isEmpty())
                    <div class="empty-note">No appointments in this range.</div>
                @else
                    @foreach ($summary['top_services'] as $service => $count)
                        <div class="list-row">
                            <div class="stretch"><strong>{{ $service }}</strong></div>
                            <span class="badge badge--reviewing">{{ $count }}</span>
                        </div>
                    @endforeach
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Payment status</h2></div>
                @forelse ($summary['payment_statuses'] as $status => $count)
                    <div class="list-row">
                        <div class="stretch"><strong>{{ $paymentStatuses[$status] ?? $status }}</strong></div>
                        <span class="badge badge--{{ $status === 'paid' ? 'completed' : ($status === 'partial' ? 'pending' : 'rejected') }}">{{ $count }}</span>
                    </div>
                @empty
                    <div class="empty-note">No invoices in this range.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
