@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Business overview</span>
            <h1>Welcome back, {{ auth()->user()->name }}</h1>
            <p>Customers, orders, quotations and appointments in one place.</p>
        </div>
        <div class="row-actions">
            <a class="btn btn--outline" href="{{ route('admin.orders.create') }}">New order</a>
            <a class="btn btn--gold" href="{{ route('admin.quotations.create') }}">New quotation</a>
        </div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.dashboard') }}">
            <div class="field field--grow">
                <label for="q">Quick search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}" placeholder="Customer name, phone, email, order reference or institution">
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Search</button>
                @if ($term !== '')
                    <a class="btn btn--outline" href="{{ route('admin.dashboard') }}">Clear</a>
                @endif
            </div>
        </form>
    </div>

    @if ($searchResults)
        <div class="card card--flush">
            <div class="card__head"><h2>Results for "{{ $term }}"</h2></div>
            @php $hasResults = $searchResults['customers']->isNotEmpty() || $searchResults['orders']->isNotEmpty() || $searchResults['institutions']->isNotEmpty(); @endphp
            @if (! $hasResults)
                <div class="empty-note">No matching customers, orders or institutions.</div>
            @else
                @foreach ($searchResults['customers'] as $customer)
                    <a class="list-row" href="{{ $customer->phone ? route('admin.customers.show', $customer->phone) : route('admin.customers.index', ['q' => $customer->email]) }}">
                        <div class="stretch"><strong>{{ $customer->name }}</strong><small>Customer account · {{ $customer->email }}</small></div>
                        <x-icon name="chevron-right" />
                    </a>
                @endforeach
                @foreach ($searchResults['orders'] as $order)
                    <a class="list-row" href="{{ route('admin.orders.show', $order) }}">
                        <div class="stretch"><strong>{{ $order->reference }} · {{ $order->customer_name }}</strong><small>{{ $order->categoryLabel() }} · {{ $order->statusLabel() }}</small></div>
                        <x-icon name="chevron-right" />
                    </a>
                @endforeach
                @foreach ($searchResults['institutions'] as $institution)
                    <a class="list-row" href="{{ route('admin.institutions.show', $institution) }}">
                        <div class="stretch"><strong>{{ $institution->name }}</strong><small>{{ $institution->categoryLabel() }} · {{ $institution->city ?: 'No city recorded' }}</small></div>
                        <x-icon name="chevron-right" />
                    </a>
                @endforeach
            @endif
        </div>
    @endif

    <div class="stats-grid">
        <a class="stat-card stat-card--ink" href="{{ route('admin.customers.index') }}">
            <span>Total customers</span>
            <strong>{{ $stats['customers'] }}</strong>
            <small>Registered customer accounts</small>
        </a>
        <a class="stat-card" href="{{ route('admin.enquiries.index', ['status' => 'new']) }}">
            <span>New enquiries</span>
            <strong>{{ $stats['new_enquiries'] }}</strong>
            <small>Waiting for a response</small>
        </a>
        <a class="stat-card" href="{{ route('admin.appointments.index', ['status' => 'pending']) }}">
            <span>Pending appointments</span>
            <strong>{{ $stats['pending_appointments'] }}</strong>
            <small>Need confirmation</small>
        </a>
        <a class="stat-card" href="{{ route('admin.orders.index') }}">
            <span>Active orders</span>
            <strong>{{ $stats['active_orders'] }}</strong>
            <small>{{ $stats['completed_orders'] }} delivered</small>
        </a>
    </div>

    <div class="mini-stats">
        <a class="mini-stat" href="{{ route('admin.quotations.index', ['status' => 'sent']) }}">
            <x-icon name="grid" />
            <span>
                <strong>{{ $stats['pending_quotations'] }}</strong>
                <span>Pending quotations</span>
            </span>
        </a>
        <a class="mini-stat" href="{{ route('admin.invoices.index', ['payment' => 'unpaid']) }}">
            <x-icon name="folder" />
            <span>
                <strong>{{ $stats['outstanding_invoices'] }}</strong>
                <span>Outstanding invoices · {{ money_inr($stats['outstanding_amount']) }}</span>
            </span>
        </a>
        <a class="mini-stat" href="{{ route('admin.fabrics.index', ['low' => 1]) }}">
            <x-icon name="setup" />
            <span>
                <strong>{{ $stats['low_stock'] }}</strong>
                <span>Low stock fabrics</span>
            </span>
        </a>
        <a class="mini-stat" href="{{ route('admin.notifications.index') }}">
            <x-icon name="info" />
            <span>
                <strong>{{ $stats['unread_notifications'] }}</strong>
                <span>Unread notifications</span>
            </span>
        </a>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Product collections</h2>
            <div class="card__actions">
                <a class="btn btn--gold btn--sm" href="{{ route('admin.company-products.create') }}">
                    <x-icon name="plus" /> Add product
                </a>
                <a class="btn btn--outline btn--sm" href="{{ route('admin.company-products.index') }}">Manage products</a>
            </div>
        </div>

        <div class="collection-stats">
            <a class="collection-stat" href="{{ route('admin.company-products.index') }}">
                <span>Total products</span>
                <strong>{{ $stats['total_products'] }}</strong>
                <small>{{ $stats['total_categories'] }} clothing categories</small>
            </a>
            <a class="collection-stat" href="{{ route('admin.company-products.index', ['company' => 'hpcl']) }}">
                <span>HPCL</span>
                <strong>{{ $stats['products_hpcl'] }}</strong>
                <small>Hindustan Petroleum</small>
            </a>
            <a class="collection-stat" href="{{ route('admin.company-products.index', ['company' => 'bpcl']) }}">
                <span>BPCL</span>
                <strong>{{ $stats['products_bpcl'] }}</strong>
                <small>Bharat Petroleum</small>
            </a>
            <a class="collection-stat" href="{{ route('admin.company-products.index', ['company' => 'indianoil']) }}">
                <span>IndianOil</span>
                <strong>{{ $stats['products_indianoil'] }}</strong>
                <small>Indian Oil Corporation</small>
            </a>
        </div>

        @if ($recentProducts->isEmpty())
            <div class="empty-note">No products yet. Add the first uniform to a company collection.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Product</th><th>Collection</th><th>Category</th><th>Added</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recentProducts as $product)
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        @if ($product->image_path)
                                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}">
                                        @else
                                            <span class="product-cell__empty" aria-hidden="true">KE</span>
                                        @endif
                                        <span>
                                            <span class="strong">{{ $product->name }}</span>
                                            <span class="sub">{{ $product->fabric ?: 'No fabric recorded' }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>{{ config('fuel_companies.companies.'.$product->company.'.name') }}</td>
                                <td>{{ $product->categoryLabel() }}</td>
                                <td>{{ $product->created_at->format('d M Y') }}</td>
                                <td><a class="btn btn--outline btn--sm" href="{{ route('admin.company-products.edit', $product) }}">Edit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Order pipeline</h2>
            <a class="btn btn--outline btn--sm" href="{{ route('admin.orders.index') }}">View orders</a>
        </div>
        <div class="pipeline">
            @foreach (\App\Models\Order::statuses() as $key => $status)
                <a class="pipeline__step" href="{{ route('admin.orders.index', ['status' => $key]) }}">
                    <span>{{ $status['label'] }}</span>
                    <strong>{{ (int) ($pipeline[$key] ?? 0) }}</strong>
                </a>
            @endforeach
        </div>
    </div>

    <div class="split-lists">
        <div class="card card--flush">
            <div class="card__head">
                <h2>Latest orders</h2>
                <a class="btn btn--outline btn--sm" href="{{ route('admin.orders.index') }}">View all</a>
            </div>
            @if ($latestOrders->isEmpty())
                <div class="empty-note">No orders yet. Create the first order to start tracking work.</div>
            @else
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr><th>Order</th><th>Customer</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($latestOrders as $order)
                                <tr>
                                    <td>
                                        <span class="strong">{{ $order->reference }}</span>
                                        <span class="sub">{{ $order->categoryLabel() }} · {{ $order->quantity }} items</span>
                                    </td>
                                    <td>
                                        {{ $order->customer_name }}
                                        <span class="sub">{{ $order->organisation_name ?: 'Individual' }}</span>
                                    </td>
                                    <td><span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span></td>
                                    <td><a class="btn btn--outline btn--sm" href="{{ route('admin.orders.show', $order) }}">Open</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <div class="card card--flush">
                <div class="card__head"><h2>Upcoming appointments</h2></div>
                @if ($upcoming->isEmpty())
                    <div class="empty-note">Nothing scheduled ahead.</div>
                @else
                    @foreach ($upcoming as $appointment)
                        <a class="list-row" href="{{ route('admin.appointments.show', $appointment) }}">
                            <div class="stretch">
                                <strong>{{ $appointment->name }}</strong>
                                <small>{{ $appointment->service_name }}</small>
                            </div>
                            <div style="text-align:right">
                                <strong style="font-size:11.5px">{{ $appointment->appointment_date->format('d M') }}</strong>
                                <small>{{ $appointment->time_label }}</small>
                            </div>
                        </a>
                    @endforeach
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Low stock</h2></div>
                @if ($lowStock->isEmpty())
                    <div class="empty-note">No low stock warnings.</div>
                @else
                    @foreach ($lowStock as $fabric)
                        <a class="list-row" href="{{ route('admin.fabrics.show', $fabric) }}">
                            <div class="stretch">
                                <strong>{{ $fabric->name }}</strong>
                                <small>{{ $fabric->colour ?: 'No colour' }} · minimum {{ $fabric->min_stock }} {{ $fabric->unit }}</small>
                            </div>
                            <span class="badge badge--pending">{{ $fabric->quantity }} {{ $fabric->unit }}</span>
                        </a>
                    @endforeach
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Recent activity</h2></div>
                @if ($activities->isEmpty())
                    <div class="empty-note">No recorded activity yet.</div>
                @else
                    @foreach ($activities as $activity)
                        <div class="list-row">
                            <div class="stretch">
                                <strong>{{ $activity->description ?: $activity->action }}</strong>
                                <small>{{ $activity->user?->name ?: 'System' }} · {{ $activity->created_at->diffForHumans() }}</small>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
@endsection
