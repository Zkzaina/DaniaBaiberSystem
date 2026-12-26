<?php

/*
 * US-049 · BKG-01 قائمة الحجوزات.
 */

use App\Enums\BookingStatus;
use App\Enums\ConfirmationStatus;
use App\Enums\Role;
use App\Livewire\Bookings\BookingsPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use App\Support\Audit;
use App\Support\Navigation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->souq = Branch::query()->find(Booking::factory()->make()->branch_id);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
});

function bookingsList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(BookingsPage::class)->call('clearSearchAndFilters');
}

/** A booking on the given Amman day and time ('+2 days 18:00'), confirmed event by default. */
function bookingAt(string $when, array $attrs = []): Booking
{
    $start = CarbonImmutable::parse($when, 'Asia/Amman');

    return Booking::factory()->create(array_merge([
        'event_date' => $start->toDateString(), 'starts_at' => $start, 'ends_at' => $start->addHours(3),
    ], $attrs));
}

/** The booking numbers the list shows on a computer, in order. */
function listed($lw): array
{
    return $lw->instance()->listRows->pluck('number')->all();
}

function bookingsXlsx($lw): array
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
    file_put_contents($path, base64_decode(data_get($lw->effects, 'download.content')));
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    unlink($path);

    return $rows;
}

/* ---------- acceptance criteria ---------- */

it('US-049 AC-1 a confirmed event the day after tomorrow with no assignment shows under «القادمة» with «بدون فري لانسر»', function () {
    $b = bookingAt('2026-12-26 18:00');
    $staffed = bookingAt('2026-12-26 20:00');
    BookingAssignment::factory()->create(['booking_id' => $staffed->id]);

    $lw = bookingsList();
    expect($lw->get('quick'))->toBe('up')
        ->and(listed($lw))->toBe([$b->number, $staffed->number]);

    $rows = $lw->instance()->listRows->keyBy('number');
    expect($lw->instance()->tags($rows[$b->number]))->toContain('nofl')
        ->and($lw->instance()->tags($rows[$staffed->number]))->not->toContain('nofl');
    $lw->assertSeeHtml('data-status="nofl"');
});

it('US-049 AC-2 a draft dated today is not under «اليوم»; it is under «المسودات»', function () {
    $draft = bookingAt('2026-12-24 19:00', ['status' => BookingStatus::Draft]);
    $today = bookingAt('2026-12-24 20:00');

    expect(listed(bookingsList()->call('setQuick', 'today')))->toBe([$today->number])
        ->and(listed(bookingsList()->call('setQuick', 'draft')))->toBe([$draft->number])
        ->and(listed(bookingsList()->call('setQuick', 'up')))->not->toContain($draft->number);
});

it('US-049 AC-3 with the branch filter «فرع المول» the export holds only Mall bookings, with the extra columns', function () {
    $mall = bookingAt('2026-12-28 18:00', ['branch_id' => $this->mall->id, 'final_price_fils' => 450_000, 'paid_fils' => 100_000]);
    bookingAt('2026-12-29 18:00', ['branch_id' => $this->souq->id]);

    $lw = bookingsList()->call('openFilters')->set('draft.branch', (string) $this->mall->id)->call('applyFilters')
        ->call('export')->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-003'));

    $rows = bookingsXlsx($lw);
    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe(['رقم الحجز', 'نوع الحجز', 'نوع المناسبة', 'التاريخ', 'الوقت', 'تاريخ الإرجاع', 'العميل', 'الفرع', 'المكان',
            'الحالة', 'الوسوم', 'المسؤولة', 'مثبّتة الحجز', 'السعر المقترح', 'السعر النهائي', 'المدفوع', 'المتبقي', 'التأمين', 'الغرامات',
            'الربح', 'سبب الإلغاء', 'تاريخ الإنشاء'])
        ->and($rows[1][0])->toBe($mall->number)
        ->and($rows[1][7])->toBe('فرع المول')
        ->and($rows[1][9])->toBe('مؤكد')
        ->and((float) $rows[1][14])->toEqual(450.0)
        ->and((float) $rows[1][15])->toEqual(100.0)
        ->and((float) $rows[1][16])->toEqual(350.0);

    expect(AuditLog::where('action', Audit::EXPORT)->sole()->changes)
        ->toMatchArray(['list' => 'الحجوزات', 'filters' => ['الفرع: فرع المول'], 'rows' => 1]);
});

it('US-049 AC-4 a warehouse keeper opening the list link is refused by the server with the no-permission state', function () {
    $wh = User::factory()->role(Role::WH)->create();

    $this->actingAs($wh)->get(route(Navigation::routeName('BKG-01')))->assertForbidden()->assertSee(msg('E-903'));
    Livewire::actingAs($wh)->test(BookingsPage::class)->assertForbidden();
});

it('US-049 AC-5 a staff member sees all bookings, not only those she follows', function () {
    $other = User::factory()->role(Role::AD)->create();
    $hers = bookingAt('2026-12-25 18:00', ['responsible_user_id' => $this->em->id, 'created_by' => $this->em->id]);
    $notHers = bookingAt('2026-12-26 18:00', ['responsible_user_id' => $other->id, 'created_by' => $other->id, 'branch_id' => $this->mall->id]);

    expect(listed(bookingsList()))->toBe([$hers->number, $notHers->number]);
    $this->actingAs($this->em)->get(route(Navigation::routeName('BKG-01')))->assertOk()->assertSee($notHers->number);
});

/* ---------- quick chips and order ---------- */

it('US-049 «القادمة»: confirmed, postponed or delivered from today on, plus postponed with no date', function () {
    $confirmed = bookingAt('2026-12-30 18:00');
    $delivered = bookingAt('2026-12-27 18:00', ['status' => BookingStatus::Delivered]);
    $postponed = bookingAt('2026-12-24 08:00', ['status' => BookingStatus::Postponed]);
    $noDate = Booking::factory()->create(['status' => BookingStatus::Postponed, 'postponed_without_date' => true,
        'event_date' => null, 'starts_at' => null, 'ends_at' => null]);
    bookingAt('2026-12-20 18:00');                                         // past
    bookingAt('2026-12-26 18:00', ['status' => BookingStatus::Completed]);
    bookingAt('2026-12-26 18:00', ['status' => BookingStatus::Cancelled]);
    bookingAt('2026-12-26 18:00', ['status' => BookingStatus::Returned]);

    // ascending by date; the one with no date first
    expect(listed(bookingsList()))->toBe([$noDate->number, $postponed->number, $delivered->number, $confirmed->number]);
});

it('US-049 «اليوم» leaves out drafts and cancelled; «المنتهية», «الملغاة» and «الكل» newest first', function () {
    $done1 = bookingAt('2026-12-10 18:00', ['status' => BookingStatus::Completed]);
    $done2 = bookingAt('2026-12-15 18:00', ['status' => BookingStatus::Completed]);
    $cancelled = bookingAt('2026-12-24 18:00', ['status' => BookingStatus::Cancelled]);
    $today = bookingAt('2026-12-24 21:00', ['status' => BookingStatus::Delivered]);

    expect(listed(bookingsList()->call('setQuick', 'today')))->toBe([$today->number])
        ->and(listed(bookingsList()->call('setQuick', 'done')))->toBe([$done2->number, $done1->number])
        ->and(listed(bookingsList()->call('setQuick', 'cancel')))->toBe([$cancelled->number])
        ->and(listed(bookingsList()->call('setQuick', 'all')))->toBe([$today->number, $cancelled->number, $done2->number, $done1->number]);
});

it('US-049 the chip stays for the session, and sorting by «المتبقي» uses the stored amount', function () {
    $a = bookingAt('2026-12-26 18:00', ['final_price_fils' => 300_000, 'paid_fils' => 50_000]);
    $b = bookingAt('2026-12-27 18:00', ['final_price_fils' => 900_000, 'paid_fils' => 100_000]);
    $c = bookingAt('2026-12-28 18:00', ['final_price_fils' => 100_000, 'paid_fils' => 100_000]);

    bookingsList()->call('setQuick', 'all');
    expect(Livewire::actingAs($this->em)->test(BookingsPage::class)->get('quick'))->toBe('all');

    expect($b->fresh()->remaining_fils)->toBe(800_000)
        ->and(listed(bookingsList()->call('sortBy', 'remaining_fils')))->toBe([$b->number, $a->number, $c->number])
        ->and(listed(bookingsList()->call('sortPick', 'date')))->toBe([$c->number, $b->number, $a->number]);
});

/* ---------- tags and the remaining amount ---------- */

it('US-049 «غير مؤكد» shows for an unconfirmed team member within 48 hours only', function () {
    $soon = bookingAt('2026-12-25 18:00');
    $later = bookingAt('2026-12-29 18:00');
    $ok = bookingAt('2026-12-25 20:00');
    foreach ([$soon, $later] as $b) {
        BookingAssignment::factory()->create(['booking_id' => $b->id]);
    }
    BookingAssignment::factory()->confirmed()->create(['booking_id' => $ok->id]);

    $lw = bookingsList();
    $rows = $lw->instance()->listRows->keyBy('number');
    expect($lw->instance()->tags($rows[$soon->number]))->toBe(['unconf'])
        ->and($lw->instance()->tags($rows[$later->number]))->toBe([])
        ->and($lw->instance()->tags($rows[$ok->number]))->toBe([]);
});

it('US-049 the remaining amount is red when above 0 within 7 days or past, never when cancelled', function () {
    $near = bookingAt('2026-12-30 18:00');
    $far = bookingAt('2027-01-05 18:00');
    $paid = bookingAt('2026-12-26 18:00', ['final_price_fils' => 100_000, 'paid_fils' => 100_000]);
    $past = bookingAt('2026-12-01 18:00', ['status' => BookingStatus::Completed]);
    $cancelled = bookingAt('2026-12-26 18:00', ['status' => BookingStatus::Cancelled]);

    $late = fn (Booking $b) => BookingsPage::remainingIsLate(Booking::find($b->id));
    expect($late($near))->toBeTrue()
        ->and($late($far))->toBeFalse()
        ->and($late($paid))->toBeFalse()
        ->and($late($past))->toBeTrue()
        ->and($late($cancelled))->toBeFalse();
});

/* ---------- search and filters ---------- */

it('US-049 search looks in the number, the customer name (Arabic folding) and number, and the venue', function () {
    $named = bookingAt('2026-12-26 18:00', ['customer_id' => Customer::factory()->create(['name' => 'أسيل', 'phone' => '962791112233'])->id]);
    $venue = bookingAt('2026-12-27 18:00', ['venue' => 'قاعة الياسمين']);
    $number = bookingAt('2026-12-28 18:00');

    expect(listed(bookingsList()->set('search', 'اسيل')))->toBe([$named->number])
        ->and(listed(bookingsList()->set('search', '0791112')))->toBe([$named->number])
        ->and(listed(bookingsList()->set('search', 'الياسمين')))->toBe([$venue->number])
        ->and(listed(bookingsList()->set('search', $number->number)))->toBe([$number->number]);
});

it('US-049 «حجوزاتي فقط» keeps the bookings she follows, created or is on the team of', function () {
    $other = User::factory()->role(Role::AD)->create();
    $follows = bookingAt('2026-12-25 18:00', ['responsible_user_id' => $this->em->id, 'created_by' => $other->id]);
    $created = bookingAt('2026-12-26 18:00', ['responsible_user_id' => $other->id, 'created_by' => $this->em->id]);
    $team = bookingAt('2026-12-27 18:00', ['responsible_user_id' => $other->id, 'created_by' => $other->id]);
    BookingAssignment::factory()->create(['booking_id' => $team->id, 'user_id' => $this->em->id]);
    bookingAt('2026-12-28 18:00', ['responsible_user_id' => $other->id, 'created_by' => $other->id]);

    $lw = bookingsList()->call('openFilters')->set('draft.flags', ['mine'])->call('applyFilters');
    expect(listed($lw))->toBe([$follows->number, $created->number, $team->number]);
});

it('US-049 filters «بدون فري لانسر», «غير مؤكد» and «عليه مبلغ متبقٍ»', function () {
    $nofl = bookingAt('2026-12-25 18:00');
    $unconf = bookingAt('2026-12-26 18:00', ['final_price_fils' => 100_000, 'paid_fils' => 100_000]);
    BookingAssignment::factory()->create(['booking_id' => $unconf->id, 'confirmation_status' => ConfirmationStatus::Unconfirmed]);

    $flag = fn (string $f) => listed(bookingsList()->call('openFilters')->set('draft.flags', [$f])->call('applyFilters'));
    expect($flag('nofl'))->toBe([$nofl->number])
        ->and($flag('unconf'))->toBe([$unconf->number])
        ->and($flag('rem'))->toBe([$nofl->number]);
});

it('US-049 the period filter refuses an end before the start (E-016) and keeps the bookings inside it', function () {
    bookingAt('2026-12-25 18:00');
    $in = bookingAt('2026-12-28 18:00');

    bookingsList()->call('openFilters')->set('draft.period', ['from' => '30/12/2026', 'to' => '27/12/2026'])->call('applyFilters')
        ->assertHasErrors(['draft.period.to'])->assertSee(msg('E-016'));

    $lw = bookingsList()->call('openFilters')->set('draft.period', ['from' => '27/12/2026', 'to' => '28/12/2026'])->call('applyFilters');
    expect(listed($lw))->toBe([$in->number]);
});

it('US-049 «لا توجد حجوزات بعد.» only with no booking at all; an empty chip shows «لا توجد نتائج مطابقة.»', function () {
    bookingsList()->assertSee('لا توجد حجوزات بعد.');

    bookingAt('2026-12-26 18:00', ['status' => BookingStatus::Draft]);
    bookingsList()->call('setQuick', 'up')->assertDontSee('لا توجد حجوزات بعد.')->assertSee('لا توجد نتائج مطابقة.');
});

it('US-049 export with nothing matching: E-019', function () {
    bookingsList()->call('export')->assertNoFileDownloaded()->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-019'));
});

/* ---------- rows ---------- */

it('US-049 the row «⋮» items follow the status: event draft edits in BKG-03, cancelled has no «تعديل» or «التنظيمات»', function () {
    $draft = bookingAt('2026-12-26 18:00', ['status' => BookingStatus::Draft]);
    $confirmed = bookingAt('2026-12-26 19:00');
    $cancelled = bookingAt('2026-12-26 20:00', ['status' => BookingStatus::Cancelled]);

    expect(BookingsPage::editUrl($draft))->toBe(route('bkg03', $draft->id))
        ->and(BookingsPage::editUrl($confirmed))->toBe(route('bkg03', $confirmed->id))
        ->and(BookingsPage::editUrl($cancelled))->toBeNull();

    bookingsList()->call('setQuick', 'cancel')
        ->assertSeeHtml('href="'.route('doc01', $cancelled->id).'"')
        ->assertDontSeeHtml('href="'.route('org01', $cancelled->id).'"')
        ->assertSeeHtml('href="'.route('bkg07', $cancelled->id).'"');
});

it('US-049 «اتصال بالعميل» and «واتساب العميل» show only for a customer with a number; no customer reads «بدون عميل»', function () {
    $withPhone = bookingAt('2026-12-26 18:00', ['customer_id' => Customer::factory()->create(['phone' => '962791234567'])->id]);
    $none = bookingAt('2026-12-27 18:00', ['customer_id' => null]);

    bookingsList()->assertSeeHtml('href="tel:+962791234567"')->assertSee('بدون عميل');
    expect(BookingsPage::customerName($none))->toBe('بدون عميل');
});

it('US-049 placeholders of later stories open «قيد البناء» for staff only', function () {
    $b = bookingAt('2026-12-26 18:00');
    // org01 left this list with US-050 (ORG-01 is built, tests/Feature/US-050); rpt02 with US-077 (RPT-02 is built)
    foreach ([route('bkg.modify', $b->id), route('rpt03')] as $url) {
        $this->actingAs($this->em)->get($url)->assertOk()->assertSee('قيد البناء');
    }
    $this->actingAs(User::factory()->role(Role::WH)->create())->get(route('doc01', $b->id))->assertForbidden();
});
