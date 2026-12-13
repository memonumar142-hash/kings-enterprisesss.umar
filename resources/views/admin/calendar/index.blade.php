@extends('layouts.admin')

@section('title', 'Calendar')
@section('heading', 'Calendar')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Schedule</span>
            <h1>{{ $month->format('F Y') }}</h1>
            <p>Appointments and expected order completion dates.</p>
        </div>
        <div class="row-actions">
            <a class="btn btn--outline" href="{{ route('admin.calendar.index', ['month' => $previous]) }}">Previous</a>
            <a class="btn btn--outline" href="{{ route('admin.calendar.index') }}">This month</a>
            <a class="btn btn--outline" href="{{ route('admin.calendar.index', ['month' => $next]) }}">Next</a>
        </div>
    </div>

    <div class="card card--flush">
        <div class="calendar-grid">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayName)
                <div class="calendar-head">{{ $dayName }}</div>
            @endforeach

            @foreach ($weeks as $week)
                @foreach ($week as $day)
                    <div class="calendar-day {{ $day['date']->month !== $month->month ? 'is-muted' : '' }} {{ $day['date']->isToday() ? 'is-today' : '' }}">
                        <span class="calendar-day__number">{{ $day['date']->day }}</span>

                        @foreach ($day['appointments'] as $appointment)
                            <a class="calendar-event" href="{{ route('admin.appointments.show', $appointment) }}">
                                {{ $appointment->time_label }} · {{ Str::limit($appointment->name, 16) }}
                            </a>
                        @endforeach

                        @foreach ($day['orders'] as $order)
                            <a class="calendar-event calendar-event--order" href="{{ route('admin.orders.show', $order) }}">
                                Order {{ $order->reference }} due
                            </a>
                        @endforeach
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="row-actions">
            <span class="badge badge--confirmed">Appointment</span>
            <span class="badge badge--quoted">Expected order completion</span>
        </div>
        <p class="hint" style="margin-top:8px">Expected completion dates are set by the administrator on each order. They are planning dates, not automatic promises.</p>
    </div>
@endsection
