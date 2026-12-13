<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('pages.contact');
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()->route('contact')->with('contact_sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'message.min' => 'Please add a little more detail so we can help you.',
        ]);

        $message = ContactMessage::create($data);

        $notifications->toAdmins(
            'message_received',
            'New contact message',
            $message->name.' sent a message'.($message->subject ? ': '.$message->subject : '.'),
            route('admin.messages.index')
        );

        return redirect()->route('contact')->with('contact_sent', true);
    }
}
