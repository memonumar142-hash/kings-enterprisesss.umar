<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Feedback;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status']);

        $feedback = Feedback::query()
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => array_key_exists($status, config('kings.feedback_statuses'))
                ? $query->where('status', $status) : $query)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.feedback.index', [
            'feedback' => $feedback,
            'filters' => $filters,
            'statuses' => config('kings.feedback_statuses'),
        ]);
    }

    public function update(Request $request, Feedback $feedback, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('kings.feedback_statuses')))],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['status'] === 'approved' && ! $feedback->is_verified) {
            return back()->withErrors(['status' => 'Only verified customer feedback can be published.']);
        }

        $feedback->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? $feedback->admin_note,
            'published_at' => $data['status'] === 'approved' ? ($feedback->published_at ?? now()) : null,
        ]);

        AuditLog::record('feedback.moderated', $feedback, 'Feedback marked as '.$data['status'].'.');

        if ($feedback->user) {
            $notifications->toCustomer(
                $feedback->user,
                'feedback_status',
                'Your feedback was reviewed',
                'Your feedback is now '.$feedback->statusLabel().'. Thank you for helping us improve.',
                route('account.feedback.create')
            );
        }

        return back()->with('status', 'Feedback updated.');
    }
}
