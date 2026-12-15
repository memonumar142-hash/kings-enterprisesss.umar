<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Email\EmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showRequest(): View
    {
        return view('account.auth.forgot-password');
    }

    /** Always answer the same way, so the form cannot reveal registered emails. */
    public function sendLink(Request $request, EmailService $emails): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);

        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower($data['email'])])->first();

        if ($user) {
            $token = Password::broker()->createToken($user);
            $url = route('account.password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);

            $emails->send(
                'password-reset',
                $user->email,
                'Reset your Kings Enterprises password',
                ['user' => $user, 'url' => $url, 'expiresInMinutes' => 60],
                null,
                ['user_id' => $user->id]
            );
        }

        return back()->with('status', 'If that email address is registered, we have sent a password reset link. Check your inbox and spam folder. The link expires in 60 minutes.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('account.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker()->reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This reset link is not valid or has expired. Request a new link.']);
        }

        return redirect()->route('account.login')
            ->with('status', 'Your password has been reset. Sign in with the new password.');
    }
}
