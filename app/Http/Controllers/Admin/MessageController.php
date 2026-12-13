<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status']);

        $messages = ContactMessage::query()
            ->search($filters['q'] ?? null)
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => array_key_exists($status, ContactMessage::STATUSES)
                    ? $query->where('status', $status)
                    : $query
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.messages.index', compact('messages', 'filters'));
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ContactMessage::STATUSES))],
        ]);

        $message->update($data);

        return back()->with('status', 'Message marked as '.$message->statusLabel().'.');
    }
}
