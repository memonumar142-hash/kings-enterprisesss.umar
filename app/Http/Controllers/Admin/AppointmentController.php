<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\AvailabilityDay;
use App\Models\TimeSlot;
use App\Services\NotificationService;
use App\Support\BookingCalendar;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'service', 'date_from', 'date_to']);

        $appointments = Appointment::query()
            ->search($filters['q'] ?? null)
            ->status($filters['status'] ?? null)
            ->when($filters['service'] ?? null, fn ($query, $service) => $query->where('service_slug', $service))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('appointment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('appointment_date', '<=', $date))
            ->latest('appointment_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $services = collect(config('kings.appointment_services'));

        return view('admin.appointments.index', compact('appointments', 'filters', 'services'));
    }

    public function show(Appointment $appointment): View
    {
        $openDays = AvailabilityDay::query()
            ->where('is_open', true)
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->get();

        $slotsByDate = $openDays->mapWithKeys(fn (AvailabilityDay $day) => [
            $day->date->toDateString() => BookingCalendar::slotsFor($day, $appointment->id),
        ]);

        return view('admin.appointments.show', compact('appointment', 'openDays', 'slotsByDate'));
    }

    public function updateStatus(Request $request, Appointment $appointment, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'complete', 'reopen'])],
            'admin_note' => ['nullable', 'string', 'max:1500'],
        ]);

        $updates = [];

        if (array_key_exists('admin_note', $data) && $data['admin_note'] !== null) {
            $updates['admin_note'] = $data['admin_note'];
        }

        try {
            switch ($data['action']) {
                case 'approve':
                    $updates['status'] = 'confirmed';
                    $updates['reviewed_at'] = now();
                    $updates['slot_key'] = Appointment::slotKey(
                        $appointment->appointment_date->toDateString(),
                        (int) $appointment->time_slot_id
                    );
                    break;

                case 'reject':
                    $updates['status'] = 'rejected';
                    $updates['reviewed_at'] = now();
                    $updates['slot_key'] = null;
                    break;

                case 'complete':
                    $updates['status'] = 'completed';
                    $updates['reviewed_at'] = now();
                    break;

                case 'reopen':
                    $updates['status'] = 'pending';
                    $updates['reviewed_at'] = null;
                    $updates['slot_key'] = Appointment::slotKey(
                        $appointment->appointment_date->toDateString(),
                        (int) $appointment->time_slot_id
                    );
                    break;
            }

            $appointment->update($updates);
        } catch (QueryException) {
            return back()->withErrors([
                'status' => 'Another appointment already holds this date and time slot. Reschedule this appointment to a free slot first.',
            ]);
        }

        AuditLog::record('appointment.status_changed', $appointment, 'Appointment '.$appointment->reference.' marked '.$data['action'].'.');

        if ($appointment->user) {
            $notifications->toCustomer(
                $appointment->user,
                'appointment_status',
                'Appointment '.$appointment->reference.' updated',
                'Your appointment is now '.$appointment->statusLabel().'.',
                route('account.appointments.index')
            );
        }

        return back()->with('status', 'Appointment '.$appointment->reference.' updated.');
    }

    public function reschedule(Request $request, Appointment $appointment, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
        ], [
            'appointment_date.after_or_equal' => 'Choose today or a later date.',
        ]);

        $day = AvailabilityDay::query()
            ->whereDate('date', $data['appointment_date'])
            ->where('is_open', true)
            ->first();

        if (! $day) {
            return back()->withErrors(['appointment_date' => 'That date is not open for appointments.']);
        }

        $slot = TimeSlot::query()->whereKey($data['time_slot_id'])->where('is_active', true)->first();

        if (! $slot) {
            return back()->withErrors(['time_slot_id' => 'Choose an active time slot.']);
        }

        $available = collect(BookingCalendar::slotsFor($day, $appointment->id))
            ->firstWhere('id', $slot->id);

        if (! $available || ! $available['available']) {
            return back()->withErrors(['time_slot_id' => 'That slot is not available on the selected date.']);
        }

        try {
            $appointment->update([
                'appointment_date' => $day->date->toDateString(),
                'time_slot_id' => $slot->id,
                'time_label' => $slot->label,
                'slot_key' => Appointment::slotKey($day->date->toDateString(), $slot->id),
                'status' => 'pending',
                'reviewed_at' => null,
            ]);
        } catch (QueryException) {
            return back()->withErrors(['time_slot_id' => 'That slot was just taken. Choose another slot.']);
        }

        AuditLog::record('appointment.rescheduled', $appointment, 'Appointment '.$appointment->reference.' rescheduled.');

        if ($appointment->user) {
            $notifications->toCustomer(
                $appointment->user,
                'appointment_status',
                'Appointment '.$appointment->reference.' rescheduled',
                'Your appointment is now pending confirmation for '.$appointment->appointment_date->format('d M Y').' at '.$appointment->time_label.'.',
                route('account.appointments.index')
            );
        }

        return back()->with('status', 'Appointment rescheduled. It is pending confirmation again.');
    }
}
