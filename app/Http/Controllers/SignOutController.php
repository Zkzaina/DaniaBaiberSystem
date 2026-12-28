<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\PushDevices;
use App\Support\SignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/** «تسجيل الخروج» (CMP-01, WF-91): ends the session on the server and opens AUTH-01. */
class SignOutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        Audit::log('logout', $request->user());
        PushDevices::forgetThis();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // A chosen sign-out is not an expired session: AUTH-01 opens without E-902.
        Cookie::queue(Cookie::forget(SignIn::WAS_SIGNED_IN_COOKIE));

        return redirect()->route('login');
    }
}
