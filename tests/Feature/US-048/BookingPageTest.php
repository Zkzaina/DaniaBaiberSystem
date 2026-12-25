<?php

/*
 * US-048a · BKG-07 تفاصيل الحجز, first PR (review split): header card, financial strip, action bar with «المزيد» by
 * status (FSD 6.1.1), the tab bar by type and role, and «الملخص» (banners, amounts, profit «التفاصيل», dates).
 * The contents of the other tabs are US-048b.
 */

use App\Enums\BookingStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Bookings\BookingPage;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Payable;
use App\Models\User;
use App\Support\AuditTrail;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'المديرة']);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
});

function bk(array $attrs = [], string $type = 'event'): Booking
{
    return Booking::factory()->{$type}()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'final_price_fils' => 650_000, 'paid_fils' => 0,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
}

function tabsOf(Booking $b, ?User $as = null): array
{
    return Livewire::actingAs($as ?? test()->ad)->test(BookingPage::class, ['booking' => $b->id])->viewData('tabs');
}

test('US-048 AC-1 a confirmed event booking shows the 8 tabs to AD', function () {
    $b = bk();

    $this->actingAs($this->ad)->get(route('bkg07', $b))->assertOk()->assertSee($b->number)
        ->assertSeeInOrder(['الملخص', 'البنود والأسعار', 'الفريق', 'الدفعات', 'التأمين والغرامات', 'المستودع', 'الرسائل', 'السجل']);
    expect(array_values(tabsOf($b)))->toBe(['الملخص', 'البنود والأسعار', 'الفريق', 'الدفعات', 'التأمين والغرامات', 'المستودع', 'الرسائل', 'السجل']);
});

test('US-048 AC-2 henna and sale show 6 tabs, a rental 7 without «الفريق»', function () {
    $six = ['الملخص', 'البنود والأسعار', 'الدفعات', 'المستودع', 'الرسائل', 'السجل'];

    expect(array_values(tabsOf(bk(['event_type_id' => null], 'henna'))))->toBe($six)
        ->and(array_values(tabsOf(bk(['event_type_id' => null], 'sale'))))->toBe($six)
        ->and(array_values(tabsOf(bk(['event_type_id' => null, 'delivery_at' => '2027-01-05 10:00', 'return_at' => '2027-01-06 10:00'], 'rental'))))
        ->toBe(['الملخص', 'البنود والأسعار', 'الدفعات', 'التأمين والغرامات', 'المستودع', 'الرسائل', 'السجل']);
});

test('US-048 AC-3 a staff member does not see «السجل», and cannot open it', function () {
    $b = bk();

    expect(tabsOf($b, $this->em))->not->toHaveKey('log')->toHaveCount(7);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->call('show', 'log')->assertSet('tab', 'summary')->assertDontSeeHtml('data-tab="log"');
    Livewire::withQueryParams(['tab' => 'log'])->actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])->assertSet('tab', 'summary');
});

test('US-048 AC-4 the financial strip shows the total due, paid and remaining; the security is in none of them', function () {
    $b = bk();
    BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 350_000]);
    BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 50_000])->transaction->update(['status' => TransactionStatus::Cancelled]);

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertViewHas('due', 650_000)->assertViewHas('paid', 350_000)->assertViewHas('remaining', 300_000)
        ->assertSeeHtml('data-fig="due">'.money(650_000).'<')
        ->assertSeeHtml('data-fig="paid">'.money(350_000).'<')
        ->call('show', 'payments')->assertSet('tab', 'payments');   // #5: the strip opens «الدفعات»
});

test('US-048 AC-5 a warehouse keeper gets the no-permission state', function () {
    $b = bk();
    $wh = User::factory()->role(Role::WH)->create();

    $this->actingAs($wh)->get(route('bkg07', $b))->assertForbidden()->assertSee(msg('E-903'));
    Livewire::actingAs($wh)->test(BookingPage::class, ['booking' => $b->id])->assertForbidden();
});

test('US-048 a missing or deleted booking shows E-904', function () {
    $b = bk(['status' => BookingStatus::Draft]);
    $b->delete();

    $this->actingAs($this->ad)->get(route('bkg07', $b->id))->assertOk()->assertSee(msg('E-904'));
    $this->actingAs($this->ad)->get(route('bkg07', 999999))->assertOk()->assertSee(msg('E-904'));
});

test('US-048 the header card shows type, status, date, branch, customer with call and WhatsApp, responsible and creator', function () {
    $c = Customer::factory()->create(['name' => 'سلمى', 'phone' => '962791111111']);
    $b = bk(['customer_id' => $c->id, 'venue' => 'قاعة الياسمين', 'map_url' => 'https://maps.example/x', 'responsible_user_id' => $this->ad->id]);

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertSee('مناسبة')->assertSee('عرس')->assertSeeHtml('data-status="confirmed"')
        ->assertSee('20/06/2027')->assertSee('فرع السوق')->assertSee('قاعة الياسمين')
        ->assertSeeHtml('data-map href="https://maps.example/x"')
        ->assertSeeHtml('href="'.route('cus03', $c->id).'"')->assertSee('سلمى')
        ->assertSeeHtml('tel:')->assertSeeHtml('wa.me')
        ->assertSeeHtml('data-responsible>المديرة<')->assertSeeHtml('data-creator>ريم<');
});

test('US-048 the action bar and «المزيد» follow the status (FSD 6.1.1); later stories open «قيد البناء»', function () {
    $draft = bk(['status' => BookingStatus::Draft]);
    $page = Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $draft->id]);
    $page->assertSeeHtml('data-act="edit" href="'.route('bkg03', $draft->id).'"')
        ->assertSeeHtml('data-act="pay" wire:click="pay"')   // BKG-10 as a window over the page (US-048b)
        ->assertSeeHtml('data-act="org"');
    expect(array_column(BookingPage::moreItems($draft), 'key'))->toBe(['contract', 'copy', 'transfer', 'delete']);

    $confirmed = bk();
    expect(array_column(BookingPage::moreItems($confirmed), 'key'))->toBe(['postpone', 'cancel', 'complete', 'contract', 'copy', 'transfer']);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $confirmed->id])
        ->assertSeeHtml('data-act="edit" href="'.route('bkg.modify', $confirmed->id).'"')
        ->assertSeeHtml('data-more-item="cancel" href="'.route('bkg14', $confirmed->id).'"');

    $rental = bk(['event_type_id' => null, 'status' => BookingStatus::Delivered, 'delivery_at' => '2027-01-05 10:00', 'return_at' => '2027-01-06 10:00'], 'rental');
    expect(array_column(BookingPage::moreItems($rental), 'key'))->toBe(['collect', 'copy', 'transfer'])
        ->and(BookingPage::can($rental, 'postpone'))->toBeFalse();
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $rental->id])->assertSeeHtml('data-act="contract"')->assertDontSeeHtml('data-act="org"');

    $cancelled = bk(['status' => BookingStatus::Cancelled]);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $cancelled->id])
        ->assertDontSeeHtml('data-act="edit"')->assertDontSeeHtml('data-act="pay"');
    expect(array_column(BookingPage::moreItems($cancelled), 'key'))->toBe(['contract', 'copy']);

    // US-041 built BKG-14: the route opens the cancel window over the page
    $this->actingAs($this->em)->get(route('bkg14', $confirmed->id))->assertOk()->assertSeeHtml('data-cancel-window');
});

test('US-048 «تأكيد الانتهاء» replaces «تسجيل دفعة» when nothing is left and the day has come', function () {
    $paid = bk(['event_date' => '2026-12-24', 'starts_at' => '2026-12-24 19:00', 'ends_at' => '2026-12-24 23:00']);
    BookingPayment::factory()->create(['booking_id' => $paid->id, 'amount_fils' => 650_000]);

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $paid->id])
        ->assertSeeHtml('data-act="complete" href="'.route('bkg15', $paid->id).'"')->assertDontSeeHtml('data-act="pay"');
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => bk()->id])
        ->assertSeeHtml('data-act="pay"')->assertDontSeeHtml('data-act="complete"');
});

test('US-048 «الملخص»: W-105 on a confirmed booking with no active payment, the cancelled banner, the draft banner', function () {
    $b = bk();
    BookingPayment::factory()->create(['booking_id' => $b->id])->transaction->update(['status' => TransactionStatus::Cancelled]);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])->assertSee(msg('W-105'));

    $ok = bk();
    BookingPayment::factory()->create(['booking_id' => $ok->id]);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $ok->id])->assertDontSee(msg('W-105'));

    $c = Customer::factory()->create();
    $x = bk(['status' => BookingStatus::Cancelled, 'customer_id' => $c->id, 'cancelled_at' => '2026-12-20 12:30', 'cancelled_by' => $this->ad->id, 'cancel_reason' => 'سفر العائلة']);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $x->id])
        ->assertSeeHtml('data-banner="cancelled"')->assertSee('ملغى في 20/12/2026')->assertSee('بواسطة المديرة')->assertSee('السبب: سفر العائلة');

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => bk(['status' => BookingStatus::Draft])->id])->assertSeeHtml('data-banner="draft"');
});

test('US-048 «الملخص»: amounts and the profit with its details (BR-084); cancelled payables are left out', function () {
    $b = bk(['final_price_fils' => 650_000, 'notes' => 'بدون زينة سيارات']);
    Payable::factory()->userAssignment()->create(['booking_id' => $b->id, 'amount_fils' => 100_000]);
    Payable::factory()->externalPayment()->create(['booking_id' => $b->id, 'amount_fils' => 30_000]);
    Payable::factory()->create(['booking_id' => $b->id, 'type' => PayableType::ExternalStock, 'amount_fils' => 20_000]);
    Payable::factory()->userAssignment()->cancelled()->create(['booking_id' => $b->id, 'amount_fils' => 99_000]);
    BookingPayment::factory()->method(PaymentMethod::LoyaltyPoints)->create(['booking_id' => $b->id, 'amount_fils' => 5_000]);

    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertViewHas('profit', fn ($p) => $p === ['price' => 650_000, 'fines' => 0, 'team' => 100_000, 'extpay' => 30_000, 'ext' => 20_000, 'prod' => 0, 'pts' => 5_000, 'total' => 495_000])
        ->assertSeeHtml('data-amount="profit">'.money(495_000).'<')
        ->assertSeeHtml('data-amount="final">'.money(650_000).'<')
        ->assertSee('تفصيل الربح')->assertSee('− خصم نقاط الولاء')
        ->assertSeeHtml('data-amount="security">لا يوجد<')
        ->assertSee('بدون زينة سيارات')->assertSee('لم تُعبّأ التنظيمات بعد.');
});

test('US-048 SET-10 links a booking line to BKG-07', function () {
    $b = bk();

    expect((AuditTrail::types()[Booking::class][2])($b->id))->toBe(route('bkg07', $b->id));
});
