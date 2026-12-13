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
     * @return array<int, array{date: string, label: string, weekday: string, slots: array}>
     */
    public static function payload(int $days = 90): array
    {
        return static::openDays($days)->map(function (AvailabilityDay $day) {
            return [
                'date' => $day->date->toDateString(),
                'label' => $day->date->format('j M Y'),
                'weekday' => $day->date->format('D'),
                'month' => $day->date->format('F Y'),
                'note' => $day->note,
                'slots' => static::slotsFor($day),
            ];
        })->filter(fn ($day) => collect($day['slots'])->contains('available', true))->values()->all();
    }
}
