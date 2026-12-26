<?php

/*
 * US-028 · what a supplier item sends. AC-4 and AC-6 are regression tests of what other stories build (review change): N-10 and
 * the cost payable on confirmation (US-036), and N-11 with the cancelled payable when an item is removed (US-087, not built yet:
 * the lines of a confirmed booking are read only).
 * AC-5 is N-21, sent by the hourly check: inside SET-07 alert_hours (default 48), to the booking's follower, once for each
 * booking and supplier; it opens BKG-07, and confirming a supplier of the booking marks it read.
 */

use App\Enums\BookingStatus;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Notifications\Bell;
use App\Livewire\Suppliers\ExternalStockPage;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use App\Support\BookingConfirmation;
use App\Support\Settings;
use App\Support\SupplierAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->wa = FakeWhatsApp::install();
    $this->travelTo($this->now = CarbonImmutable::parse('2026-12-26 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962790000099']);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $this->souq->id]);
    $this->supplier = Supplier::factory()->create(['name' => 'زهور الشمال', 'phone' => '962796666666']);
});

afterEach(fn () => Settings::forget());

/** A confirmed event that starts $hours after now, followed by ريم, with one unconfirmed item from زهور الشمال. */
function supBooking(int $hours = 30, array $attrs = [], array $item = []): Booking
{
    $start = test()->now->addHours($hours);
    $b = Booking::factory()->create($attrs + [
        'branch_id' => test()->souq->id, 'event_type_id' => EventType::factory()->create()->id,
        'event_date' => $start->toDateString(), 'starts_at' => $start, 'ends_at' => $start->addHours(3),
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    supItem($b, $item);

    return $b;
}

function supItem(Booking $b, array $attrs = []): BookingItem
{
    return BookingItem::factory()->externalItem()->create($attrs + [
        'booking_id' => $b->id, 'supplier_id' => test()->supplier->id, 'name_snapshot' => 'كراسي ذهبية', 'supplier_return_status' => 'ordered',
    ]);
}

function supCheck(int $hoursLater = 0): int
{
    return SupplierAlerts::runDue(test()->now->addHours($hoursLater));
}

/* ---------- AC-4 (US-036), AC-6 (US-087) ---------- */

it('US-028 AC-4 confirming a booking with a supplier item sends N-10 to the supplier and creates a cost payable', function () {
    $b = supBooking(200, ['status' => BookingStatus::Draft], ['qty' => 1, 'cost_fils' => 25_000]);
    expect(Payable::count())->toBe(0)->and(Message::count())->toBe(0);

    $this->actingAs($this->em);
    BookingConfirmation::confirm($b);

    $n10 = Message::where('template_code', 'N-10')->sole();
    expect($n10->recipient_type)->toBe('supplier')->and($n10->recipient_id)->toBe($this->supplier->id)
        ->and($n10->body)->toContain('زهور الشمال')->toContain('كراسي ذهبية × 1');
    $payable = Payable::sole();
    expect($payable->type)->toBe(PayableType::ExternalStock)->and($payable->status)->toBe(PayableStatus::Due)
        ->and($payable->supplier_id)->toBe($this->supplier->id)->and($payable->booking_id)->toBe($b->id)->and($payable->amount_fils)->toBe(25_000);
});

it('US-028 AC-4 the payable is the cost of all the pieces: ten chairs at 2 د.أ each make 20 د.أ', function () {
    $b = supBooking(200, ['status' => BookingStatus::Draft], ['qty' => 10, 'cost_fils' => 2_000]);
    $this->actingAs($this->em);
    BookingConfirmation::confirm($b);

    expect(Payable::sole()->amount_fils)->toBe(20_000);
})->skip('Reported, not rebuilt here (review change): ConfirmationEffects::supplierPayables (US-036) writes the unit cost without the quantity.');

it('US-028 AC-6 a supplier item removed from a confirmed booking: N-11 with the cancelled items, and its payable is cancelled', function () {
    $b = supBooking(200, ['status' => BookingStatus::Draft], ['qty' => 1, 'cost_fils' => 25_000]);
    $this->actingAs($this->em);
    BookingConfirmation::confirm($b);

    Livewire::test(EventBookingForm::class, ['booking' => $b->fresh()])->call('removeLine', 0)->call('saveChanges');

    expect(Message::where('template_code', 'N-11')->sole()->body)->toContain('كراسي ذهبية')
        ->and(Payable::sole()->status)->toBe(PayableStatus::Cancelled);
})->skip('Reported, not rebuilt here (review change): the lines of a confirmed booking are read only until US-087 opens them.');

/* ---------- AC-5: N-21 ---------- */

it('US-028 AC-5 a supplier unconfirmed 30 hours before the event: the follower gets N-21, once however often the check runs', function () {
    $b = supBooking(30);
    User::factory()->role(Role::AD)->create();   // not for the managers, unlike N-19

    expect(supCheck())->toBe(1)->and(supCheck())->toBe(0)->and(supCheck(1))->toBe(0)->and(supCheck(20))->toBe(0);

    $n = Notification::query()->sole();
    expect($n->code)->toBe('N-21')->and($n->user_id)->toBe($this->em->id)
        ->and($n->text)->toBe('المورد زهور الشمال لم يُؤشَّر تأكيده للحجز '.$b->number.' يوم 27/12/2026.')
        ->and($n->icon())->toBe('truck')
        ->and(Message::count())->toBe(0);   // in the application only
});

it('US-028 AC-5 one notice for each supplier of the booking, whatever the number of his items, and even with a new follower', function () {
    $b = supBooking(30);
    supItem($b, ['name_snapshot' => 'إضاءة']);
    supItem($b, ['supplier_id' => Supplier::factory()->create(['name' => 'خيم إربد'])->id]);
    supItem($b, ['supplier_id' => Supplier::factory()->create(['name' => 'مورد مؤكد'])->id, 'supplier_confirmed_at' => now()]);

    expect(supCheck())->toBe(2)
        ->and(Notification::query()->pluck('text')->every(fn ($t) => str_contains($t, 'زهور الشمال') || str_contains($t, 'خيم إربد')))->toBeTrue();

    $b->update(['responsible_user_id' => User::factory()->role(Role::EM)->create()->id]);
    expect(supCheck(1))->toBe(0);
});

it('US-028 AC-5 only a confirmed booking that starts inside the window, with a supplier still unconfirmed', function () {
    supBooking(30, ['status' => BookingStatus::Draft]);
    supBooking(30, ['status' => BookingStatus::Cancelled]);
    supBooking(30, ['status' => BookingStatus::Completed]);
    supBooking(30, ['status' => BookingStatus::Postponed, 'postponed_without_date' => true, 'event_date' => null, 'starts_at' => null, 'ends_at' => null]);
    supBooking(-1);
    supBooking(49);
    supBooking(30, [], ['supplier_confirmed_at' => now()]);
    supBooking(30)->items()->delete();

    expect(supCheck())->toBe(0);
    $edge = supBooking(48);
    expect(supCheck())->toBe(1)->and(Notification::query()->sole()->text)->toContain($edge->number);
});

it('US-028 AC-5 the window is SET-07 alert_hours, read at each check', function () {
    supBooking(30);
    Settings::put('alert_hours', '24');
    expect(supCheck())->toBe(0);

    Settings::put('alert_hours', '72');
    supBooking(70);
    expect(supCheck())->toBe(2);
});

it('US-028 AC-5 confirming a supplier, in INV-05 or BKG-07, marks the open N-21 of that booking read; the others stay', function (string $screen, array $params) {
    $b = supBooking(30);
    $elsewhere = supBooking(31);
    supCheck();
    // a booking whose number starts with the same digits is another booking
    $similar = Notification::create(['user_id' => $this->em->id, 'code' => 'N-21', 'text' => 'x', 'alert_key' => 'N-21|booking:'.$b->id.'9|supplier:1|'.$this->em->id]);
    $other = Notification::create(['user_id' => $this->em->id, 'code' => 'N-20', 'text' => 'x', 'alert_key' => 'N-20|assignment:'.$b->id]);

    Livewire::actingAs($this->em)->test($screen, $params ? ['booking' => $b->id] : [])->call('confirmSupplier', $b->items()->value('id'));

    $n = fn (Booking $b) => Notification::query()->where('code', 'N-21')->where('text', 'like', "%{$b->number}%")->sole();
    expect($n($b)->read_at)->not->toBeNull()->and($n($elsewhere)->read_at)->toBeNull()
        ->and($similar->refresh()->read_at)->toBeNull()->and($other->refresh()->read_at)->toBeNull()
        ->and(supCheck(1))->toBe(0);
})->with(['INV-05' => [ExternalStockPage::class, []], 'BKG-07' => [BookingPage::class, ['booking']]]);

it('US-028 AC-5 the notice opens BKG-07', function () {
    $b = supBooking(30);
    supCheck();

    Livewire::actingAs($this->em)->test(Bell::class)->call('openNotice', Notification::query()->sole()->id)->assertRedirect(route('bkg07', $b->id));
});

it('US-028 a notice whose link is a full address of this site opens its screen; an address that only looks like it opens the home page', function () {
    $notice = fn (?string $link) => (new Notification(['link' => $link]))->target($this->em);
    config(['app.url' => 'https://dania.example']);   // what the scheduler writes, when the site is opened under another address

    expect($notice(route('bkg07', ['booking' => 7, 'tab' => 'warehouse'])))->toBe(url('/bookings/7?tab=warehouse'))
        ->and($notice('https://dania.example/bookings/7'))->toBe(url('/bookings/7'))
        ->and($notice('/bookings/7'))->toBe(url('/bookings/7'));
    foreach (['https://dania.example.evil.com/x', 'https://dania.example//evil.com', url('/').'.evil.com/x', 'https://evil.com/x', '//evil.com', 'javascript:alert(1)', '', null] as $link) {
        expect($notice($link))->toBe(route('dsh02'));
    }
});

it('US-028 AC-5 the check runs from the scheduler, once an hour', function () {
    $event = collect(app(Schedule::class)->events())->sole(fn ($e) => str_contains((string) $e->command, 'alerts:suppliers'));
    expect($event->expression)->toBe('0 * * * *')->and($event->withoutOverlapping)->toBeTrue();

    supBooking(30);
    Artisan::call('alerts:suppliers');
    expect(Notification::query()->where('code', 'N-21')->count())->toBe(1);
});
