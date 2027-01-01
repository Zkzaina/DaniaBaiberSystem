<?php

/*
 * Go-live without WhatsApp, in a browser at phone width 360 px: BKG-07 «نسخ رابط التقييم» on a finished booking
 * (Zeina, 31-12-2026). The button hands the booking's review link to the browser and says «تم النسخ» only when it was
 * copied; a browser that refuses to copy shows the link as text under the bar instead.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->booking = Booking::factory()->event()->create([
        'status' => BookingStatus::Completed, 'branch_id' => $branch->id, 'event_type_id' => EventType::factory()->create(['name' => 'عرس'])->id,
        'event_date' => '2026-12-20', 'starts_at' => '2026-12-20 19:00', 'ends_at' => '2026-12-20 23:00',
        'final_price_fils' => 650_000, 'paid_fils' => 650_000, 'created_by' => $em->id, 'responsible_user_id' => $em->id,
        'completed_at' => now(), 'review_token' => Str::random(40),
    ]);
    // the host is the test server's, so the checks read the part of the link that names the booking
    $this->path = '/review/'.$this->booking->review_token;
    $this->actingAs($em);
});

it('go-live on a phone: «نسخ رابط التقييم» hands the booking\'s review link to the browser and says «تم النسخ»', function () {
    $page = visit('/bookings/'.$this->booking->id)->resize(360, 740);
    $page->assertSee($this->booking->number)
        ->assertSeeIn('[data-act="review-link"]', 'نسخ رابط التقييم')
        ->assertScript('getComputedStyle(document.querySelector(\'[data-review-link-text]\')).display', 'none');

    // keeps what the button hands over, whichever of the two ways the browser takes. The script ends with a plain
    // value: when its last value is a function, the browser driver calls that function.
    $page->script('window.handed = null;'
        .' const copy = document.execCommand.bind(document);'
        .' document.execCommand = (command) => { window.handed = document.activeElement.value; return copy(command); };'
        .' if (navigator.clipboard) { const write = navigator.clipboard.writeText.bind(navigator.clipboard);'
        .' navigator.clipboard.writeText = (text) => { window.handed = text; return write(text); }; }'
        .' true;');

    $page->click('[data-act="review-link"]')
        ->assertSeeIn('[data-act="review-link"]', 'تم النسخ')
        ->assertScript('String(window.handed).endsWith('.json_encode($this->path).')', true)
        ->assertScript('getComputedStyle(document.querySelector(\'[data-review-link-text]\')).display', 'none')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});

it('go-live on a phone: a browser that refuses to copy shows the review link as text under the bar', function () {
    $page = visit('/bookings/'.$this->booking->id)->resize(360, 740);
    $page->assertSeeIn('[data-act="review-link"]', 'نسخ رابط التقييم');

    $page->script('document.execCommand = () => false;'
        .' Object.defineProperty(navigator, "clipboard", { configurable: true, value: { writeText: () => Promise.reject(new Error("refused")) } });');

    $page->click('[data-act="review-link"]')
        ->assertVisible('[data-review-link-text]')
        ->assertSeeIn('[data-review-link-text]', 'تعذّر النسخ')
        ->assertSeeIn('[data-review-link-text]', $this->path)
        ->assertSeeIn('[data-act="review-link"]', 'نسخ رابط التقييم')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});
