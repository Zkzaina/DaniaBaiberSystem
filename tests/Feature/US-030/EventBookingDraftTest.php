<?php

/*
 * US-030 · BKG-02 حجز جديد: اختيار النوع, and BKG-03 نموذج حجز مناسبة saved as a draft.
 * Review changes: AC-2 (E-120, the security section) moved to US-038; the «لم تُرسل — لا يوجد رقم» part of AC-3 moved
 * to US-036; AC-5 tests the date passed to BKG-02; AC-6 tests the routes of the cards (BKG-04…06 are «قيد البناء»).
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Customers\CustomerPicker;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\ContractElement;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Media;
use App\Models\Message;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Audit;
use App\Support\BookingNumbers;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->wa = FakeWhatsApp::install();
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->mall->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->year = CarbonImmutable::now('Asia/Amman')->year;
});

function bkgForm(?Booking $b = null, ?User $as = null, array $query = [])
{
    $lw = Livewire::actingAs($as ?? test()->em);
    if ($query) {
        $lw = $lw->withQueryParams($query);
    }

    return $lw->test(EventBookingForm::class, $b ? ['booking' => $b] : []);
}

/** Step 1's required fields for a draft: branch, event type and date (A-35). */
function bkgFilled(?User $as = null)
{
    return bkgForm(as: $as)->set('branch_id', (string) test()->souq->id)
        ->set('event_type_id', (string) test()->wedding->id)->set('event_date', '20/06/2027');
}

it('US-030 AC-1 «حفظ كمسودة» saves a Draft numbered DB-YYYY-NNNN, with no message, task, payable or commission', function () {
    bkgFilled()->call('checkDraft')->assertReturned(true)->assertHasNoErrors()
        ->call('saveDraft')
        ->assertRedirect(route('bkg07', Booking::first()));

    $b = Booking::first();
    expect($b->number)->toBe(sprintf('DB-%d-0001', $this->year))
        ->and($b->status)->toBe(BookingStatus::Draft)
        ->and($b->type)->toBe(BookingType::Event)
        ->and($b->branch_id)->toBe($this->souq->id)
        ->and($b->event_type_id)->toBe($this->wedding->id)
        ->and($b->event_date->format('d/m/Y'))->toBe('20/06/2027')
        ->and($b->starts_at)->toBeNull()
        ->and(session('toast.text'))->toBe(msg('S-101', ['الرقم' => $b->number]))
        // A-25: nothing is sent or created until the booking is confirmed with a deposit
        ->and($this->wa->sent)->toBe([])
        ->and(Message::count())->toBe(0)
        ->and(Payable::count())->toBe(0)
        ->and(Transaction::count())->toBe(0)
        ->and(BookingPayment::count())->toBe(0);
    // warehouse tasks (US-054) and commissions (US-081) have no tables yet

    // the same request again within 10 seconds does nothing (FSD §7.4)
    bkgFilled()->call('saveDraft');
    expect(Booking::count())->toBe(1);
    bkgFilled()->set('venue', 'قاعة أخرى')->call('saveDraft');
    expect(Booking::latest('id')->first()->number)->toBe(sprintf('DB-%d-0002', $this->year));
});

it('US-030 AC-1 C-102 is asked before saving and BKG-07 opens after, titled with the number', function () {
    bkgForm()->assertSeeHtml("code: 'C-102'")->assertSeeHtml('data-menu-draft');
    expect(msg('C-102'))->toContain('لن تُرسل رسائل');

    bkgFilled()->call('saveDraft');
    $b = Booking::first();
    $this->actingAs($this->em)->get(route('bkg07', $b))->assertOk()->assertSee($b->number);
});

it('US-030 booking numbers: one sequence for both branches, a new one each year, kept by deleted drafts', function () {
    bkgFilled()->call('saveDraft');
    bkgFilled()->set('branch_id', (string) $this->mall->id)->call('saveDraft');
    expect(Booking::pluck('number')->all())->toBe([sprintf('DB-%d-0001', $this->year), sprintf('DB-%d-0002', $this->year)]);

    Booking::latest('id')->first()->delete();
    bkgFilled()->set('venue', 'قاعة ثالثة')->call('saveDraft');
    expect(Booking::latest('id')->first()->number)->toBe(sprintf('DB-%d-0003', $this->year))
        ->and(BookingNumbers::next(CarbonImmutable::create($this->year + 1, 1, 1, 0, 30, 0, 'Asia/Amman')))
        ->toBe(sprintf('DB-%d-0001', $this->year + 1))
        ->and(DB::table('booking_number_counters')->where('year', $this->year)->value('last_number'))->toBe(3);
});

it('US-030 a draft needs only branch, event type and date (E-001), with E-021 on the screen', function () {
    bkgForm()->set('branch_id', '')->call('checkDraft')
        ->assertHasErrors(['branch_id', 'event_type_id', 'event_date'])
        ->assertDispatched('dania-invalid')
        ->assertSee(msg('E-001'));
    expect(Booking::count())->toBe(0);

    // times, venue, customer and the rest may stay empty
    bkgFilled()->call('checkDraft')->assertHasNoErrors();
});

it('US-030 format checks: E-005 date, E-006 time, E-007 end before start, E-017 map link, E-009 lengths', function () {
    bkgFilled()->set('event_date', '31/02/2027')->set('start', '25:00')->set('end', 'x')
        ->set('map_url', 'http://maps.example')->set('venue', str_repeat('م', 101))
        ->set('address', str_repeat('ع', 301))->set('notes', str_repeat('ن', 1001))
        ->call('checkDraft')
        ->assertHasErrors(['event_date', 'start', 'end', 'map_url', 'venue', 'address', 'notes'])
        ->assertSee(msg('E-005'))->assertSee(msg('E-006'))->assertSee(msg('E-017'))
        ->assertSee(msg('E-009', ['الحد' => 100]))->assertSee(msg('E-009', ['الحد' => 300]))->assertSee(msg('E-009', ['الحد' => 1000]));

    bkgFilled()->set('start', '9 م')->set('end', '8 م')->set('ends_next_day', false)->call('checkDraft')
        ->assertHasErrors(['end'])->assertSee(msg('E-007'));
    expect(Booking::count())->toBe(0);
});

it('US-030 end time = start + 3 hours; past midnight it ends the next day (C-004, A-22)', function () {
    bkgFilled()->set('start', '7:30 م')->assertSet('end', '10:30 م')->assertSet('ends_next_day', false);

    $lw = bkgFilled()->set('start', '10 م')->assertSet('end', '1:00 ص')->assertSet('ends_next_day', true)
        ->assertSee('تنتهي في اليوم التالي.');
    $lw->set('venue', 'قاعة الياسمين')->call('saveDraft');

    $b = Booking::first();
    expect($b->starts_at->format('Y-m-d H:i'))->toBe('2027-06-20 22:00')
        ->and($b->ends_at->format('Y-m-d H:i'))->toBe('2027-06-21 01:00');

    // «نعم، في اليوم التالي» to C-004 for an end typed before the start
    bkgFilled()->set('start', '9 م')->set('end', '2 ص')->set('ends_next_day', true)->call('saveDraft')->assertHasNoErrors();
    expect(Booking::latest('id')->first()->ends_at->format('Y-m-d H:i'))->toBe('2027-06-21 02:00');

    // an end already typed is kept when the start changes
    bkgFilled()->set('end', '11 م')->set('start', '6 م')->assertSet('end', '11 م');
    bkgForm()->assertSeeHtml('askNextDay')->assertSeeHtml("code: 'C-109'");
});

it('US-030 AC-3 a draft with no customer saves; W-109 shows under a chosen customer with no number', function () {
    bkgFilled()->assertSet('customer_id', null)->call('saveDraft')->assertHasNoErrors();
    expect(Booking::first()->customer_id)->toBeNull();

    $noPhone = Customer::factory()->withoutPhone()->create(['name' => 'سلمى']);
    Livewire::actingAs($this->em)->test(CustomerPicker::class, ['customerId' => $noPhone->id])->assertSee(msg('W-109'));
    $withPhone = Customer::factory()->create();
    Livewire::actingAs($this->em)->test(CustomerPicker::class, ['customerId' => $withPhone->id])->assertDontSee(msg('W-109'));

    bkgFilled()->set('customer_id', $withPhone->id)->call('saveDraft');
    expect(Booking::latest('id')->first()->customer_id)->toBe($withPhone->id);
});

it('US-030 AC-4 «×» asks C-001 when there are unsaved changes', function () {
    bkgForm()->assertSeeHtml('data-dirty-guard')->assertSeeHtml('data-close')
        ->assertSeeHtml("code: 'C-001'");
});

it('US-030 AC-5 BKG-02 opened with a date passes it to BKG-03', function () {
    $this->actingAs($this->em)->get('/bookings/new?date=2027-05-15')->assertOk()
        ->assertSee(route('bkg03.new', ['date' => '2027-05-15']), false);

    bkgForm(query: ['date' => '2027-05-15'])->assertSet('event_date', '15/05/2027');
    bkgForm(query: ['date' => '2027-02-31'])->assertSet('event_date', '');

    // «+ حجز جديد» from CUS-03 passes the customer the same way
    $c = Customer::factory()->create();
    $this->get('/bookings/new?customer='.$c->id)->assertSee(route('bkg03.new', ['customer' => $c->id]), false);
    bkgForm(query: ['customer' => (string) $c->id])->assertSet('customer_id', $c->id);
    bkgForm(query: ['customer' => '999999'])->assertSet('customer_id', null);
    bkgForm()->assertSet('event_date', '');
});

it('US-030 AC-6 henna, rental and sale open BKG-04, BKG-05 and BKG-06; «×» closes without creating anything', function () {
    $page = $this->actingAs($this->em)->get('/bookings/new')->assertOk()
        ->assertSeeInOrder(['نوع الحجز', 'مناسبة', 'رسم حنة', 'تأجير أغراض', 'بيع منتجات'])
        ->assertSee('data-close', false);
    // BKG-04 is built by US-045 (its own form, tests/Feature/US-045)
    $this->get(route('bkg04.new'))->assertOk()->assertSee('data-henna-total');
    // BKG-05 is built by US-046 (tests/Feature/US-046)
    $this->get(route('bkg05.new'))->assertOk()->assertSee('data-rental-form');
    // BKG-06 is built by US-047 (tests/Feature/US-047)
    $page->assertSee(route('bkg06.new'), false);
    $this->get(route('bkg06.new'))->assertOk()->assertSee('data-sale-form');
    $page->assertSee(route('bkg04.new'), false);
    expect(Booking::count())->toBe(0);
});

it('US-030 «عناصر الحفل»: «+ عنصر» adds an element once (E-014), «حذف» removes it, details up to 300', function () {
    $music = ContractElement::factory()->create(['name' => 'الفرقة']);
    $cake = ContractElement::factory()->create(['name' => 'الكيك']);
    $off = ContractElement::factory()->inactive()->create(['name' => 'الزفة القديمة']);

    $lw = bkgFilled()->assertSee('الفرقة')->assertDontSee('الزفة القديمة')
        ->call('addElement', $music->id)->call('addElement', $music->id)
        ->assertDispatched('dania-toast', text: msg('E-014'))
        ->call('addElement', $cake->id)->call('addElement', $off->id)
        ->assertCount('elements', 2);
    $lw->set('elements.0.value', str_repeat('ف', 301))->call('checkDraft')
        ->assertHasErrors(['elements.0.value'])->assertSet('step', 2);
    $lw->set('elements.0.value', 'فرقة زفة كاملة')->call('removeElement', 1)->call('saveDraft');

    $b = Booking::first();
    expect($b->contractElements->map(fn ($e) => [$e->element->name, $e->value])->all())->toBe([['الفرقة', 'فرقة زفة كاملة']])
        ->and(ContractElement::USED_IN)->toContain(['booking_contract_elements', 'element_id'])
        ->and($music->fresh()->isInUse())->toBeTrue();

    // all elements added: «+ عنصر» is disabled
    bkgFilled()->call('addElement', $music->id)->call('addElement', $cake->id)->assertSeeHtml('x-on:click="open = !open" disabled');
});

it('US-030 creator and follower are the current user (fields 20 and 21)', function () {
    bkgFilled()->assertSee($this->em->name)->call('saveDraft');
    $b = Booking::first();
    expect($b->created_by)->toBe($this->em->id)->and($b->responsible_user_id)->toBe($this->em->id);
});

it('US-030 step indicator: «التالي» checks formats only, the step with an error gets a red dot', function () {
    bkgForm()->set('branch_id', '')->call('next')->assertHasNoErrors()->assertSet('step', 2)
        ->call('next')->call('next')->assertSet('step', 4)->call('previous')->assertSet('step', 3)
        ->call('goStep', 1)->assertSet('step', 1);

    bkgForm()->set('event_date', '99/99/2027')->call('next')->assertHasErrors(['event_date'])->assertSet('step', 1);
    $lw = bkgForm()->set('map_url', 'ftp://x')->call('goStep', 3)->assertSet('step', 1);
    expect($lw->instance()->stepsWithErrors())->toBe([1]);

    // «حفظ كمسودة» on a phone opens the first step with an error
    bkgForm()->call('goStep', 4)->call('checkDraft')->assertSet('step', 1);
});

it('US-030 the default branch is the user\'s, venues used before are suggested, photos are kept (CMP-06)', function () {
    bkgForm()->assertSet('branch_id', (string) $this->mall->id);
    Booking::factory()->create(['venue' => 'قاعة الياسمين']);
    bkgForm()->assertSeeHtml('<option value="قاعة الياسمين">');

    bkgFilled()->set('photoUpload', UploadedFile::fake()->image('hall.jpg'))->call('addPhoto', 'photos')->call('saveDraft');
    expect(Media::of(Booking::latest('id')->first(), Booking::PHOTOS)->count())->toBe(1);
});

it('US-030 audit: «إنشاء» with every value filled', function () {
    $music = ContractElement::factory()->create(['name' => 'الفرقة']);
    bkgFilled()->set('venue', 'قاعة الياسمين')->set('start', '7 م')->call('addElement', $music->id)->call('saveDraft');
    $b = Booking::first();
    $line = AuditLog::where('entity_type', Booking::class)->where('entity_id', $b->id)->where('action', Audit::CREATE)->sole();
    $rows = collect($line->changes)->mapWithKeys(fn ($r) => [$r['field'] => $r['to']]);

    expect($rows[Audit::NONE])->toBe($b->number)
        ->and($rows['الحالة'])->toBe('مسودة')
        ->and($rows['الفرع'])->toBe('فرع السوق')
        ->and($rows['نوع المناسبة'])->toBe('أنواع المناسبات: عرس')
        ->and($rows['التاريخ'])->toBe('20/06/2027')
        ->and($rows['المكان'])->toBe('قاعة الياسمين')
        ->and($rows['عناصر الحفل'])->toBe('الفرقة')
        ->and($rows->has('السعر النهائي'))->toBeFalse();
});

it('US-030 draft edit mode works like create, with «تعديل» audit rows and the version check', function () {
    bkgFilled()->set('venue', 'قاعة أ')->call('saveDraft');
    $b = Booking::first();

    $this->actingAs($this->em)->get(route('bkg03', $b))->assertOk()->assertSee('تعديل الحجز '.$b->number);
    $lw = bkgForm($b)->assertSet('venue', 'قاعة أ')->assertSet('event_date', '20/06/2027');
    $lw->set('venue', 'قاعة ب')->call('saveDraft')->assertRedirect(route('bkg07', $b));
    expect($b->fresh()->venue)->toBe('قاعة ب')
        ->and(Booking::count())->toBe(1)
        ->and(AuditLog::where('entity_id', $b->id)->where('entity_type', Booking::class)->where('action', Audit::UPDATE)->sole()->changes)
        ->toEqual([Audit::row('المكان', 'قاعة أ', 'قاعة ب')]);

    // someone else saved in between: E-905, nothing saved
    $stale = bkgForm($b->fresh());
    $b->fresh()->update(['notes' => 'من جهاز آخر']);
    $stale->set('venue', 'قاعة ج')->call('saveDraft')->assertNoRedirect()->assertDispatched('dania-toast', text: msg('E-905'));
    expect($b->fresh()->venue)->toBe('قاعة ب');
});

it('US-030 a cancelled or completed booking shows E-118 and opens BKG-07; a confirmed one opens the edit form (US-087a)', function () {
    $cancelled = Booking::factory()->create(['status' => BookingStatus::Cancelled]);
    bkgForm($cancelled)->assertRedirect(route('bkg07', $cancelled));
    expect(session('toast.text'))->toBe(msg('E-118'));

    $confirmed = Booking::factory()->create();
    $this->actingAs($this->em)->get(route('bkg03', $confirmed->id))->assertOk()->assertSee('تعديل الحجز '.$confirmed->number);

    $deleted = Booking::factory()->create(['status' => BookingStatus::Draft]);
    $deleted->delete();
    $this->actingAs($this->em)->get(route('bkg03', $deleted->id))->assertNotFound();
});

it('US-030 roles: SA, AD and EM open BKG-02 and BKG-03; WH is refused', function () {
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $u = User::factory()->role($role)->create();
        $this->actingAs($u)->get('/bookings/new')->assertOk();
        $this->actingAs($u)->get(route('bkg03.new'))->assertOk();
    }
    $wh = User::factory()->role(Role::WH)->create();
    $draft = Booking::factory()->create(['status' => BookingStatus::Draft]);
    $this->actingAs($wh)->get('/bookings/new')->assertForbidden();
    $this->actingAs($wh)->get(route('bkg03.new'))->assertForbidden();
    $this->actingAs($wh)->get(route('bkg03', $draft))->assertForbidden();
    Livewire::actingAs($wh)->test(EventBookingForm::class)->assertForbidden();
});

it('US-030 a disabled event type or branch stays on the draft that has it (A-58)', function () {
    bkgFilled()->call('saveDraft');
    $b = Booking::first();
    $this->wedding->update(['is_active' => false]);
    $this->souq->update(['is_active' => false]);
    bkgForm($b)->assertSee('عرس')->assertSee('فرع السوق')->call('checkDraft')->assertHasNoErrors();
    bkgForm()->assertDontSee('عرس');
});
