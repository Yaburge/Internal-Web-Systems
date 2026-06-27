<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trust all proxies (ngrok, reverse proxies) so HTTPS URLs are generated correctly
        $middleware->trustProxies(at: '*');

        // Apply security headers globally
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Register named middleware aliases
        $middleware->alias([
            'role'           => \App\Http\Middleware\RoleMiddleware::class,
            'account.status' => \App\Http\Middleware\CheckAccountStatus::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Don't leak stack traces in production
    })
    ->create();