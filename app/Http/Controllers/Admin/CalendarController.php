<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = $request->filled('month')
            ? Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth()
            : now()->startOfMonth();

        $start = $month->copy()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $appointments = Appointment::query()
            ->whereBetween('appointment_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('appointment_date')
            ->get()
            ->groupBy(fn (Appointment $appointment) => $appointment->appointment_date->toDateString());

        $orders = Order::query()
            ->whereNotNull('expected_completion_date')
            ->whereBetween('expected_completion_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('expected_completion_date')
            ->get()
            ->groupBy(fn (Order $order) => $order->expected_completion_date->toDateString());

        $weeks = [];
        $cursor = $start->copy();

        while ($cursor->lessThanOrEqualTo($end)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $week[] = [
                    'date' => $cursor->copy(),
                    'appointments' => $appointments->get($cursor->toDateString(), collect()),
                    'orders' => $orders->get($cursor->toDateString(), collect()),
                ];
                $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return view('admin.calendar.index', [
            'month' => $month,
            'weeks' => $weeks,
            'previous' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }
}
