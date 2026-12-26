<?php

/*
 * US-088 on the server: the header, bottom bar and menu by role (CMP-01), the bell counter, sign-out,
 * and the server check that each role opens only the screens of its menu (NFR-08).
 * The phone and computer layouts, «→» with C-001 and the avatar menu are in tests/Browser/US-088.
 */

use App\Enums\Role;
use App\Livewire\Notifications\Bell;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** The labels of the bottom bar, in order. */
function barLabels(string $html): array
{
    preg_match('#<nav class="bbar".*?</nav>#su', $html, $m);
    preg_match_all('#<span>([^<]+)</span>#u', $m[0] ?? '', $labels);

    return $labels[1];
}

function sideLinks(string $html): array
{
    preg_match('#<nav class="snav".*?</nav>#su', $html, $m);
    preg_match_all('#data-go="([A-Z]+-\d+)"#', $m[0] ?? '', $ids);

    return $ids[1];
}

/* ---------- AC-1 / AC-2 ---------- */

it('US-088 AC-1 the manager\'s bottom bar shows لوحة التحكم، الحجوزات، حجز جديد، التقويم، المزيد', function () {
    $html = $this->actingAs(User::factory()->role(Role::AD)->create())->get('/dashboard')->assertOk()->getContent();

    expect(barLabels($html))->toBe(['لوحة التحكم', 'الحجوزات', 'حجز جديد', 'التقويم', 'المزيد']);
});

it('US-088 AC-1 a staff member sees «يومي» in place of «لوحة التحكم»', function () {
    $html = $this->actingAs(User::factory()->role(Role::EM)->create())->get('/today')->assertOk()->getContent();

    expect(barLabels($html))->toBe(['يومي', 'الحجوزات', 'حجز جديد', 'التقويم', 'المزيد']);
});

it('US-088 AC-2 the warehouse bar shows مهامي، الشحنات، أغراض المستودع، التقويم، حسابي, with the bell and no search', function () {
    $res = $this->actingAs(User::factory()->role(Role::WH)->create())->get('/warehouse')->assertOk();

    expect(barLabels($res->getContent()))->toBe(['مهامي', 'الشحنات', 'أغراض المستودع', 'التقويم', 'حسابي']);
    $res->assertSee('data-bell', false)->assertDontSee('data-search', false);
});

it('US-088 AC-2 the warehouse keeper cannot open the search or any screen outside the warehouse menu', function () {
    $wh = User::factory()->role(Role::WH)->create();

    foreach (['/search', '/bookings', '/customers', '/finance/income', '/dashboard', '/settings/users'] as $path) {
        $this->actingAs($wh)->get($path)->assertForbidden();
    }
    foreach (['/warehouse', '/warehouse/shipments', '/warehouse/items', '/calendar', '/account', '/notifications'] as $path) {
        $this->actingAs($wh)->get($path)->assertOk();
    }
});

/* ---------- AC-3 (the server part) ---------- */

it('US-088 AC-3 top-level screens show the logo; other screens show «→» that knows the role\'s home page', function () {
    $em = User::factory()->role(Role::EM)->create();

    $this->actingAs($em)->get('/customers')->assertOk()
        ->assertSee('class="logo"', false)->assertDontSee('data-back', false);

    $this->actingAs($em)->get('/notifications')->assertOk()
        ->assertSee('data-back data-home="'.route('dsh02').'"', false)->assertSee('aria-label="رجوع"', false);
});

/* ---------- AC-4 ---------- */

it('US-088 AC-4 more than 99 unread notices read «99+» and the bell opens NTF-01', function () {
    $u = User::factory()->role(Role::AD)->create();
    Notification::insert(array_fill(0, 100, ['user_id' => $u->id, 'code' => 'N-14', 'text' => 'نص', 'created_at' => now()]));

    $this->actingAs($u)->get('/dashboard')
        ->assertSee('<span class="cnt" data-count>99+</span>', false)
        ->assertSee('data-bell', false); // US-006: the bell opens its list, whose «كل الإشعارات» opens NTF-01
    expect(Livewire\Livewire::actingAs($u)->test(Bell::class)->call('toggle')->html())->toContain('href="'.route('ntf01').'" data-all-page');

    $this->actingAs($u)->get(route('ntf01'))->assertOk()->assertSee('الإشعارات');
});

it('US-088 AC-4 the counter shows the exact number up to 99, and none at 0', function () {
    $u = User::factory()->role(Role::EM)->create();
    $other = User::factory()->create();
    $row = fn (array $x) => $x + ['user_id' => $u->id, 'code' => 'N-14', 'text' => 'نص', 'created_at' => now()];

    foreach ([
        ...array_fill(0, 7, $row([])),
        $row(['read_at' => now()]),                       // read
        $row(['created_at' => now()->subDays(91)]),       // older than 90 days (A-98)
        ['user_id' => $other->id, 'code' => 'N-14', 'text' => 'نص', 'created_at' => now()], // someone else's
    ] as $n) {
        Notification::insert($n);
    }
    $this->actingAs($u)->get('/today')->assertSee('<span class="cnt" data-count>7</span>', false);

    Notification::query()->update(['read_at' => now()]);
    $this->actingAs($u)->get('/today')->assertDontSee('data-count', false);
});

/* ---------- AC-5 ---------- */

it('US-088 AC-5 «تسجيل الخروج» ends the session and opens AUTH-01', function () {
    $u = User::factory()->role(Role::AD)->create();

    $this->actingAs($u)->get('/dashboard')->assertSee('تسجيل الخروج')->assertSee('action="'.route('logout').'"', false);

    $this->actingAs($u)->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
    $this->get('/dashboard')->assertRedirect(route('login'));

    expect(AuditLog::where('action', 'logout')->where('user_id', $u->id)->count())->toBe(1);
});

it('US-088 AC-5 signing out cannot be started by a link or another site', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->get('/logout')->assertMethodNotAllowed();
    $this->assertAuthenticatedAs($u);
});

/* ---------- AC-6 ---------- */

it('US-088 AC-6 «الإعدادات التقنية» (SET-11) is in the settings group for SA only', function () {
    $ad = $this->actingAs(User::factory()->role(Role::AD)->create())->get('/dashboard')->getContent();
    $sa = $this->actingAs(User::factory()->role(Role::SA)->create())->get('/dashboard')->getContent();

    expect(sideLinks($ad))->toContain('SET-10')->not->toContain('SET-11')
        ->and(sideLinks($sa))->toContain('SET-11');

    $this->actingAs(User::factory()->role(Role::AD)->create())->get('/settings/technical')->assertForbidden();
    $this->actingAs(User::factory()->role(Role::SA)->create())->get('/settings/technical')->assertOk();
});

/* ---------- review changes and permissions ---------- */

it('US-088 every menu entry of every role opens its screen («قيد البناء» until its story is built)', function (Role $role) {
    $u = User::factory()->role($role)->create();
    $ids = Navigation::roots($role);

    foreach ($ids as $id) {
        $res = $this->actingAs($u)->get(route(Navigation::routeName($id)))->assertOk()->assertSee(Navigation::title($id));
        if (! in_array($id, ['WH-04', 'REV-01', 'COM-01', 'MSG-01', 'SET-01', 'AUTH-04', 'SET-04', 'SET-03', 'SET-10', 'CUS-01', 'SET-07', 'SET-11', 'SET-05', 'SET-06', 'SET-09', 'SET-12', 'SET-08', 'FRL-01', 'CAT-01', 'BKG-02', 'INV-01', 'SUP-01', 'BKG-01', 'INV-03', 'CAT-03', 'SUP-04', 'CAT-05', 'FIN-01', 'WH-06', 'DSH-02', 'DSH-01', 'CAL-01', 'FIN-02', 'FIN-03', 'FIN-04', 'INV-06', 'WH-01', 'INV-05', 'ORG-02', 'RPT-01', 'RPT-03'], true)) { // built screens: RPT-01 (US-077), ORG-02 (US-051), INV-05 (US-028), FIN-03 (US-067), SET-01 (US-004), AUTH-04 (US-003), SET-04 (US-009), SET-03 (US-008), SET-10 (US-017), CUS-01 (US-020), SET-07 (US-010), SET-11 (US-013), SET-05 (US-012), SET-06 (US-014), SET-09 (US-016), SET-12 (US-018), SET-08 (US-015-a), FRL-01 (US-021), CAT-01 (US-023), BKG-02 (US-030), INV-01 (US-026), SUP-01 (US-031), BKG-01 (US-049), INV-03 (US-027), CAT-03 (US-024), SUP-04 (US-033), CAT-05 (US-025), FIN-01 (US-065), WH-06 (US-058), DSH-02 (US-063), DSH-01 (US-062), CAL-01 (US-064), FIN-02 (US-066), INV-06 (US-054), WH-01 (US-055), INV-05 (US-028)
            $res->assertSee('قيد البناء');
        }
    }
    expect($ids)->not->toBeEmpty();
})->with([Role::SA, Role::AD, Role::EM, Role::WH]);

it('US-088 AD and SA see «أغراض المستودع» under «المخزون»; SA also gets «المستودع»', function () {
    $menu = fn (Role $r) => collect(Navigation::menu($r))->mapWithKeys(fn ($g) => [$g[0] ?? '' => array_column($g[1], 0)]);

    expect($menu(Role::AD)['المخزون'])->toContain('WH-06')
        ->and($menu(Role::SA)['المخزون'])->toContain('WH-06')
        ->and($menu(Role::SA)['المستودع'])->toBe(['WH-01', 'WH-04'])
        ->and($menu(Role::AD)->has('المستودع'))->toBeFalse();

    $this->actingAs(User::factory()->role(Role::SA)->create())->get('/warehouse')->assertOk();
    $this->actingAs(User::factory()->role(Role::AD)->create())->get('/warehouse/items')->assertOk();
    $this->actingAs(User::factory()->role(Role::AD)->create())->get('/warehouse')->assertForbidden();
});

it('US-088 a staff member cannot open the settings or another role\'s home page', function () {
    $em = User::factory()->role(Role::EM)->create();

    foreach (['/settings/users', '/settings/audit', '/settings/technical', '/dashboard', '/warehouse', '/warehouse/items'] as $path) {
        $this->actingAs($em)->get($path)->assertForbidden();
    }
});

it('US-088 the current screen is marked in the bar and the menu', function () {
    $html = $this->actingAs(User::factory()->role(Role::AD)->create())->get('/calendar')->getContent();

    expect(preg_match_all('#data-go="CAL-01"\s+class="on"\s+aria-current="page"#', $html))->toBe(2) // side menu and bottom bar
        ->and(preg_match_all('#aria-current="page"#', $html))->toBe(2);
});

it('US-088 «المزيد» lists the rest of the menu with its groups, «حسابي» and «تسجيل الخروج»', function () {
    $more = Navigation::more(Role::AD);

    expect(array_column($more, 0))->toContain('المالية', 'الإعدادات')
        ->and(collect($more)->flatMap(fn ($g) => array_column($g[1], 0))->all())
        ->not->toContain('DSH-01', 'BKG-01', 'BKG-02', 'CAL-01')->toContain('CUS-01', 'SET-10');

    $this->actingAs(User::factory()->role(Role::AD)->create())->get('/dashboard')
        ->assertSee('id="more-title">المزيد</h2>', false);
});

it('US-088 sign-in pages and guests get no menu', function () {
    $this->get('/login')->assertOk()->assertDontSee('class="bbar"', false)->assertDontSee('class="side"', false);
});
