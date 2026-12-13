<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(): View
    {
        $appointments = Appointment::where('user_id', auth()->id())
            ->orderByDesc('appointment_date')
            ->paginate(10);

        return view('account.appointments', compact('appointments'));
    }
}
