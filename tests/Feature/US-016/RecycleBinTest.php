<?php

/*
 * US-016 · SET-09 سلة المحذوفات. Review changes: «حذفه» comes from the record's «حذف» audit line; the list is one
 * UNION ALL over the soft-deleted tables built so far (draft bookings, customers, reference-list items; the
 * freelancer, supplier, catalogue and stock stories add theirs); AC-2 soft-deletes the draft directly (deleting a
 * draft is US-044-b); AC-3 also refuses WH; AC-4 travels 400 days.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Livewire\Settings\RecycleBinPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->manager = User::factory()->role(Role::AD)->create(['name' => 'المديرة']);
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

function binPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->test(RecycleBinPage::class)->call('clearSearchAndFilters');
}

/** Deletes the record as $by would from its screen: soft delete plus the «حذف» audit line. */
function deleteAs(User $by, $record): void
{
    test()->actingAs($by);
    $record->delete();
}

test('US-016 AC-1 a deleted customer whose phone is now used by a new customer is not restored (E-813)', function () use ($toast) {
    $old = Customer::factory()->create(['name' => 'العميلة القديمة', 'phone' => '962791110000']);
    deleteAs($this->manager, $old);
    Customer::factory()->create(['name' => 'العميلة الجديدة', 'phone' => '962791110000']);

    binPage()->call('restore', 'customer:'.$old->id)->assertDispatched('dania-toast', $toast('E-813', ['القيمة' => '079 111 0000']));

    expect($old->fresh()->trashed())->toBeTrue()
        ->and(AuditLog::where('entity_type', Customer::class)->where('action', 'restore')->exists())->toBeFalse();
});

test('US-016 a deleted customer with no clash comes back (C-808 asked in the page, S-808, audit line)', function () use ($toast) {
    $c = Customer::factory()->create(['name' => 'سلمى', 'phone' => '962791110001']);
    deleteAs($this->manager, $c);

    binPage()->assertSeeHtml('data-row="customer:'.$c->id.'"')->assertSeeHtml("code: 'C-808'")
        ->call('restore', 'customer:'.$c->id)->assertDispatched('dania-toast', $toast('S-808', ['الاسم' => 'سلمى']))
        ->assertDontSeeHtml('data-row="customer:'.$c->id.'"');

    expect($c->fresh()->trashed())->toBeFalse()
        ->and(AuditLog::where('entity_type', Customer::class)->where('entity_id', $c->id)->where('action', 'restore')->exists())->toBeTrue();
});

test('US-016 AC-2 a deleted draft booking comes back as Draft with its lines', function () use ($toast) {
    $booking = Booking::factory()->draft()->create();
    $lines = BookingItem::factory()->count(2)->create(['booking_id' => $booking->id]);
    $keep = BookingItem::factory()->create(['booking_id' => $booking->id]);
    $keep->delete();   // deleted earlier, on its own: stays deleted
    $this->travel(1)->minutes();

    // as US-044-b will do: the draft and its lines together
    $at = now();
    $booking->forceFill(['deleted_at' => $at])->saveQuietly();
    BookingItem::whereKey($lines->pluck('id'))->update(['deleted_at' => $at]);

    binPage()->assertSee($booking->number)->assertSee('حجز مسودة')
        ->call('restore', 'booking:'.$booking->id)->assertDispatched('dania-toast', $toast('S-808', ['الاسم' => $booking->number]));

    $back = $booking->fresh();
    expect($back->trashed())->toBeFalse()->and($back->status)->toBe(BookingStatus::Draft)
        ->and($back->items()->count())->toBe(2)
        ->and($keep->fresh()->trashed())->toBeTrue()
        ->and(AuditLog::where('entity_type', Booking::class)->where('action', 'restore')->exists())->toBeTrue();
});

test('US-016 AC-3 EM and WH get the no-permission state; SA and AD open the bin', function () {
    $url = url(Navigation::SCREENS['SET-09'][1]);
    $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('سلة المحذوفات فارغة.');
    $this->actingAs(User::factory()->role(Role::SA)->create())->get($url)->assertOk();

    foreach ([Role::EM, Role::WH] as $role) {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get($url)->assertForbidden()->assertSee(msg('E-903'));
        Livewire::actingAs($user)->test(RecycleBinPage::class)->assertForbidden();
    }
});

test('US-016 AC-4 deleted records stay in the bin with no expiry', function () {
    $c = Customer::factory()->create(['name' => 'باقية']);
    deleteAs($this->manager, $c);

    $this->travel(400)->days();
    $this->artisan('schedule:run');

    expect(Customer::onlyTrashed()->whereKey($c->id)->exists())->toBeTrue();
    binPage()->assertSeeHtml('data-row="customer:'.$c->id.'"');
});

test('US-016 a reference item whose name is used again shows E-813; otherwise it comes back to its list', function () use ($toast) {
    $old = EventType::factory()->create(['name' => 'خطوبة']);
    deleteAs($this->manager, $old);
    binPage()->assertSee('خطوبة (أنواع المناسبات)');

    $new = EventType::factory()->create(['name' => 'خطوبه']);   // same name after ة/ه folding
    binPage()->call('restore', 'event_types:'.$old->id)->assertDispatched('dania-toast', $toast('E-813', ['القيمة' => 'خطوبة']));
    expect($old->fresh()->trashed())->toBeTrue();

    $new->forceDelete();
    binPage()->call('restore', 'event_types:'.$old->id)->assertDispatched('dania-toast', $toast('S-808', ['الاسم' => 'خطوبة (أنواع المناسبات)']));
    expect($old->fresh()->trashed())->toBeFalse();
});

test('US-016 the list: newest delete first, who deleted, filters type, period and who deleted, search, paging', function () {
    $em = User::factory()->role(Role::EM)->create(['name' => 'الموظفة']);
    $a = Customer::factory()->create(['name' => 'أمل', 'phone' => '962791110002']);
    deleteAs($em, $a);
    $this->travel(2)->days();
    $b = EventType::factory()->create(['name' => 'تخرج']);
    deleteAs($this->manager, $b);

    binPage()->assertSeeHtmlInOrder(['data-row="event_types:'.$b->id.'"', 'data-row="customer:'.$a->id.'"'])
        ->assertSee('الموظفة')->assertSee('المديرة')->assertSee('2 نتيجة');

    binPage()->set('search', 'امل')->assertSeeHtml('data-row="customer:'.$a->id.'"')->assertDontSeeHtml('data-row="event_types:');
    binPage()->set('search', '0791110002')->assertSeeHtml('data-row="customer:'.$a->id.'"');

    binPage()->call('openFilters')->set('draft.kind', ['ref'])->call('applyFilters')
        ->assertSeeHtml('data-row="event_types:'.$b->id.'"')->assertDontSeeHtml('data-row="customer:');
    binPage()->call('openFilters')->set('draft.deleted_by', [(string) $em->id])->call('applyFilters')
        ->assertSeeHtml('data-row="customer:'.$a->id.'"')->assertDontSeeHtml('data-row="event_types:');
    $today = now()->format('d/m/Y');
    binPage()->call('openFilters')->set('draft.deleted_at', ['from' => $today, 'to' => $today])->call('applyFilters')
        ->assertSeeHtml('data-row="event_types:'.$b->id.'"')->assertDontSeeHtml('data-row="customer:');
    binPage()->call('openFilters')->set('draft.deleted_at', ['from' => $today, 'to' => now()->subDays(3)->format('d/m/Y')])
        ->call('applyFilters')->assertHasErrors(['draft.deleted_at.to'])->assertSee(msg('E-016'));

    // no export, no permanent delete, no bulk action
    binPage()->assertDontSee('تصدير')->assertDontSee('حذف نهائي');

    Customer::factory()->count(30)->create()->each->delete();
    binPage()->assertSee('32 نتيجة')->assertSeeHtml('wire:click="gotoPage(2');
});

test('US-016 a record restored meanwhile, or an unknown key, shows E-904', function () use ($toast) {
    $c = Customer::factory()->create();
    deleteAs($this->manager, $c);
    $page = binPage();
    $c->restore();

    $page->call('restore', 'customer:'.$c->id)->assertDispatched('dania-toast', $toast('E-904'));
    binPage()->call('restore', 'users:1')->assertDispatched('dania-toast', $toast('E-904'));
    // a booking that is not a draft is never in the bin
    $confirmed = Booking::factory()->status(BookingStatus::Confirmed)->create();
    $confirmed->delete();
    binPage()->assertDontSeeHtml('data-row="booking:'.$confirmed->id.'"')
        ->call('restore', 'booking:'.$confirmed->id)->assertDispatched('dania-toast', $toast('E-904'));
});
