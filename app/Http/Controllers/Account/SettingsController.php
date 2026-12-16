<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        return view('account.settings', [
            'user' => $user,
            'addressCount' => $user->addresses()->count(),
            'invoiceCount' => $user->invoices()->count(),
        ]);
    }
}
