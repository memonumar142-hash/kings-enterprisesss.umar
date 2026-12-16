<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        // Vercel ends HTTPS at its edge. vercel.json sets TRUSTED_PROXIES=* so
        // Laravel reads the forwarded host and protocol, generates https://
        // links and sends secure cookies. Local requests do not trust proxies.
        $trustedProxies = env('TRUSTED_PROXIES');

        if (is_string($trustedProxies) && $trustedProxies !== '') {
            $middleware->trustProxies(at: $trustedProxies);
        }

        // Payment webhooks carry their own signed proof. They cannot send a
        // CSRF token.
        $middleware->validateCsrfTokens(except: [
            'webhooks/phonepe',
            'webhooks/razorpay',
            'webhooks/resend',
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('account*')
            ? route('account.login')
            : route('admin.login'));

        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin*')
            ? route('admin.dashboard')
            : route('account.dashboard'));

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
