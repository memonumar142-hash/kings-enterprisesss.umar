<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function update(Request $request, Enquiry $enquiry, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $enquiry->update($data);

        AuditLog::record('enquiry.updated', $enquiry, 'Enquiry '.$enquiry->reference.' updated to '.$data['status'].'.');

        if ($enquiry->user) {
            $notifications->toCustomer(
                $enquiry->user,
                'enquiry_status',
                'Enquiry '.$enquiry->reference.' updated',
                'Your enquiry is now '.$enquiry->statusLabel().'.',
                route('account.enquiries.show', $enquiry)
            );
        }

        return back()->with('status', 'Enquiry '.$enquiry->reference.' updated.');
    }
}
