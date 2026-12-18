<?php

use App\Http\Middleware\CekAdmin;
use App\Http\Middleware\RejectBlockedAccounts;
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
        $middleware->alias([
            'admin' => CekAdmin::class,
        ]);
        $middleware->web(append: [RejectBlockedAccounts::class]);
        // Vercel ends HTTPS at its edge and forwards plain HTTP, so trust its
        // X-Forwarded-* headers to build https:// links and secure cookies.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['pickup_pin']);
    })->create();
