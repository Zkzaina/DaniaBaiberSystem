<?php

/*
 * US-020 · CUS-01 العملاء and CUS-03 ملف العميل.
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Customers\CustomerPage;
use App\Livewire\Customers\CustomersPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Audit;
use App\Support\BookingBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->em = User::factory()->role(Role::EM)->create();
    $this->ad = User::factory()->role(Role::AD)->create();
});

function customersList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(CustomersPage::class);
}

function customerFile(Customer $c, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(CustomerPage::class, ['customer' => $c->id]);
}

/** The rows of the downloaded file. */
function customersXlsx($lw): array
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

function credit(Customer $c, CreditDirection $d, int $fils, string $note, ?Booking $b = null, string $at = 'now'): CreditEntry
{
    $e = CreditEntry::create(['customer_id' => $c->id, 'booking_id' => $b?->id, 'direction' => $d, 'amount_fils' => $fils, 'note' => $note]);
    $e->forceFill(['created_at' => now()->modify($at)])->save();

    return $e;
}

$toast = fn (string $code) => fn ($e, $p) => $p['text'] === msg($code);

/* ---------- AC-1 search ---------- */

it('US-020 AC-1 «1234567» finds the customer whose number is 0791234567', function () {
    $c = Customer::factory()->create(['name' => 'هبة', 'phone' => '962791234567']);
    Customer::factory()->create(['name' => 'سلمى', 'phone' => '962781111111']);

    $ids = fn ($lw) => $lw->instance()->listRows->pluck('id')->all();
    expect($ids(customersList()->set('search', '1234567')))->toBe([$c->id])
        ->and($ids(customersList()->set('search', '0791234567')))->toBe([$c->id]);
});

it('US-020 the search also looks in the WhatsApp number and folds Arabic names', function () {
    $wa = Customer::factory()->create(['name' => 'رهف', 'phone' => '962781111111', 'whatsapp' => '962777000111']);
    $fatima = Customer::factory()->create(['name' => 'فاطمة']);

    $ids = fn (string $q) => customersList()->set('search', $q)->instance()->listRows->pluck('id')->all();
    expect($ids('0777000111'))->toBe([$wa->id])
        ->and($ids('فاطمه'))->toBe([$fatima->id]);
});

/* ---------- AC-2 roles ---------- */

it('US-020 AC-2 EM sees no «حذف» in CUS-01 or the file, and no «السجل» tab', function () {
    $c = Customer::factory()->create(['name' => 'هبة']);

    customersList()->assertSee('تعديل')->assertDontSeeHtml('data-delete');
    customerFile($c)->assertSee('الحجوزات')->assertSee('سجل الرصيد')->assertSee('التقييمات')
        ->assertDontSee('السجل</button>', false)->assertDontSeeHtml('data-delete')->assertDontSeeHtml('data-tab="log"');

    customersList($this->ad)->assertSeeHtml('data-delete');
    customerFile($c, $this->ad)->assertSeeHtml('data-delete')->assertSeeHtml('data-tab="log"');
});

it('US-020 AC-2 EM calling delete directly is refused on the server', function () {
    $c = Customer::factory()->create();

    customersList()->call('delete', $c->id)->assertForbidden();
    customerFile($c)->call('delete')->assertForbidden();
    customerFile($c)->call('show', 'log')->assertSet('tab', 'bookings');
    expect($c->fresh()->trashed())->toBeFalse();
});

it('US-020 WH has no access to CUS-01 or CUS-03', function () {
    $wh = User::factory()->role(Role::WH)->create();
    $c = Customer::factory()->create();

    $this->actingAs($wh)->get(route('cus01'))->assertForbidden();
    $this->actingAs($wh)->get(route('cus03', $c))->assertForbidden();
    Livewire::actingAs($wh)->test(CustomersPage::class)->assertForbidden();
    Livewire::actingAs($wh)->test(CustomerPage::class, ['customer' => $c->id])->assertForbidden();
});

it('US-020 SA, AD and EM open both screens', function (Role $role) {
    $c = Customer::factory()->create(['name' => 'هبة']);
    $u = User::factory()->role($role)->create();

    $this->actingAs($u)->get(route('cus01'))->assertOk()->assertSee('العملاء');
    $this->actingAs($u)->get(route('cus03', $c))->assertOk()->assertSee('هبة');
})->with([Role::SA, Role::AD, Role::EM]);

/* ---------- AC-3 delete ---------- */

it('US-020 AC-3 a customer with one booking: E-303 and she is not deleted', function () use ($toast) {
    $c = Customer::factory()->create();
    Booking::factory()->create(['customer_id' => $c->id]);

    customersList($this->ad)->call('delete', $c->id)->assertDispatched('dania-toast', $toast('E-303'));
    customerFile($c, $this->ad)->call('delete')->assertDispatched('dania-toast', $toast('E-303'))->assertNoRedirect();
    expect($c->fresh()->trashed())->toBeFalse();
});

it('US-020 a booking in any status blocks the delete, a draft, a cancelled one and one in the trash too', function (string $kind) use ($toast) {
    $c = Customer::factory()->create();
    $b = Booking::factory()->create(['customer_id' => $c->id, 'status' => $kind === 'trashed' ? BookingStatus::Confirmed : BookingStatus::from($kind)]);
    if ($kind === 'trashed') {
        $b->delete();
    }

    customersList($this->ad)->call('delete', $c->id)->assertDispatched('dania-toast', $toast('E-303'));
    expect($c->fresh()->trashed())->toBeFalse();
})->with(['draft', 'cancelled', 'trashed']);

it('US-020 a customer without bookings goes to the recycle bin with S-002 and a «حذف» audit line', function () use ($toast) {
    $a = Customer::factory()->create(['name' => 'أ']);
    $b = Customer::factory()->create(['name' => 'ب']);

    customersList($this->ad)->call('delete', $a->id)->assertDispatched('dania-toast', $toast('S-002'));
    customerFile($b, $this->ad)->call('delete')->assertRedirect(route('cus01'));

    expect($a->fresh()->trashed())->toBeTrue()->and($b->fresh()->trashed())->toBeTrue()
        ->and(session('toast'))->toBe(['text' => msg('S-002'), 'kind' => 's'])
        ->and(AuditLog::where('action', Audit::DELETE)->where('entity_type', Customer::class)->count())->toBe(2);
});

it('US-020 a deleted customer: her file shows E-904', function () {
    $c = Customer::factory()->create();
    $c->delete();

    customerFile($c)->assertSee(msg('E-904'));
    customersList($this->ad)->call('delete', $c->id)->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-904'));
});

/* ---------- AC-4 credit book ---------- */

it('US-020 AC-4 a 100 deposit turned into credit then 60 used: two lines (+100 then −60), balance 40', function () {
    $c = Customer::factory()->create(['name' => 'رهف']);
    $old = Booking::factory()->create(['customer_id' => $c->id, 'status' => BookingStatus::Cancelled]);
    $new = Booking::factory()->create(['customer_id' => $c->id]);
    credit($c, CreditDirection::In, 100_000, 'عربون حجز ملغى', $old, '-2 days');
    credit($c, CreditDirection::Out, 60_000, 'استخدام في دفعة', $new, '-1 day');

    $page = customerFile($c)->call('show', 'credit');
    $lines = $page->viewData('credit');
    expect(array_map(fn ($l) => [$l['entry']->signedFils(), $l['balance']], $lines))->toBe([[-60_000, 40_000], [100_000, 100_000]]);
    $page->assertSeeHtmlInOrder(['−60 د.أ', '40 د.أ', '+100 د.أ', '100 د.أ'])
        ->assertSee($old->number)->assertSee($new->number)
        ->assertSeeHtml('data-fig="credit" class="ok-t">40 د.أ');

    expect((int) customersList()->instance()->listRows->firstWhere('id', $c->id)->credit_fils)->toBe(40_000);
});

it('US-020 the credit tab and the bookings tab show their empty texts', function () {
    $c = Customer::factory()->create();

    customerFile($c)->assertSee('لا توجد حجوزات.')
        ->call('show', 'credit')->assertSee('لا توجد حركات على الرصيد.')
        ->call('show', 'reviews')->assertSee('لا توجد تقييمات.');
});

/* ---------- AC-5 export ---------- */

it('US-020 AC-5 the export holds only the filtered rows, with the extra columns', function () {
    Customer::factory()->create(['name' => 'هبة', 'source' => 'instagram', 'phone' => '962791234567', 'whatsapp' => '962777000111', 'notes' => 'عروس']);
    Customer::factory()->create(['name' => 'سلمى', 'source' => 'visit']);
    Customer::factory()->create(['name' => 'منى', 'source' => 'instagram']);

    $lw = customersList()->call('clearFilters')->call('openFilters')->set('draft.source', ['instagram'])->call('applyFilters')
        ->set('search', 'هبة')->call('export')
        ->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-003'));

    $rows = customersXlsx($lw);
    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe(['الاسم', 'الرقم', 'المنطقة', 'المصدر', 'عدد الحجوزات', 'مجموع الحجوزات', 'الرصيد الدائن', 'آخر حجز', 'رقم واتساب', 'الملاحظات', 'تاريخ الإضافة', 'متوسط التقييم'])
        ->and(array_slice($rows[1], 0, 4))->toBe(['هبة', '079 123 4567', '', 'إنستغرام'])
        ->and($rows[1][8])->toBe('077 700 0111')
        ->and($rows[1][9])->toBe('عروس');

    expect(AuditLog::where('action', Audit::EXPORT)->sole()->changes)
        ->toMatchArray(['list' => 'العملاء', 'filters' => ['المصدر: إنستغرام'], 'rows' => 1]);
});

it('US-020 export with nothing matching: E-019', function () {
    customersList()->call('export')->assertNoFileDownloaded()->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-019'));
});

/* ---------- AC-6 no points ---------- */

it('US-020 AC-6 CUS-01 shows no loyalty points column or balance', function () {
    Customer::factory()->create(['name' => 'هبة']);

    customersList()->assertDontSee('نقاط')->assertDontSee('نقطة');
    // CUS-03 has the points figure and the points tab from US-085 on (its AC-2 and AC-3 test them)
    customerFile(Customer::first())->assertSee('سجل النقاط');
});

/* ---------- figures, sort, filters ---------- */

it('US-020 counts, totals and last booking leave out drafts and cancelled bookings', function () {
    $c = Customer::factory()->create();
    Booking::factory()->create(['customer_id' => $c->id, 'final_price_fils' => 500_000, 'starts_at' => now()->addDays(3)]);
    Booking::factory()->create(['customer_id' => $c->id, 'final_price_fils' => 200_000, 'starts_at' => now()->subDays(20), 'status' => BookingStatus::Completed]);
    Booking::factory()->draft()->create(['customer_id' => $c->id, 'final_price_fils' => 900_000, 'starts_at' => now()->addYear()]);
    Booking::factory()->create(['customer_id' => $c->id, 'final_price_fils' => 900_000, 'status' => BookingStatus::Cancelled]);

    $row = customersList()->instance()->listRows->sole();
    expect([(int) $row->bookings_count, (int) $row->bookings_sum_fils])->toBe([2, 700_000])
        ->and(substr($row->last_booking_at, 0, 10))->toBe(now()->addDays(3)->format('Y-m-d'));
});

it('US-020 paid and remaining in the file: cancelled payment entries do not count', function () {
    $c = Customer::factory()->create();
    $b = Booking::factory()->create(['customer_id' => $c->id, 'final_price_fils' => 500_000]);
    BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 100_000]);
    $void = BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 50_000]);
    Transaction::whereKey($void->transaction_id)->update(['status' => TransactionStatus::Cancelled->value]);
    BookingBalance::refresh($b);   // as every payment and cancellation does

    $page = customerFile($c);
    expect($page->viewData('stats'))->toMatchArray(['count' => 1, 'sum' => 500_000, 'paid' => 100_000, 'remaining' => 400_000, 'credit' => 0]);
    $page->assertSee($b->number)->assertSee('مؤكد')->assertSee('مناسبة')->assertSee('400 د.أ');
});

it('US-020 the default order is the last booking, newest first; headers sort', function () {
    $none = Customer::factory()->create(['name' => 'ب بدون حجوزات']);
    $old = Customer::factory()->create(['name' => 'أ قديمة']);
    $new = Customer::factory()->create(['name' => 'ج جديدة']);
    Booking::factory()->create(['customer_id' => $old->id, 'starts_at' => now()->subMonth()]);
    Booking::factory()->create(['customer_id' => $new->id, 'starts_at' => now()->addMonth(), 'final_price_fils' => 100_000]);
    credit($old, CreditDirection::In, 5_000, 'عربون');

    $ids = fn ($lw) => $lw->instance()->listRows->pluck('id')->all();
    expect($ids(customersList()))->toBe([$new->id, $old->id, $none->id])
        ->and($ids(customersList()->call('sortBy', 'name')->call('sortBy', 'name')))->toBe([$old->id, $none->id, $new->id])
        ->and($ids(customersList()->call('sortBy', 'credit_fils')))->toBe([$old->id, $new->id, $none->id]);
});

it('US-020 filters: source, area, has credit, has upcoming bookings, date added (E-016)', function () {
    $a = Customer::factory()->create(['source' => 'instagram', 'area' => 'الحصن']);
    $b = Customer::factory()->create(['source' => 'visit', 'area' => 'إربد']);
    Booking::factory()->create(['customer_id' => $a->id, 'starts_at' => now()->addDays(5)]);
    Booking::factory()->create(['customer_id' => $b->id, 'starts_at' => now()->subDays(5)]);
    credit($b, CreditDirection::In, 10_000, 'عربون');
    $b->forceFill(['created_at' => now()->subYear()])->save();

    $ids = function (array $draft) {
        $lw = customersList()->call('clearFilters')->call('openFilters');
        foreach ($draft as $k => $v) {
            $lw->set("draft.$k", $v);
        }

        return $lw->call('applyFilters')->instance()->listRows->pluck('id')->all();
    };

    expect($ids(['source' => ['visit']]))->toBe([$b->id])
        ->and($ids(['area' => 'الحصن']))->toBe([$a->id])
        ->and($ids(['credit' => true]))->toBe([$b->id])
        ->and($ids(['upcoming' => true]))->toBe([$a->id])
        ->and($ids(['created_at' => ['from' => now()->subDays(2)->format('d/m/Y'), 'to' => '']]))->toBe([$a->id]);

    customersList()->call('clearFilters')->call('openFilters')->set('draft.created_at', ['from' => '10/05/2027', 'to' => '01/05/2027'])
        ->call('applyFilters')->assertHasErrors()->assertSee(msg('E-016'));
});

it('US-020 «بدون اسم» for a customer without a name; empty list text', function () {
    customersList()->assertSee('لا يوجد عملاء بعد.');
    Customer::factory()->create(['name' => null, 'phone' => '962791234567']);
    customersList()->assertSee('بدون اسم');
});

it('US-020 the row menu: «تعديل» opens CUS-02, «حجز جديد» opens BKG-02, «اتصال» and «واتساب» with a number', function () {
    $c = Customer::factory()->create(['phone' => '962791234567', 'whatsapp' => '962777000111']);
    Customer::factory()->withoutPhone()->create();

    customersList()
        ->assertSeeHtml("Livewire.dispatch('open-customer-form', { id: $c->id })")
        ->assertSeeHtml(e(route('bkg02', ['customer' => $c->id])))
        ->assertSeeHtml('href="tel:+962791234567"')
        ->assertSeeHtml('href="https://wa.me/962777000111"')
        ->assertSeeHtmlInOrder(['data-call', 'data-wa']);
    expect(substr_count(customersList()->html(), 'data-call'))->toBe(2); // table + card of the one with a number
});
