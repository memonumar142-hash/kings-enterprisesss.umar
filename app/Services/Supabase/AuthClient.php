<?php

namespace App\Services\Supabase;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checks the administrator password with Supabase Auth.
 *
 * The site asks for a password only. The matching administrator email is
 * kept on the server in SUPABASE_ADMIN_EMAIL, so the visitor never types it.
 * The password is sent to Supabase over HTTPS and is never stored here.
 */
class AuthClient
{
    public function __construct(
        protected ?string $url = null,
        protected ?string $anonKey = null,
        protected ?string $adminEmail = null,
    ) {
        $this->url = rtrim($url ?: (string) config('supabase.url'), '/');
        $this->anonKey = $anonKey ?: config('supabase.anon_key');
        $this->adminEmail = $adminEmail ?: config('supabase.admin_email');
    }

    public static function make(): self
    {
        return new self();
    }

    public function enabled(): bool
    {
        return $this->url !== '' && filled($this->anonKey) && filled($this->adminEmail);
    }

    /** True when Supabase accepts this password for the administrator account. */
    public function signIn(string $password): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->anonKey,
                'Content-Type' => 'application/json',
            ])->timeout(20)->post($this->url.'/auth/v1/token?grant_type=password', [
                'email' => $this->adminEmail,
                'password' => $password,
            ]);
        } catch (\Throwable $error) {
            Log::warning('Supabase Auth is unreachable.', ['message' => $error->getMessage()]);

            return false;
        }

        return $response->successful() && filled($response->json('access_token'));
    }
}
