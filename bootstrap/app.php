<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        // Laravel Cloud's proxy sits in front of every request and is the only
        // way in, so trust its X-Forwarded-* headers. Without this every
        // student shares the proxy's IP, which breaks the login limits, and
        // links come out as http.
        $middleware->trustProxies(at: '*');
        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);
        // mail apps POST one-click unsubscribes with no session; the URL signature guards it
        $middleware->validateCsrfTokens(except: ['unsubscribe/*']);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
