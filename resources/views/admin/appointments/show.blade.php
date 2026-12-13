@extends('layouts.admin')

@section('title', 'Appointment '.$appointment->reference)
@section('heading', 'Appointment '.$appointment->reference)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Appointment</span>
            <h1>{{ $appointment->reference }}</h1>
            <p>Submitted {{ $appointment->created_at->format('l, j F Y \a\t g:i A') }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $appointment->status }}">{{ $appointment->statusLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('admin.appointments.index') }}">Back to list</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card__head">
                    <h2>Booking details</h2>
                </div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Service</dt><dd><strong>{{ $appointment->service_name }}</strong></dd></div>
                    <div class="detail-row"><dt>Date</dt><dd>{{ $appointment->appointment_date->format('l, j F Y') }}</dd></div>
                    <div class="detail-row"><dt>Time slot</dt><dd>{{ $appointment->time_label }}</dd></div>
                    <div class="detail-row"><dt>Appointment type</dt><dd>{{ $appointment->typeLabel() }}</dd></div>
                    <div class="detail-row"><dt>People to measure</dt><dd>{{ $appointment->people_count }}</dd></div>
                    <div class="detail-row"><dt>Customer notes</dt><dd>{{ $appointment->notes ?: 'None added.' }}</dd></div>
                    <div class="detail-row">
                        <dt>Reviewed</dt>
                        <dd>{{ $appointment->reviewed_at ? $appointment->reviewed_at->format('j M Y, g:i A') : 'Not reviewed yet' }}</dd>
                    </div>
                    <div class="detail-row"><dt>Admin note</dt><dd>{{ $appointment->admin_note ?: 'No internal note.' }}</dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>Update status</h2>
                </div>
                <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}">
                    @csrf
                    @method('PATCH')

                    <div class="field">
                        <label for="admin_note">Internal note (optional)</label>
                        <textarea class="textarea" id="admin_note" name="admin_note" rows="3" maxlength="1500" placeholder="Reason for rejection, call notes, or other details.">{{ old('admin_note', $appointment->admin_note) }}</textarea>
                    </div>

                    <div class="form-actions">
                        @if ($appointment->status !== 'confirmed')
                            <button class="btn btn--gold" type="submit" name="action" value="approve">Approve appointment</button>
                        @endif
                        @if ($appointment->status !== 'completed')
                            <button class="btn btn--outline" type="submit" name="action" value="complete">Mark completed</button>
                        @endif
                        @if ($appointment->status !== 'rejected')
                            <button class="btn btn--danger" type="submit" name="action" value="reject">Reject</button>
                        @endif
                        @if ($appointment->status !== 'pending')
                            <button class="btn btn--outline" type="submit" name="action" value="reopen">Reopen as pending</button>
                        @endif
                    </div>
                    <p class="hint" style="margin-top:10px">Only approved appointments (confirmed) should be treated as final. Rejecting releases the time slot for other customers.</p>
                </form>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>Reschedule</h2>
                </div>
                <form method="POST" action="{{ route('admin.appointments.reschedule', $appointment) }}">
                    @csrf
                    @method('PATCH')

                    <div class="admin-form-grid">
                        <div class="field">
                            <label for="appointment_date">New date</label>
                            <select class="select" id="appointment_date" name="appointment_date" required>
                                @foreach ($openDays as $day)
                                    <option value="{{ $day->date->toDateString() }}" @selected($appointment->appointment_date->isSameDay($day->date))>
                                        {{ $day->date->format('l, j M Y') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="time_slot_id">New time slot</label>
                            <select class="select" id="time_slot_id" name="time_slot_id" required>
                                <option value="">Select a date to load slots</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn--navy" type="submit">Reschedule appointment</button>
                        <span class="hint">The appointment returns to pending so you can confirm it again.</span>
                    </div>
                </form>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__head">
                    <h2>Customer</h2>
                </div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Name</dt><dd><strong>{{ $appointment->name }}</strong></dd></div>
                    <div class="detail-row"><dt>Phone</dt><dd><a href="{{ phone_tel($appointment->phone) }}">{{ $appointment->phone }}</a></dd></div>
                    <div class="detail-row">
                        <dt>Email</dt>
                        <dd>
                            @if ($appointment->email)
                                <a href="mailto:{{ $appointment->email }}">{{ $appointment->email }}</a>
                            @else
                                Not provided
                            @endif
                        </dd>
                    </div>
                    <div class="detail-row"><dt>Organisation</dt><dd>{{ $appointment->organisation ?: 'Individual customer' }}</dd></div>
                </dl>
                <div class="form-actions">
                    <a class="btn btn--navy btn--sm" href="{{ phone_tel($appointment->phone) }}">Call customer</a>
                    <a class="btn btn--outline btn--sm" href="{{ $site->whatsappUrl('Hello '.$appointment->name.', this is Kings Enterprises about your appointment '.$appointment->reference.'.') }}" target="_blank" rel="noopener">WhatsApp</a>
                    <a class="btn btn--outline btn--sm" href="{{ route('admin.customers.show', $appointment->phone) }}">Customer history</a>
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>Slot</h2>
                </div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Slot status</dt><dd>{{ $appointment->holdsSlot() ? 'Held for this appointment' : 'Released' }}</dd></div>
                    <div class="detail-row"><dt>Slot key</dt><dd>{{ $appointment->slot_key ?: 'None' }}</dd></div>
                </dl>
                <p class="hint" style="margin-top:12px">A held slot cannot be booked by another customer.</p>
            </div>
        </div>
    </div>

    <script>
        const slotsByDate = @json($slotsByDate);
        const dateSelect = document.getElementById('appointment_date');
        const slotSelect = document.getElementById('time_slot_id');

        function fillSlots() {
            const slots = slotsByDate[dateSelect.value] || [];
            slotSelect.innerHTML = '';
            if (!slots.length) {
                slotSelect.innerHTML = '<option value="">No active slots for this date</option>';
                return;
            }
            slots.forEach((slot) => {
                const option = document.createElement('option');
                option.value = slot.id;
                option.textContent = slot.label + (slot.available ? '' : ' — ' + (slot.reason || 'unavailable'));
                option.disabled = !slot.available;
                slotSelect.appendChild(option);
            });
        }

        dateSelect.addEventListener('change', fillSlots);
        fillSlots();
    </script>
@endsection
