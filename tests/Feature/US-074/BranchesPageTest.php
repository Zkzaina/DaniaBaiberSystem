<?php

/*
 * US-074 · WEB-08 الفروع وتواصل معنا: a card for every active branch of SET-03 with only the buttons it has a value for, then
 * the social accounts of SET-12, and no contact form (A-95). The width of 360 px is in tests/Browser/US-074.
 */

use App\Enums\Role;
use App\Livewire\Settings\BranchesPage;
use App\Livewire\Settings\WebsiteContentPage;
use App\Models\Branch;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\Website;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('website');
    Storage::fake('media');
    [$this->souq, $this->mall] = Website::branches();
    $this->mall->update(['name_en' => 'Mall branch', 'address_ar' => 'الطابق الثاني', 'phone' => '962790000003', 'whatsapp' => '962790000004',
        'hours_ar' => 'السبت إلى الخميس', 'hours_en' => 'Saturday to Thursday', 'map_url' => 'https://maps.example.com/mall']);
});

afterEach(fn () => Settings::forget());

/** WEB-08 without the header and the foot. */
function branchesAt(string $address = '/ar/branches'): string
{
    return Str::betweenFirst(test()->get($address)->assertOk()->assertSeeHtml('data-screen="WEB-08"')->getContent(), '<main', '</main>');
}

/** The card of a branch, or '' when it has none. */
function branchCard(string $html, Branch $branch): string
{
    return str_contains($html, $open = 'data-branch="'.$branch->id.'"') ? Str::betweenFirst($html, $open, '</article>') : '';
}

/** The buttons of a part of the page: what each one says => [where it goes, in a new window with no way back?]. */
function branchButtons(string $html): array
{
    preg_match_all('~<a ([^>]*)>(.*?)</a>~s', $html, $links, PREG_SET_ORDER);

    return collect($links)->mapWithKeys(fn (array $a) => [Str::squish(strip_tags($a[2])) => [
        html_entity_decode(Str::betweenFirst($a[1], 'href="', '"')),
        str_contains($a[1], 'target="_blank"') && str_contains($a[1], 'rel="noopener"'),
    ]])->all();
}

/** The wa.me link with the general message. */
function branchChat(string $number, string $message = 'مرحباً، أود الاستفسار عن خدماتكم.'): string
{
    return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
}

/* ---------- acceptance criteria ---------- */

test('US-074 AC-1 a branch with no map link has no «الموقع على الخريطة»; the map of the others opens in a new window', function () {
    $this->mall->update(['map_url' => null]);
    $page = branchesAt();

    expect(branchButtons(branchCard($page, $this->mall)))->toHaveKeys(['اتصال', 'واتساب'])->not->toHaveKey('الموقع على الخريطة')
        ->and(branchButtons(branchCard($page, $this->souq))['الموقع على الخريطة'])->toBe(['https://maps.example.com/souq', true])
        ->and(substr_count($page, 'الموقع على الخريطة'))->toBe(1);
});

test('US-074 AC-2 a branch disabled in SET-03 has no card; only the active branches show, in their order', function () {
    $cards = fn () => (preg_match_all('~data-branch="(\d+)"~', branchesAt(), $m) ? array_map(intval(...), $m[1]) : []);
    expect($cards())->toBe([$this->souq->id, $this->mall->id]);
    $this->mall->update(['sort' => 0]);
    expect($cards())->toBe([$this->mall->id, $this->souq->id]);

    $manager = User::factory()->role(Role::AD)->create();
    $switch = fn (bool $on) => Livewire::actingAs($manager)->test(BranchesPage::class)->call('openForm', $this->souq->id)->set('is_active', $on)->call('save')->assertHasNoErrors();
    $switch(false);
    expect($cards())->toBe([$this->mall->id]);
    // and nothing of it is left on the page, the foot included
    $this->get('/ar/branches')->assertDontSee('فرع السوق')->assertDontSee('شارع الهاشمي')->assertDontSee('962790000001');

    $switch(true);
    expect($cards())->toBe([$this->mall->id, $this->souq->id]);
});

test('US-074 AC-3 a branch with no phone has no «اتصال»; with one, it calls that number', function () {
    $this->mall->update(['phone' => null]);
    $page = branchesAt();

    expect(branchButtons(branchCard($page, $this->mall)))->toHaveKeys(['واتساب', 'الموقع على الخريطة'])->not->toHaveKey('اتصال')
        ->and(branchButtons(branchCard($page, $this->souq))['اتصال'][0])->toBe('tel:+962790000001')
        ->and(substr_count($page, 'tel:'))->toBe(1);
});

test('US-074 AC-4 there is no contact form: only the phone, WhatsApp, the map and the social accounts', function (string $address) {
    Website::content('contact', ['instagram' => 'https://instagram.com/dania', 'facebook' => 'https://facebook.com/dania', 'tiktok' => 'https://tiktok.com/@dania']);

    $whole = $this->get($address)->assertOk()->getContent();
    expect(Str::contains($whole, ['<form', '<input', '<textarea', '<select', 'mailto:']))->toBeFalse();

    // everything on the page opens something of this list, and nothing else can be tapped
    $page = branchesAt($address);
    preg_match_all('~<a [^>]*href="([^"]+)"~', $page, $links);
    $opens = array_map(fn (string $link) => parse_url($link, PHP_URL_HOST) ?? parse_url($link, PHP_URL_SCHEME), $links[1]);
    expect(array_values(array_unique($opens)))->toBe(['tel', 'wa.me', 'maps.example.com', 'instagram.com', 'facebook.com', 'tiktok.com'])
        ->and($page)->not->toContain('<button');
})->with(['/ar/branches', '/en/branches']);

/* ---------- the cards ---------- */

test('US-074 a card has the name, the address and the hours in the page\'s language, in Arabic when there is no English (A-94)', function () {
    $text = fn (string $lang, Branch $branch) => Str::squish(strip_tags('<article '.branchCard(branchesAt("/{$lang}/branches"), $branch)));

    expect($text('ar', $this->souq))->toStartWith('فرع السوق شارع الهاشمي يومياً 10 إلى 9 اتصال واتساب الموقع على الخريطة')
        ->and($text('ar', $this->mall))->toStartWith('فرع المول الطابق الثاني السبت إلى الخميس اتصال')
        // English: the hours of «فرع السوق» and the address of «فرع المول» were never translated
        ->and($text('en', $this->souq))->toStartWith('Souq branch Al-Hashmi Street يومياً 10 إلى 9 Call WhatsApp Location on map')
        ->and($text('en', $this->mall))->toStartWith('Mall branch الطابق الثاني Saturday to Thursday Call');

    // a branch with only a name: its name, and no empty line and no button
    $this->mall->update(['address_ar' => null, 'hours_ar' => null, 'hours_en' => null, 'phone' => null, 'whatsapp' => null, 'map_url' => null]);
    expect(branchCard(branchesAt(), $this->mall))->toContain('فرع المول')->not->toContain('<p', '<a ');
});

test('US-074 #2 «واتساب» opens the chat of that branch, with the general message in the page\'s language', function () {
    Website::content('contact', ['wa_branch_id' => $this->mall->id]);   // SET-12's branch is for the pages with one button
    $chat = fn (string $lang, Branch $branch) => branchButtons(branchCard(branchesAt("/{$lang}/branches"), $branch))[$lang === 'ar' ? 'واتساب' : 'WhatsApp'] ?? null;

    expect($chat('ar', $this->souq))->toBe([branchChat('962790000002'), true])
        ->and($chat('ar', $this->mall))->toBe([branchChat('962790000004'), true])
        ->and($chat('en', $this->souq))->toBe([branchChat('962790000002', 'Hello, I would like to ask about your services.'), true]);

    $this->souq->update(['whatsapp' => null]);   // it never opens the chat of the other branch in its place
    expect($chat('ar', $this->souq))->toBeNull()->and($chat('ar', $this->mall))->not->toBeNull();
});

test('US-074 the cards of WEB-01 open the same things as the cards of this page', function (string $lang) {
    $home = Website::section($this->get('/'.$lang)->assertOk()->getContent(), 'branches');
    $page = branchesAt("/{$lang}/branches");

    foreach ([$this->souq, $this->mall] as $branch) {
        expect(branchButtons(branchCard($home, $branch)))->toHaveCount(3)->toBe(branchButtons(branchCard($page, $branch)));
    }
})->with(['ar', 'en']);

/* ---------- the social accounts ---------- */

test('US-074 #4 the social accounts of SET-12 open in a new window under the cards; an empty one is not shown', function () {
    expect(branchesAt())->not->toContain('data-social', 'data-accounts');

    Website::content('contact', ['facebook' => 'https://facebook.com/dania', 'instagram' => 'https://instagram.com/dania?hl=ar&a=1']);
    $page = branchesAt();
    expect(branchButtons(Str::after($page, 'data-accounts')))->toBe([   // in the order of the prototype
        'إنستغرام' => ['https://instagram.com/dania?hl=ar&a=1', true],
        'فيسبوك' => ['https://facebook.com/dania', true],
    ])->and(strrpos($page, 'data-branch='))->toBeLessThan(strpos($page, 'data-accounts'));

    Website::content('contact', ['facebook' => '', 'tiktok' => 'https://tiktok.com/@dania']);
    expect(array_keys(branchButtons(Str::after(branchesAt('/en/branches'), 'data-accounts'))))->toBe(['Instagram', 'TikTok']);
});

test('US-074 «معاينة الموقع» of the contact tab opens this page with the accounts not saved yet', function () {
    $manager = User::factory()->role(Role::AD)->create();
    $form = Livewire::actingAs($manager)->test(WebsiteContentPage::class)->call('show', 'contact')->set('form.instagram', 'https://instagram.com/new');
    $preview = $form->instance()->preview();

    $this->actingAs($manager)->get($preview)->assertOk()->assertSeeHtml('data-screen="WEB-08"')->assertSee('معاينة غير منشورة')
        ->assertSee('فرع السوق')->assertSeeHtml('href="https://instagram.com/new"')->assertSeeHtml('content="noindex"')->assertDontSee('قيد البناء');
    $this->get('/ar/branches')->assertDontSee('instagram.com/new');

    $form->call('save')->assertHasNoErrors();
    expect(branchButtons(branchesAt()))->toHaveKey('إنستغرام');
});

/* ---------- the page in the website ---------- */

test('US-074 the menu opens the real page in both languages, marked in the menu, and search engines may keep it', function () {
    Website::content('seo', ['WEB-08' => ['title' => ['ar' => 'فروع دانيا بيبرس في إربد', 'en' => 'Our two branches'], 'desc' => ['ar' => 'عناوين الفرعين وأرقامهما', 'en' => '']]]);
    $menu = fn (string $address) => Str::betweenFirst($this->get($address)->assertOk()->getContent(), '<nav class="wnav"', '</nav>');
    expect($menu('/ar'))->toContain('href="'.url('/ar/branches').'" data-go="WEB-08"')
        ->and($menu('/ar/branches'))->toMatch('~data-go="WEB-08" class="on pill"\s+aria-current="page"~')
        ->and(substr_count($menu('/ar/branches'), 'aria-current'))->toBe(1);

    $this->get('/ar/branches')->assertSeeHtml('<h1 class="heading">الفروع وتواصل معنا</h1>')->assertDontSee('قيد البناء')
        ->assertSeeHtml('<title>فروع دانيا بيبرس في إربد</title>')->assertSeeHtml('<meta name="description" content="عناوين الفرعين وأرقامهما">')
        ->assertSeeHtml('<link rel="canonical" href="'.url('/ar/branches').'">')->assertSeeHtml('hreflang="en" href="'.url('/en/branches').'"')->assertDontSeeHtml('noindex')
        ->assertSeeHtml('<a href="'.url('/en/branches').'" class="wlang"');
    $this->get('/en/branches')->assertSeeHtml('<h1 class="heading">Branches and contact</h1>')->assertSeeHtml('<title>Our two branches</title>')
        ->assertDontSee('Under construction');
    expect($this->get('/sitemap.xml')->getContent())->toContain('<loc>'.url('/ar/branches').'</loc>', '<loc>'.url('/en/branches').'</loc>');
});

test('US-074 it opens for everyone, sets no cookie and starts no session, and opens with no active branch too', function () {
    config(['session.driver' => 'database']);
    expect($this->get('/ar/branches')->assertOk()->headers->getCookies())->toBe([])->and(DB::table('sessions')->count())->toBe(0);

    foreach (Role::cases() as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get('/ar/branches')->assertOk()->assertSee('فرع المول');
    }

    Branch::query()->update(['is_active' => false]);
    expect(branchesAt())->toContain('الفروع وتواصل معنا')->not->toContain('data-branch', 'wa.me', 'tel:');
});
