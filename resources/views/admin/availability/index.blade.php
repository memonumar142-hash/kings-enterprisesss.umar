@extends('layouts.admin')

@section('title', 'Availability')
@section('heading', 'Availability')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Calendar</span>
            <h1>Availability and time slots</h1>
            <p>Only open dates and active slots appear on the booking page. You control both.</p>
        </div>
    </div>

    <div class="avail-grid">
        <div class="card card--flush">
            <div class="card__head">
                <h2>Open dates</h2>
                <span class="hint">{{ $days->count() }} upcoming dates</span>
            </div>

            <form method="POST" action="{{ route('admin.availability.days.store') }}" class="filter-form" style="padding:16px 20px;border-bottom:1px solid var(--line)">
                @csrf
                <div class="field">
                    <label for="date">Open a new date</label>
                    <input class="input" type="date" id="date" name="date" value="{{ old('date') }}" min="{{ now()->toDateString() }}" required>
                </div>
                <div class="field field--grow">
                    <label for="note">Note (optional, internal)</label>
                    <input class="input" type="text" id="note" name="note" value="{{ old('note') }}" maxlength="120" placeholder="For example: extra staff available">
                </div>
                <button class="btn btn--navy" type="submit">Add date</button>
            </form>

            @if ($days->isEmpty())
                <div class="empty-note">No open dates. Add the first date so customers can book.</div>
            @else
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Note</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($days as $day)
                                <tr>
                                    <td>
                                        <span class="strong">{{ $day->date->format('j M Y') }}</span>
                                        <span class="sub">{{ $day->date->format('l') }}</span>
                                    </td>
                                    <td>{{ $day->note ?: '—' }}</td>
                                    <td>
                                        <span class="badge {{ $day->is_open ? 'badge--completed' : 'badge--rejected' }}">
                                            {{ $day->is_open ? 'Open' : 'Closed' }}
                                        </span>
                                    </td>
                                    <td class="nowrap">
                                        <div class="row-actions">
                                            <a class="btn btn--outline btn--sm" href="{{ route('admin.availability.days.show', $day) }}">Slots</a>
                                            <form method="POST" action="{{ route('admin.availability.days.toggle', $day) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn--outline btn--sm" type="submit">{{ $day->is_open ? 'Close' : 'Open' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.availability.days.destroy', $day) }}" data-confirm="Remove this date from the calendar?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn--danger btn--sm" type="submit">Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card card--flush">
            <div class="card__head">
                <h2>Time slots</h2>
            </div>

            <form method="POST" action="{{ route('admin.availability.slots.store') }}" style="padding:16px 20px;border-bottom:1px solid var(--line)">
                @csrf
                <div class="field">
                    <label for="label">Slot label</label>
                    <input class="input" type="text" id="label" name="label" value="{{ old('label') }}" maxlength="60" placeholder="10:00 AM – 11:00 AM" required>
                </div>
                <div class="admin-form-grid" style="margin-top:10px">
                    <div class="field">
                        <label for="start_time">Start</label>
                        <input class="input" type="time" id="start_time" name="start_time" value="{{ old('start_time') }}" required>
                    </div>
                    <div class="field">
                        <label for="end_time">End</label>
                        <input class="input" type="time" id="end_time" name="end_time" value="{{ old('end_time') }}" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn--navy" type="submit">Add slot</button>
                </div>
            </form>

            @if ($slots->isEmpty())
                <div class="empty-note">No time slots yet. Add at least one slot.</div>
            @else
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Slot</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($slots as $slot)
                                <tr>
                                    <td>
                                        <span class="strong">{{ $slot->label }}</span>
                                        <span class="sub">{{ $slot->start_time }} – {{ $slot->end_time }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $slot->is_active ? 'badge--completed' : 'badge--rejected' }}">
                                            {{ $slot->is_active ? 'Active' : 'Disabled' }}
                                        </span>
                                    </td>
                                    <td class="nowrap">
                                        <div class="row-actions">
                                            <form method="POST" action="{{ route('admin.availability.slots.toggle', $slot) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn--outline btn--sm" type="submit">{{ $slot->is_active ? 'Disable' : 'Enable' }}</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.availability.slots.destroy', $slot) }}" data-confirm="Delete this time slot?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn--danger btn--sm" type="submit">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>How availability works</h2>
        </div>
        <ul style="margin:0;padding-left:18px;color:var(--muted);font-size:12.5px;line-height:1.9">
            <li>A date appears on the booking page only when it is open and has at least one free slot.</li>
            <li>Each slot holds one appointment. Pending and confirmed appointments hold the slot.</li>
            <li>Rejecting an appointment releases its slot for other customers.</li>
            <li>Use the Slots button on a date to block individual times for that day.</li>
        </ul>
    </div>
@endsection
