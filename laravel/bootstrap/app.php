<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Security headers on every response (web + errors).
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Role-based access control alias: ->middleware('role:ADMIN')
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);

        // cPanel / Cloudflare terminate TLS in front of PHP. Trust the proxy
        // headers so isSecure(), client IP (rate limits) and URLs are right.
        // Set TRUSTED_PROXIES to the proxy IP range in .env; "*" only if the
        // app is not reachable directly.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '127.0.0.1'));

        // NOTE: no CSRF exceptions. The old 'admin/api/*' exemption let any
        // website trigger admin actions in a logged-in browser.
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Never echo the password fields back into the session on errors.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation']);
    })->create();
