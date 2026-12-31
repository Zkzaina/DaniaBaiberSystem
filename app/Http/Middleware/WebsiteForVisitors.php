<?php

namespace App\Http\Middleware;

use App\Support\SignIn;
use App\Support\WebsitePage;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The address by itself, asked by a browser that carries none of the system's cookies, is a visitor's (Zeina, 31-12-2026):
 * straight to the customers' website, before a session is started. So that visit writes nothing to the database and sets
 * no cookie, as on the website itself (US-071). A browser that carries one goes on to the route, which knows the session.
 */
class WebsiteForVisitors
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->path() !== '/' || ! $request->isMethodCacheable() || self::knownBrowser($request)) {
            return $next($request);
        }

        return self::toWebsite();
    }

    /** The customers' website in its first language. */
    public static function toWebsite(): RedirectResponse
    {
        return redirect()->route('web01', ['lang' => WebsitePage::LANGUAGES[0]]);
    }

    /**
     * The browser has met the system before: it carries the session's cookie, «تذكرني»'s, or the mark of a device that was
     * signed in. A user already put on the guard counts too, which is how the tests sign in.
     */
    private static function knownBrowser(Request $request): bool
    {
        foreach ($request->cookies->keys() as $name) {
            if ($name === config('session.cookie') || $name === SignIn::WAS_SIGNED_IN_COOKIE || str_starts_with((string) $name, 'remember_web_')) {
                return true;
            }
        }

        return Auth::guard('web')->hasUser();
    }
}
