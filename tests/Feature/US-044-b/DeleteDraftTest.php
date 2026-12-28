<?php

/*
 * US-044-b · Delete a draft booking: BKG-07 #18 «حذف المسودة» (C-002, S-002), the recycle bin (BR-006). AC-1 to AC-3 are the
 * story's criteria; the other tests are the rules around them (number kept, lines restored with the draft, search, E-905).
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Exceptions\VersionConflict;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Bookings\DeleteDraftWindow;
use App\Livewire\Search\GlobalSearch;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingExternalPayment;
use App\Models\BookingItem;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingDeletion;
use App\Support\BookingLines;
use App\Support\BookingNumbers;
use App\Support\BookingTeam;
use App\Support\RecycleBin;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', AmmanTime::ZONE));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'is_active' => true]);
    $this->ad = User::factory()->role(Role::AD)->create(['name' => 'أمل', 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ليان', 'branch_id' => $this->souq->id]);
    $this->photographer = User::factory()->role(Role::EM)->create(['name' => 'منى', 'branch_id' => $this->souq->id]);
});

/** A draft with two lines (one a supplier-less request, one an external payment) and a team member. */
function draftWithContents(): Booking
{
    $b = Booking::factory()->event()->create([
        'branch_id' => test()->souq->id, 'status' => BookingStatus::Draft, 'event_date' => '2027-01-10',
        'final_price_fils' => 150_000, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    BookingLines::syncDraft($b, [
        ['uid' => 'n1', 'id' => null, 'type' => 'other_request', 'ref_id' => null, 'name' => 'طلب خاص', 'qty' => 1, 'unit' => 20_000, 'edited' => false, 'options' => null, 'note' => null, 'due' => null, 'parent' => null],
        ['uid' => 'p1', 'id' => null, 'type' => BookingLines::EXTERNAL_PAYMENT, 'ref_id' => null, 'name' => 'مصوّر', 'qty' => 1, 'unit' => 30_000, 'edited' => false, 'options' => null, 'note' => null, 'due' => null, 'parent' => null, 'payee' => 'استوديو'],
    ], test()->em, true);
    BookingTeam::syncDraft($b->fresh(), [['id' => null, 'kind' => 'user', 'person_id' => test()->photographer->id, 'role' => 'مصورة', 'amount' => '', 'color_id' => null, 'note' => '']], test()->em);

    return $b->fresh();
}

test('US-044-b AC-1 a draft with no payment goes to the bin after C-002 and S-002, and AD can restore it', function () {
    $b = draftWithContents();
    $number = $b->number;

    Livewire::actingAs($this->em)->test(DeleteDraftWindow::class, ['bookingId' => $b->id, 'version' => $b->version])
        ->call('ask')
        ->assertDispatched('confirm-draft-delete')
        ->call('confirmAnswer')
        ->assertRedirect(route('bkg01'));

    expect(Booking::find($b->id))->toBeNull();
    $trashed = Booking::withTrashed()->findOrFail($b->id);
    expect($trashed->deleted_at)->not->toBeNull()
        ->and($trashed->number)->toBe($number)                                                        // keeps its number
        ->and(BookingItem::onlyTrashed()->where('booking_id', $b->id)->count())->toBe(1)              // the line goes with it
        ->and(BookingAssignment::onlyTrashed()->where('booking_id', $b->id)->count())->toBe(1)
        ->and(BookingExternalPayment::onlyTrashed()->where('booking_id', $b->id)->count())->toBe(1)
        ->and(AuditLog::where('action', 'delete')->exists())->toBeTrue();

    // AD restores it from the bin: the booking and exactly its lines and team come back
    RecycleBin::restore('booking', $trashed);
    expect(Booking::find($b->id))->not->toBeNull()
        ->and(BookingItem::where('booking_id', $b->id)->count())->toBe(1)
        ->and(BookingAssignment::where('booking_id', $b->id)->count())->toBe(1)
        ->and(BookingExternalPayment::where('booking_id', $b->id)->count())->toBe(1);
});

test('US-044-b AC-2 a draft with a payment is not offered «حذف المسودة»', function () {
    $b = draftWithContents();
    $this->actingAs($this->em)->get(route('bkg07', $b->id))->assertSeeHtml('data-more-item="delete"');   // without a payment the item is offered

    BookingPayment::factory()->create(['booking_id' => $b->id, 'branch_id' => $this->souq->id, 'received_by' => $this->em->id]);

    expect(BookingPage::can($b->fresh(), 'delete'))->toBeFalse();
    $this->actingAs($this->em)->get(route('bkg07', $b->id))->assertOk()->assertDontSeeHtml('data-more-item="delete"');
});

test('US-044-b AC-3 a deleted draft is not listed under the «المسودات» chip', function () {
    $b = draftWithContents();
    Livewire::actingAs($this->ad)->withQueryParams(['quick' => 'draft'])->test(BookingsPage::class)->assertSee($b->number);

    BookingDeletion::delete($b, $b->version, $this->ad);

    Livewire::actingAs($this->ad)->withQueryParams(['quick' => 'draft'])->test(BookingsPage::class)->assertDontSee($b->number);
});

test('US-044-b a deleted draft is gone from global search too', function () {
    $b = draftWithContents();
    Livewire::actingAs($this->ad)->test(GlobalSearch::class)->set('q', $b->number)->assertSee($b->number);

    BookingDeletion::delete($b, $b->version, $this->ad);

    Livewire::actingAs($this->ad)->test(GlobalSearch::class)->set('q', $b->number)->assertSee('data-none', false);   // «لا توجد نتائج» only: the number is in that line's echo of the search text
});

test('US-044-b the number of a deleted draft is never given to another booking', function () {
    $b = draftWithContents();
    $number = $b->number;
    BookingDeletion::delete($b, $b->version, $this->ad);

    expect(Booking::withTrashed()->where('number', $number)->count())->toBe(1)
        ->and(BookingNumbers::next())->not->toBe($number);
});

test('US-044-b a draft with a payment cannot be deleted from the service either (E-118)', function () {
    $b = draftWithContents();
    BookingPayment::factory()->create(['booking_id' => $b->id, 'branch_id' => $this->souq->id, 'received_by' => $this->em->id]);

    expect(fn () => BookingDeletion::delete($b, $b->version, $this->ad))
        ->toThrow(fn (Refusal $e) => $e->refusal[0] === 'E-118');
    expect(Booking::find($b->id))->not->toBeNull();
});

test('US-044-b a draft changed since the window opened is not deleted (E-905)', function () {
    $b = draftWithContents();
    $opened = $b->version;
    $b->forceFill(['notes' => 'تغيّر'])->saveQuietly();
    Booking::query()->whereKey($b->id)->update(['version' => $opened + 1]);

    expect(fn () => BookingDeletion::delete($b, $opened, $this->ad))->toThrow(VersionConflict::class);
    expect(Booking::find($b->id))->not->toBeNull();
});

test('US-044-b warehouse staff cannot delete a draft', function () {
    $wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع', 'branch_id' => $this->souq->id]);
    $b = draftWithContents();

    $this->actingAs($wh)->get(route('bkg.delete', $b->id))->assertForbidden();
});
