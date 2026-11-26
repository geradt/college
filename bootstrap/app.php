<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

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
        // Errors get the site's own page. With APP_DEBUG on, a 500 still shows
        // Laravel's debug screen so the cause is visible while developing.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                return back()->with('status', 'That page sat open too long. Please try again.');
            }
            if (in_array($status, [403, 404, 429, 500, 503]) && ! ($status === 500 && config('app.debug'))) {
                // A 404 from route model binding is thrown before Inertia's
                // middleware runs, so do its setup here: the asset version
                // (without it the next click reloads the whole page) and the
                // shared props, such as who's signed in.
                if ($request->hasSession()) {
                    $inertia = app(HandleInertiaRequests::class);
                    Inertia::version(fn () => $inertia->version($request));
                    Inertia::share($inertia->share($request));
                }

                return Inertia::render('Error', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
