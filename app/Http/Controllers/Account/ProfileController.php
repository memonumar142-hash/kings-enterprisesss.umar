<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Email\EmailService;
use App\Services\Email\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('account.profile', ['user' => auth()->user()]);
    }

    public function update(Request $request, EmailService $emails, EmailVerificationService $verification): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
        ]);

        $emailChanged = strcasecmp($data['email'], $user->email) !== 0;
        $user->update($data);

        if (! $emailChanged) {
            return back()->with('status', 'Your profile has been updated.');
        }

        // The new address is not verified. Orders linked to the old email
        // must not open for an address that has not been confirmed.
        $user->forceFill(['email_verified_at' => null])->save();

        $log = $verification->send($user, $emails);

        $message = 'Your profile has been updated. Verify the new email address to keep email order access. '.$verification->message($log);

        return back()->with('status', $message);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('status', 'Your password has been changed.');
    }
}
