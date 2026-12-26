<?php

/*
 * US-022 · FRL-03 ملف الفري لانسر وكشفه: the header card, the figures, «الكشف», «التعيينات القادمة» and «السجل».
 * The assignments and what is owed for them are made by BookingTeam::save(), as BKG-09 does (US-037-a), so the lines are
 * the real ones; the payments go through the window of FIN-02 (US-066).
 * Manual QA: «طباعة» on a real printer, and «مشاركة» of the PDF on a phone.
 */

use App\Enums\BookingStatus;
use App\Enums\ConfirmationStatus;
use App\Enums\PayableStatus;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Finance\PayablesPage;
use App\Livewire\Freelancers\FreelancerPage;
use App\Livewire\Freelancers\FreelancersPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Payable;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AuditTrail;
use App\Support\BookingCancellation;
use App\Support\BookingTeam;
use App\Support\Money;
use App\Support\PayablePayments;
use App\Support\Search\FreelancerGroup;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $this->souq->id]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'دانيا', 'branch_id' => $this->souq->id]);
    $this->drum = FreelancerRole::factory()->create(['name' => 'طبالة', 'sort' => 1]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->customer = Customer::factory()->create(['name' => 'سهى العمري', 'phone' => '962795556677', 'whatsapp' => '962795556677']);
    $this->f = Freelancer::factory()->withRole($this->drum, 25_000)->create(['name' => 'أم خالد', 'whatsapp' => '962791234567', 'notes' => 'مساءً فقط']);
});

/** A confirmed event booking on this day (null: no date), with a customer whose name must never reach the paper. */
function fileBooking(?string $day = '2026-12-30', array $over = []): Booking
{
    return Booking::factory()->event()->create($over + [
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'customer_id' => test()->customer->id,
        'event_type_id' => test()->wedding->id, 'event_date' => $day,
        'starts_at' => $day ? "$day 19:00" : null, 'ends_at' => $day ? "$day 23:00" : null,
        'venue' => 'قاعة الياسمين', 'final_price_fils' => 650_000, 'paid_fils' => 0,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
}

/** Puts the freelancer in the booking's team as BKG-09 does: on a confirmed booking what is owed is made at once. */
function fileAssign(Booking $b, int $fils = 25_000, ?Freelancer $f = null): BookingAssignment
{
    return BookingTeam::save($b, null, [
        'kind' => PersonType::Freelancer->value, 'person_id' => ($f ?? test()->f)->id, 'role' => 'طبالة',
        'amount' => Money::forInput($fils), 'color_id' => null, 'note' => '',
    ], test()->em)->refresh();
}

/** Pays part or all of what is owed for an assignment, in cash, today. */
function filePay(BookingAssignment $a, ?int $fils = null, string $at = '2026-12-24 09:00'): void
{
    $p = $a->fresh()->payable;
    expect(PayablePayments::record([
        'payable' => $p->id, 'amount' => $fils ?? $p->remainingFils(), 'version' => null, 'method' => PaymentMethod::Cash->value,
        'branch' => test()->souq->id, 'paid_at' => CarbonImmutable::parse($at, 'Asia/Amman'), 'paid_by' => test()->em->id, 'note' => null,
    ], test()->em))->toBeNull();
}

function filePage(?User $as = null, ?Freelancer $f = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(FreelancerPage::class, ['freelancer' => ($f ?? test()->f)->id]);
}

/** The booking numbers of the statement's lines, in their order. */
function fileNumbers($lw): array
{
    return $lw->instance()->listRows->map(fn (Payable $p) => $p->booking?->number)->all();
}

function fileXlsx($lw): array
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

$toast = fn (string $code, array $vars = []) => fn ($name, $p) => $p['text'] === msg($code, $vars);

/* ---------- the acceptance criteria ---------- */

it('US-022 AC-1 three assignments of 25, one paid: due 75, paid 25, remaining 50', function () {
    $first = fileAssign(fileBooking('2026-12-10'));
    fileAssign(fileBooking('2026-12-20'));
    fileAssign(fileBooking('2026-12-30'));
    filePay($first);

    $lw = filePage();
    expect($lw->instance()->totals())->toBe(['due' => 75_000, 'paid' => 25_000, 'remaining' => 50_000]);
    $lw->assertSeeHtml('data-total-due>'.money(75_000).'<')->assertSeeHtml('data-total-paid>'.money(25_000).'<')->assertSeeHtml('data-total-remaining>'.money(50_000).'<')
        // the header's figures too
        ->assertSeeHtml('data-fig="count">3<')->assertSeeHtml('data-fig="due">'.money(75_000).'<')
        ->assertSeeHtml('data-fig="paid">'.money(25_000).'<')->assertSeeHtmlInOrder(['data-fig="remaining"', 'err-t', money(50_000)])
        ->assertSee('24/12/2026 · نقداً');
});

it('US-022 AC-2 «دفع المحدد» of two due lines pays both, with one date and one outgoing entry each', function () use ($toast) {
    $a = fileAssign(fileBooking('2026-12-20'));
    $b = fileAssign(fileBooking('2026-12-30'), 40_000);
    $other = fileAssign(fileBooking('2026-12-31'));

    $lw = filePage()->assertDontSeeHtml('data-bulkbar')
        ->set('selected', [(string) $a->payable_id, (string) $b->payable_id])
        ->assertSeeHtml('data-bulkbar')->assertSee('2 محدد')
        ->call('openBulk')
        ->assertSeeHtml('data-pay-window')->assertSee('دفع المحدد')->assertSeeHtml('data-total>65<')
        ->set('payMethod', PaymentMethod::Cliq->value)->set('payBranch', (string) $this->souq->id)
        ->set('payDate', '23/12/2026')->set('payTime', '5:30 م')->set('payBy', (string) $this->em->id)
        ->call('confirmPay')
        ->assertDispatched('dania-toast', $toast('S-402'))
        ->assertDontSeeHtml('data-pay-window')->assertDontSeeHtml('data-bulkbar');

    foreach ([$a, $b] as $paid) {
        expect($paid->fresh()->payable->status)->toBe(PayableStatus::Paid)
            ->and(FreelancerPage::paidText(Payable::with('transactions')->find($paid->payable_id)))->toBe('23/12/2026 · كليك');
    }
    expect($other->fresh()->payable->status)->toBe(PayableStatus::Due);

    $out = Transaction::where('direction', TransactionDirection::Out->value)->orderBy('id')->get();
    expect($out)->toHaveCount(2)
        ->and($out->pluck('payable_id')->all())->toEqualCanonicalizing([$a->payable_id, $b->payable_id])
        ->and($out->sum('amount_fils'))->toBe(65_000)
        ->and($out->map(fn ($t) => $t->tx_at->format('Y-m-d H:i'))->unique()->all())->toBe(['2026-12-23 17:30']);
    expect($lw->instance()->totals())->toBe(['due' => 90_000, 'paid' => 65_000, 'remaining' => 25_000]);
});

it('US-022 AC-3 a booking cancelled before the payment: its line is «ملغى» and out of the remaining', function () {
    $keep = fileAssign(fileBooking('2026-12-20'));
    $gone = fileAssign(fileBooking('2026-12-30'), 40_000);
    BookingCancellation::cancel($gone->booking, (int) $gone->booking->version, 'اعتذرت العائلة', $this->em);

    $lw = filePage();
    expect($gone->fresh()->payable->status)->toBe(PayableStatus::Cancelled)
        ->and($lw->instance()->totals())->toBe(['due' => 25_000, 'paid' => 0, 'remaining' => 25_000]);
    // the line is still there, with its role, and cannot be ticked or paid
    $lw->assertSeeHtmlInOrder(['data-row="'.$gone->payable_id.'"', $gone->booking->number, 'طبالة', 'ملغى'])
        ->assertSeeHtml('wire:click="openPay('.$keep->payable_id.')"')->assertDontSeeHtml('wire:click="openPay('.$gone->payable_id.')"')
        ->assertSeeHtml('data-fig="count">1<')->assertSeeHtml('data-fig="due">'.money(25_000).'<');
});

it('US-022 AC-4 «تأشير كمؤكد» shows the assignment as confirmed, with who and when, and writes both logs', function () use ($toast) {
    $a = fileAssign(fileBooking('2026-12-30'));

    filePage()->call('show', 'upcoming')
        ->assertSee('الأربعاء 30/12/2026 · 7:00 م')->assertSee('عرس')->assertSee('قاعة الياسمين')->assertSee('تأشير كمؤكد')
        ->call('confirmAssignment', $a->id)
        ->assertDispatched('dania-toast', $toast('S-119'))
        ->assertDontSee('تأشير كمؤكد')->assertSeeHtml('data-confirmed>مؤكد<')->assertSee('بواسطة ريم في 24/12/2026 10:00 ص');

    $a->refresh();
    expect($a->confirmation_status)->toBe(ConfirmationStatus::Confirmed)->and($a->confirmed_by)->toBe($this->em->id)
        ->and($a->confirmed_at->format('Y-m-d H:i'))->toBe('2026-12-24 10:00');

    $lines = fn ($entity) => AuditLog::where('entity_type', $entity->getMorphClass())->where('entity_id', $entity->id)->get();
    expect($lines($this->f)->where('action', 'confirm_assignment')->sole()->changes)
        ->toEqual([['field' => $a->booking->number, 'from' => 'غير مؤكد', 'to' => 'مؤكد']])
        ->and($lines($a->booking)->contains(fn ($l) => ($l->changes[0]['field'] ?? null) === 'تأكيد حضور'))->toBeTrue();
    filePage($this->ad)->call('show', 'log')->assertSee('تأشير مؤكد')->assertSee($a->booking->number);
});

it('US-022 AC-5 with the period and the status chosen, the export holds only the filtered lines, and nothing about the customer', function () use ($toast) {
    $old = fileAssign(fileBooking('2026-11-15'));
    $paid = fileAssign(fileBooking('2026-12-05'), 30_000);
    filePay($paid);
    $due = fileAssign(fileBooking('2026-12-20'));
    $part = fileAssign(fileBooking('2026-12-28'), 50_000);
    filePay($part, 20_000);

    $lw = filePage()->call('openFilters')->set('draft.per.from', '01/12/2026')->set('draft.per.to', '31/12/2026')
        ->set('draft.st', [PayableStatus::Due->value])->call('applyFilters');
    expect(fileNumbers($lw))->toBe([$part->booking->number, $due->booking->number]);

    $lw->call('export')->assertDispatched('dania-toast', $toast('S-003'));
    expect(data_get($lw->effects, 'download.name'))->toBe('كشف_أم خالد_2026-12-24.xlsx');
    $rows = fileXlsx($lw);
    expect($rows)->toHaveCount(3)
        ->and($rows[0])->toBe(['تاريخ المناسبة', 'رقم الحجز', 'نوع المناسبة', 'الدور', 'المبلغ', 'الحالة', 'المدفوع', 'تاريخ الدفع', 'الطريقة'])
        ->and($rows[1])->toBe(['28/12/2026', $part->booking->number, 'عرس', 'طبالة', 50, 'مستحق', 20, '24/12/2026', 'نقداً'])
        ->and(array_slice($rows[2], 0, 7))->toBe(['20/12/2026', $due->booking->number, 'عرس', 'طبالة', 25, 'مستحق', 0]);
    expect(json_encode($rows, JSON_UNESCAPED_UNICODE))->not->toContain('سهى')->not->toContain('5556677');
    expect(AuditLog::where('action', 'export')->sole()->changes)->toMatchArray(['list' => 'كشف_أم خالد', 'rows' => 2]);
});

it('US-022 AC-5 the printed statement holds only the filtered lines, his name and the period, and nothing about the customer', function () {
    $old = fileAssign(fileBooking('2026-11-15'));
    $paid = fileAssign(fileBooking('2026-12-05'), 30_000);
    filePay($paid);
    $part = fileAssign(fileBooking('2026-12-28'), 50_000);
    filePay($part, 20_000);

    $lw = filePage()->call('openFilters')->set('draft.st', [PayableStatus::Due->value])->call('applyFilters')->call('openPrint');
    $html = $lw->instance()->printPreview()['html'];

    expect($html)->toContain('كشف أم خالد — 01/12/2026 إلى 31/12/2026')
        ->toContain($part->booking->number)->toContain('28/12/2026')->toContain('مستحق')->toContain('24/12/2026 · نقداً')
        ->not->toContain($old->booking->number)->not->toContain($paid->booking->number)
        // A-63: the paper may be given to him
        ->not->toContain('سهى')->not->toContain('العمري')->not->toContain('5556677')->not->toContain('قاعة الياسمين');

    $lw->assertSeeHtml('data-print-preview')->call('logPrint');
    $line = AuditLog::where('action', 'print')->sole();
    expect($line->entity_type)->toBe($this->f->getMorphClass())->and($line->entity_id)->toBe($this->f->id)
        ->and($line->changes[0]['to'])->toBe('كشف أم خالد — 01/12/2026 إلى 31/12/2026');
});

/* ---------- the statement ---------- */

it('US-022 a partly paid line stays «مستحق» with «مدفوع جزئياً», and what is paid counts in the totals (A-64)', function () {
    $a = fileAssign(fileBooking('2026-12-20'), 100_000);
    filePay($a, 30_000);

    $lw = filePage()->assertSeeHtmlInOrder(['data-row="'.$a->payable_id.'"', 'مستحق', 'مدفوع جزئياً', '24/12/2026 · نقداً'])->assertSee('مدفوع '.money(30_000));
    expect($lw->instance()->totals())->toBe(['due' => 100_000, 'paid' => 30_000, 'remaining' => 70_000]);

    filePay($a);
    $lw = filePage()->assertDontSee('مدفوع جزئياً')->assertDontSeeHtml('wire:click="openPay(');
    expect($a->fresh()->payable->status)->toBe(PayableStatus::Paid)
        ->and($lw->instance()->totals())->toBe(['due' => 100_000, 'paid' => 100_000, 'remaining' => 0]);
});

it('US-022 the period starts at the current month in Amman, newest event first, and each file keeps its own filters', function () {
    $nov = fileAssign(fileBooking('2026-11-30'));
    $first = fileAssign(fileBooking('2026-12-01'));
    $last = fileAssign(fileBooking('2026-12-31'));
    $jan = fileAssign(fileBooking('2027-01-01'));

    $lw = filePage();
    expect(fileNumbers($lw))->toBe([$last->booking->number, $first->booking->number])
        ->and(array_column($lw->instance()->listChips(), 'text'))->toBe(['الفترة: 01/12/2026 – 31/12/2026']);

    $lw->call('removeFilter', 'per');
    expect(fileNumbers($lw))->toBe([$jan->booking->number, $last->booking->number, $first->booking->number, $nov->booking->number])
        ->and(fileNumbers(filePage()))->toHaveCount(4)    // kept for this statement, for the session
        ->and(filePage(null, Freelancer::factory()->create())->instance()->listChips())->toHaveCount(1);

    // the search box of the prototype: by booking number
    expect(fileNumbers($lw->set('search', $nov->booking->number)))->toBe([$nov->booking->number]);
});

it('US-022 an end before the start is refused with E-016 under the field, and the lines stay', function () {
    fileAssign(fileBooking('2026-12-20'));

    $lw = filePage()->call('openFilters')->set('draft.per.from', '20/12/2026')->set('draft.per.to', '10/12/2026')->call('applyFilters')
        ->assertHasErrors('draft.per.to')->assertSee(msg('E-016'));
    expect($lw->instance()->filters['per'])->toBe(['from' => '2026-12-01', 'to' => '2026-12-31']);
});

it('US-022 no line in the period: the text of the statement, and «طباعة الكشف» and «تصدير» are disabled', function () use ($toast) {
    fileAssign(fileBooking('2026-11-15'));

    filePage()->assertSee('لا توجد تعيينات في هذه الفترة.')
        ->assertSeeHtmlInOrder(['data-print-statement', 'disabled', 'طباعة الكشف'])->assertSeeHtml('class="btn o sm" disabled="disabled" wire:click="export"')
        ->call('openPrint')->assertDispatched('dania-toast', $toast('E-019'))->assertDontSeeHtml('data-print-preview')
        ->call('export')->assertDispatched('dania-toast', $toast('E-019'));

    filePage(null, Freelancer::factory()->create())->call('clearFilters')->assertSee('لا توجد تعيينات في هذه الفترة.')
        ->call('show', 'upcoming')->assertSee('لا توجد تعيينات قادمة.');
});

it('US-022 «تاريخ المناسبة» follows the booking when its date is changed', function () {
    $a = fileAssign(fileBooking('2026-12-20'));
    $a->booking->update(['event_date' => '2027-02-03', 'starts_at' => '2027-02-03 19:00', 'ends_at' => '2027-02-03 23:00']);

    $lw = filePage()->assertSee('لا توجد تعيينات في هذه الفترة.')->call('removeFilter', 'per')->assertSee('03/02/2027')->assertDontSee('20/12/2026');
    expect(fileNumbers($lw))->toBe([$a->booking->number]);
});

it('US-022 only his own dues are listed: never those of another freelancer', function () {
    $mine = fileAssign(fileBooking('2026-12-20'));
    $hers = fileAssign(fileBooking('2026-12-21'), 40_000, Freelancer::factory()->withRole($this->drum)->create(['name' => 'هبة']));

    $lw = filePage()->assertDontSee($hers->booking->number)->assertSeeHtml('data-fig="count">1<')->assertSeeHtml('data-fig="due">'.money(25_000).'<');
    expect(fileNumbers($lw))->toBe([$mine->booking->number]);
});

it('US-022 «تحديد الكل» ticks the due lines of the page, and a line the filters hide is not ticked any more', function () {
    $paid = fileAssign(fileBooking('2026-12-05'));
    filePay($paid);
    $a = fileAssign(fileBooking('2026-12-20'));
    $b = fileAssign(fileBooking('2026-12-30'));
    $ids = [(string) $b->payable_id, (string) $a->payable_id];

    $lw = filePage()->call('togglePage')->assertSet('selected', $ids)->assertSee('2 محدد');
    $lw->call('togglePage')->assertSet('selected', []);

    $lw->call('togglePage')->set('search', $a->booking->number)->assertSet('selected', [(string) $a->payable_id])->assertSee('1 محدد')
        ->call('clearSelection')->assertSet('selected', [])->assertDontSeeHtml('data-bulkbar');
});

it('US-022 «تسجيل الدفع» on a line opens the window of FIN-02 with its rules: E-403 past the remaining, then S-402', function () use ($toast) {
    $a = fileAssign(fileBooking('2026-12-20'));

    filePage()->call('openPay', $a->payable_id)->assertSeeHtml('data-pay-window')->assertSet('payAmount', '25')
        ->assertSet('payBranch', (string) $this->souq->id)
        ->set('payAmount', '26')->call('confirmPay')->assertHasErrors('payAmount')->assertSee(msg('E-403', ['المتبقي' => '25']))
        ->set('payAmount', '10')->call('confirmPay')->assertDispatched('dania-toast', $toast('S-402'))->assertDontSeeHtml('data-pay-window');
    expect($a->fresh()->payable->only(['paid_fils', 'status']))->toBe(['paid_fils' => 10_000, 'status' => PayableStatus::Due]);
});

/* ---------- «التعيينات القادمة» ---------- */

it('US-022 the upcoming tab: from today on, soonest first, no date last, a draft waits for its message', function () {
    $past = fileAssign(fileBooking('2026-12-23'));
    $later = fileAssign(fileBooking('2027-01-10'));
    $today = fileAssign(fileBooking('2026-12-24'));
    $draft = fileAssign(fileBooking('2026-12-26', ['status' => BookingStatus::Draft]));
    $noDate = fileAssign(fileBooking(null, ['status' => BookingStatus::Postponed, 'postponed_without_date' => true]));
    $done = fileAssign(fileBooking('2026-12-29'));
    $done->booking->update(['status' => BookingStatus::Completed]);

    $lw = filePage()->call('show', 'upcoming');
    expect($lw->instance()->upcoming()->pluck('id')->all())->toBe([$today->id, $draft->id, $later->id, $noDate->id]);
    $lw->assertSee('بلا موعد')->assertDontSee($past->booking->number)->assertDontSee($done->booking->number)
        ->assertSeeHtmlInOrder(['data-assignment="'.$draft->id.'"', 'الرسالة عند التأكيد', 'data-assignment="'.$later->id.'"', 'تأشير كمؤكد'])
        ->assertDontSee('سهى');   // the prototype shows no customer here either

    // the server refuses a draft, a finished booking, and the assignment of someone else
    $hers = fileAssign(fileBooking('2027-01-05'), 0, Freelancer::factory()->withRole($this->drum)->create());
    foreach ([$draft, $done, $hers] as $a) {
        $lw->call('confirmAssignment', $a->id);
        expect($a->fresh()->confirmation_status)->toBe(ConfirmationStatus::Unconfirmed);
    }
});

it('US-022 BKG-07 «تأشير كمؤكد» writes the same line on the freelancer: it is one action', function () {
    $a = fileAssign(fileBooking('2026-12-30'));
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $a->booking_id])->set('tab', 'team')->call('confirmAssignment', $a->id);

    expect(AuditLog::where('action', 'confirm_assignment')->where('entity_id', $this->f->id)->count())->toBe(1);
});

/* ---------- the header card, the log and the roles ---------- */

it('US-022 the header: the number with its two buttons, the roles with their fees, the status and the notes', function () {
    $this->f->roles()->attach(FreelancerRole::factory()->create(['name' => 'زفة', 'sort' => 2])->id, ['usual_fee_fils' => null]);

    filePage()->assertSee('أم خالد')->assertSee('079 123 4567')->assertSeeHtml('href="tel:+962791234567"')->assertSeeHtml('https://wa.me/962791234567')
        ->assertSeeHtmlInOrder(['data-roles', 'طبالة', '· '.money(25_000), 'زفة'])->assertSee('مساءً فقط')->assertSeeHtml('data-active>نشط<')
        ->assertSeeHtml("open-freelancer-form', { id: ".$this->f->id);
});

it('US-022 «تعطيل» asks C-351 with the upcoming assignments, and «تفعيل» brings him back, as in FRL-01', function () use ($toast) {
    fileAssign(fileBooking('2026-12-30'));
    fileAssign(fileBooking('2027-01-10'));
    fileAssign(fileBooking('2026-12-01'));

    filePage()->assertSeeHtml("code: 'C-351'")->assertSeeHtml("'العدد': 2")
        ->call('setActive', $this->f->id, false)->assertDispatched('dania-toast', $toast('S-352', ['الاسم' => 'أم خالد']))->assertSeeHtml('data-inactive>غير نشط<')
        ->call('setActive', $this->f->id, true)->assertDispatched('dania-toast', $toast('S-353', ['الاسم' => 'أم خالد']))->assertSeeHtml('data-active>نشط<');
    expect(AuditLog::where('entity_id', $this->f->id)->whereIn('action', ['disable', 'activate'])->orderBy('id')->pluck('action')->all())->toBe(['disable', 'activate']);
});

it('US-022 «حذف»: E-351 with an assignment; without one he goes to the bin and the page goes back to FRL-01', function () use ($toast) {
    fileAssign(fileBooking('2026-12-30'));
    $lw = filePage()->call('canDelete', $this->f->id)->assertDispatched('dania-toast', $toast('E-351'));
    $lw->call('delete')->assertNoRedirect();
    expect($this->f->fresh()->trashed())->toBeFalse();

    $free = Freelancer::factory()->create();
    filePage(null, $free)->call('delete')->assertRedirect(route('frl01'));
    expect($free->fresh()->trashed())->toBeTrue()->and(session('toast')['text'])->toBe(msg('S-002'));
    filePage(null, $free)->assertSee(msg('E-904'));   // his file is gone with him
});

it('US-022 «السجل» is for SA and AD only: EM has no tab, and the server refuses it', function () {
    $this->f->update(['notes' => 'صباحاً أيضاً']);

    filePage($this->em)->assertDontSeeHtml('data-tab="log"')
        ->call('show', 'log')->assertSet('tab', 'statement')->assertDontSeeHtml('data-history')->assertDontSee('صباحاً أيضاً ')
        ->set('tab', 'log')->assertSet('tab', 'statement')->assertDontSeeHtml('data-history');

    foreach ([$this->ad, User::factory()->role(Role::SA)->create()] as $user) {
        filePage($user)->assertSeeHtml('data-tab="log"')->call('show', 'log')->assertSeeHtml('data-history')->assertSee('صباحاً أيضاً');
    }
});

it('US-022 SA, AD and EM open the file; the warehouse keeper is refused; a missing one says E-904', function () {
    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('frl03', $this->f))->assertOk()->assertSee('أم خالد')->assertDontSee('قيد البناء');
    }
    $this->actingAs($this->em)->get('/freelancers/999999')->assertOk()->assertSee(msg('E-904'));

    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh)->get(route('frl03', $this->f))->assertForbidden()->assertDontSee('أم خالد');
    Livewire::actingAs($wh)->test(FreelancerPage::class, ['freelancer' => $this->f->id])->assertForbidden();
});

/* ---------- the links and the counts of earlier stories ---------- */

it('US-022 the file opens from FRL-01, a name in BKG-07, a payee in FIN-02, the general search and the audit log', function () {
    $a = fileAssign(fileBooking('2026-12-30'));
    $url = route('frl03', $this->f->id);

    Livewire::actingAs($this->em)->test(FreelancersPage::class)->assertSeeHtml('\/freelancers\/'.$this->f->id);
    Livewire::actingAs($this->em)->test(BookingPage::class, ['booking' => $a->booking_id])->set('tab', 'team')->assertSeeHtml('href="'.$url.'"');
    Livewire::actingAs($this->em)->test(PayablesPage::class)->assertSeeHtml('href="'.$url.'"');
    expect((new FreelancerGroup)->url($this->f))->toBe($url);

    $line = AuditLog::where('entity_type', $this->f->getMorphClass())->where('entity_id', $this->f->id)->latest('id')->firstOrFail();
    expect(AuditTrail::url($line))->toBe($url);
});

it('US-022 FRL-01 counts his assignments of this month and C-351 the upcoming ones, with one query for the list', function () {
    fileAssign(fileBooking('2026-12-01'));
    fileAssign(fileBooking('2026-12-31'));
    fileAssign(fileBooking('2026-12-26', ['status' => BookingStatus::Draft]));      // counts in the month, not as upcoming (prototype)
    fileAssign(fileBooking('2027-01-01'));
    fileAssign($off = fileBooking('2026-12-28'));
    $off->update(['status' => BookingStatus::Cancelled]);
    $none = Freelancer::factory()->create(['name' => 'هبة']);

    expect($this->f->monthCount())->toBe(3)->and($this->f->upcomingCount())->toBe(2)
        ->and($none->monthCount())->toBe(0)->and($none->upcomingCount())->toBe(0);

    $rows = Livewire::actingAs($this->em)->test(FreelancersPage::class)->assertSeeHtml("'العدد': 2")->call('sortBy', 'month_count')->instance()->listRows;
    expect($rows->pluck('name')->all())->toBe(['أم خالد', 'هبة'])
        ->and($rows->first()->getAttributes())->toMatchArray(['month_count' => 3, 'upcoming_count' => 2]);
});
