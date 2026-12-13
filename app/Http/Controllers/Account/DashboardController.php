<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Quotation;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $stats = [
            'appointments' => Appointment::where('user_id', $user->id)->count(),
            'orders' => Order::where('user_id', $user->id)->count(),
            'active_orders' => Order::where('user_id', $user->id)->where('status', '!=', 'delivered')->count(),
            'quotations' => Quotation::where('user_id', $user->id)->count(),
            'outstanding' => Invoice::where('user_id', $user->id)->where('payment_status', '!=', 'paid')->count(),
            'unread' => AppNotification::unreadCountForCustomer($user->id),
        ];

        $orders = Order::where('user_id', $user->id)->latest()->limit(4)->get();
        $appointments = Appointment::where('user_id', $user->id)->orderByDesc('appointment_date')->limit(4)->get();
        $notifications = AppNotification::forCustomer($user->id)->latest()->limit(5)->get();

        return view('account.dashboard', compact('stats', 'orders', 'appointments', 'notifications'));
    }
}
