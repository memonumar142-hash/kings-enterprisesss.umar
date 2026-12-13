@extends('layouts.admin')

@section('title', 'Slots for '.$day->date->format('j M Y'))
@section('heading', 'Day availability')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Availability</span>
            <h1>{{ $day->date->format('l, j F Y') }}</h1>
            <p>Block or release individual time slots for this date.</p>
        </div>
        <div class="row-actions">
            <span class="badge {{ $day->is_open ? 'badge--completed' : 'badge--rejected' }}">{{ $day->is_open ? 'Date open' : 'Date closed' }}</span>
            <a class="btn btn--outline" href="{{ route('admin.availability.index') }}">Back to availability</a>
        </div>
    </div>

    @if (! $day->is_open)
        <div class="alert alert--info">
            <x-icon name="info" />
            <span>This date is closed. Customers cannot book it until you open it again.</span>
        </div>
    @endif

    @if ($allSlots->isEmpty())
        <div class="card table-empty">
            <strong>No time slots defined</strong>
            Add time slots from the availability page first.
        </div>
    @else
        <div class="card">
            <div class="card__head">
                <h2>Slots for this date</h2>
            </div>

            <div class="slot-grid-admin">
                @foreach ($allSlots as $slot)
                    @php
                        $isBlocked = in_array($slot->id, $blocked, true);
                        $state = collect($slots)->firstWhere('id', $slot->id);
                        $reason = $state['reason'] ?? null;
                        $isBooked = $reason === 'Already booked';
                    @endphp

                    <div class="slot-admin {{ $isBlocked ? 'is-blocked' : '' }} {{ $isBooked ? 'is-booked' : '' }}">
                        <strong>{{ $slot->label }}</strong>
                        <span>
                            @if ($isBooked)
                                Booked by an active appointment
                            @elseif ($isBlocked)
                                Blocked for this date
                            @elseif (! $slot->is_active)
                                Slot disabled
                            @elseif ($reason)
                                {{ $reason }}
                            @else
                                Available
                            @endif
                        </span>

                        @if ($slot->is_active)
                            <form method="POST" action="{{ route('admin.availability.blocks.toggle', [$day, $slot]) }}">
                                @csrf
                                <button class="btn {{ $isBlocked ? 'btn--outline' : 'btn--danger' }} btn--sm" type="submit" @disabled($isBooked)>
                                    {{ $isBlocked ? 'Release slot' : 'Block slot' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="hint" style="margin-top:16px">Blocking a slot affects only this date. Disable a slot on the availability page to remove it from every date.</p>
        </div>
    @endif
@endsection
