@extends('layouts.admin')

@section('title', 'Appointments')
@section('heading', 'Appointments')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Booking management</span>
            <h1>Appointments</h1>
            <p>Review requests, approve or reject them, reschedule and mark completed.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('appointments.create') }}" target="_blank" rel="noopener">Open booking page</a>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.appointments.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, name, phone, email, organisation">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Appointment::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="service">Service</label>
                <select class="select" id="service" name="service">
                    <option value="">All services</option>
                    @foreach ($services as $service)
                        <option value="{{ $service['slug'] }}" @selected(($filters['service'] ?? '') === $service['slug'])>{{ $service['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date_from">From date</label>
                <input class="input" type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="date_to">To date</label>
                <input class="input" type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.appointments.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($appointments->isEmpty())
            <div class="table-empty">
                <strong>No appointments found</strong>
                Change the filters, or check that customers can book from the public booking page.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Date &amp; time</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr>
                                <td class="nowrap">
                                    <span class="strong">{{ $appointment->reference }}</span>
                                    <span class="sub">{{ $appointment->created_at->format('d M Y') }}</span>
                                </td>
                                <td>
                                    <span class="strong">{{ $appointment->name }}</span>
                                    <span class="sub">{{ $appointment->phone }}{{ $appointment->organisation ? ' · '.$appointment->organisation : '' }}</span>
                                </td>
                                <td>{{ $appointment->service_name }}</td>
                                <td class="nowrap">
                                    {{ $appointment->appointment_date->format('d M Y') }}
                                    <span class="sub">{{ $appointment->time_label }}</span>
                                </td>
                                <td>{{ $appointment->appointment_type === 'shop' ? 'Shop visit' : 'Outside request' }}</td>
                                <td><span class="badge badge--{{ $appointment->status }}">{{ $appointment->statusLabel() }}</span></td>
                                <td class="nowrap">
                                    <a class="btn btn--outline btn--sm" href="{{ route('admin.appointments.show', $appointment) }}">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $appointments])
        @endif
    </div>
@endsection
