<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = AppNotification::forAdmins()->latest()->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function read(AppNotification $notification): RedirectResponse
    {
        abort_unless($notification->audience === 'admin' && $notification->user_id === null, 404);

        $notification->markAsRead();

        return $notification->link
            ? redirect($notification->link)
            : back()->with('status', 'Notification marked as read.');
    }

    public function readAll(): RedirectResponse
    {
        AppNotification::forAdmins()->unread()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
