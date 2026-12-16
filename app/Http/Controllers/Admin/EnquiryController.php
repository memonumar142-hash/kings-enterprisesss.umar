<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Services\Email\EmailService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status']);

        $enquiries = Enquiry::query()
            ->search($filters['q'] ?? null)
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => array_key_exists($status, Enquiry::STATUSES)
                    ? $query->where('status', $status)
                    : $query
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.enquiries.index', compact('enquiries', 'filters'));
    }

    public function show(Enquiry $enquiry): View
    {
        return view('admin.enquiries.show', compact('enquiry'));
    }

    public function update(Request $request, Enquiry $enquiry, NotificationService $notifications, EmailService $emails): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $previous = $enquiry->status;
        $enquiry->update($data);

        AuditLog::record('enquiry.updated', $enquiry, 'Enquiry '.$enquiry->reference.' updated to '.$data['status'].'.');

        $message = 'Enquiry '.$enquiry->reference.' updated to '.$enquiry->statusLabel().'.';

        if ($previous !== $enquiry->status) {
            if ($enquiry->user) {
                $notifications->toCustomer(
                    $enquiry->user,
                    'enquiry_status',
                    'Enquiry '.$enquiry->reference.' updated',
                    'Your enquiry is now '.$enquiry->statusLabel().'.',
                    route('account.enquiries.show', $enquiry)
                );
            }

            if ($enquiry->email) {
                $log = $emails->send(
                    'enquiry-status',
                    $enquiry->email,
                    'Kings Enterprises enquiry '.$enquiry->reference.' is '.$enquiry->statusLabel(),
                    ['enquiry' => $enquiry],
                    'enquiry:'.$enquiry->id.':status:'.$enquiry->status,
                    ['user_id' => $enquiry->user_id]
                );

                $message .= in_array($log->status, ['sent', 'delivered'], true)
                    ? ' The email provider accepted the status email.'
                    : ' The status email is logged only because no provider key is set.';
            }
        }

        return back()->with('status', $message);
    }

    public function respond(Request $request, Enquiry $enquiry, EmailService $emails): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ]);

        if (! $enquiry->email) {
            throw ValidationException::withMessages([
                'message' => 'This enquiry has no email address. Use phone or WhatsApp to contact the customer.',
            ]);
        }

        $log = $emails->send(
            'enquiry-response',
            $enquiry->email,
            $data['subject'],
            ['enquiry' => $enquiry, 'responseSubject' => $data['subject'], 'responseMessage' => $data['message']],
            null,
            ['user_id' => $enquiry->user_id]
        );

        $enquiry->update([
            'last_response' => $data['message'],
            'responded_at' => now(),
        ]);

        AuditLog::record('enquiry.responded', $enquiry, 'Response sent for enquiry '.$enquiry->reference.'.');

        $status = in_array($log->status, ['sent', 'delivered'], true)
            ? 'The email provider accepted the response.'
            : 'The email provider is not configured, so the response was logged only, not sent.';

        return back()->with('status', 'Response saved for enquiry '.$enquiry->reference.'. '.$status);
    }
}
