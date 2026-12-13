<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Measurement;
use Illuminate\View\View;

class MeasurementController extends Controller
{
    public function index(): View
    {
        $measurements = Measurement::where('user_id', auth()->id())
            ->with('order')
            ->orderByDesc('measured_on')
            ->paginate(10);

        return view('account.measurements', compact('measurements'));
    }
}
