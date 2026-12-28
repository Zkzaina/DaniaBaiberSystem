<?php

/*
 * US-008 · SET-03 الفروع: the branch window (create and edit), its field rules, the stock location made with
 * a new branch, the E-806 guard, choices() for new forms, and SA/AD only.
 * Review change: the empty price column and W-802 of AC-1 move to the catalogue stories (US-023, US-026,
 * US-027); no price table exists yet, so «no price rows» is checked there. AC-3 uses real bookings and box
 * movements: both tables exist since FOUNDATION. AC-4 (the number typed in the browser) is in tests/Browser/US-008.
 */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Livewire\Settings\BranchesPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\StockLocation;
use App\Models\Transaction;
use App\Models\User;
use App\Support\BranchDeactivationGuard;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->manager = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function branchesPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->test(BranchesPage::class);
}

/** A filled «فرع جديد» window. */
function newBranch(array $values = [])
{
    return branchesPage()->call('openForm')->set($values + [
        'name' => 'فرع الجامعة', 'name_en' => 'University branch', 'address_ar' => 'إربد، شارع الجامعة',
        'phone' => '0791234567', 'whatsapp' => '0791234567',
    ]);
}

/* ---------- AC-1 ---------- */

it('US-008 AC-1 a new branch with both names, the Arabic address and the phone is saved with S-001', function () use ($toast) {
    newBranch()->assertSet('sort', '3')   // «الترتيب» starts at the next number
        ->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-001'))->assertSet('formOpen', false);

    $b = Branch::where('name', 'فرع الجامعة')->first();
    expect($b)->not->toBeNull()
        ->and($b->only(['name_en', 'address_ar', 'phone', 'whatsapp', 'sort', 'is_active']))->toBe([
            'name_en' => 'University branch', 'address_ar' => 'إربد، شارع الجامعة',
            'phone' => '962791234567', 'whatsapp' => '962791234567', 'sort' => 3, 'is_active' => true,
        ]);

    // the new branch has its own stock location (prototype, ERD stock_locations)
    expect($b->stockLocation->name)->toBe('فرع الجامعة')->and(StockLocation::whereNotNull('branch_id')->count())->toBe(3);   // «المستودع» (US-026) has no branch

    $line = AuditLog::where('action', 'create')->where('entity_type', $b->getMorphClass())->where('entity_id', $b->id)->first();
    expect($line->changes[0]['to'])->toBe('فرع الجامعة');
});

it('US-008 AC-1 branches are offered by «الترتيب», and a disabled one only on records that have it', function () {
    $this->mall->update(['sort' => 0]);
    expect(Branch::choices()->pluck('name')->all())->toBe(['فرع المول', 'فرع السوق']);

    $this->mall->update(['is_active' => false]);
    expect(Branch::choices()->pluck('name')->all())->toBe(['فرع السوق'])
        ->and(Branch::choices($this->mall->id)->pluck('name')->all())->toBe(['فرع المول', 'فرع السوق'])
        ->and($this->mall->fresh()->stockLocation->is_active)->toBeFalse();
});

/* ---------- AC-2 ---------- */

it('US-008 AC-2 an Arabic name used by another branch shows E-014 under the name and nothing is saved', function () {
    newBranch(['name' => 'فرع السّوق'])->call('save')->assertHasErrors(['name' => msg('E-014')])->assertSet('formOpen', true);
    newBranch(['name' => ' فرع المول '])->call('save')->assertHasErrors(['name' => msg('E-014')]);

    expect(Branch::count())->toBe(2);

    // editing a branch keeps its own name
    branchesPage()->call('openForm', $this->souq->id)->set(['name_en' => 'Souq', 'address_ar' => 'السوق', 'phone' => '0790000001', 'whatsapp' => '0790000001'])
        ->call('save')->assertHasNoErrors();
});

/* ---------- AC-3 ---------- */

it('US-008 AC-3 a branch with a future booking that is not cancelled shows E-806 and stays active', function () {
    Booking::factory()->create(['branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed, 'starts_at' => now()->addDays(5)]);

    branchesPage()->call('openForm', $this->souq->id)
        ->set(['name_en' => 'Souq', 'address_ar' => 'السوق', 'phone' => '0790000001', 'whatsapp' => '0790000001', 'is_active' => false])
        ->call('save')->assertHasErrors(['is_active' => msg('E-806')])->assertSet('formOpen', true);

    expect($this->souq->fresh()->is_active)->toBeTrue()->and($this->souq->fresh()->name_en)->toBeNull();
});

it('US-008 AC-3 the guard: upcoming bookings and pending box movements block, others do not', function () {
    $b = $this->souq;
    expect(BranchDeactivationGuard::blocks($b))->toBeFalse();

    $past = Booking::factory()->create(['branch_id' => $b->id, 'status' => BookingStatus::Confirmed, 'starts_at' => now()->subDays(3)]);
    Booking::factory()->create(['branch_id' => $b->id, 'status' => BookingStatus::Cancelled, 'starts_at' => now()->addDays(3)]);
    Booking::factory()->create(['branch_id' => $b->id, 'status' => BookingStatus::Draft, 'starts_at' => now()->addDays(3)]);
    Booking::factory()->create(['branch_id' => $b->id, 'status' => BookingStatus::Completed, 'starts_at' => now()->addDays(3)]);
    Booking::factory()->create(['branch_id' => $this->mall->id, 'status' => BookingStatus::Confirmed, 'starts_at' => now()->addDays(3)]);
    Transaction::factory()->confirmed()->create(['branch_id' => $b->id]);
    expect(BranchDeactivationGuard::blocks($b))->toBeFalse();

    $past->update(['status' => BookingStatus::Postponed, 'postponed_without_date' => true]);   // postponed without a date
    expect(BranchDeactivationGuard::blocks($b))->toBeTrue();
    $past->update(['status' => BookingStatus::Cancelled]);

    Booking::factory()->create(['branch_id' => $b->id, 'status' => BookingStatus::Confirmed, 'starts_at' => now()->startOfDay()->addHours(20)]);   // today
    expect(BranchDeactivationGuard::blocks($b))->toBeTrue();
    Booking::query()->delete();

    Transaction::factory()->create(['branch_id' => $b->id]);   // «بانتظار التأكيد»
    expect(BranchDeactivationGuard::blocks($b))->toBeTrue();
});

it('US-008 AC-3 a free branch is disabled with S-001 and its stock location follows', function () use ($toast) {
    branchesPage()->call('openForm', $this->mall->id)
        ->set(['name_en' => 'Mall', 'address_ar' => 'المول', 'phone' => '0790000002', 'whatsapp' => '0790000002', 'is_active' => false])
        ->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-001'));

    expect($this->mall->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::where('action', 'update')->latest('id')->first()->changes)->toContainEqual(['field' => 'الحالة', 'from' => 'نشط', 'to' => 'معطّل']);
});

/* ---------- AC-4 ---------- */

it('US-008 AC-4 the WhatsApp number can differ from the phone and both are stored in 962 form', function () {
    newBranch(['phone' => '0791234567', 'whatsapp' => '+962 78 765 4321'])->call('save')->assertHasNoErrors();

    expect(Branch::where('name', 'فرع الجامعة')->first()->only(['phone', 'whatsapp']))
        ->toBe(['phone' => '962791234567', 'whatsapp' => '962787654321']);
});

it('US-008 AC-4 the new branch window links the WhatsApp field to the phone', function () {
    branchesPage()->call('openForm')->assertSeeHtml('followPhone($event)')->assertSeeHtml('waEdited: false');
    branchesPage()->call('openForm', $this->souq->id)->assertSeeHtml('waEdited: true');
});

/* ---------- AC-5 ---------- */

it('US-008 AC-5 sort order 0 shows E-008 and nothing is saved', function (string $sort) {
    newBranch(['sort' => $sort])->call('save')->assertHasErrors(['sort' => msg('E-008')]);
    expect(Branch::count())->toBe(2);
})->with(['0', '-1', '1.5', 'ب']);

/* ---------- AC-6 ---------- */

it('US-008 AC-6 staff and warehouse get no branches screen and the server refuses them', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $this->souq->id]);

    expect(Navigation::rolesFor('SET-03'))->not->toContain($role->value);
    $this->actingAs($u)->get('/settings/branches')->assertForbidden();
    expect($this->actingAs($u)->get(route($u->homeRoute()))->getContent())->not->toContain('data-go="SET-03"');

    Livewire::actingAs($u)->test(BranchesPage::class)->assertForbidden();
})->with([Role::EM, Role::WH]);

it('US-008 AC-6 SA and AD open SET-03 with the branch cards', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $role === Role::SA ? null : $this->souq->id]);

    $this->actingAs($u)->get('/settings/branches')->assertOk()
        ->assertSee('الفروع')->assertSee('فرع السوق')->assertSee('فرع المول')->assertSee('لكل فرع صندوقه وأسعاره المستقلة.');
})->with([Role::SA, Role::AD]);

/* ---------- field rules, edit, versions ---------- */

it('US-008 required fields show E-001, long texts E-009, bad numbers E-002 and a bad link E-017', function () {
    branchesPage()->call('openForm')->set('sort', '')->call('save')->assertHasErrors([
        'name' => msg('E-001'), 'name_en' => msg('E-001'), 'address_ar' => msg('E-001'),
        'phone' => msg('E-001'), 'whatsapp' => msg('E-001'), 'sort' => msg('E-001'),
    ])->assertHasNoErrors(['address_en', 'map_url', 'hours_ar', 'hours_en']);

    newBranch(['name' => str_repeat('ب', 61), 'address_ar' => str_repeat('ب', 201), 'hours_en' => str_repeat('a', 101)])->call('save')
        ->assertHasErrors(['name' => msg('E-009', ['الحد' => 60]), 'address_ar' => msg('E-009', ['الحد' => 200]), 'hours_en' => msg('E-009', ['الحد' => 100])]);

    newBranch(['phone' => '123', 'whatsapp' => '07912'])->call('save')->assertHasErrors(['phone' => msg('E-002'), 'whatsapp' => msg('E-002')]);
    // E-017 has «://», which assertHasErrors reads as rule parameters: compare the message itself
    $c = newBranch(['map_url' => 'http://maps.example'])->call('save');
    expect($c->errors()->first('map_url'))->toBe(msg('E-017'));
    newBranch(['map_url' => 'https://maps.app.goo.gl/abc'])->call('save')->assertHasNoErrors();

    expect(Branch::count())->toBe(3);
});

it('US-008 editing a branch saves the changes with one audit line per field', function () use ($toast) {
    $this->souq->update(['name_en' => 'Souq', 'address_ar' => 'السوق', 'phone' => '962790000001', 'whatsapp' => '962790000001']);

    branchesPage()->call('openForm', $this->souq->id)
        ->assertSet('phone', '079 000 0001')->assertSet('sort', '1')
        ->set(['hours_ar' => 'يومياً 10 ص – 10 م', 'whatsapp' => '0780000009'])
        ->call('save')->assertDispatched('dania-toast', $toast('S-001'));

    expect(AuditLog::where('action', 'update')->latest('id')->first()->changes)->toEqual([
        ['field' => 'رقم واتساب الفرع', 'from' => '079 000 0001', 'to' => '078 000 0009'],
        ['field' => 'ساعات العمل بالعربية', 'from' => '—', 'to' => 'يومياً 10 ص – 10 م'],
    ]);
});

it('US-008 a branch changed by someone else after opening shows E-905 and keeps the inputs', function () use ($toast) {
    $page = branchesPage()->call('openForm', $this->souq->id);
    $this->souq->update(['name_en' => 'Old souq']);   // another user saves first

    $page->set(['name_en' => 'Souq', 'address_ar' => 'السوق', 'phone' => '0790000001', 'whatsapp' => '0790000001'])
        ->call('save')->assertDispatched('dania-toast', $toast('E-905'))->assertSet('formOpen', true)->assertSet('name_en', 'Souq');

    expect($this->souq->fresh()->name_en)->toBe('Old souq');
});

it('US-008 a branch that does not exist shows E-904', function () use ($toast) {
    branchesPage()->call('openForm', 999)->assertDispatched('dania-toast', $toast('E-904'))->assertSet('formOpen', false);
});

it('US-008 an active branch says whether its box of today is open or closed; a disabled one says neither', function () {
    $open = Branch::create(['name' => 'فرع مفتوح', 'sort' => 5]);
    $closed = Branch::create(['name' => 'فرع مسكّر', 'sort' => 5]);
    Branch::query()->whereNotIn('id', [$open->id, $closed->id])->update(['is_active' => false]);
    CashClosing::create(['branch_id' => $closed->id, 'closing_date' => now('Asia/Amman')->toDateString(), 'closed_by' => User::factory()->create()->id, 'closed_at' => now()]);

    $html = branchesPage()->html();

    expect(substr_count($html, 'صندوق اليوم مفتوح'))->toBe(1)->and(substr_count($html, 'صندوق اليوم مسكّر'))->toBe(1);
});
