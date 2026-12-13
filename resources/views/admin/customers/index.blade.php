@extends('layouts.admin')

@section('title', 'Customers')
@section('heading', 'Customers')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Customer records</span>
            <h1>Customers</h1>
            <p>Registered accounts and customer history grouped by phone number.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.customers.index') }}">
            <div class="field field--grow">
                <label for="q">Search customers</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}" placeholder="Name, phone, email or organisation">
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Search</button>
                <a class="btn btn--outline" href="{{ route('admin.customers.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Customer accounts</h2></div>
        @if ($accounts->isEmpty())
            <div class="empty-note">No customer accounts found. Customers can register from the website.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Organisation</th><th>Joined</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td class="strong">{{ $account->name }}</td>
                                <td>{{ $account->email }}</td>
                                <td class="nowrap">{{ $account->phone ?: '—' }}</td>
                                <td>{{ $account->organisation ?: '—' }}</td>
                                <td class="nowrap">{{ $account->created_at->format('d M Y') }}</td>
                                <td class="nowrap">
                                    @if ($account->phone)
                                        <a class="btn btn--outline btn--sm" href="{{ route('admin.customers.show', $account->phone) }}">History</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $accounts])
        @endif
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Customer history by phone</h2></div>
        @if ($customers->isEmpty())
            <div class="table-empty">
                <strong>No customers found</strong>
                Customer records appear after the first appointment request or order.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Customer</th><th>Phone</th><th>Organisation</th><th>Appointments</th><th>Last appointment</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td>
                                    <span class="strong">{{ $customer->name }}</span>
                                    <span class="sub">{{ $customer->email ?: 'No email recorded' }}</span>
                                </td>
                                <td class="nowrap">{{ $customer->phone }}</td>
                                <td>{{ $customer->organisation ?: '—' }}</td>
                                <td>{{ $customer->appointments_count }}</td>
                                <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($customer->last_appointment)->format('d M Y') }}</td>
                                <td class="nowrap">
                                    <a class="btn btn--outline btn--sm" href="{{ route('admin.customers.show', $customer->phone) }}">History</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $customers])
        @endif
    </div>
@endsection
