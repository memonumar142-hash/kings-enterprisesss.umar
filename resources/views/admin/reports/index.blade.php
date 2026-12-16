@extends('layouts.admin')

@section('title', 'Reports')
@section('heading', 'Reports')

@section('content')
    @php
        $maxRevenue = max((float) collect($summary['revenue_trend'])->max('confirmed_revenue'), 1);
        $shopStatuses = config('shop.statuses', []);
        $shopPaymentStatuses = config('shop.payment_statuses', []);
        $shopMethods = config('shop.payment_methods', []);
    @endphp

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
        <p class="hint" style="margin-top:10px">
            <strong>Confirmed revenue</strong> counts only paid payments on orders that are not cancelled, plus recorded invoice payments.
            <strong>Pending payments</strong> are not revenue yet. <strong>Unpaid COD orders</strong> are a separate subset of pending payments.
            Failed, refunded and cancelled payments are excluded from successful revenue totals.
        </p>
    </div>

    <div class="stats-grid">
        <div class="stat-card stat-card--ink"><span>Confirmed revenue</span><strong style="font-size:22px">{{ money_inr($summary['confirmed_revenue']) }}</strong><small>Paid shop payments + invoice collections</small></div>
        <div class="stat-card"><span>Pending payments</span><strong style="font-size:22px">{{ money_inr($summary['pending_payment_amount']) }}</strong><small>{{ $summary['pending_payment_count'] }} pending order or invoice records</small></div>
        <div class="stat-card"><span>Unpaid COD orders</span><strong>{{ $summary['unpaid_cod_count'] }}</strong><small>{{ money_inr($summary['unpaid_cod_amount']) }} not yet collected</small></div>
        <div class="stat-card"><span>Cancelled orders</span><strong>{{ $summary['cancelled_orders'] }}</strong><small>{{ money_inr($summary['cancelled_orders_value']) }} cancelled value</small></div>
    </div>

    <div class="mini-stats">
        <div class="mini-stat"><x-icon name="folder" /><span><strong>{{ money_inr($summary['shop_sales']) }}</strong><span>Shop sales value ({{ $summary['shop_orders'] }} orders, not cancelled)</span></span></div>
        <div class="mini-stat"><x-icon name="check" /><span><strong>{{ money_inr($summary['shop_confirmed_revenue']) }}</strong><span>Confirmed shop payments</span></span></div>
        <div class="mini-stat"><x-icon name="grid" /><span><strong>{{ money_inr($summary['invoice_collected']) }}</strong><span>Invoice collections ({{ $summary['invoices'] }} invoices)</span></span></div>
        <div class="mini-stat"><x-icon name="alert" /><span><strong>{{ money_inr($summary['invoice_outstanding']) }}</strong><span>Outstanding invoice balance</span></span></div>
        <div class="mini-stat"><x-icon name="users" /><span><strong>{{ $summary['new_customers'] }}</strong><span>New customers ({{ $summary['total_customers'] }} total)</span></span></div>
    </div>

    <div class="card card--flush">
        <div class="card__head">
            <h2>Sales and payment summary</h2>
            <span class="small">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</span>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Measure</th><th class="right">Value</th><th>How it is counted</th></tr></thead>
                <tbody>
                    <tr><td class="strong">Confirmed revenue</td><td class="right">{{ money_inr($summary['confirmed_revenue']) }}</td><td>Paid shop payments + invoice collections</td></tr>
                    <tr><td>Shop confirmed revenue</td><td class="right">{{ money_inr($summary['shop_confirmed_revenue']) }}</td><td>Only paid payments on non-cancelled shop orders</td></tr>
                    <tr><td>Invoice collections</td><td class="right">{{ money_inr($summary['invoice_collected']) }}</td><td>Amount paid on invoices in the range</td></tr>
                    <tr><td>Pending payments</td><td class="right">{{ money_inr($summary['pending_payment_amount']) }}</td><td>Pending shop orders + unpaid invoice balances</td></tr>
                    <tr><td>Unpaid COD orders</td><td class="right">{{ money_inr($summary['unpaid_cod_amount']) }}</td><td>COD orders not marked paid ({{ $summary['unpaid_cod_count'] }} orders)</td></tr>
                    <tr><td>Failed payments (excluded)</td><td class="right">{{ money_inr($summary['shop_failed_payment_amount']) }}</td><td>{{ $summary['shop_failed_payment_count'] }} failed payment attempts, never counted as revenue</td></tr>
                    <tr><td>Refunded payments (excluded)</td><td class="right">{{ money_inr($summary['shop_refunded_payment_amount']) }}</td><td>{{ $summary['shop_refunded_payment_count'] }} refunded payments, never counted as revenue</td></tr>
                    <tr><td>Cancelled orders</td><td class="right">{{ money_inr($summary['shop_cancelled_value']) }}</td><td>{{ $summary['cancelled_orders'] }} cancelled orders, excluded from shop sales and revenue</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="split-lists">
        <div class="card card--flush">
            <div class="card__head"><h2>Daily orders</h2><span class="small">{{ $summary['daily']->count() }} days</span></div>
            <div class="table-wrap" style="max-height:460px;overflow:auto">
                <table class="admin-table">
                    <thead><tr><th>Date</th><th class="right">Orders</th><th class="right">Cancelled</th><th class="right">Confirmed revenue</th><th class="right">New customers</th></tr></thead>
                    <tbody>
                        @foreach ($summary['daily'] as $row)
                            <tr>
                                <td class="nowrap">{{ $row['label'] }}</td>
                                <td class="right">{{ $row['orders'] }}</td>
                                <td class="right">{{ $row['cancelled_orders'] }}</td>
                                <td class="right">{{ money_inr($row['confirmed_revenue']) }}</td>
                                <td class="right">{{ $row['new_customers'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <div class="card card--flush">
                <div class="card__head"><h2>Weekly orders</h2></div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Week</th><th class="right">Orders</th><th class="right">Cancelled</th><th class="right">Confirmed revenue</th></tr></thead>
                        <tbody>
                            @foreach ($summary['weekly'] as $row)
                                <tr>
                                    <td class="nowrap">{{ $row['label'] }}</td>
                                    <td class="right">{{ $row['orders'] }}</td>
                                    <td class="right">{{ $row['cancelled_orders'] }}</td>
                                    <td class="right">{{ money_inr($row['confirmed_revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Monthly orders</h2></div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Month</th><th class="right">Shop orders</th><th class="right">Tailoring orders</th><th class="right">Cancelled</th><th class="right">Confirmed revenue</th></tr></thead>
                        <tbody>
                            @foreach ($summary['monthly'] as $row)
                                <tr>
                                    <td class="nowrap">{{ $row['label'] }}</td>
                                    <td class="right">{{ $row['shop_orders'] }}</td>
                                    <td class="right">{{ $row['orders'] }}</td>
                                    <td class="right">{{ $row['cancelled_orders'] }}</td>
                                    <td class="right">{{ money_inr($row['revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Revenue trend</h2><span class="small">Confirmed revenue by day</span></div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Date</th><th class="right">Confirmed revenue</th><th style="width:45%">Trend</th></tr></thead>
                <tbody>
                    @foreach ($summary['revenue_trend'] as $row)
                        <tr>
                            <td class="nowrap">{{ $row['label'] }}</td>
                            <td class="right nowrap">{{ money_inr($row['confirmed_revenue']) }}</td>
                            <td>
                                <div style="height:8px;background:#f1ede3;border-radius:4px;overflow:hidden">
                                    <div style="height:8px;background:#101c32;width:{{ max(2, round(((float) $row['confirmed_revenue'] / $maxRevenue) * 100)) }}%"></div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="split-lists">
        <div class="card card--flush">
            <div class="card__head"><h2>Most popular products</h2><span class="small">Units sold, cancelled orders excluded</span></div>
            @if ($summary['most_popular_products']->isEmpty())
                <div class="empty-note">No shop products sold in this range.</div>
            @else
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Product</th><th>Company</th><th class="right">Units</th><th class="right">Orders</th><th class="right">Value</th></tr></thead>
                        <tbody>
                            @foreach ($summary['most_popular_products'] as $row)
                                <tr>
                                    <td class="strong">{{ $row['name'] }}</td>
                                    <td>{{ $row['company_label'] }}</td>
                                    <td class="right">{{ $row['quantity'] }}</td>
                                    <td class="right">{{ $row['orders_count'] }}</td>
                                    <td class="right">{{ money_inr($row['revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <div class="card card--flush">
                <div class="card__head"><h2>Company-wise orders</h2></div>
                @if ($summary['company_orders']->isEmpty())
                    <div class="empty-note">No company sales in this range.</div>
                @else
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Company</th><th class="right">Orders</th><th class="right">Units</th><th class="right">Value</th></tr></thead>
                            <tbody>
                                @foreach ($summary['company_orders'] as $row)
                                    <tr>
                                        <td class="strong">{{ $row['label'] }}</td>
                                        <td class="right">{{ $row['orders_count'] }}</td>
                                        <td class="right">{{ $row['quantity'] }}</td>
                                        <td class="right">{{ money_inr($row['revenue']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Payment method distribution</h2></div>
                @if ($summary['payment_methods']->isEmpty())
                    <div class="empty-note">No shop orders in this range.</div>
                @else
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Method</th><th class="right">Orders</th><th class="right">Value</th><th class="right">Paid</th><th class="right">Pending</th></tr></thead>
                            <tbody>
                                @foreach ($summary['payment_methods'] as $row)
                                    <tr>
                                        <td class="strong">{{ $row['label'] }}</td>
                                        <td class="right">{{ $row['orders_count'] }}</td>
                                        <td class="right">{{ money_inr($row['value']) }}</td>
                                        <td class="right">{{ $row['paid_count'] }}</td>
                                        <td class="right">{{ $row['pending_count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="split-lists">
        <div class="card card--flush">
            <div class="card__head"><h2>COD orders</h2></div>
            <div class="table-wrap">
                <table class="admin-table">
                    <tbody>
                        <tr><td>All COD orders (not cancelled)</td><td class="right">{{ $summary['cod_orders_count'] }}</td></tr>
                        <tr><td>COD marked paid</td><td class="right">{{ money_inr($summary['cod_paid_amount']) }}</td></tr>
                        <tr><td><strong>Unpaid COD orders</strong></td><td class="right"><strong>{{ money_inr($summary['unpaid_cod_amount']) }}</strong> ({{ $summary['unpaid_cod_count'] }} orders)</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card--flush">
            <div class="card__head"><h2>Customer growth</h2></div>
            <div class="table-wrap">
                <table class="admin-table">
                    <tbody>
                        <tr><td>New customer accounts in range</td><td class="right">{{ $summary['new_customers'] }}</td></tr>
                        <tr><td>Total customer accounts up to end date</td><td class="right">{{ $summary['total_customers'] }}</td></tr>
                        <tr><td>Enquiries in range</td><td class="right">{{ $summary['enquiries'] }}</td></tr>
                        <tr><td>Appointments in range</td><td class="right">{{ $summary['appointments'] }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="split-lists">
        <div class="card card--flush">
            <div class="card__head"><h2>Tailoring order categories</h2></div>
            @if ($summary['order_categories']->isEmpty())
                <div class="empty-note">No tailoring orders in this range.</div>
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
            <div class="card__head"><h2>Shop order status</h2></div>
            @forelse ($summary['shop_statuses'] as $status => $count)
                <div class="list-row">
                    <div class="stretch"><strong>{{ $shopStatuses[$status]['label'] ?? ucfirst($status) }}</strong></div>
                    <span class="badge badge--{{ $status === 'delivered' ? 'completed' : ($status === 'cancelled' ? 'rejected' : 'pending') }}">{{ $count }}</span>
                </div>
            @empty
                <div class="empty-note">No shop orders in this range.</div>
            @endforelse
        </div>
    </div>

    <div class="split-lists">
        <div class="card card--flush">
            <div class="card__head"><h2>Shop payment status</h2></div>
            @forelse ($summary['shop_payment_statuses'] as $status => $count)
                <div class="list-row">
                    <div class="stretch"><strong>{{ $shopPaymentStatuses[$status] ?? ucfirst($status) }}</strong></div>
                    <span class="badge badge--{{ $status === 'paid' ? 'completed' : ($status === 'pending' ? 'pending' : 'rejected') }}">{{ $count }}</span>
                </div>
            @empty
                <div class="empty-note">No shop orders in this range.</div>
            @endforelse
        </div>

        <div class="card card--flush">
            <div class="card__head"><h2>Invoice payment status</h2></div>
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
@endsection
