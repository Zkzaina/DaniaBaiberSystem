<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Guests go to the sign-in screen once US-001 adds it (see withExceptions below).
        $middleware->redirectGuestsTo(fn () => Route::has('login') ? route('login') : null);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // No sign-in screen yet (it comes with US-001): a request without a session gets the
        // «session ended» state (E-902) instead of a server error. Once the 'login' route exists,
        // Laravel's own redirect to it takes over and this does nothing.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! Route::has('login') && ! $request->expectsJson()) {
                return response()->view('errors.419', [], 401);
            }
        });
    })->create();
