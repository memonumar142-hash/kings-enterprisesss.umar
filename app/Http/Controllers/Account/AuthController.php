<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerLinker;
use App\Services\Email\EmailService;
use App\Services\Email\EmailVerificationService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('account.dashboard');
        }

        return view('account.auth.login');
    }

    public function login(Request $request, CustomerLinker $linker): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'customer|'.Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 6)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();
        $linker->link($user);

        return redirect()->intended(route('account.dashboard'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('account.dashboard');
        }

        return view('account.auth.register');
    }

    public function register(Request $request, CustomerLinker $linker, NotificationService $notifications, EmailService $emails, EmailVerificationService $verification): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'consent.accepted' => 'Please accept the privacy policy to create an account.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'organisation' => $data['organisation'] ?? null,
            'password' => $data['password'],
            'is_admin' => false,
            'role' => User::ROLE_CUSTOMER,
            'last_login_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $linker->link($user);

        $log = $verification->send($user, $emails);

        $notifications->toAdmins(
            'customer_registered',
            'New customer account',
            $user->name.' created an account ('.$user->email.').',
            route('admin.customers.index', ['q' => $user->phone ?: $user->email])
        );

        return redirect()->route('account.dashboard')
            ->with('status', $verification->message($log));
    }

    /** Signed link from the verification email. */
    public function verifyEmail(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        if (! hash_equals(sha1($user->email), $hash) || $request->user()->id !== $user->id) {
            abort(403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route('account.dashboard')
            ->with('status', 'Your email address is verified.');
    }

    public function resendVerification(Request $request, EmailService $emails, EmailVerificationService $verification): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Your email address is already verified.');
        }

        return back()->with('status', $verification->message($verification->send($user, $emails)));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have been signed out.');
    }
}
