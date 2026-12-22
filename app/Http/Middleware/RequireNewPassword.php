<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * AUTH-03 cannot be skipped (FSD AUTH-03, US-004): a user with a temporary password reaches no other
 * screen until a new password is saved. Only AUTH-03 itself, «تسجيل الخروج» and Livewire's own requests pass.
 */
class RequireNewPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && ! $request->routeIs('auth03', 'logout', '*livewire.*')) {
            return $request->expectsJson() ? abort(403) : redirect()->route('auth03');
        }

        return $next($request);
    }
}
