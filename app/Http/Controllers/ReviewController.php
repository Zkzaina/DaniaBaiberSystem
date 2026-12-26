<?php

namespace App\Http\Controllers;

use App\Models\EventType;
use App\Support\Reviews;
use App\Support\WebsitePage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * WEB-09 · صفحة التقييم (US-069): the customer's review through the link of N-12. Valid until used (A-88); a second
 * visit after a review shows W-740 without the form (AC-2); a wrong link shows E-741 (404).
 */
class ReviewController extends Controller
{
    public function show(Request $request, string $token): Response|View
    {
        if (Reviews::throttled($token, $request->ip())) {
            return $this->busy();
        }

        $booking = Reviews::bookingFor($token);
        if ($booking === null) {
            return response(view('site.review', ['page' => $this->page(), 'state' => 'invalid', 'token' => $token]), 404);
        }

        if (session('reviewed') === true) {
            return view('site.review', ['page' => $this->page(), 'state' => 'thanks', 'token' => $token]);
        }

        if (Reviews::for($booking) !== null) {
            return view('site.review', ['page' => $this->page(), 'state' => 'sent', 'token' => $token]);
        }

        return view('site.review', [
            'page' => $this->page(),
            'state' => 'form',
            'token' => $token,
            'prefill' => Reviews::prefill($booking),
            'eventTypes' => EventType::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse|Response
    {
        if (Reviews::throttled($token, $request->ip())) {
            return $this->busy();
        }

        $booking = Reviews::bookingFor($token);
        if ($booking === null || Reviews::for($booking) !== null) {
            return redirect()->route('review.show', ['token' => $token]);
        }

        $checked = Reviews::check($request->all());
        if ($checked['errors'] !== []) {
            return redirect()->route('review.show', ['token' => $token])
                ->withErrors($checked['errors'])
                ->withInput();
        }

        $saved = Reviews::save($booking, $checked['data'], $request->ip());

        return redirect()->route('review.show', ['token' => $token])->with('reviewed', $saved);
    }

    private function page(): WebsitePage
    {
        return new WebsitePage('WEB-09', 'ar', indexed: false);
    }

    /** Too many requests: E-900 on the website's error page (the rule of NFR-09 has no text of its own). */
    private function busy(): Response
    {
        return response(view('site.error', ['lang' => 'ar']), 429);
    }
}
