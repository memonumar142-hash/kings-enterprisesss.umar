@extends('layouts.account')

@section('title', 'My appointments')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Appointments</span>
            <h1>Appointment history</h1>
            <p>Bookings appear here after you submit the public booking form with the same phone or email.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('appointments.create') }}">Book new appointment</a>
    </div>

    <div class="card card--flush">
        @if ($appointments->isEmpty())
            <div class="empty-note">No appointments yet.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Reference</th><th>Service</th><th>Date &amp; time</th><th>Type</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr>
                                <td class="strong nowrap">{{ $appointment->reference }}</td>
                                <td>{{ $appointment->service_name }}</td>
                                <td class="nowrap">{{ $appointment->appointment_date->format('d M Y') }}<span class="sub">{{ $appointment->time_label }}</span></td>
                                <td>{{ $appointment->typeLabel() }}</td>
                                <td><span class="badge badge--{{ $appointment->status }}">{{ $appointment->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $appointments])
        @endif
    </div>
@endsection
