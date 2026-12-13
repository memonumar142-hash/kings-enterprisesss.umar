<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = AppNotification::forCustomer(auth()->id())->latest()->paginate(15);

        return view('account.notifications', compact('notifications'));
    }

    public function read(AppNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === auth()->id(), 404);

        $notification->markAsRead();

        return $notification->link
            ? redirect($notification->link)
            : back()->with('status', 'Notification marked as read.');
    }

    public function readAll(): RedirectResponse
    {
        AppNotification::forCustomer(auth()->id())->unread()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
