<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AvailabilityDay;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Services\Email\EmailService;
use App\Services\NotificationService;
use App\Support\BookingCalendar;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function create(Request $request): View
    {
        $serviceOptions = collect(config('kings.appointment_services'));
        $appointmentTypes = config('kings.appointment_types');

        $preselected = $serviceOptions->firstWhere('slug', $request->query('service'))['slug'] ?? null;
        $calendar = BookingCalendar::payload();

        return view('pages.appointments.create', [
            'serviceOptions' => $serviceOptions,
            'appointmentTypes' => $appointmentTypes,
            'preselected' => $preselected,
            'calendar' => $calendar,
        ]);
    }

    public function store(Request $request, NotificationService $notifications, EmailService $emails): RedirectResponse
    {
        $serviceSlugs = array_column(config('kings.appointment_services'), 'slug');

        $data = $request->validate([
            'service' => ['required', Rule::in($serviceSlugs)],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'people_count' => ['required', 'integer', 'min:1', 'max:500'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time_slot_id' => ['required', 'integer'],
            'appointment_type' => ['required', Rule::in(array_keys(config('kings.appointment_types')))],
            'notes' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'consent.accepted' => 'Please accept the appointment policy before you submit the request.',
            'appointment_date.after_or_equal' => 'Choose today or a later date.',
        ]);

        $day = AvailabilityDay::query()
            ->whereDate('date', $data['appointment_date'])
            ->where('is_open', true)
            ->first();

        if (! $day) {
            throw ValidationException::withMessages([
                'appointment_date' => 'That date is not open for appointments. Choose a date from the list.',
            ]);
        }

        $slot = TimeSlot::query()->whereKey($data['time_slot_id'])->where('is_active', true)->first();

        if (! $slot) {
            throw ValidationException::withMessages([
                'time_slot_id' => 'Choose an available time slot.',
            ]);
        }

        $availability = collect(BookingCalendar::slotsFor($day))->firstWhere('id', $slot->id);

        if (! $availability || ! $availability['available']) {
            throw ValidationException::withMessages([
                'time_slot_id' => 'That time slot is no longer available. Choose another slot.',
            ]);
        }

        $serviceOption = collect(config('kings.appointment_services'))->firstWhere('slug', $data['service']);
        $uniformService = Service::where('appointment_service', $data['service'])->first();

        $dateString = $day->date->toDateString();

        try {
            $appointment = DB::transaction(function () use ($data, $serviceOption, $uniformService, $dateString, $slot) {
                return Appointment::create([
                    'reference' => Appointment::generateReference(),
                    'user_id' => auth()->id(),
                    'service_id' => $uniformService?->id,
                    'service_slug' => $data['service'],
                    'service_name' => $serviceOption['label'],
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'email' => $data['email'] ?? null,
                    'organisation' => $data['organisation'] ?? null,
                    'people_count' => $data['people_count'],
                    'appointment_date' => $dateString,
                    'time_slot_id' => $slot->id,
                    'time_label' => $slot->label,
                    'slot_key' => Appointment::slotKey($dateString, $slot->id),
                    'appointment_type' => $data['appointment_type'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'pending',
                ]);
            });
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'time_slot_id' => 'That time slot was just requested by another customer. Choose a different slot.',
            ]);
        }

        $notifications->toAdmins(
            'appointment_requested',
            'New appointment request',
            $appointment->name.' requested '.$appointment->service_name.' on '.$appointment->appointment_date->format('d M Y').' at '.$appointment->time_label.'.',
            route('admin.appointments.show', $appointment)
        );

        if ($appointment->user) {
            $notifications->toCustomer(
                $appointment->user,
                'appointment_requested',
                'Appointment request received',
                'We received your request for '.$appointment->service_name.'. The team will confirm it shortly.',
                route('account.appointments.index')
            );
        }

        if ($appointment->email) {
            $emails->send(
                'appointment-confirmation',
                $appointment->email,
                'Kings Enterprises received your appointment request '.$appointment->reference,
                ['appointment' => $appointment],
                'appointment:'.$appointment->id.':requested',
                ['user_id' => $appointment->user_id]
            );
        }

        return redirect()->route('appointments.confirmation', $appointment->reference);
    }

    public function confirmation(string $reference): View
    {
        $appointment = Appointment::where('reference', $reference)->firstOrFail();

        return view('pages.appointments.confirmation', compact('appointment'));
    }
}
