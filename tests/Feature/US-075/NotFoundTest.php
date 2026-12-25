<?php

/*
 * US-075 · WEB-10 الصفحة غير موجودة: what a visitor sees for any address under /ar or /en that opens nothing, and for an
 * item that no longer shows on the website, always with HTTP 404. Changing the language itself is US-071 AC-5.
 */

use App\Enums\Role;
use App\Models\SystemErrorLog;
use App\Models\User;
use App\Support\Settings;
use App\Support\WebsitePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    [$this->souq, $this->mall] = Website::branches();
});

afterEach(fn () => Settings::forget());

/** WEB-10 in one language, inside the website's frame and nothing of the internal system. */
function wrongAddress(string $address, string $lang = 'ar')
{
    return test()->get($address)->assertNotFound()
        ->assertSeeHtml('<html lang="'.$lang.'" dir="'.($lang === 'ar' ? 'rtl' : 'ltr').'">')->assertSeeHtml('data-screen="WEB-10"')
        ->assertSeeHtml('<h1>'.($lang === 'ar' ? 'الصفحة غير موجودة.' : 'Page not found.').'</h1>')
        ->assertDontSee(msg('E-904'))->assertDontSeeHtml('dania.css');
}

/** Where a button of the page goes. */
function wrongAddressLink($page, string $button): ?string
{
    return preg_match('~<a [^>]*'.$button.'[^>]* href="([^"]+)"|<a [^>]*href="([^"]+)" '.$button.'~', $page->getContent(), $m) ? html_entity_decode($m[1] ?: $m[2]) : null;
}

/* ---------- acceptance criteria ---------- */

test('US-075 AC-1 /ar/xyz shows WEB-10 in Arabic, with HTTP 404', function () {
    wrongAddress('/ar/xyz')->assertSeeHtml('<title>دانيا بيبرس | الصفحة غير موجودة</title>')
        // the frame of every website page: the menu with no page marked, and the foot
        ->assertSeeInOrder(['الرئيسية', 'الخدمات', 'الفروع وتواصل معنا', 'الصفحة غير موجودة.', 'العودة إلى الرئيسية', 'تواصل عبر واتساب', 'فروعنا في إربد'])
        ->assertDontSeeHtml('aria-current')->assertDontSee('Page not found');
});

test('US-075 AC-2 «العودة إلى الرئيسية» opens WEB-01 in the same language, and «تواصل عبر واتساب» the chat of WEB-01', function () {
    $this->mall->update(['whatsapp' => '962790000009']);
    Website::content('contact', ['wa_branch_id' => $this->mall->id]);   // SET-12's branch

    foreach (['ar' => ['العودة إلى الرئيسية', 'تواصل عبر واتساب', 'مرحباً، أود الاستفسار عن خدماتكم.'],
        'en' => ['Back to home', 'Contact on WhatsApp', 'Hello, I would like to ask about your services.']] as $lang => [$home, $contact, $message]) {
        $page = wrongAddress("/{$lang}/xyz", $lang)->assertSeeInOrder([$home, $contact]);
        $chat = wrongAddressLink($page, 'data-ask');

        expect(wrongAddressLink($page, 'data-back'))->toBe(route('web01', ['lang' => $lang]))
            ->and($chat)->toBe('https://wa.me/962790000009?text='.rawurlencode($message))
            ->and($chat)->toBe(wrongAddressLink($this->get('/'.$lang)->assertOk()->assertSeeHtml('data-screen="WEB-01"'), 'data-order'));
    }

    // no branch has a number: no WhatsApp button, and the way home stays
    $this->mall->update(['whatsapp' => null]);
    $this->souq->update(['whatsapp' => null]);
    wrongAddress('/ar/xyz')->assertSee('العودة إلى الرئيسية')->assertDontSee('تواصل عبر واتساب')->assertDontSee('wa.me');
});

test('US-075 AC-3 /en/xyz shows WEB-10 in English, with HTTP 404', function () {
    wrongAddress('/en/xyz', 'en')->assertSeeHtml('<title>Dania Baibars | Page not found</title>')
        ->assertSeeInOrder(['Home', 'Services', 'Page not found.', 'Back to home', 'Contact on WhatsApp', 'Our branches in Irbid'])
        ->assertDontSee('الصفحة غير موجودة')->assertDontSee('العودة إلى الرئيسية');
});

/* ---------- which addresses ---------- */

test('US-075 the page of an item that is hidden, switched off, deleted or not there is WEB-10', function (string $kind) {
    $address = fn ($id, string $lang = 'ar', ?string $section = null) => "/{$lang}/".($section ?? WebsitePage::KINDS[$kind][1]).'/'.$id;
    $item = Website::item($kind, ['name' => 'عنصر الاختبار']);
    $this->get($address($item->id))->assertOk()->assertSee('عنصر الاختبار');

    $gone = [
        'hidden' => Website::item($kind, ['name' => 'عنصر الاختبار', 'show_on_website' => false])->id,
        'switched off' => Website::item($kind, ['name' => 'عنصر الاختبار', 'is_active' => false])->id,
        'deleted' => tap(Website::item($kind, ['name' => 'عنصر الاختبار']))->delete()->id,
        'not there' => 999_999,
        'not a number' => 'abc',
    ];
    foreach ($gone as $id) {
        wrongAddress($address($id))->assertDontSee('عنصر الاختبار');
        wrongAddress($address($id, 'en'), 'en')->assertDontSee('عنصر الاختبار');
    }

    // an item asked for in another list
    wrongAddress($address($item->id, 'ar', $kind === 'service' ? 'kosha' : 'services'));
})->with(['service', 'package', 'kosha', 'product']);

test('US-075 any other address under /ar or /en is WEB-10, whatever is typed in it', function (string $address, string $lang = 'ar') {
    wrongAddress($address, $lang);
})->with([
    'several levels' => ['/ar/a/b/c'],
    'Arabic words' => ['/ar/'.rawurlencode('كوشة الورد')],
    'cut in the middle of a letter' => ['/ar/%D8%A7%D9'],   // it was a blank page «Bad Request»
    'capital letters' => ['/AR/xyz'],
    'capital letters, English' => ['/En/xyz', 'en'],
    'a page of the internal system' => ['/en/bookings', 'en'],
    'a query' => ['/ar/xyz?show=48'],
]);

test('US-075 the language button of WEB-10 opens the same address in the other language, and what is typed in it runs nothing', function () {
    $other = fn (string $address, string $lang = 'ar') => wrongAddressLink(wrongAddress($address, $lang), 'class="wlang"');

    expect($other('/ar/xyz'))->toBe(url('/en/xyz'))->and($other('/en/kosha/999999', 'en'))->toBe(url('/ar/kosha/999999'));

    $script = '/ar/'.rawurlencode('"><script>alert(1)</script>');
    $page = wrongAddress($script)->assertDontSee('<script>alert', false);
    expect($page->getContent())->not->toContain('"><script>alert')
        ->and(rawurldecode(wrongAddressLink($page, 'class="wlang"')))->toBe(url('/en').'/"><script>alert(1)</script>');
});

test('US-075 every other address keeps the page of the internal system, and an employee sees WEB-10 on the website too', function () {
    foreach (['/xyz', '/fr/xyz', '/arabic', '/site-photos/0'] as $address) {
        $this->get($address)->assertNotFound()->assertSee(msg('E-904'))->assertDontSee('الصفحة غير موجودة.');
    }
    $this->get('/xyz/%D8%A7%D9')->assertStatus(400);   // as before this story

    $this->actingAs(User::factory()->role(Role::AD)->create());
    $this->get('/xyz')->assertNotFound()->assertSee(msg('E-904'));
    wrongAddress('/ar/xyz');
});

/* ---------- search engines, and what a visit leaves ---------- */

test('US-075 search engines are told to skip WEB-10, and it is not in sitemap.xml', function () {
    wrongAddress('/ar/xyz')->assertSeeHtml('<meta name="robots" content="noindex">')->assertDontSeeHtml('rel="canonical"')->assertDontSeeHtml('rel="alternate"')
        ->assertSeeHtml('<meta property="og:url" content="'.url('/ar/xyz').'">');
    expect(Str::contains($this->get('/sitemap.xml')->assertOk()->getContent(), ['xyz', 'WEB-10']))->toBeFalse();
});

test('US-075 a visit to WEB-10 sets no cookie, starts no session and is not kept as a system error', function () {
    config(['session.driver' => 'database']);
    $item = Website::item('kosha', ['show_on_website' => false]);
    $errors = SystemErrorLog::count();   // not always 0: US-016's schedule:run starts a backup in a process of its own, and its error line stays

    foreach (['/ar/xyz', '/ar/%D8%A7%D9', '/en/kosha/'.$item->id] as $address) {
        expect($this->get($address)->assertNotFound()->headers->getCookies())->toBe([]);
    }
    expect(DB::table('sessions')->count())->toBe(0)->and(SystemErrorLog::count())->toBe($errors);
});
