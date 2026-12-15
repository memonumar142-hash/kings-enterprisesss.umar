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
