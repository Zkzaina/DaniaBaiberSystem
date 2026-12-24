<?php

/*
 * US-048b · BKG-07 تفاصيل الحجز, second PR (review split): the contents of the seven tabs after «الملخص» with their
 * FSD empty texts, and BKG-10 «تسجيل دفعة» opened as a window over the page (also from route bkg10).
 * AC-1 to AC-5 are in BookingPageTest.php (US-048a).
 */

use App\Enums\BookingStatus;
use App\Enums\CreditDirection;
use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\PaymentForm;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\CostumeColor;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\InventoryItem;
use App\Models\Message;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\Audit;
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

function tabBooking(array $attrs = [], string $type = 'event'): Booking
{
    return Booking::factory()->{$type}()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => $type === 'event' ? test()->wedding->id : null,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'final_price_fils' => 650_000, 'paid_fils' => 0,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
}

/** The page opened on a tab (?tab=, as a notice link does); the first render is HTML, so text order can be checked. */
function openTab(Booking $b, string $tab, ?User $as = null)
{
    return Livewire::withQueryParams(['tab' => $tab])->actingAs($as ?? test()->em)->test(BookingPage::class, ['booking' => $b->id])->assertSet('tab', $tab);
}

/* ---------- البنود والأسعار ---------- */

test('US-048 «البنود والأسعار»: the lines in their groups, package lines «ضمن الباقة», the external stock details, the external payments and the totals', function () {
    $b = tabBooking();
    $supplier = Supplier::factory()->create(['name' => 'زهور الشمال']);
    $package = BookingItem::factory()->ofType(LineType::Package)->create(['booking_id' => $b->id, 'name_snapshot' => 'باقة الفرح', 'unit_price_fils' => 400_000, 'total_fils' => 400_000, 'sort_order' => 1]);
    BookingItem::factory()->childOf($package)->create(['name_snapshot' => 'تصوير', 'sort_order' => 2]);
    BookingItem::factory()->childOf($package)->ofType(LineType::Kosha)->create(['name_snapshot' => 'كوشة ذهبية', 'kosha_options' => 'اللون: ذهبي', 'sort_order' => 3]);
    BookingItem::factory()->ofType(LineType::Service)->create(['booking_id' => $b->id, 'name_snapshot' => 'دي جي', 'qty' => 2, 'unit_price_fils' => 50_000, 'total_fils' => 100_000, 'price_edited' => true, 'sort_order' => 4]);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'name_snapshot' => 'كراسي ذهبية', 'qty' => 10, 'unit_price_fils' => 3_000, 'total_fils' => 30_000, 'cost_fils' => 2_000,
        'supplier_id' => $supplier->id, 'supplier_return_status' => 'received', 'supplier_receive_at' => '2027-06-19 10:00', 'supplier_return_at' => '2027-06-21 10:00', 'sort_order' => 5]);
    BookingItem::factory()->ofType(LineType::Product)->create(['booking_id' => $b->id, 'name_snapshot' => 'فستان حسب الطلب', 'unit_price_fils' => 120_000, 'total_fils' => 120_000, 'delivery_due_at' => '2027-06-15 12:00', 'sort_order' => 6]);
    BookingItem::factory()->create(['booking_id' => $b->id, 'name_snapshot' => 'زينة سيارات', 'unit_price_fils' => 25_000, 'total_fils' => 25_000, 'sort_order' => 7]);
    Payable::factory()->externalPayment()->create(['booking_id' => $b->id, 'description' => 'فرقة زفة', 'amount_fils' => 150_000, 'status' => PayableStatus::Due]);

    openTab($b, 'lines')
        ->assertSeeInOrder(['الباقة', 'باقة الفرح', 'تصوير', 'ضمن الباقة', 'كوشة ذهبية', 'اللون: ذهبي', 'الخدمات', 'دي جي', 'سعر معدّل', 'المخزون الخارجي', 'كراسي ذهبية', 'المنتجات', 'فستان حسب الطلب', 'طلبات أخرى', 'زينة سيارات', 'مدفوعات خارجية', 'فرقة زفة'])
        ->assertSeeHtml('data-line="'.$package->id.'"')
        ->assertSee('2 × '.money(50_000).' = ')
        ->assertSee('المورد: زهور الشمال')->assertSee('التكلفة')->assertSee(money(20_000))->assertSee('السعر على الزبون')
        ->assertSee('الاستلام 19/06/2027')->assertSee('الإرجاع 21/06/2027')
        ->assertSeeHtml('data-ext-status>مستلم من المورد<')->assertSeeHtml('data-supplier-ok>غير مؤكد<')
        ->assertSee('حسب الطلب · التسليم 15/06/2027')
        ->assertSee('الحالة في المدفوعات: <b>مستحق</b>', false)->assertSee('تكلفة لا تدخل في المقترح')
        ->assertSeeHtml('data-amount="suggested">'.money(675_000).'<')   // the top lines only: 400 + 100 + 30 + 120 + 25
        ->assertSeeHtml('data-amount="final">'.money(650_000).'<')
        ->assertSeeHtml('data-amount="profit"')
        ->assertDontSee('لا توجد بنود.')->assertSeeHtml('data-act="editlines" href="'.route('bkg.modify', $b->id).'"');   // a confirmed booking: its edit form is US-087
    expect(substr_count(openTab($b, 'lines')->html(), 'ضمن الباقة'))->toBe(2);
});

test('US-048 «البنود والأسعار»: the empty text, and «تعديل البنود» on an editable event draft only', function () {
    $draft = tabBooking(['status' => BookingStatus::Draft]);
    openTab($draft, 'lines')->assertSee('لا توجد بنود.')->assertSeeHtml('data-act="editlines" href="'.route('bkg03', $draft->id).'"');

    $henna = tabBooking(['status' => BookingStatus::Draft], 'henna');
    openTab($henna, 'lines')->assertSee('لا توجد بنود.')->assertDontSeeHtml('data-act="editlines"')->assertDontSee('السعر المقترح');
});

/* ---------- الفريق ---------- */

test('US-048 «الفريق»: each assignment with name, role, amount, colour, message state and confirmation; the counter; the suppliers', function () {
    $b = tabBooking();
    $role = FreelancerRole::factory()->create(['name' => 'مصوّرة']);
    $gold = CostumeColor::factory()->create(['name' => 'ذهبي', 'color' => '#d4af37']);
    $f = Freelancer::factory()->create(['name' => 'هبة', 'whatsapp' => '962791234567']);
    $a1 = BookingAssignment::factory()->confirmed()->create(['booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $f->id, 'user_id' => null, 'role_id' => $role->id, 'amount_fils' => 75_000, 'costume_color_id' => $gold->id]);
    $a2 = BookingAssignment::factory()->create(['booking_id' => $b->id, 'user_id' => $this->ad->id, 'role_id' => $role->id]);
    Message::create(['template_code' => 'N-02', 'recipient_type' => 'freelancer', 'recipient_id' => $f->id, 'phone' => $f->whatsapp, 'body' => 'مرحباً هبة', 'booking_id' => $b->id, 'status' => Message::LOGGED, 'attempts' => 1]);
    $supplier = Supplier::factory()->create(['name' => 'زهور الشمال']);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'name_snapshot' => 'كراسي', 'qty' => 10, 'supplier_id' => $supplier->id, 'supplier_confirmed_at' => now()]);

    openTab($b, 'team')
        ->assertSeeHtml('data-team-count>2 معيّن، 1 غير مؤكد<')
        ->assertSeeHtml('data-assignment="'.$a1->id.'"')->assertSeeHtml('href="'.route('frl03', $f->id).'" class="lnk" data-freelancer-link>هبة<')
        ->assertSee('مصوّرة')->assertSee(money(75_000))->assertSeeHtml('class="sw" style="background:#d4af37"')->assertSee('ذهبي')
        ->assertSee('الرسالة: <b class="">أُرسلت</b>', false)->assertSeeHtml('data-confirmation="confirmed"')->assertSeeHtml('wa.me')
        ->assertSeeHtml('data-assignment="'.$a2->id.'"')->assertSee('المديرة')->assertSee('· مستخدمة')->assertSee('بدون لون')->assertSee('لم تُرسل بعد')->assertSeeHtml('data-confirmation="unconfirmed"')
        ->assertSeeHtml('data-act="assign" href="'.route('bkg09', $b->id).'"')
        ->assertSee('المواصلات')->assertSeeHtml('data-transport>بدون<')
        ->assertSee('الموردون')->assertSeeHtml('data-supplier-line')->assertSee('زهور الشمال')->assertSee('كراسي × 10')->assertSee('مطلوب')
        ->assertDontSee('لم يُعيَّن أحد بعد.');
    $this->actingAs($this->em)->get(route('bkg09', $b->id))->assertOk()->assertSee('قيد البناء');
});

test('US-048 «الفريق»: the empty text with «+ تعيين شخص» while the status allows team changes', function () {
    openTab(tabBooking(), 'team')->assertSee('لم يُعيَّن أحد بعد.')->assertSeeHtml('data-act="assign-empty" href="'.route('bkg09', Booking::first()->id).'"')
        ->assertSee('لا يوجد مخزون خارجي.');
    openTab(tabBooking(['status' => BookingStatus::Cancelled]), 'team')->assertSee('لم يُعيَّن أحد بعد.')->assertDontSeeHtml('data-act="assign');
});

/* ---------- الدفعات ---------- */

test('US-048 «الدفعات»: the payments with the remaining after each, cancelled ones struck through, the entry status, «إيصال», the totals, credit and points uses (BR-086)', function () {
    $c = Customer::factory()->create();
    $b = tabBooking(['customer_id' => $c->id]);
    $p1 = BookingPayment::factory()->create(['booking_id' => $b->id, 'amount_fils' => 100_000, 'paid_at' => '2026-12-01 10:00', 'received_by' => $this->em->id, 'method' => PaymentMethod::Cliq, 'reference_no' => 'CLQ-77']);
    $p2 = BookingPayment::factory()->create(['booking_id' => $b->id, 'kind' => PaymentKind::Payment, 'amount_fils' => 200_000, 'paid_at' => '2026-12-05 10:00', 'received_by' => $this->ad->id]);
    $p2->transaction->update(['status' => TransactionStatus::Cancelled]);
    $p3 = BookingPayment::factory()->method(PaymentMethod::LoyaltyPoints)->create(['booking_id' => $b->id, 'kind' => PaymentKind::Payment, 'amount_fils' => 50_000, 'paid_at' => '2026-12-10 10:00', 'received_by' => $this->em->id]);
    $p3->transaction->update(['status' => TransactionStatus::Confirmed]);
    CreditEntry::create(['customer_id' => $c->id, 'booking_id' => $b->id, 'direction' => CreditDirection::Out, 'amount_fils' => 20_000, 'note' => 'دفعة من الرصيد', 'created_by' => $this->em->id]);

    openTab($b, 'payments')
        ->assertSeeInOrder(['سجل الدفعات', 'عربون', money(100_000), '01/12/2026', 'كليك', 'CLQ-77', 'فرع السوق', 'ريم', 'دفعة', money(200_000), 'المديرة', 'دفعة', money(50_000), 'نقاط الولاء'])
        ->assertSeeHtml('data-payment="'.$p1->id.'"')->assertSeeHtml('class="strike" data-payment="'.$p2->id.'"')
        ->assertSeeHtml('data-after>'.money(550_000).'<')->assertSeeHtml('data-after>—<')->assertSeeHtml('data-after>'.money(500_000).'<')
        ->assertSeeHtml('data-status="pending"')->assertSeeHtml('data-status="cancelled"')->assertSeeHtml('data-status="confirmed"')
        ->assertSeeHtml('data-receipt="'.$p1->id.'" href="'.route('doc02', $p1->id).'"')->assertDontSeeHtml('data-receipt="'.$p2->id.'"')
        ->assertSeeHtml('data-amount="paid">'.money(150_000).'<')->assertSeeHtml('data-amount="remaining">'.money(500_000).'<')
        ->assertSee('استخدامات رصيد العميل')->assertSee('دفعة من الرصيد')->assertSee(money(20_000))
        ->assertSee('استخدامات نقاط الولاء')->assertSee('دفعة بطريقة «نقاط الولاء»')
        ->assertSeeHtml('data-act="pay-tab"');
    // the loyalty payment has no box
    expect(openTab($b, 'payments')->viewData('pointUses')->pluck('id')->all())->toBe([$p3->id]);
});

test('US-048 «الدفعات»: the empty text; no «تسجيل دفعة» when nothing is left', function () {
    openTab(tabBooking(), 'payments')->assertSee('لا توجد دفعات بعد.')->assertDontSee('استخدامات رصيد العميل')->assertDontSee('استخدامات نقاط الولاء');

    $paid = tabBooking();
    BookingPayment::factory()->create(['booking_id' => $paid->id, 'amount_fils' => 650_000]);
    openTab($paid, 'payments')->assertDontSeeHtml('data-act="pay-tab"')->assertSeeHtml('data-amount="remaining">'.money(0).'<');
});

/* ---------- BKG-10 as a window ---------- */

test('US-048 «تسجيل دفعة» opens BKG-10 as a window over the page; closing it refreshes the strip', function () {
    $b = tabBooking();

    $page = Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertSet('paying', false)->assertDontSeeLivewire(PaymentForm::class)
        ->assertSeeHtml('data-act="pay"')->assertDontSeeHtml('href="'.route('bkg10', $b->id).'"')
        ->call('pay')->assertSet('paying', true)->assertSeeLivewire(PaymentForm::class);

    // the window records a payment, then says it closed: the page reads the booking again
    Livewire::actingAs($this->em)->test(PaymentForm::class, ['booking' => $b, 'embedded' => true])
        ->set('amount', '100')->call('submit')->assertHasNoErrors()->assertSet('confirmedNow', false)
        ->assertSeeHtml('wire:click="close" data-done')
        ->call('close')->assertDispatched('payment-closed', saved: true);
    $page->dispatch('payment-closed')->assertSet('paying', false)->assertDontSeeLivewire(PaymentForm::class)
        ->assertSeeHtml('data-fig="paid">'.money(100_000).'<')->assertSeeHtml('data-fig="remaining" class="err-t">'.money(550_000).'<');

    // the window refuses to open on a cancelled booking; embedded, it never leaves the page
    $cancelled = tabBooking(['status' => BookingStatus::Cancelled]);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $cancelled->id])->call('pay')->assertSet('paying', false);
    Livewire::actingAs($this->em)->test(PaymentForm::class, ['booking' => $cancelled, 'embedded' => true])->assertNoRedirect();
    Livewire::actingAs($this->em)->test(PaymentForm::class, ['booking' => $cancelled])->assertRedirect(route('bkg07', $cancelled->id));
});

test('US-048 route bkg10 opens BKG-07 with the «تسجيل دفعة» window open (BKG-01 and later screens)', function () {
    $b = tabBooking();
    $this->actingAs($this->em)->get(route('bkg10', $b->id))->assertOk()->assertSee($b->number)->assertSeeLivewire(PaymentForm::class)->assertSee('المتبقي كاملاً');

    $paid = tabBooking();
    BookingPayment::factory()->create(['booking_id' => $paid->id, 'amount_fils' => 650_000]);
    $this->actingAs($this->em)->get(route('bkg10', $paid->id))->assertOk()->assertDontSeeLivewire(PaymentForm::class);

    $this->actingAs(User::factory()->role(Role::WH)->create())->get(route('bkg10', $b->id))->assertForbidden();
});

/* ---------- التأمين والغرامات ---------- */

test('US-048 «التأمين والغرامات»: the empty texts, with «تسجيل تأمين» and «غرامة» when the status allows them', function () {
    openTab(tabBooking(), 'security')->assertSee('لا يوجد تأمين.')->assertSee('لا توجد غرامات.')
        ->assertSeeHtml('data-act="secadd" href="'.route('bkg11', Booking::first()->id).'"')->assertSeeHtml('data-act="fine" href="'.route('bkg12', Booking::first()->id).'"');
    // a draft: neither (FSD 6.1.1); completed: a fine only
    openTab(tabBooking(['status' => BookingStatus::Draft]), 'security')->assertSee('لا يوجد تأمين.')->assertDontSeeHtml('data-act="secadd"')->assertDontSeeHtml('data-act="fine"');
    openTab(tabBooking(['status' => BookingStatus::Completed]), 'security')->assertDontSeeHtml('data-act="secadd"')->assertSeeHtml('data-act="fine"');
    openTab(tabBooking(['status' => BookingStatus::Delivered, 'delivery_at' => '2027-01-05 10:00', 'return_at' => '2027-01-06 10:00'], 'rental'), 'security')
        ->assertSeeHtml('data-act="secadd"')->assertSeeHtml('data-act="fine"');

    $b = Booking::first();
    $this->actingAs($this->em)->get(route('bkg11', $b->id))->assertOk()->assertSee('قيد البناء');
    $this->actingAs($this->em)->get(route('bkg12', $b->id))->assertOk()->assertSee('قيد البناء');
});

/* ---------- المستودع ---------- */

test('US-048 «المستودع»: the prep and return tasks with status, due date, items, confirmation and note; the empty text; the rental hand-over', function () {
    $b = tabBooking();
    $chairs = InventoryItem::factory()->create(['name' => 'كراسي ذهبية']);
    $prep = WarehouseTask::create(['number' => 'T-1', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Prep, 'status' => WarehouseTaskStatus::Ready, 'due_at' => '2027-06-19 09:00',
        'is_modified' => true, 'change_summary' => 'الكمية تغيّرت من 10 إلى 12', 'confirmed_by' => $this->ad->id, 'confirmed_at' => '2027-06-18 15:30', 'note' => 'جاهزة في الرف 3']);
    $prep->items()->create(['item_type' => InventoryItem::class, 'item_id' => $chairs->id, 'qty' => 12]);
    $return = WarehouseTask::create(['number' => 'T-2', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Return, 'status' => WarehouseTaskStatus::Awaiting, 'due_at' => '2027-06-21 09:00']);
    $return->items()->create(['item_type' => InventoryItem::class, 'item_id' => $chairs->id, 'qty' => 12]);

    openTab($b, 'warehouse')
        ->assertSeeInOrder(['مهمة تجهيز T-1', 'جاهزة', 'معدّلة', 'الموعد: 19/06/2027', '1 أغراض', 'كراسي ذهبية × 12', 'أكّدها المديرة في 18/06/2027', 'الكمية تغيّرت من 10 إلى 12', 'ملاحظة المستودع: جاهزة في الرف 3', 'مهمة إرجاع T-2', 'بانتظار الإرجاع', '21/06/2027'])
        ->assertSeeHtml('data-task-status="ready"')->assertSeeHtml('data-task-status="awaiting"')
        ->assertDontSee('لا توجد مهام مستودع لهذا الحجز.')->assertDontSee('التسليم والاستلام');

    openTab(tabBooking(), 'warehouse')->assertSee('لا توجد مهام مستودع لهذا الحجز.');
    openTab(tabBooking(['delivery_at' => '2027-01-05 10:00', 'return_at' => '2027-01-06 10:00'], 'rental'), 'warehouse')
        ->assertSee('لا توجد مهام مستودع لهذا الحجز.')->assertSeeInOrder(['التسليم والاستلام', 'التسليم الفعلي', 'الاستلام الفعلي']);
});

/* ---------- الرسائل ---------- */

test('US-048 «الرسائل»: the booking\'s messages newest first with recipient, type, template, time, status and failure reason; «عرض النص»; the empty text', function () {
    $c = Customer::factory()->create(['name' => 'سلمى']);
    $f = Freelancer::factory()->create(['name' => 'هبة']);
    $b = tabBooking(['customer_id' => $c->id]);
    $m1 = Message::create(['template_code' => 'N-01', 'recipient_type' => 'customer', 'recipient_id' => $c->id, 'phone' => $c->phone, 'body' => 'مرحباً سلمى، تم تأكيد حجزك', 'booking_id' => $b->id, 'status' => Message::LOGGED, 'attempts' => 1, 'created_at' => '2026-12-20 09:00']);
    $m2 = Message::create(['template_code' => 'N-02', 'recipient_type' => 'freelancer', 'recipient_id' => $f->id, 'phone' => null, 'body' => 'مرحباً هبة', 'booking_id' => $b->id, 'status' => Message::NO_NUMBER, 'attempts' => 0, 'created_at' => '2026-12-21 09:00']);
    $m3 = Message::create(['template_code' => 'N-27', 'recipient_type' => 'user', 'recipient_id' => $this->ad->id, 'phone' => '962790000000', 'body' => 'تم تعيينك', 'booking_id' => $b->id, 'status' => 'failed', 'attempts' => 2, 'failure_reason' => 'الرقم غير مسجّل في واتساب', 'created_at' => '2026-12-22 09:00']);
    Message::create(['template_code' => 'N-01', 'recipient_type' => 'customer', 'recipient_id' => $c->id, 'phone' => $c->phone, 'body' => 'حجز آخر', 'booking_id' => tabBooking()->id, 'status' => Message::LOGGED, 'attempts' => 1]);

    $page = openTab($b, 'messages')
        ->assertSeeInOrder(['المديرة', 'مستخدمة', 'N-27', 'فشلت', 'الرقم غير مسجّل في واتساب', 'هبة', 'فري لانسر', 'N-02', 'لم تُرسل — لا يوجد رقم', 'سلمى', 'عميل', 'N-01', 'أُرسلت'])
        ->assertSeeHtml('data-message="'.$m3->id.'"')->assertSeeHtml('data-message-status="failed"')->assertSeeHtml('data-message-status="no_number"')->assertSeeHtml('data-message-status="logged"')
        ->assertSeeHtml('data-message-text="'.$m1->id.'"')->assertSee('مرحباً سلمى، تم تأكيد حجزك')->assertSee('نص الرسالة')
        ->assertDontSee('حجز آخر')->assertDontSee('لم تُرسل رسائل لهذا الحجز بعد.');
    expect($page->viewData('messages')->pluck('id')->all())->toBe([$m3->id, $m2->id, $m1->id]);

    openTab(tabBooking(), 'messages')->assertSee('لم تُرسل رسائل لهذا الحجز بعد.');
});

/* ---------- السجل ---------- */

test('US-048 «السجل» shows the booking\'s audit lines to AD (CMP-15), and EM gets nothing', function () {
    $b = tabBooking();
    Audit::log(Audit::UPDATE, $b, [Audit::row('الملاحظات', 'بدون', 'زينة إضافية')], $this->em);

    openTab($b, 'log', $this->ad)->assertSeeHtml('data-history')
        ->assertSeeInOrder(['التاريخ والوقت', 'المستخدم', 'الإجراء', 'الحقل', 'القيمة السابقة', 'القيمة الجديدة', 'ريم', 'تعديل', 'الملاحظات', 'بدون', 'زينة إضافية', 'إنشاء'])
        ->assertDontSee('لا توجد تغييرات مسجلة.');
    Livewire::withQueryParams(['tab' => 'log'])->actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id])
        ->assertSet('tab', 'summary')->assertDontSeeHtml('data-history')->call('show', 'log')->assertSet('tab', 'summary')->assertDontSeeHtml('data-history');
});

/* ---------- only the open tab is read (NFR-01) ---------- */

test('US-048 the page reads only the open tab\'s data', function () {
    $b = tabBooking();
    $summary = Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id]);
    expect($summary->viewData('profit'))->toBeArray()
        ->and(fn () => $summary->viewData('payments'))->toThrow(ErrorException::class, 'Undefined array key "payments"');
    $payments = openTab($b, 'payments');
    expect($payments->viewData('payments'))->toHaveCount(0)
        ->and(fn () => $payments->viewData('profit'))->toThrow(ErrorException::class);
});
