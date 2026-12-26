<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AvailabilityDay;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingCalendar
{
    /**
     * Open appointment days that customers are allowed to book.
     *
     * @return Collection<int, AvailabilityDay>
     */
    public static function openDays(int $days = 90): Collection
    {
        return AvailabilityDay::query()
            ->with('blocks')
            ->where('is_open', true)
            ->whereDate('date', '>=', now()->toDateString())
            ->whereDate('date', '<=', now()->addDays($days)->toDateString())
            ->orderBy('date')
            ->get();
    }

    /**
     * Time slots for a given day with availability flags.
     *
     * @return array<int, array{id: int, label: string, available: bool, reason: ?string}>
     */
    public static function slotsFor(AvailabilityDay $day, ?int $ignoreAppointmentId = null): array
    {
        if (! $day->is_open) {
            return [];
        }

        $slots = TimeSlot::query()->active()->get();
        $blocked = $day->blocks->pluck('time_slot_id')->all();

        $booked = Appointment::query()
            ->whereDate('appointment_date', $day->date->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->pluck('time_slot_id')
            ->all();

        return static::buildSlots($day, $slots, $blocked, $booked);
    }

    /**
     * Build the slot list for one day from already loaded data.
     *
     * @param  Collection<int, TimeSlot>  $slots
     * @param  array<int, int|null>  $blocked
     * @param  array<int, int|null>  $booked
     * @return array<int, array{id: int, label: string, available: bool, reason: ?string}>
     */
    protected static function buildSlots(AvailabilityDay $day, Collection $slots, array $blocked, array $booked): array
    {
        $isToday = $day->date->isSameDay(now());

        return $slots->map(function (TimeSlot $slot) use ($blocked, $booked, $isToday, $day) {
            $reason = null;

            if (in_array($slot->id, $blocked, true)) {
                $reason = 'Not available';
            } elseif (in_array($slot->id, $booked, true)) {
                $reason = 'Already booked';
            } elseif ($isToday && Carbon::parse($day->date->toDateString().' '.$slot->start_time)->isPast()) {
                $reason = 'Time has passed';
            }

            return [
                'id' => $slot->id,
                'label' => $slot->label,
                'available' => $reason === null,
                'reason' => $reason,
            ];
        })->values()->all();
    }

    /**
     * Build the payload used by the booking screen.
     *
     * The days, slots, blocks and bookings are loaded in a fixed number of
     * queries, so the page stays fast when the database is far away.
     *
     * @return array<int, array{date: string, label: string, weekday: string, slots: array}>
     */
    public static function payload(int $days = 90): array
    {
        $openDays = static::openDays($days);

        if ($openDays->isEmpty()) {
            return [];
        }

        $slots = TimeSlot::query()->active()->get();

        $bookedByDate = Appointment::query()
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('appointment_date', '>=', $openDays->first()->date->toDateString())
            ->whereDate('appointment_date', '<=', $openDays->last()->date->toDateString())
            ->get(['appointment_date', 'time_slot_id'])
            ->groupBy(fn (Appointment $appointment) => $appointment->appointment_date->toDateString())
            ->map(fn (Collection $rows) => $rows->pluck('time_slot_id')->all())
            ->all();

        return $openDays->map(function (AvailabilityDay $day) use ($slots, $bookedByDate) {
            $date = $day->date->toDateString();

            return [
                'date' => $date,
                'label' => $day->date->format('j M Y'),
                'weekday' => $day->date->format('D'),
                'month' => $day->date->format('F Y'),
                'note' => $day->note,
                'slots' => static::buildSlots(
                    $day,
                    $slots,
                    $day->blocks->pluck('time_slot_id')->all(),
                    $bookedByDate[$date] ?? []
                ),
            ];
        })->filter(fn ($day) => collect($day['slots'])->contains('available', true))->values()->all();
    }
}
