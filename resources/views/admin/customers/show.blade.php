@extends('layouts.admin')

@section('title', 'Customer '.$name)
@section('heading', 'Customer history')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Customer profile</span>
            <h1>{{ $name }} @if ($isRepeat)<span class="badge badge--quoted">Repeat customer</span>@endif</h1>
            <p>{{ $phone }}{{ $email ? ' · '.$email : '' }} · {{ $shopOrders->count() }} shop order(s) · {{ $orders->count() }} tailoring order(s) · {{ $appointments->count() }} appointment(s)</p>
            @if ($account)
                <p class="small">Registered {{ $account->created_at->format('d M Y') }} · Last sign in {{ $account->last_login_at?->format('d M Y') ?: 'never' }}</p>
            @endif
        </div>
        <div class="row-actions">
            <a class="btn btn--gold" href="{{ route('admin.orders.create') }}">New order</a>
            <a class="btn btn--outline" href="{{ route('admin.customers.index') }}">Back to customers</a>
        </div>
    </div>

    @if ($account)
        <div class="card">
            <div class="card__head"><h2>Customer account</h2></div>
            <dl class="detail-list">
                <div class="detail-row"><dt>Name</dt><dd>{{ $account->name }}</dd></div>
                <div class="detail-row"><dt>Email</dt><dd>{{ $account->email }}</dd></div>
                <div class="detail-row"><dt>Phone</dt><dd>{{ $account->phone ?: '—' }}</dd></div>
                <div class="detail-row"><dt>Organisation</dt><dd>{{ $account->organisation ?: '—' }}</dd></div>
                <div class="detail-row"><dt>Joined</dt><dd>{{ $account->created_at->format('d M Y') }}</dd></div>
                <div class="detail-row"><dt>Last sign in</dt><dd>{{ $account->last_login_at?->format('d M Y, g:i A') ?: 'Never' }}</dd></div>
            </dl>
        </div>
    @endif

    <div class="card card--flush">
        <div class="card__head">
            <h2>Online shop orders</h2>
            <span class="hint">Order history from the website shop.</span>
        </div>
        @if ($shopOrders->isEmpty())
            <div class="empty-note">No online shop orders for this customer.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Order</th><th>Items</th><th>Total</th><th>Payment</th><th>Placed</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($shopOrders as $shopOrder)
                            <tr>
                                <td class="strong nowrap">{{ $shopOrder->reference }}</td>
                                <td>{{ $shopOrder->items_count }}</td>
                                <td class="nowrap">{{ money_inr((float) $shopOrder->total) }}</td>
                                <td class="nowrap">{{ $shopOrder->paymentMethodLabel() }}<span class="sub">{{ $shopOrder->paymentStatusLabel() }}</span></td>
                                <td class="nowrap">{{ $shopOrder->placed_at?->format('d M Y') }}</td>
                                <td><span class="badge badge--new">{{ $shopOrder->statusLabel() }}</span></td>
                                <td><a class="btn btn--outline btn--sm" href="{{ route('admin.shop-orders.show', $shopOrder) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card card--flush">
        <div class="card__head">
            <h2>Delivery addresses</h2>
            <span class="hint">Use these addresses to fulfil orders.</span>
        </div>
        @if ($addresses->isEmpty())
            <div class="empty-note">No address recorded yet.</div>
        @else
            <div class="address-grid">
                @foreach ($addresses as $address)
                    <div class="address-card">
                        <strong>{{ $address['label'] }}</strong>
                        <p>{!! implode('<br>', array_map(fn ($line) => e($line), $address['lines'])) !!}</p>
                        @if ($address['recorded'])
                            <span class="sub">Recorded {{ $address['recorded']->format('d M Y') }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Tailoring orders</h2></div>
        @if ($orders->isEmpty())
            <div class="empty-note">No orders recorded for this phone number.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Reference</th><th>Category</th><th>Qty</th><th>Expected</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="strong nowrap">{{ $order->reference }}</td>
                                <td>{{ $order->categoryLabel() }}</td>
                                <td>{{ $order->quantity }}</td>
                                <td class="nowrap">{{ $order->expected_completion_date?->format('d M Y') ?: '—' }}</td>
                                <td><span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span></td>
                                <td><a class="btn btn--outline btn--sm" href="{{ route('admin.orders.show', $order) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="detail-grid">
        <div class="card card--flush">
            <div class="card__head"><h2>Quotations</h2></div>
            @if ($quotations->isEmpty())
                <div class="empty-note">No quotations.</div>
            @else
                @foreach ($quotations as $quotation)
                    <a class="list-row" href="{{ route('admin.quotations.show', $quotation) }}">
                        <div class="stretch"><strong>{{ $quotation->reference }}</strong><small>{{ money_inr($quotation->total) }} · {{ $quotation->statusLabel() }}</small></div>
                        <x-icon name="chevron-right" />
                    </a>
                @endforeach
            @endif
        </div>

        <div class="card card--flush">
            <div class="card__head"><h2>Invoices</h2></div>
            @if ($invoices->isEmpty())
                <div class="empty-note">No invoices.</div>
            @else
                @foreach ($invoices as $invoice)
                    <a class="list-row" href="{{ route('admin.invoices.show', $invoice) }}">
                        <div class="stretch"><strong>{{ $invoice->number }}</strong><small>{{ money_inr($invoice->total) }} · {{ $invoice->paymentLabel() }}</small></div>
                        <x-icon name="chevron-right" />
                    </a>
                @endforeach
            @endif
        </div>
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Measurements (private)</h2></div>
        @if ($measurements->isEmpty())
            <div class="empty-note">No measurements recorded.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Garment</th><th>Measured</th><th>Order</th><th>Values</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($measurements as $measurement)
                            <tr>
                                <td>{{ $measurement->garmentLabel() }}</td>
                                <td class="nowrap">{{ $measurement->measured_on->format('d M Y') }}</td>
                                <td>{{ $measurement->order?->reference ?: '—' }}</td>
                                <td>{{ count($measurement->filledValues()) }}</td>
                                <td><a class="btn btn--outline btn--sm" href="{{ route('admin.measurements.show', $measurement) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Appointments</h2></div>
        @if ($appointments->isEmpty())
            <div class="empty-note">No appointments recorded for this phone number.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Reference</th><th>Service</th><th>Date &amp; time</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr>
                                <td class="strong nowrap">{{ $appointment->reference }}</td>
                                <td>{{ $appointment->service_name }}</td>
                                <td class="nowrap">{{ $appointment->appointment_date->format('d M Y') }}<span class="sub">{{ $appointment->time_label }}</span></td>
                                <td><span class="badge badge--{{ $appointment->status }}">{{ $appointment->statusLabel() }}</span></td>
                                <td><a class="btn btn--outline btn--sm" href="{{ route('admin.appointments.show', $appointment) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Bulk enquiries</h2></div>
        @if ($enquiries->isEmpty())
            <div class="empty-note">No bulk enquiries recorded for this phone number.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Reference</th><th>Organisation</th><th>Qty</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($enquiries as $enquiry)
                            <tr>
                                <td class="strong nowrap">{{ $enquiry->reference }}</td>
                                <td>{{ $enquiry->name }}</td>
                                <td>{{ $enquiry->quantity }}</td>
                                <td><span class="badge badge--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span></td>
                                <td><a class="btn btn--outline btn--sm" href="{{ route('admin.enquiries.show', $enquiry) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
