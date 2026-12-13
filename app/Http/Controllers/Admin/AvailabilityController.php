<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Appointment;
use App\Models\AvailabilityDay;
use App\Models\SlotBlock;
use App\Models\TimeSlot;
use App\Support\BookingCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function index(): View
    {
        $days = AvailabilityDay::query()
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->limit(120)
            ->get();

        $slots = TimeSlot::query()->orderBy('sort_order')->orderBy('start_time')->get();

        return view('admin.availability.index', compact('days', 'slots'));
    }

    public function storeDay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:120'],
        ], [
            'date.after_or_equal' => 'Choose today or a later date.',
            'date.unique' => 'That date is already in the calendar.',
        ]);

        $day = AvailabilityDay::updateOrCreate(
            ['date' => $data['date']],
            ['is_open' => true, 'note' => $data['note'] ?? null]
        );

        AuditLog::record('availability.day_opened', $day, 'Date '.$data['date'].' opened for appointments.');

        return back()->with('status', 'Date opened for appointments.');
    }

    public function updateDay(Request $request, AvailabilityDay $day): RedirectResponse
    {
        $day->update(['is_open' => ! $day->is_open]);
        AuditLog::record('availability.day_toggled', $day, 'Date '.$day->date->toDateString().' '.($day->is_open ? 'opened' : 'closed').'.');

        return back()->with('status', $day->is_open ? 'Date opened.' : 'Date closed for new appointments.');
    }

    public function destroyDay(AvailabilityDay $day): RedirectResponse
    {
        $booked = Appointment::query()
            ->whereDate('appointment_date', $day->date->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($booked) {
            return back()->withErrors(['availability' => 'This date has active appointments. Reject or reschedule them before you remove the date.']);
        }

        AuditLog::record('availability.day_removed', $day, 'Date removed from the calendar.');
        $day->delete();

        return back()->with('status', 'Date removed from the calendar.');
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $data['sort_order'] = TimeSlot::max('sort_order') + 1;
        $data['is_active'] = true;

        $slot = TimeSlot::create($data);
        AuditLog::record('availability.slot_created', $slot, 'Time slot '.$slot->label.' created.');

        return back()->with('status', 'Time slot added.');
    }

    public function updateSlot(TimeSlot $slot): RedirectResponse
    {
        $slot->update(['is_active' => ! $slot->is_active]);
        AuditLog::record('availability.slot_toggled', $slot, 'Time slot '.$slot->label.' '.($slot->is_active ? 'enabled' : 'disabled').'.');

        return back()->with('status', $slot->is_active ? 'Slot enabled.' : 'Slot disabled.');
    }

    public function destroySlot(TimeSlot $slot): RedirectResponse
    {
        $used = Appointment::where('time_slot_id', $slot->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($used) {
            return back()->withErrors(['slot' => 'This slot is used by an active appointment. Disable it instead of deleting it.']);
        }

        AuditLog::record('availability.slot_deleted', $slot, 'Time slot '.$slot->label.' deleted.');
        $slot->delete();

        return back()->with('status', 'Time slot deleted.');
    }

    public function showDay(AvailabilityDay $day): View
    {
        $slots = BookingCalendar::slotsFor($day);
        $allSlots = TimeSlot::query()->orderBy('sort_order')->orderBy('start_time')->get();
        $blocked = SlotBlock::where('availability_day_id', $day->id)->pluck('time_slot_id')->all();

        return view('admin.availability.day', compact('day', 'slots', 'allSlots', 'blocked'));
    }

    public function toggleSlotBlock(AvailabilityDay $day, TimeSlot $slot): RedirectResponse
    {
        $block = SlotBlock::where('availability_day_id', $day->id)
            ->where('time_slot_id', $slot->id)
            ->first();

        if ($block) {
            $block->delete();

            return back()->with('status', 'Slot released for this date.');
        }

        $booked = Appointment::query()
            ->whereDate('appointment_date', $day->date->toDateString())
            ->where('time_slot_id', $slot->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($booked) {
            return back()->withErrors(['slot' => 'This slot already has an active appointment for this date.']);
        }

        SlotBlock::create([
            'availability_day_id' => $day->id,
            'time_slot_id' => $slot->id,
        ]);

        return back()->with('status', 'Slot blocked for this date.');
    }
}
