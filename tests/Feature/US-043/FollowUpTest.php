<?php

/*
 * US-043 · Transfer follow-up of open bookings: BKG-16 «نقل المتابعة» over BKG-07 («المزيد» #17). AC-1 to AC-3 are the story's
 * criteria. Review changes tested here: the list leaves out the current follower, C-112 and S-117, the note shows in N-23, the
 * audit line «نقل متابعة», and one service for the transfer (BookingFollowUp, reused by US-005). The commission stays with the
 * creator (BR-039, team decision 1).
 */

use App\Enums\BookingStatus;
use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\FollowUpWindow;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Notification;
use App\Models\User;
use App\Support\BookingFollowUp;
use App\Support\Refusal;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    Settings::put('auto_review_link', '1');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->sara = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'branch_id' => $this->souq->id]);
    $this->lina = User::factory()->role(Role::EM)->create(['name' => 'لينا', 'branch_id' => $this->souq->id]);
    $this->amal = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->nour = User::factory()->role(Role::SA)->create(['name' => 'نور', 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'branch_id' => $this->souq->id]);
    User::factory()->role(Role::EM)->create(['name' => 'موقوفة', 'branch_id' => $this->souq->id, 'is_active' => false]);

    // a confirmed event Sara created and follows, with her commission on it
    $this->booking = Booking::factory()->event()->create([
        'branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed,
        'created_by' => $this->sara->id, 'responsible_user_id' => $this->sara->id,
    ]);
    $this->commission = Commission::create([
        'user_id' => $this->sara->id, 'month' => '2026-12', 'kind' => CommissionKind::Commission,
        'booking_id' => $this->booking->id, 'source_date' => '2026-12-24',
        'base_fils' => 100_000, 'rate' => 200, 'amount_fils' => 2_000,
    ]);
});

/** The transfer window over the booking, opened as BKG-07 opens it. */
function followWindow(?Booking $b = null)
{
    $b ??= test()->booking;

    return Livewire::actingAs(test()->sara)->test(FollowUpWindow::class, ['bookingId' => $b->id, 'version' => $b->version]);
}

it('US-043 AC-1 a booking Sara created and follows: moving the follow-up to Lina makes her the follower, sends N-23, and keeps the commission with Sara', function () {
    followWindow()
        ->set('new_responsible_id', (string) test()->lina->id)
        ->set('note', 'تكملين معه')
        ->call('save')
        ->assertDispatched('confirm-followup', fn ($name, $p) => $p['name'] === 'لينا')
        ->call('confirmAnswer')
        ->assertDispatched('followup-closed');

    $b = test()->booking->fresh();
    expect($b->responsible_user_id)->toBe(test()->lina->id);
    expect($b->created_by)->toBe(test()->sara->id);

    // N-23 to the new follower, in the app, with the booking number and the note
    $notice = Notification::query()->where('user_id', test()->lina->id)->where('code', 'N-23')->sole();
    expect($notice->text)->toBe('أصبحتِ مسؤولة عن متابعة 1 حجوزات منها '.$b->number.'. ملاحظة: تكملين معه');

    // the commission stays with Sara, and the change is in the log
    expect(Commission::query()->where('booking_id', $b->id)->sole()->user_id)->toBe(test()->sara->id);
    expect(AuditLog::query()->where('action', 'transfer_follow')->count())->toBe(1);
});

it('US-043 AC-2 the follower list shows active AD and EM users only, and leaves out the current follower', function () {
    $ids = BookingFollowUp::candidates(test()->booking)->pluck('id')->sort()->values()->all();

    expect($ids)->toBe(collect([test()->lina->id, test()->amal->id])->sort()->values()->all());

    followWindow()->assertSee('لينا')->assertSee('أمل')
        ->assertDontSee('نور')->assertDontSee('المستودع')->assertDontSee('موقوفة')
        ->assertDontSee('سارة</option>', false)   // the current follower is no choice; the window names her above the list
        ->assertSee('data-follow-now', false);
});

it('US-043 AC-3 a completed or cancelled booking does not offer «نقل المتابعة» in «المزيد»', function () {
    $keys = fn (Booking $b) => collect(BookingPage::moreItems($b))->pluck('key');

    expect($keys(test()->booking)->contains('transfer'))->toBeTrue();

    foreach ([BookingStatus::Completed, BookingStatus::Cancelled] as $status) {
        test()->booking->update(['status' => $status]);
        expect($keys(test()->booking->fresh())->contains('transfer'))->toBeFalse();
    }
});

it('US-043 the window is opened from BKG-07 by its route, and the warehouse has no access', function () {
    $this->actingAs(test()->sara)->get(route('bkg16', test()->booking->id))
        ->assertOk()
        ->assertSee('data-transfer-window', false);

    Livewire::actingAs(test()->wh)->test(FollowUpWindow::class, ['bookingId' => test()->booking->id, 'version' => test()->booking->version])
        ->assertForbidden();
});

it('US-043 E-001 without a new follower, and no transfer is asked for', function () {
    followWindow()->call('save')
        ->assertHasErrors(['new_responsible_id'])
        ->assertNotDispatched('confirm-followup');
});

it('US-043 the current follower cannot be picked again', function () {
    followWindow()->set('new_responsible_id', (string) test()->sara->id)->call('save')
        ->assertNotDispatched('confirm-followup');
    expect(test()->booking->fresh()->responsible_user_id)->toBe(test()->sara->id);
});

it('US-043 E-009 a note longer than 255 characters is refused', function () {
    followWindow()->set('new_responsible_id', (string) test()->lina->id)->set('note', str_repeat('ا', 256))->call('save')
        ->assertHasErrors(['note'])
        ->assertNotDispatched('confirm-followup');
});

it('US-043 E-905 when the booking changed after the window opened: nothing moves', function () {
    $window = followWindow();
    Booking::query()->whereKey(test()->booking->id)->update(['version' => test()->booking->version + 1]);

    $window->set('new_responsible_id', (string) test()->lina->id)->call('confirmAnswer')
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-905'))
        ->assertDispatched('followup-closed');

    expect(test()->booking->fresh()->responsible_user_id)->toBe(test()->sara->id);
    expect(Notification::query()->where('code', 'N-23')->count())->toBe(0);
});

it('US-043 a finished booking cannot be moved (E-118), and the service writes nothing', function () {
    test()->booking->update(['status' => BookingStatus::Completed]);

    expect(fn () => BookingFollowUp::transfer(test()->booking, test()->lina->id, null, test()->sara, (int) test()->booking->version))
        ->toThrow(Refusal::class);
    expect(test()->booking->fresh()->responsible_user_id)->toBe(test()->sara->id);
});

it('US-043 one service for the transfer: without a window (US-005 bulk hand-over) it moves the follow-up and keeps the commission', function () {
    BookingFollowUp::transfer(test()->booking, test()->amal->id, null, test()->nour);

    expect(test()->booking->fresh()->responsible_user_id)->toBe(test()->amal->id);
    expect(Commission::query()->where('booking_id', test()->booking->id)->sole()->user_id)->toBe(test()->sara->id);
    expect(Notification::query()->where('user_id', test()->amal->id)->where('code', 'N-23')->count())->toBe(1);
});
