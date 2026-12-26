<?php

/*
 * US-028 · Track supplier-owned stock per booking: INV-05 «المخزون الخارجي» and BKG-07 #25 «تحديث الحالة» and #26 «تأشير كمؤكد».
 * AC-1 to AC-3 are here, with the review changes: one shared action, the confirmation per booking and supplier, only the items of
 * bookings that are neither drafts nor cancelled, the «متأخر» rule, the starting filter and the refusal of WH.
 * AC-4 to AC-6 (the supplier's messages and N-21) are in SupplierMessagesTest.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Suppliers\ExternalStockPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Supplier;
use App\Models\User;
use App\Support\BookingCopy;
use App\Support\SupplierItems;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->supplier = Supplier::factory()->create(['name' => 'زهور الشمال']);
});

/** A confirmed event on 28/12/2026 7:00 م. */
function extBooking(array $attrs = []): Booking
{
    return Booking::factory()->create($attrs + [
        'branch_id' => test()->souq->id, 'event_date' => '2026-12-28', 'starts_at' => '2026-12-28 19:00', 'ends_at' => '2026-12-28 23:00',
        'created_by' => test()->em->id,
    ]);
}

/** Ten chairs from زهور الشمال at 2 د.أ each (3 to the customer), picked up on 27/12 and back on 29/12, still «مطلوب». */
function extItem(?Booking $b = null, array $attrs = []): BookingItem
{
    return BookingItem::factory()->externalItem()->create($attrs + [
        'booking_id' => ($b ?? extBooking())->id, 'supplier_id' => test()->supplier->id, 'name_snapshot' => 'كراسي ذهبية',
        'qty' => 10, 'cost_fils' => 2_000, 'unit_price_fils' => 3_000, 'total_fils' => 30_000,
        'supplier_receive_at' => '2026-12-27 10:00', 'supplier_return_at' => '2026-12-29 12:00', 'supplier_return_status' => 'ordered',
    ]);
}

function extPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(ExternalStockPage::class);
}

function extTab(Booking $b, string $tab, ?User $as = null)
{
    return Livewire::withQueryParams(['tab' => $tab])->actingAs($as ?? test()->em)->test(BookingPage::class, ['booking' => $b->id])->assertSet('tab', $tab);
}

function extIds($page): array
{
    return $page->instance()->listRows->pluck('id')->all();
}

function extFilter($page, array $draft)
{
    $page->call('openFilters')->call('clearFilters')->call('openFilters');
    foreach ($draft as $key => $value) {
        $page->set("draft.{$key}", $value);
    }

    return $page->call('applyFilters');
}

/** The booking's audit lines of one action: [user, field, from, to]. */
function extAudit(Booking $b, string $action): array
{
    return AuditLog::query()->where('action', $action)->where('entity_type', $b->getMorphClass())->where('entity_id', $b->id)->orderBy('id')->get()
        ->map(fn (AuditLog $l) => [$l->user_id, $l->changes[0]['field'], $l->changes[0]['from'], $l->changes[0]['to']])->all();
}

/** The buttons of one row, as the user reads them. */
function extButtons($page, int $id): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$page->html());
    $words = [];
    foreach ((new DOMXPath($dom))->query('//tr[@data-row="'.$id.'"]//*[@data-act]') as $el) {
        $words[] = trim($el->textContent);
    }

    return $words;
}

function extToast(string $code, string $kind = 's'): Closure
{
    return fn ($name, $params) => $params['text'] === msg($code) && $params['kind'] === $kind;
}

/* ---------- acceptance criteria ---------- */

it('US-028 AC-1 «مستلم من المورد» on a «مطلوب» item: received in INV-05 and in BKG-07, with the time and an audit line', function () {
    $item = extItem($b = extBooking());

    $page = extPage()->assertSeeHtml('data-status>مطلوب<');
    expect(extButtons($page, $item->id))->toBe(['مستلم من المورد', 'تأشير المورد مؤكداً', 'فتح الحجز']);

    $page->call('moveSupplierItem', $item->id, 'received')
        ->assertDispatched('dania-toast', extToast('S-505'))
        ->assertSeeHtml('data-status>مستلم من المورد<')->assertDontSeeHtml('data-status>مطلوب<');
    expect(extButtons($page, $item->id))->toBe(['مُرجَع للمورد', 'تأشير المورد مؤكداً', 'فتح الحجز']);

    extTab($b, 'lines')->assertSeeHtml('data-ext-status>مستلم من المورد<');

    $item->refresh();
    expect($item->supplier_return_status)->toBe('received')
        ->and($item->received_from_supplier_at->format('Y-m-d H:i'))->toBe('2026-12-26 10:00')
        ->and($item->returned_to_supplier_at)->toBeNull()
        ->and($item->supplier_receive_at->format('Y-m-d H:i'))->toBe('2026-12-27 10:00')   // the agreed time stays
        ->and(extAudit($b, 'line_status'))->toBe([[$this->em->id, 'كراسي ذهبية', 'مطلوب', 'مستلم من المورد']]);
});

it('US-028 AC-2 «مُرجَع للمورد» on a received item: S-505 and it shows as returned to the supplier', function () {
    $item = extItem($b = extBooking(), ['supplier_return_status' => 'received', 'received_from_supplier_at' => '2026-12-25 09:00']);

    $page = extPage()->call('moveSupplierItem', $item->id, 'returned')->assertDispatched('dania-toast', extToast('S-505'));
    expect(extIds($page))->toBe([]);   // the list starts at what is not back yet

    extFilter($page, ['st' => ['returned']])->assertSeeHtml('data-status>مُرجَع للمورد<');
    expect(extIds($page))->toBe([$item->id])
        ->and(extButtons($page, $item->id))->toBe(['تأشير المورد مؤكداً', 'فتح الحجز']);
    extTab($b, 'lines')->assertSeeHtml('data-ext-status>مُرجَع للمورد<')->assertDontSeeHtml('data-act="item-status"');

    $item->refresh();
    expect($item->returned_to_supplier_at->format('Y-m-d H:i'))->toBe('2026-12-26 10:00')
        ->and($item->received_from_supplier_at->format('Y-m-d H:i'))->toBe('2026-12-25 09:00')
        ->and(extAudit($b, 'line_status'))->toBe([[$this->em->id, 'كراسي ذهبية', 'مستلم من المورد', 'مُرجَع للمورد']]);
});

it('US-028 AC-3 «تأشير المورد مؤكداً» on an unconfirmed supplier: S-119, and the time and the user are saved', function () {
    $item = extItem($b = extBooking());

    $page = extPage()->assertSeeHtml('data-status="unconf"')
        ->call('confirmSupplier', $item->id)
        ->assertDispatched('dania-toast', extToast('S-119'))->assertDontSeeHtml('data-status="unconf"');

    expect(extButtons($page, $item->id))->toBe(['مستلم من المورد', 'فتح الحجز']);
    $item->refresh();
    expect($item->supplier_confirmed_at->format('Y-m-d H:i'))->toBe('2026-12-26 10:00')
        ->and($item->supplier_confirmed_by)->toBe($this->em->id)
        ->and($item->supplier_return_status)->toBe('ordered')   // the state of the item is another matter
        ->and(extAudit($b, 'confirm_supplier'))->toBe([[$this->em->id, 'زهور الشمال', 'غير مؤكد', 'مؤكد']]);
    extTab($b, 'lines')->assertSeeHtml('data-supplier-ok>مؤكد<');
});

/* ---------- the confirmation is per booking and supplier (review change) ---------- */

it('US-028 AC-3 the confirmation is for all the supplier brings to that booking, and for nothing else', function () {
    $b = extBooking();
    $chairs = extItem($b);
    $lights = extItem($b, ['name_snapshot' => 'إضاءة']);
    $other = extItem($b, ['supplier_id' => Supplier::factory()->create(['name' => 'خيم إربد'])->id]);
    $elsewhere = extItem(extBooking());

    extPage()->call('confirmSupplier', $lights->id);

    expect($chairs->refresh()->supplier_confirmed_by)->toBe($this->em->id)
        ->and($lights->refresh()->supplier_confirmed_by)->toBe($this->em->id)
        ->and($other->refresh()->supplier_confirmed_at)->toBeNull()
        ->and($elsewhere->refresh()->supplier_confirmed_at)->toBeNull()
        ->and(extAudit($b, 'confirm_supplier'))->toHaveCount(1);
});

it('US-028 AC-3 a supplier confirmed by someone else a moment ago keeps his first time and user', function () {
    $item = extItem($b = extBooking());
    $page = extPage();

    $first = User::factory()->role(Role::AD)->create();
    SupplierItems::confirm($item->id, $first);
    $this->travel(5)->minutes();
    $page->call('confirmSupplier', $item->id)->assertDispatched('dania-toast', extToast('S-119'));

    $item->refresh();
    expect($item->supplier_confirmed_by)->toBe($first->id)
        ->and($item->supplier_confirmed_at->format('H:i'))->toBe('10:00')
        ->and(extAudit($b, 'confirm_supplier'))->toHaveCount(1);
});

it('US-028 a draft\'s item given to another supplier loses the confirmation of the first; any other change keeps it', function () {
    $b = extBooking(['status' => BookingStatus::Draft, 'event_type_id' => EventType::factory()->create()->id]);
    $item = extItem($b, ['supplier_confirmed_at' => '2026-12-25 09:00', 'supplier_confirmed_by' => $this->em->id]);
    $new = Supplier::factory()->create(['name' => 'خيم إربد']);

    $form = Livewire::actingAs($this->em)->test(EventBookingForm::class, ['booking' => $b]);
    $row = $form->get('lines')[0];
    $form->call('saveLine', [...$row, 'qty' => 12], 0)->call('saveDraft');
    expect($item->refresh()->qty)->toBe(12)->and($item->supplier_confirmed_at)->not->toBeNull()->and($item->supplier_confirmed_by)->toBe($this->em->id);

    $form = Livewire::actingAs($this->em)->test(EventBookingForm::class, ['booking' => $b->fresh()]);
    $form->call('saveLine', [...$form->get('lines')[0], 'supplier' => $new->id, 'supplier_name' => $new->name], 0)->call('saveDraft');
    expect($item->refresh()->supplier_id)->toBe($new->id)->and($item->supplier_confirmed_at)->toBeNull()->and($item->supplier_confirmed_by)->toBeNull();
});

it('US-028 a copy of the booking starts its supplier items again: «مطلوب», not confirmed, with no time of pick-up or return', function () {
    $b = extBooking(['event_type_id' => EventType::factory()->create()->id]);
    $item = extItem($b);
    SupplierItems::confirm($item->id, $this->em);
    SupplierItems::move($item->id, 'received', $this->em);
    SupplierItems::move($item->id, 'returned', $this->em);

    $copy = BookingCopy::create($b->fresh(), [
        'new_date' => CarbonImmutable::parse('2027-01-28', 'Asia/Amman'), 'start' => null, 'end' => null, 'event_type_id' => $b->event_type_id,
        'lines' => true, 'team' => false, 'elements' => false,
    ], $this->em)->items()->sole();

    expect($copy->supplier_return_status)->toBe('ordered')->and($copy->supplier_receive_at->format('Y-m-d H:i'))->toBe('2027-01-27 10:00')
        ->and([$copy->supplier_confirmed_at, $copy->supplier_confirmed_by, $copy->received_from_supplier_at, $copy->returned_to_supplier_at])->toBe([null, null, null, null]);
});

/* ---------- BKG-07 #25 and #26 ---------- */

it('US-028 BKG-07 #25 «تحديث الحالة» offers the next state only and saves at once with S-001', function () {
    $item = extItem($b = extBooking());

    $page = extTab($b, 'lines')->assertSeeHtml('data-act="item-status"')->assertSeeHtml('data-next="received"')->assertDontSeeHtml('data-next="returned"');
    $page->call('moveSupplierItem', $item->id, 'received')
        ->assertDispatched('dania-toast', extToast('S-001'))
        ->assertSeeHtml('data-ext-status>مستلم من المورد<')->assertSeeHtml('data-next="returned"')->assertDontSeeHtml('data-next="received"');
    $page->call('moveSupplierItem', $item->id, 'returned')->assertDispatched('dania-toast', extToast('S-001'))
        ->assertSeeHtml('data-ext-status>مُرجَع للمورد<')->assertDontSeeHtml('data-act="item-status"');

    expect(extPage()->instance()->listRows)->toHaveCount(0)->and(extAudit($b, 'line_status'))->toHaveCount(2);
});

it('US-028 BKG-07 #26 «تأشير كمؤكد» from the team tab and from the line: S-119, the same record as INV-05', function (string $tab) {
    $item = extItem($b = extBooking());

    extTab($b, $tab)->assertSeeHtml('data-act="confirm-supplier"')->assertSee('تأشير كمؤكد')
        ->call('confirmSupplier', $item->id)
        ->assertDispatched('dania-toast', extToast('S-119'))->assertDontSeeHtml('data-act="confirm-supplier"');

    expect($item->refresh()->supplier_confirmed_by)->toBe($this->em->id)
        ->and(extAudit($b, 'confirm_supplier'))->toBe([[$this->em->id, 'زهور الشمال', 'غير مؤكد', 'مؤكد']]);
})->with(['team', 'lines']);

/* ---------- the rules, on the server ---------- */

it('US-028 E-905 when the item moved, or its booking was cancelled, after the page was opened; nothing is written', function () {
    $item = extItem($b = extBooking());
    $page = extPage();

    SupplierItems::move($item->id, 'received', $this->em);   // someone else, from BKG-07
    $page->call('moveSupplierItem', $item->id, 'received')->assertDispatched('dania-toast', extToast('E-905', 'e'));
    expect($item->refresh()->supplier_return_status)->toBe('received')->and(extAudit($b, 'line_status'))->toHaveCount(1);

    $page->call('moveSupplierItem', $item->id, 'ordered')->assertDispatched('dania-toast', extToast('E-905', 'e'));   // never backwards
    $b->update(['status' => BookingStatus::Cancelled]);
    $page->call('moveSupplierItem', $item->id, 'returned')->assertDispatched('dania-toast', extToast('E-905', 'e'));
    $page->call('confirmSupplier', $item->id)->assertDispatched('dania-toast', extToast('E-905', 'e'));

    expect($item->refresh()->supplier_return_status)->toBe('received')->and($item->supplier_confirmed_at)->toBeNull();
    // no button on the cancelled booking either
    extTab($b, 'lines')->assertDontSeeHtml('data-act="item-status"')->assertDontSeeHtml('data-act="confirm-supplier"');
    extTab($b, 'team')->assertDontSeeHtml('data-act="confirm-supplier"');
});

it('US-028 an item with no supplier has nobody to confirm: no button, and the server refuses', function () {
    $item = extItem(null, ['supplier_id' => null]);

    $page = extPage();
    expect(extButtons($page, $item->id))->toBe(['مستلم من المورد', 'فتح الحجز']);
    $page->call('confirmSupplier', $item->id)->assertDispatched('dania-toast', extToast('E-905', 'e'));
    expect($item->refresh()->supplier_confirmed_at)->toBeNull();
});

it('US-028 E-904 for an item that is gone or is not a supplier item', function () {
    $service = BookingItem::factory()->ofType(LineType::Service)->create(['booking_id' => extBooking()->id]);
    $gone = extItem();
    $gone->delete();

    foreach ([$service->id, $gone->id, 999_999] as $id) {
        extPage()->call('moveSupplierItem', $id, 'received')->assertDispatched('dania-toast', extToast('E-904', 'e'));
        extPage()->call('confirmSupplier', $id)->assertDispatched('dania-toast', extToast('E-904', 'e'));
    }
    expect($service->refresh()->supplier_return_status)->toBeNull()->and($service->supplier_confirmed_at)->toBeNull();
});

it('US-028 SA, AD and EM open INV-05 from the menu; WH is refused on the page, its actions and «تصدير»; a guest signs in', function () {
    $item = extItem();
    $wh = User::factory()->role(Role::WH)->create();

    $this->get(route('inv05'))->assertRedirect(route('login'));
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('inv05'))->assertOk()->assertSee('كراسي ذهبية')->assertDontSee('قيد البناء');
    }
    $this->actingAs($wh)->get(route('inv05'))->assertForbidden()->assertSee(msg('E-903'))->assertDontSee('كراسي ذهبية')->assertDontSee('زهور الشمال');
    extPage($wh)->assertForbidden();

    // the role is checked again on every later request
    foreach (['moveSupplierItem' => [$item->id, 'received'], 'confirmSupplier' => [$item->id], 'export' => []] as $action => $args) {
        $page = extPage();
        $this->em->forceFill(['role' => Role::WH])->save();
        $page->call($action, ...$args)->assertForbidden();
        $this->em->forceFill(['role' => Role::EM])->save();
    }
    expect($item->refresh()->supplier_return_status)->toBe('ordered')->and($item->supplier_confirmed_at)->toBeNull();
});

/* ---------- the list ---------- */

it('US-028 INV-05 lists the items of every booking but drafts, cancelled and deleted ones, by pick-up, the ones with no time last', function () {
    $later = extItem(null, ['supplier_receive_at' => '2027-01-03 09:00']);
    $noTime = extItem(null, ['supplier_receive_at' => null, 'supplier_return_at' => null]);
    $sooner = extItem(extBooking(['status' => BookingStatus::Completed]), ['supplier_return_status' => 'received', 'supplier_receive_at' => '2026-12-26 18:00']);
    $noStatus = extItem(null, ['supplier_return_status' => null, 'supplier_receive_at' => '2026-12-28 08:00']);   // «مطلوب», as BKG-07 shows it
    $back = extItem(null, ['supplier_return_status' => 'returned', 'supplier_receive_at' => '2026-12-20 09:00']);
    extItem(extBooking(['status' => BookingStatus::Draft]));
    extItem(extBooking(['status' => BookingStatus::Cancelled]));
    extItem($deleted = extBooking());
    $deleted->delete();
    BookingItem::factory()->ofType(LineType::Service)->create(['booking_id' => extBooking()->id]);

    $page = extPage()->assertSee('الحالة: مطلوب')->assertSee('الحالة: مستلم من المورد')->assertDontSee('الحالة: مُرجَع للمورد');
    expect(extIds($page))->toBe([$sooner->id, $noStatus->id, $later->id, $noTime->id]);

    // the filters he chose stay for the session, «مسح الكل» included
    $page->call('clearFilters');
    expect(extIds($page))->toBe([$back->id, $sooner->id, $noStatus->id, $later->id, $noTime->id])
        ->and(extIds(extPage()))->toBe([$back->id, $sooner->id, $noStatus->id, $later->id, $noTime->id]);
});

it('US-028 a row shows the supplier, the item, the booking and the amounts of all its pieces; the empty text when there is nothing', function () {
    extPage()->assertSee('لا توجد أغراض من موردين.')->assertDontSee('لا توجد نتائج مطابقة.');

    $b = extBooking();
    $item = extItem($b);
    extPage()->assertSeeHtmlInOrder([
        'data-row="'.$item->id.'"', 'href="'.route('sup03', $this->supplier->id).'"', 'زهور الشمال', 'كراسي ذهبية', '>10<',
        'href="'.route('bkg07', $b->id).'"', $b->number, '28/12/2026', money(20_000), money(30_000), '27/12/2026 10:00 ص', '29/12/2026 12:00 م', 'مطلوب', 'غير مؤكد',
    ]);

    // a booking postponed with no new date
    $b->update(['status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'event_date' => null, 'starts_at' => null, 'ends_at' => null]);
    extPage()->assertSee('بلا موعد');

    // everything back: nothing matches the starting filter, but the list is not empty
    $item->update(['supplier_return_status' => 'returned']);
    extPage()->assertSee('لا توجد نتائج مطابقة.')->assertDontSee('لا توجد أغراض من موردين.');
});

it('US-028 «متأخر»: «مطلوب» after its pick-up day, or received and not back after its return day; the day itself is not late', function () {
    $at = fn (string $status, ?string $pick, ?string $back) => extItem(null, ['supplier_return_status' => $status, 'supplier_receive_at' => $pick, 'supplier_return_at' => $back]);
    $late = [
        $at('ordered', '2026-12-25 23:30', '2026-12-29 12:00')->id,
        $at('received', '2026-12-20 10:00', '2026-12-25 08:00')->id,
    ];
    $notLate = [
        $at('ordered', '2026-12-26 08:00', '2026-12-29 12:00')->id,    // its hour has passed, its day has not
        $at('received', '2026-12-20 10:00', '2026-12-26 08:00')->id,   // the same for the return
        $at('returned', '2026-12-20 10:00', '2026-12-21 10:00')->id,
        $at('ordered', null, null)->id,
    ];

    $page = extFilter(extPage(), ['late' => true]);
    expect(extIds($page))->toEqualCanonicalizing($late);
    // the tag of a row and the filter are the same rule
    foreach ([...$late, ...$notLate] as $id) {
        expect(SupplierItems::isLate(BookingItem::find($id)))->toBe(in_array($id, $late, true));
    }
    expect(substr_count(extPage()->html(), 'tg-late">متأخر<'))->toBe(4);   // two items, each in the table and on its card
});

it('US-028 the filters and the search: supplier, pick-up period, confirmation; the item, the supplier or the booking number', function () {
    $tents = Supplier::factory()->create(['name' => 'خيم إربد']);
    $a = extItem($b = extBooking(), ['name_snapshot' => 'أقواس ورد']);
    $c = extItem(null, ['supplier_id' => $tents->id, 'supplier_receive_at' => '2026-12-30 16:00', 'supplier_confirmed_at' => now()]);

    expect(extIds(extFilter(extPage(), ['sup' => [(string) $tents->id]])))->toBe([$c->id])
        ->and(extIds(extFilter(extPage(), ['ok' => 'y'])))->toBe([$c->id])
        ->and(extIds(extFilter(extPage(), ['ok' => 'n'])))->toBe([$a->id])
        ->and(extIds(extFilter(extPage(), ['per' => ['from' => '28/12/2026', 'to' => '30/12/2026']])))->toBe([$c->id])
        ->and(extIds(extFilter(extPage(), ['per' => ['from' => '', 'to' => '27/12/2026']])))->toBe([$a->id]);
    extPage()->call('openFilters')->set('draft.per', ['from' => '30/12/2026', 'to' => '28/12/2026'])->call('applyFilters')->assertSee(msg('E-016'));

    $page = extFilter(extPage(), []);
    foreach (['اقواس' => [$a->id], 'اربد' => [$c->id], $b->number => [$a->id], 'لا شيء' => []] as $text => $ids) {
        expect(extIds($page->set('search', (string) $text)))->toBe($ids);
    }
});

it('US-028 each title sorts its column: the first tap from the largest, the second from the smallest', function (string $key, string $smallest) {
    $tents = Supplier::factory()->create(['name' => 'أبو خيم']);
    $a = extItem(null, ['cost_fils' => 9_000, 'qty' => 1, 'total_fils' => 50_000, 'supplier_return_at' => '2026-12-31 10:00']);
    $b = extItem(extBooking(['event_date' => '2026-12-27', 'starts_at' => '2026-12-27 19:00', 'ends_at' => '2026-12-27 23:00']),
        ['supplier_id' => $tents->id, 'cost_fils' => 1_000, 'qty' => 10, 'total_fils' => 20_000, 'supplier_receive_at' => '2026-12-28 10:00', 'supplier_return_at' => '2026-12-30 10:00']);
    $ids = $smallest === 'a' ? [$a->id, $b->id] : [$b->id, $a->id];

    $page = extPage()->call('sortBy', $key);
    expect(extIds($page))->toBe(array_reverse($ids))->and(extIds($page->call('sortBy', $key)))->toBe($ids);
})->with([
    'the supplier' => ['supplier', 'b'], 'the booking, by its date' => ['booking', 'b'], 'the cost of all the pieces (9 and 10)' => ['cost', 'a'],
    'the price' => ['price', 'b'], 'the pick-up' => ['pickup', 'a'], 'the return' => ['back', 'b'],
]);

it('US-028 «تصدير» gives the filtered items in the prototype\'s columns, with its audit line; nothing to export says E-019', function () {
    $b = extBooking();
    extItem($b, ['supplier_confirmed_at' => now()]);
    extItem($b, ['name_snapshot' => 'أقواس', 'qty' => 1, 'supplier_return_status' => 'received', 'supplier_receive_at' => '2026-12-28 09:30', 'supplier_return_at' => null]);
    extItem($b, ['supplier_return_status' => 'returned']);   // left out by the starting filter

    $page = extPage()->call('export')->assertFileDownloaded('المخزون الخارجي_2026-12-26.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
    file_put_contents($path, base64_decode(data_get($page->effects, 'download.content')));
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

    expect($rows)->toEqual([
        ['المورد', 'الغرض', 'الكمية', 'رقم الحجز', 'تاريخ الحجز', 'التكلفة', 'السعر على الزبون', 'موعد الاستلام', 'موعد الإرجاع', 'الحالة', 'تأكيد المورد'],
        ['زهور الشمال', 'كراسي ذهبية', 10, $b->number, '28/12/2026', 20, 30, '27/12/2026 10:00 ص', '29/12/2026 12:00 م', 'مطلوب', 'مؤكد'],
        ['زهور الشمال', 'أقواس', 1, $b->number, '28/12/2026', 2, 30, '28/12/2026 9:30 ص', '—', 'مستلم من المورد', 'غير مؤكد'],
    ]);
    expect(AuditLog::query()->where('action', 'export')->sole()->changes)
        ->toEqual(['list' => 'المخزون الخارجي', 'search' => '', 'filters' => ['الحالة: مطلوب', 'الحالة: مستلم من المورد'], 'rows' => 2]);

    extPage()->set('search', 'لا شيء')->call('export')->assertNoFileDownloaded()->assertDispatched('dania-toast', extToast('E-019', 'e'));
});
