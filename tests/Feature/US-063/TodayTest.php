<?php

/*
 * US-063 · DSH-02 «يومي»: her schedule and her monthly figures.
 * AC-4: the commission joins «إنجازي هذا الشهر» in US-081 and is tested there (review change).
 * Manual QA: pulling the page down to reload it (DSH-02 #10), the phone browser's own gesture.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\PaymentKind;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\PaymentForm;
use App\Livewire\Dashboards\TodayPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\BookingBalance;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'رنا خليل']);
    $this->other = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
});

afterEach(fn () => Settings::forget());

function dshPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(TodayPage::class);
}

/** Her own confirmed event with nothing left to pay, on the given Amman day and time. */
function dshBooking(string $when, array $x = []): Booking
{
    $start = CarbonImmutable::parse($when, 'Asia/Amman');

    return Booking::factory()->create($x + [
        'event_date' => $start->toDateString(), 'starts_at' => $start, 'ends_at' => $start->addHours(3),
        'final_price_fils' => 500_000, 'paid_fils' => 500_000, 'created_by' => test()->em->id,
    ]);
}

function dshPrep(Booking $b, WarehouseTaskStatus $status, bool $edited = false): WarehouseTask
{
    return WarehouseTask::create(['booking_id' => $b->id, 'type' => WarehouseTaskType::Prep, 'status' => $status,
        'due_at' => $b->list_at ?? now(), 'is_modified' => $edited]);
}

/** The ids of the booking cards on the page, in order. */
function dshCards($page): array
{
    preg_match_all('/<article[^>]*data-bk="(\d+)"/u', $page->html(), $m);

    return array_map('intval', $m[1]);
}

/** «تحتاج متابعة» as the page shows it: booking id => [its text, the BKG-07 tab it opens]. */
function dshFollow($page): array
{
    $doc = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$page->html(), LIBXML_NOERROR);
    $out = [];
    foreach ($doc->querySelectorAll('[data-fo]') as $a) {
        parse_str((string) parse_url($a->getAttribute('href'), PHP_URL_QUERY), $query);
        $out[(int) $a->getAttribute('data-fo')] = [trim($a->querySelector('.why')->textContent), $query['tab']];
    }

    return $out;
}

/** One card's text, with single spaces. */
function dshCard($page, Booking $b): string
{
    $doc = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$page->html(), LIBXML_NOERROR);

    return trim(preg_replace('/\s+/u', ' ', $doc->querySelector('[data-bk="'.$b->id.'"]')->textContent));
}

/* ---------- acceptance criteria ---------- */

it('US-063 AC-1 a booking of today she is assigned to, without following it, is listed under «حجوزاتي»', function () {
    $theirs = ['created_by' => $this->other->id, 'responsible_user_id' => $this->other->id];
    $assigned = dshBooking('2026-12-24 19:00', $theirs);
    $member = BookingAssignment::factory()->create(['booking_id' => $assigned->id, 'user_id' => $this->em->id]);
    $notHers = dshBooking('2026-12-24 20:00', $theirs);

    $page = dshPage()->assertSet('tab', 'today')->assertSet('mine', true);
    expect(dshCards($page))->toBe([$assigned->id])
        ->and(dshCards($page->call('showMine', false)))->toBe([$assigned->id, $notHers->id]);

    $member->delete(); // taken out of the team in BKG-09
    expect(dshCards($page->call('showMine', true)))->toBe([]);
});

it('US-063 AC-1 «حجوزاتي» is also what she follows and what she created (A-59)', function () {
    $follows = dshBooking('2026-12-24 12:00', ['created_by' => $this->other->id, 'responsible_user_id' => $this->em->id]);
    $created = dshBooking('2026-12-24 13:00', ['created_by' => $this->em->id, 'responsible_user_id' => $this->other->id]);

    expect(dshCards(dshPage()))->toBe([$follows->id, $created->id]);
});

it('US-063 AC-2 «تسجيل دفعة» on a booking with 120 remaining opens BKG-10 for that booking', function () {
    $b = dshBooking('2026-12-24 19:00', ['paid_fils' => 0]);
    BookingPayment::factory()->kind(PaymentKind::Deposit)->create(['booking_id' => $b->id, 'amount_fils' => 380_000]);
    BookingBalance::refresh($b);
    $paid = dshBooking('2026-12-24 20:00');

    $page = dshPage()->assertSeeHtml('data-pay href="'.route('bkg10', $b->id).'"')
        ->assertDontSeeHtml('href="'.route('bkg10', $paid->id).'"');
    expect(dshCard($page, $b))->toContain('المتبقي المطلوب تحصيله: 120 د.أ')
        ->and(dshCard($page, $paid))->not->toContain('المتبقي');

    $this->get(route('bkg10', $b->id))->assertOk()->assertSee($b->number)->assertSeeLivewire(PaymentForm::class)->assertSee('120 د.أ');
});

it('US-063 AC-3 once the warehouse confirmed the prep task, the card of the booking she follows shows «جاهزة»', function () {
    $b = dshBooking('2026-12-24 19:00', ['created_by' => $this->other->id, 'responsible_user_id' => $this->em->id]);
    BookingAssignment::factory()->confirmed()->create(['booking_id' => $b->id, 'user_id' => $this->other->id]);
    $task = dshPrep($b, WarehouseTaskStatus::New);

    $before = dshPage();
    expect(dshCard($before, $b))->toContain('التجهيز: جديدة')->and(dshFollow($before))->toBe([]);

    $task->update(['status' => WarehouseTaskStatus::Ready, 'confirmed_at' => now()]); // US-056 confirms it in WH-02
    $after = dshPage();
    expect(dshCard($after, $b))->toContain('التجهيز: جاهزة')
        ->and(dshFollow($after))->toBe([$b->id => ['جاهزية التجهيز وصلت', 'warehouse']]);

    $task->update(['is_modified' => true]);
    expect(dshCard(dshPage(), $b))->toContain('التجهيز: جاهزة (معدّلة)');
});

it('US-063 AC-4 «إنجازي هذا الشهر» holds only the bookings she created that are dated this month', function () {
    dshBooking('2026-12-01 00:00', ['final_price_fils' => 100_000]);
    dshBooking('2026-12-31 23:30', ['final_price_fils' => 250_500, 'responsible_user_id' => $this->other->id]);
    dshBooking('2026-12-10 18:00', ['final_price_fils' => 50_000, 'status' => BookingStatus::Completed]);
    // none of these: someone else's, though she follows it and is in its team
    $theirs = dshBooking('2026-12-24 18:00', ['created_by' => $this->other->id, 'responsible_user_id' => $this->em->id]);
    BookingAssignment::factory()->create(['booking_id' => $theirs->id, 'user_id' => $this->em->id]);
    // another month, a draft, a cancelled booking, and one postponed without a date
    dshBooking('2026-11-30 23:59');
    dshBooking('2027-01-01 00:00');
    dshBooking('2026-12-20 18:00', ['status' => BookingStatus::Draft]);
    dshBooking('2026-12-20 18:00', ['status' => BookingStatus::Cancelled]);
    dshBooking('2026-12-20 18:00', ['status' => BookingStatus::Postponed, 'postponed_without_date' => true]);

    dshPage()->assertSee('إنجازي هذا الشهر')
        ->assertSeeHtml('<b class="num" data-fig="count">3</b>')
        ->assertSeeHtml('<b class="num" data-fig="sales">400.500 د.أ</b>')
        ->assertSeeHtml('href="'.route('com01').'" data-month')
        ->assertSeeHtml('data-fig="earned"')
        ->assertSee('العمولة حتى اليوم'); // US-081 adds the commission figure (its amounts are tested in US-081)
});

/* ---------- who opens it ---------- */

it('US-063 EM starts on «حجوزاتي», SA and AD on «الكل» without the achievement card; it sends and logs nothing', function (Role $role, bool $mine) {
    $b = dshBooking('2026-12-24 19:00', ['created_by' => $this->other->id]);
    $user = User::factory()->role($role)->create();
    $before = [AuditLog::count(), Message::count(), Notification::count()];

    $page = dshPage($user)->assertSet('mine', $mine);
    expect(dshCards($page))->toBe($mine ? [] : [$b->id])
        ->and([AuditLog::count(), Message::count(), Notification::count()])->toBe($before);
    $role === Role::EM ? $page->assertSeeHtml('data-month') : $page->assertDontSeeHtml('data-month');
})->with([[Role::EM, true], [Role::AD, false], [Role::SA, false]]);

it('US-063 a warehouse user gets E-903, on the page and from the component (BR-004)', function () {
    $b = dshBooking('2026-12-24 19:00');
    $wh = User::factory()->role(Role::WH)->create();

    $this->actingAs($wh)->get('/today')->assertForbidden()->assertSee(msg('E-903'))->assertDontSee($b->number);
    dshPage($wh)->assertForbidden();

    // a page left open by someone whose role became «المستودع»
    $page = dshPage();
    $this->em->forceFill(['role' => Role::WH])->save();
    $page->call('showMine', false)->assertForbidden();
});

/* ---------- the three tabs ---------- */

it('US-063 each tab shows its days, by time: today, tomorrow, and from tomorrow to 7 days ahead', function () {
    $at = collect(['2026-12-23 23:59', '2026-12-24 23:59', '2026-12-24 00:00', '2026-12-25 00:00', '2026-12-26 18:00', '2026-12-31 23:59', '2027-01-01 00:00'])
        ->mapWithKeys(fn ($when) => [$when => dshBooking($when)->id]);

    $page = dshPage();
    expect(dshCards($page))->toBe([$at['2026-12-24 00:00'], $at['2026-12-24 23:59']])
        ->and(dshCards($page->call('show', 'tomorrow')))->toBe([$at['2026-12-25 00:00']])
        ->and(dshCards($page->call('show', 'soon')))->toBe([$at['2026-12-25 00:00'], $at['2026-12-26 18:00'], $at['2026-12-31 23:59']]);

    $page->call('show', 'yesterday')->assertSet('tab', 'soon');
});

it('US-063 a draft, a cancelled booking and one postponed without a date never show; the other statuses do (A-24)', function () {
    $of = fn (BookingStatus $s, array $x = []) => dshBooking('2026-12-24 18:00', $x + ['status' => $s])->id;
    $shown = array_map($of, [BookingStatus::Confirmed, BookingStatus::Postponed, BookingStatus::Delivered, BookingStatus::Returned, BookingStatus::Completed]);
    $of(BookingStatus::Draft);
    $of(BookingStatus::Cancelled);
    $of(BookingStatus::Postponed, ['postponed_without_date' => true]);
    $of(BookingStatus::Postponed, ['event_date' => null, 'starts_at' => null, 'ends_at' => null]);

    expect(dshCards(dshPage()))->toBe($shown)
        ->and(dshCards(dshPage()->call('showMine', false)))->toBe($shown);
});

it('US-063 a rental is dated by its hand-over and says «تسليم»; a booking with no time yet says «—»', function () {
    $rental = Booking::factory()->rental()->create(['created_by' => $this->em->id, 'event_date' => null, 'starts_at' => null,
        'delivery_at' => '2026-12-24 12:30', 'return_at' => '2026-12-25 12:00', 'paid_fils' => 60_000]);
    $noTime = dshBooking('2026-12-24 00:00', ['starts_at' => null, 'ends_at' => null]);
    $henna = Booking::factory()->henna()->create(['created_by' => $this->em->id, 'event_date' => '2026-12-24', 'starts_at' => '2026-12-24 17:00',
        'customer_id' => null, 'paid_fils' => 20_000]);

    $page = dshPage();
    expect(dshCards($page))->toBe([$noTime->id, $rental->id, $henna->id])
        ->and(dshCard($page, $rental))->toStartWith('تسليم 12:30 م تأجير أغراض')->not->toContain('الفريق')
        ->and(dshCard($page, $noTime))->toStartWith('— مناسبة')
        ->and(dshCard($page, $henna))->toStartWith('5:00 م رسم حنة')->toContain('بدون عميل')->not->toContain('اتصال');
});

it('US-063 an empty tab says so in its own words, with «+ حجز جديد»', function (string $tab, string $text) {
    dshPage()->call('show', $tab)->assertSee($text)->assertSeeHtml('href="'.route('bkg02').'" data-new');
})->with([['today', 'لا حجوزات اليوم.'], ['tomorrow', 'لا حجوزات غداً.'], ['soon', 'لا حجوزات خلال الأيام السبعة القادمة.']]);

it('US-063 her tab and «حجوزاتي / الكل» stay for the session, and a new day starts on «اليوم»', function () {
    dshPage()->call('show', 'tomorrow')->call('showMine', false);
    dshPage()->assertSet('tab', 'tomorrow')->assertSet('mine', false);

    $this->travelTo(CarbonImmutable::parse('2026-12-25 08:00', 'Asia/Amman'));
    dshPage()->assertSet('tab', 'today')->assertSet('mine', false);
});

/* ---------- the booking card ---------- */

it('US-063 a card shows what the day needs, with its buttons', function () {
    $customer = Customer::factory()->create(['name' => 'سلمى أحمد', 'phone' => '962790000101', 'whatsapp' => '962790000102']);
    $b = dshBooking('2026-12-24 19:00', ['customer_id' => $customer->id, 'event_type_id' => EventType::factory()->create(['name' => 'زفاف اختبار'])->id,
        'venue' => 'قاعة الريم', 'map_url' => 'https://maps.example/reem', 'paid_fils' => 380_000]);
    BookingAssignment::factory()->create(['booking_id' => $b->id]);
    BookingAssignment::factory()->confirmed()->create(['booking_id' => $b->id]);
    BookingItem::factory()->ofType(LineType::Kosha)->create(['booking_id' => $b->id, 'name_snapshot' => 'كوشة الورد', 'kosha_options' => "الثيمة: تراثي\nالألوان: ذهبي"]);
    BookingItem::factory()->ofType(LineType::Service)->create(['booking_id' => $b->id, 'name_snapshot' => 'تصوير']);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'name_snapshot' => 'كراسي ذهبية', 'qty' => 40, 'supplier_return_status' => 'ordered']);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'name_snapshot' => 'أقواس', 'supplier_return_status' => 'received']);

    $page = dshPage();
    expect(dshCard($page, $b))->toBe('7:00 م مناسبة · زفاف اختبار '.$b->number.' · 24/12/2026 مؤكد سلمى أحمد · قاعة الريم '
        .'كوشة الورد (الثيمة: تراثي، الألوان: ذهبي) · استلام من المورد: كراسي ذهبية × 40 '
        .'الفريق: 2 معيّن، 1 غير مؤكد المتبقي المطلوب تحصيله: 120 د.أ غير مؤكد اتصال واتساب الخريطة تسجيل دفعة فتح الحجز ←');
    $page->assertSeeHtml('data-call href="tel:+962790000101"')
        ->assertSeeHtml('data-wa href="https://wa.me/962790000102"')
        ->assertSeeHtml('data-map href="https://maps.example/reem"')
        ->assertSeeHtml('data-open href="'.route('bkg07', $b->id).'"');
});

it('US-063 a card has no «اتصال» without a number, no «الخريطة» without a link, and its names are escaped', function () {
    $b = dshBooking('2026-12-24 19:00', ['customer_id' => Customer::factory()->create(['name' => '<b>هالة</b>', 'phone' => null])->id]);

    $page = dshPage()->assertDontSeeHtml('data-call')->assertDontSeeHtml('data-wa')->assertDontSeeHtml('data-map')
        ->assertDontSeeHtml('<b>هالة</b>');
    expect(dshCard($page, $b))->toContain('<b>هالة</b>')->toContain('بدون فري لانسر');
});

it('US-063 the page reads as many queries for ten cards as for one', function () {
    $full = function (int $hour) {
        $b = dshBooking("2026-12-24 $hour:00", ['paid_fils' => 0, 'event_type_id' => EventType::factory()->create()->id]);
        BookingAssignment::factory()->create(['booking_id' => $b->id]);
        BookingItem::factory()->externalItem()->create(['booking_id' => $b->id]);
        dshPrep($b, WarehouseTaskStatus::Ready);
    };
    $queries = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        dshPage();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $full(11);
    $queries(); // the settings are read once and kept
    $one = $queries();
    foreach (range(12, 20) as $hour) {
        $full($hour);
    }
    expect(dshCards(dshPage()))->toHaveCount(10)->and($queries())->toBe($one);
});

/* ---------- «تحتاج متابعة» ---------- */

it('US-063 a booking needs follow-up for each of its reasons, and opens BKG-07 on the tab of the first one', function () {
    $team = fn (Booking $b, bool $ok = true) => $ok
        ? BookingAssignment::factory()->confirmed()->create(['booking_id' => $b->id]) : BookingAssignment::factory()->create(['booking_id' => $b->id]);

    $all = dshBooking('2026-12-24 19:00', ['paid_fils' => 380_000]);              // nobody assigned, 120 left, items ready
    dshPrep($all, WarehouseTaskStatus::Ready);
    $waiting = dshBooking('2026-12-25 19:00', ['paid_fils' => 499_500]);          // two people and a supplier not confirmed, 0.500 left
    $team($waiting, false);
    $team($waiting, false);
    $team($waiting);
    BookingItem::factory()->externalItem()->create(['booking_id' => $waiting->id]);
    $owing = dshBooking('2026-12-31 23:00', ['paid_fils' => 0]);                  // 7 days ahead, with money left
    $team($owing);
    $fine = dshBooking('2026-12-25 20:00');
    $team($fine);

    $page = dshPage()->assertSee('1 حجوزات اليوم · 3 تحتاج متابعة');
    expect(dshFollow($page))->toBe([
        $all->id => ['بدون فري لانسر · متبقٍ 120 د.أ · جاهزية التجهيز وصلت', 'team'],
        $waiting->id => ['3 غير مؤكد خلال 48 ساعة · متبقٍ 0.500 د.أ', 'team'],
        $owing->id => ['متبقٍ 500 د.أ', 'payments'],
    ]);
});

it('US-063 what does not need follow-up: past, far, drafts, cancelled, not hers, and rentals with money left', function () {
    $team = fn (Booking $b) => BookingAssignment::factory()->create(['booking_id' => $b->id]);

    dshBooking('2026-12-23 19:00', ['paid_fils' => 0]);                                          // yesterday
    $team(dshBooking('2027-01-01 00:00', ['paid_fils' => 0]));                                   // 8 days ahead, unconfirmed far from the event
    dshBooking('2026-12-25 19:00', ['paid_fils' => 0, 'status' => BookingStatus::Draft]);
    dshBooking('2026-12-25 19:00', ['paid_fils' => 0, 'status' => BookingStatus::Cancelled]);
    dshBooking('2026-12-25 19:00', ['paid_fils' => 0, 'created_by' => $this->other->id]);
    Booking::factory()->rental()->create(['created_by' => $this->em->id, 'paid_fils' => 0]);
    $postponed = dshBooking('2026-12-25 19:00', ['status' => BookingStatus::Postponed]);          // moved to tomorrow: no longer «مؤكد»
    $team($postponed);

    dshPage()->call('showMine', false)->assertSee('0 تحتاج متابعة')->assertDontSeeHtml('data-follow');
});

it('US-063 the unconfirmed window is «ساعات التنبيه» of SET-07, not a fixed 48 hours', function () {
    $b = dshBooking('2026-12-25 11:00'); // in 25 hours
    BookingAssignment::factory()->create(['booking_id' => $b->id]);
    expect(dshFollow(dshPage()))->toBe([$b->id => ['1 غير مؤكد خلال 48 ساعة', 'team']]);

    Settings::put('alert_hours', '24');
    expect(dshFollow(dshPage()))->toBe([]);

    Settings::put('alert_hours', '25');
    expect(dshFollow(dshPage()))->toBe([$b->id => ['1 غير مؤكد خلال 25 ساعة', 'team']]);
});

it('US-063 a supplier not confirmed on a rental opens «البنود والأسعار», which has no «الفريق» tab', function () {
    $b = Booking::factory()->rental()->create(['created_by' => $this->em->id, 'starts_at' => null, 'delivery_at' => '2026-12-25 12:00', 'paid_fils' => 60_000]);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id]);

    expect(dshFollow(dshPage()))->toBe([$b->id => ['1 غير مؤكد خلال 48 ساعة', 'lines']]);
});

it('US-063 the first four lines show and «عرض الكل» brings the rest', function () {
    foreach (range(1, 5) as $i) {
        dshBooking("2026-12-26 1$i:00");
    }

    $page = dshPage()->assertSee('عرض الكل (5)');
    expect(substr_count($page->html(), 'data-fo="'))->toBe(5)->and(substr_count($page->html(), 'x-show="all"'))->toBe(1);

    Booking::query()->latest('id')->first()->delete();
    dshPage()->assertDontSee('عرض الكل');
});

/* ---------- the greeting ---------- */

it('US-063 the greeting uses her first name and turns to «مساء الخير» at 12:00 in Amman', function (string $time, string $greeting) {
    $this->travelTo(CarbonImmutable::parse("2026-12-24 $time", 'Asia/Amman'));

    dshPage()->assertSeeHtml("<h2 data-greeting>$greeting رنا</h2>");
})->with([['00:00', 'صباح الخير'], ['11:59', 'صباح الخير'], ['12:00', 'مساء الخير'], ['23:59', 'مساء الخير']]);

it('US-063 the greeting line counts her own bookings, and «تقرير اليوم» opens RPT-02 for today', function () {
    dshBooking('2026-12-24 19:00');
    dshBooking('2026-12-24 20:00', ['created_by' => $this->other->id]);

    dshPage()->call('showMine', false)->assertSee('1 حجوزات اليوم')
        ->assertSeeHtml('data-report href="'.route('rpt02', ['date' => '2026-12-24']).'"');
});
