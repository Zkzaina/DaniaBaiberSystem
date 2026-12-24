<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\RequireNewPassword;
use App\Support\SignIn;
use App\Support\SystemErrors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['role' => EnsureRole::class]);

        // AUTH-03 first, while the password is temporary (US-004)
        $middleware->appendToGroup('web', RequireNewPassword::class);

        // No session: AUTH-01. Someone whose session ended (FSD §7.1) sees E-902 there, and after
        // signing in goes back to the screen they asked for (Laravel keeps it as the «intended» URL).
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->cookie(SignIn::WAS_SIGNED_IN_COOKIE)) {
                session()->flash('toast', ['text' => msg('E-902'), 'kind' => 'e']);
                Cookie::queue(Cookie::forget(SignIn::WAS_SIGNED_IN_COOKIE));
            }

            return route('login');
        });

        // Signed in already: the role's home page (FSD §4.2)
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // «سجل أخطاء النظام» (SET-11, US-013, NFR-20): every reported server error, secrets removed.
        $exceptions->report(fn (Throwable $e) => SystemErrors::record($e));
    })->create();
