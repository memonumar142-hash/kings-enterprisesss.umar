<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Feedback;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function create(): View
    {
        $user = auth()->user();

        $orders = Order::where('user_id', $user->id)->latest()->limit(10)->get();
        $services = config('kings.order_categories');

        return view('account.feedback', compact('orders', 'services'));
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'service' => ['nullable', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comments' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'comments.min' => 'Please add a little more detail to your feedback.',
        ]);

        $order = null;

        if (! empty($data['order_id'])) {
            $order = Order::where('user_id', $user->id)->find($data['order_id']);
            abort_unless($order, 404);
        }

        $hasHistory = Order::where('user_id', $user->id)->exists()
            || Appointment::where('user_id', $user->id)->exists();

        $feedback = Feedback::create([
            'user_id' => $user->id,
            'order_id' => $order?->id,
            'name' => $user->name,
            'email' => $user->email,
            'service' => $data['service'] ?? $order?->categoryLabel(),
            'rating' => $data['rating'],
            'comments' => $data['comments'],
            'is_verified' => $hasHistory,
            'status' => 'pending',
        ]);

        $notifications->toAdmins(
            'feedback_received',
            'New customer feedback',
            $user->name.' submitted feedback with a '.$feedback->rating.' star rating.',
            route('admin.feedback.index')
        );

        return redirect()->route('account.feedback.create')
            ->with('status', 'Thank you. Your feedback is saved and will be reviewed before publication.');
    }
}
