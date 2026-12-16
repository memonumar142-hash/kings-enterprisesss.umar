<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Supabase\AuthClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (auth()->check() && auth()->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    /**
     * Sign in with the administrator password only. No email address is asked.
     * The password is still stored as a hash in the database.
     */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'admin-login|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'password' => 'Too many attempts. Try again in '.RateLimiter::availableIn($throttleKey).' seconds.',
            ]);
        }

        $admin = $this->findAdmin($data['password']);

        if (! $admin) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'password' => 'That password is not correct.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($admin, $request->boolean('remember'));
        $request->session()->regenerate();

        $admin->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('admin.login', $admin, 'Administrator signed in.');

        return redirect()->intended(route('admin.dashboard'));
    }

    /**
     * Supabase Auth checks the password when it is configured. Without
     * Supabase keys the site keeps checking the local password hash.
     */
    protected function findAdmin(string $password): ?User
    {
        $supabase = AuthClient::make();

        if ($supabase->enabled()) {
            if (! $supabase->signIn($password)) {
                return null;
            }

            return User::query()
                ->where(fn ($query) => $query->where('is_admin', true)->orWhere('role', User::ROLE_ADMIN))
                ->orderBy('id')
                ->first();
        }

        return User::query()
            ->where(fn ($query) => $query->where('is_admin', true)->orWhere('role', User::ROLE_ADMIN))
            ->orderBy('id')
            ->get()
            ->first(fn (User $user) => Hash::check($password, $user->password));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }
}
