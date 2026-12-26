<?php

/*
 * US-022 in a browser: on a 360 px phone FRL-01 opens the file, two ticked lines are paid together, an assignment is marked
 * as confirmed, the header's buttons work and the paper fits the screen; on a computer «تحديد الكل» ticks the table.
 */

use App\Enums\BookingStatus;
use App\Enums\ConfirmationStatus;
use App\Enums\PayableStatus;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Payable;
use App\Models\User;
use App\Support\BookingTeam;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $this->souq->id]);
    $this->f = Freelancer::factory()->withRole(FreelancerRole::factory()->create(['name' => 'طبالة']), 25_000)
        ->create(['name' => 'أم خالد عبد الرحمن الخطيب', 'whatsapp' => '962791234567']);
    $this->event = EventType::factory()->create(['name' => 'حفل حناء العروس']);
    $this->customer = Customer::factory()->create(['name' => 'سهى العمري']);
});

/** Puts the freelancer in the team of a confirmed booking on this day of the month, as BKG-09 does. */
function fileBrowserAssign($day, string $amount = '25'): BookingAssignment
{
    $b = Booking::factory()->event()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'customer_id' => test()->customer->id,
        'event_type_id' => test()->event->id, 'event_date' => $day->toDateString(),
        'starts_at' => $day->copy()->setTime(19, 0), 'ends_at' => $day->copy()->setTime(23, 0), 'venue' => 'قاعة قصر الياسمين الملكي',
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);

    return BookingTeam::save($b, null, [
        'kind' => PersonType::Freelancer->value, 'person_id' => test()->f->id, 'role' => 'طبالة', 'amount' => $amount, 'color_id' => null, 'note' => '',
    ], test()->em);
}

it('US-022 AC-2 on a phone: FRL-01 opens the file; two ticked lines, «دفع المحدد», both «مدفوع»', function () {
    $this->actingAs($this->em);
    $a = fileBrowserAssign(now()->startOfMonth());
    $b = fileBrowserAssign(now()->startOfMonth()->addDay(), '1250.750');

    $page = visit('/freelancers')->resize(360, 740)
        ->click('[data-card="'.$this->f->id.'"]')->assertPathIs('/freelancers/'.$this->f->id)
        ->assertSee('كشف')->assertSee('1,275.750 د.أ')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertMissing('[data-tab="log"]');

    $page->click('.only-mob [data-card="'.$a->payable_id.'"] input[type=checkbox]')->assertSee('1 محدد')
        ->click('.only-mob [data-card="'.$b->payable_id.'"] input[type=checkbox]')->assertSee('2 محدد')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-bulkbar] [data-bulk]')
        ->assertVisible('[data-pay-window]')
        ->click('[data-pay-window] [data-save]')
        ->assertSee(msg('S-402'))
        ->assertMissing('[data-pay-window]')->assertMissing('[data-bulkbar]')
        ->assertNoJavaScriptErrors();

    expect(Payable::whereIn('id', [$a->payable_id, $b->payable_id])->get()->every(fn ($p) => $p->status === PayableStatus::Paid))->toBeTrue();
});

it('US-022 AC-4 on a phone: «التعيينات القادمة», «تأشير كمؤكد», then «مؤكد» with who and when', function () {
    $this->actingAs($this->em);
    $a = fileBrowserAssign(now()->addDays(3));

    visit('/freelancers/'.$this->f->id)->resize(360, 740)
        ->click('[data-tab="upcoming"]')
        ->assertSee('قاعة قصر الياسمين الملكي')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-assignment="'.$a->id.'"] [data-confirm-assign]')
        ->assertSee(msg('S-119'))
        ->assertVisible('[data-assignment="'.$a->id.'"] [data-confirmed]')->assertSee('بواسطة ريم')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
    expect($a->fresh()->confirmation_status)->toBe(ConfirmationStatus::Confirmed);
});

it('US-022 AC-5 on a phone: the filter, then «طباعة الكشف» fits the screen and says nothing about the customer', function () {
    $this->actingAs($this->em);
    $a = fileBrowserAssign(now()->startOfMonth());

    visit('/freelancers/'.$this->f->id)->resize(360, 740)
        ->click('[data-print-statement]')
        ->assertVisible('[data-print-preview]')->assertVisible('[data-share]')
        ->wait(1)
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertScript("document.querySelector('.pp-sheet iframe').contentDocument.body.innerText.includes('".$a->booking->number."')", true)
        ->assertScript("document.querySelector('.pp-sheet iframe').contentDocument.body.innerText.includes('سهى')", false)
        // no column runs out of the paper
        ->assertScript("(() => { const d = document.querySelector('.pp-sheet iframe').contentDocument; return d.documentElement.scrollWidth <= d.documentElement.clientWidth; })()", true)
        ->assertNoJavaScriptErrors();
});

it('US-022 on a phone: «تعديل» opens FRL-02 and the header shows the change, «تعطيل» asks C-351, «حذف» goes back to FRL-01', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create());

    visit('/freelancers/'.$this->f->id)->resize(360, 740)
        ->assertVisible('[data-tab="log"]')
        ->click('[data-freelancer-head] [data-edit]')
        ->assertValue('#name', $this->f->name)->clear('#name')->typeSlowly('#name', 'أم خالد', 20)
        ->click('[data-freelancer-form] [data-save]')
        ->assertMissing('[data-freelancer-form] .ov')
        ->assertScript("document.querySelector('[data-freelancer-head] .tl b').textContent", 'أم خالد')
        ->click('[data-freelancer-head] [data-disable]')
        ->assertSee(msg('C-351', ['الاسم' => 'أم خالد', 'العدد' => 0]))
        ->click('[data-confirm="C-351"] [data-ok]')
        ->assertVisible('[data-freelancer-head] [data-inactive]')
        ->click('[data-freelancer-head] [data-delete]')
        ->assertSee(msg('C-002', ['الاسم' => 'أم خالد']))
        ->click('[data-confirm="C-002"] [data-ok]')
        ->assertPathIs('/freelancers')->assertSee(msg('S-002'))
        ->assertNoJavaScriptErrors();
    expect($this->f->fresh()->trashed())->toBeTrue();
});

it('US-022 on a computer: «تحديد الكل» ticks every due line, one box taken off clears it, and it ticks them again', function () {
    $this->actingAs($this->em);
    $a = fileBrowserAssign(now()->startOfMonth());
    $b = fileBrowserAssign(now()->startOfMonth()->addDay());
    $ticked = 'document.querySelectorAll(".only-desk [data-pick]:checked").length';

    visit('/freelancers/'.$this->f->id)->resize(1280, 900)
        ->click('[data-pick-all]')->assertSee('2 محدد')->assertScript($ticked, 2)->assertScript('document.querySelector("[data-pick-all]").checked', true)
        ->click('[data-row="'.$a->payable_id.'"] [data-pick]')->assertSee('1 محدد')->assertScript($ticked, 1)->assertScript('document.querySelector("[data-pick-all]").checked', false)
        ->click('[data-pick-all]')->assertSee('2 محدد')->assertScript($ticked, 2)
        ->click('[data-clear-selection]')->assertMissing('[data-bulkbar]')->assertScript($ticked, 0)
        ->click('[data-sort="event_day"]')->assertScript('document.querySelector(".only-desk tbody tr").dataset.row', (string) $a->payable_id)
        ->click('[data-row="'.$b->payable_id.'"] [data-booking]')->assertPathIs('/bookings/'.$b->booking_id)
        ->assertNoJavaScriptErrors();
});
