<?php

/*
 * US-009 · SET-04 القوائم المرجعية: the six lists, the inline row saves, the shared pick-list query
 * (choices()), the «in use» check, the drag order and SA/AD only.
 * Review change: the screen-level parts of AC-1 (BKG-03 US-030, WEB-09 US-069), AC-4 (US-030) and AC-5
 * (ORG-01/ORG-02 US-050) are checked by those stories; here the shared query and the saved values are tested.
 * AC-3 uses a real team colour: booking_assignments.costume_color_id exists since FOUNDATION.
 */

use App\Enums\AutoFill;
use App\Enums\Role;
use App\Livewire\Settings\ReferenceListsPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\ContractElement;
use App\Models\CostumeColor;
use App\Models\EventType;
use App\Models\FreelancerRole;
use App\Models\OrganizationCategory;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\Navigation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->manager = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function listsPage(string $tab = 'event-types', ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->withQueryParams(['tab' => $tab])->test(ReferenceListsPage::class);
}

/** «+ إضافة», type the name (and the tab's field), leave the name. */
function addItem($page, string $name, array $extra = [])
{
    return $page->call('add')->set('draft.name', $name)->set(collect($extra)->mapWithKeys(fn ($v, $k) => ["draft.{$k}" => $v])->all())->call('saveNew');
}

/* ---------- AC-1 ---------- */

it('US-009 AC-1 a new event type comes last in the event-type list with its English name', function () use ($toast) {
    expect(EventType::count())->toBe(0);   // no seeded lists (review change)
    $page = listsPage();
    addItem($page, 'عرس', ['name_en' => 'Wedding']);
    addItem($page, 'حنة', ['name_en' => 'Henna'])->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-001'))->assertSet('draft', null);

    $offered = EventType::choices();
    expect($offered->pluck('name')->all())->toBe(['عرس', 'حنة'])
        ->and($offered->last()->name_en)->toBe('Henna');

    $line = AuditLog::where('action', 'create')->where('entity_type', (new EventType)->getMorphClass())->latest('id')->first();
    expect($line->changes[0]['to'])->toBe('أنواع المناسبات: حنة');
});

it('US-009 AC-1 «+ إضافة» puts one empty row at the top, and an empty row is dropped', function () {
    EventType::factory()->create(['name' => 'عرس']);
    listsPage()->call('add')->assertSee('data-new', false)->call('add')
        ->call('saveNew')->assertSet('draft', null)->assertHasNoErrors();

    expect(EventType::count())->toBe(1);
});

/* ---------- AC-2 ---------- */

it('US-009 AC-2 a name already used in the same tab shows E-014 and nothing is saved', function () {
    EventType::factory()->create(['name' => 'حنة']);

    // CMP-02 normalisation: «حنه» is the same name as «حنة»
    addItem(listsPage(), 'حنه')->assertHasErrors(['draft.name' => msg('E-014')]);
    expect(EventType::count())->toBe(1);

    // renaming another row to it is refused too
    $other = EventType::factory()->create(['name' => 'عرس']);
    listsPage()->set("rows.{$other->id}.name", ' حنة ')->call('saveRow', $other->id)
        ->assertHasErrors(["rows.{$other->id}.name" => msg('E-014')]);
    expect($other->fresh()->name)->toBe('عرس');
});

it('US-009 AC-2 the same name is allowed in another tab and again once the first is deleted', function () {
    EventType::factory()->create(['name' => 'حنة']);
    addItem(listsPage('elements'), 'حنة')->assertHasNoErrors();

    EventType::first()->delete();
    addItem(listsPage(), 'حنة')->assertHasNoErrors();
    expect(EventType::count())->toBe(1)->and(ContractElement::count())->toBe(1);
});

/* ---------- AC-3 ---------- */

it('US-009 AC-3 a dress colour used by a booking shows E-807 and is not deleted', function () use ($toast) {
    $color = CostumeColor::factory()->create(['name' => 'خمري']);
    BookingAssignment::factory()->create(['costume_color_id' => $color->id]);

    listsPage('colors')->call('canDelete', $color->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-807'))
        ->call('delete', $color->id);

    expect($color->fresh()->trashed())->toBeFalse();
});

it('US-009 AC-3 an unused colour moves to the recycle bin with S-002', function () use ($toast) {
    $color = CostumeColor::factory()->create(['name' => 'ذهبي']);

    listsPage('colors')->call('canDelete', $color->id)->assertReturned(true)
        ->call('delete', $color->id)->assertDispatched('dania-toast', $toast('S-002'))
        ->assertSet('rows', []);

    expect($color->fresh()->trashed())->toBeTrue()
        ->and(AuditLog::where('action', 'delete')->latest('id')->first()->changes[0]['to'])->toBe('سلة المحذوفات');
});

it('US-009 AC-3 every list knows the records that use it', function () {
    $type = EventType::factory()->create();
    $role = FreelancerRole::factory()->create();
    expect($type->isInUse())->toBeFalse()->and($role->isInUse())->toBeFalse();

    Booking::factory()->create(['event_type_id' => $type->id]);
    BookingAssignment::factory()->create(['role_id' => $role->id]);
    expect($type->isInUse())->toBeTrue()->and($role->isInUse())->toBeTrue();

    // lists whose records come with later stories are free to delete until then
    expect(OrganizationCategory::factory()->create()->isInUse())->toBeFalse()
        ->and(ContractElement::factory()->create()->isInUse())->toBeFalse()
        ->and(ViolationType::factory()->create()->isInUse())->toBeFalse();
});

/* ---------- AC-4 ---------- */

it('US-009 AC-4 a disabled event type is not offered for new bookings but still shows on an older one', function () use ($toast) {
    $wedding = EventType::factory()->create(['name' => 'عرس']);
    $henna = EventType::factory()->create(['name' => 'حنة']);
    $old = Booking::factory()->create(['event_type_id' => $henna->id]);

    listsPage()->call('setActive', $henna->id, false)->assertDispatched('dania-toast', $toast('S-001'))
        ->assertSet("rows.{$henna->id}.on", false);

    expect(EventType::choices()->pluck('name')->all())->toBe(['عرس'])
        ->and(EventType::choices($old->event_type_id)->pluck('name')->all())->toBe(['عرس', 'حنة'])
        ->and($old->fresh()->eventType->name)->toBe('حنة');

    $line = AuditLog::where('action', 'update')->latest('id')->first();
    expect($line->changes)->toEqual([['field' => 'الحالة', 'from' => 'نشط', 'to' => 'معطّل']]);

    listsPage()->call('setActive', $henna->id, true);
    expect($henna->fresh()->is_active)->toBeTrue()->and($wedding->fresh()->is_active)->toBeTrue();
});

it('US-009 AC-4 disabling asks C-803 in the browser first', function () {
    $type = EventType::factory()->create(['name' => 'حنة']);
    listsPage()->assertSeeHtml("setActive({$type->id}, false)")->assertSeeHtml("code: 'C-803'");
    expect(msg('C-803', ['الاسم' => 'حنة']))->toBe('تعطيل «حنة»؟ لن يظهر للاختيار في السجلات الجديدة، ويبقى في السجلات السابقة.');
});

/* ---------- AC-5 ---------- */

it('US-009 AC-5 a category set to auto-fill from the location keeps that setting', function () use ($toast) {
    $place = OrganizationCategory::factory()->create(['name' => 'المكان']);

    listsPage('org-categories')->set("rows.{$place->id}.auto_fill", 'venue')->call('saveRow', $place->id, 'auto_fill')
        ->assertDispatched('dania-toast', $toast('S-001'));
    expect($place->fresh()->auto_fill)->toBe(AutoFill::Venue);

    $line = AuditLog::where('action', 'update')->latest('id')->first();
    expect($line->changes)->toEqual([['field' => 'تعبئة تلقائية من', 'from' => 'لا شيء', 'to' => 'المكان']]);

    addItem(listsPage('org-categories'), 'الوقت', ['auto_fill' => 'time']);
    expect(OrganizationCategory::where('name', 'الوقت')->first()->auto_fill)->toBe(AutoFill::Time);
});

/* ---------- AC-6 ---------- */

it('US-009 AC-6 staff and warehouse get no reference lists and the server refuses them', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $this->souq->id]);

    expect(Navigation::rolesFor('SET-04'))->not->toContain($role->value);
    $this->actingAs($u)->get('/settings/lists')->assertForbidden();
    $html = $this->actingAs($u)->get(route($u->homeRoute()))->getContent();
    expect($html)->not->toContain('القوائم المرجعية');

    Livewire::actingAs($u)->test(ReferenceListsPage::class)->assertForbidden();
})->with([Role::EM, Role::WH]);

it('US-009 AC-6 SA and AD open SET-04', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $role === Role::SA ? null : $this->souq->id]);

    $this->actingAs($u)->get('/settings/lists')->assertOk()->assertSee('القوائم المرجعية')
        ->assertSee('أنواع المناسبات')->assertSee('أنواع المخالفات')->assertSee('لا توجد عناصر بعد.');
})->with([Role::SA, Role::AD]);

/* ---------- field rules, order, versions ---------- */

it('US-009 a name is required and at most 60 characters (E-001, E-009)', function () {
    $type = EventType::factory()->create(['name' => 'عرس']);

    listsPage()->set("rows.{$type->id}.name", '  ')->call('saveRow', $type->id)
        ->assertHasErrors(["rows.{$type->id}.name" => msg('E-001')]);
    listsPage()->set("rows.{$type->id}.name", str_repeat('ب', 61))->call('saveRow', $type->id)
        ->assertHasErrors(["rows.{$type->id}.name" => msg('E-009', ['الحد' => 60])]);
    listsPage()->set("rows.{$type->id}.name_en", str_repeat('a', 61))->call('saveRow', $type->id, 'name_en')
        ->assertHasErrors(["rows.{$type->id}.name_en" => msg('E-009', ['الحد' => 60])]);

    expect($type->fresh()->name)->toBe('عرس');
});

it('US-009 a name change saves on leaving the field, and an unchanged field saves nothing', function () use ($toast) {
    $type = EventType::factory()->create(['name' => 'عرس']);

    listsPage()->call('saveRow', $type->id)->assertNotDispatched('dania-toast');
    listsPage()->set("rows.{$type->id}.name", 'زفاف')->call('saveRow', $type->id)->assertDispatched('dania-toast', $toast('S-001'));

    expect($type->fresh()->name)->toBe('زفاف')
        ->and(AuditLog::where('action', 'update')->latest('id')->first()->changes)->toEqual([['field' => 'الاسم', 'from' => 'عرس', 'to' => 'زفاف']]);
});

it('US-009 the violation default amount is optional, in fils, and a bad amount shows E-004', function () {
    $fine = ViolationType::factory()->create(['name' => 'تأخير']);

    listsPage('violations')->set("rows.{$fine->id}.amount", '1.2345')->call('saveRow', $fine->id, 'amount')
        ->assertHasErrors(["rows.{$fine->id}.amount" => msg('E-004')]);
    listsPage('violations')->set("rows.{$fine->id}.amount", '-1')->call('saveRow', $fine->id, 'amount')
        ->assertHasErrors(["rows.{$fine->id}.amount" => msg('E-004')]);

    listsPage('violations')->set("rows.{$fine->id}.amount", '15.5')->call('saveRow', $fine->id, 'amount')->assertHasNoErrors();
    expect($fine->fresh()->default_amount_fils)->toBe(15_500);
    listsPage('violations')->assertSet("rows.{$fine->id}.amount", '15.5');

    listsPage('violations')->set("rows.{$fine->id}.amount", '')->call('saveRow', $fine->id, 'amount');
    expect($fine->fresh()->default_amount_fils)->toBeNull();
});

it('US-009 the colour picker saves the colour', function () {
    $color = CostumeColor::factory()->create(['name' => 'خمري']);
    expect($color->fresh()->color)->toBe('#771d36');

    listsPage('colors')->set("rows.{$color->id}.color", '#AC783E')->call('saveRow', $color->id, 'color')->assertHasNoErrors();
    expect($color->fresh()->color)->toBe('#ac783e');
});

it('US-009 dragging saves the new order at once with one audit line', function () use ($toast) {
    [$a, $b, $c] = collect(['أ', 'ب', 'ج'])->map(fn ($n) => FreelancerRole::factory()->create(['name' => $n]))->all();

    listsPage('roles')->call('reorder', [$c->id, $a->id, $b->id])->assertDispatched('dania-toast', $toast('S-001'));

    expect(FreelancerRole::choices()->pluck('name')->all())->toBe(['ج', 'أ', 'ب']);
    $lines = AuditLog::where('action', 'reorder')->get();
    expect($lines)->toHaveCount(1)
        ->and($lines[0]->entity_type)->toBe((new FreelancerRole)->getMorphClass())
        ->and($lines[0]->changes)->toEqual([['field' => 'الترتيب', 'from' => '—', 'to' => 'ج، أ، ب']]);

    // a list that does not match the tab is ignored
    listsPage('roles')->call('reorder', [$a->id, 999]);
    expect(FreelancerRole::choices()->pluck('name')->all())->toBe(['ج', 'أ', 'ب']);
});

it('US-009 a row changed by someone else after opening shows E-905 and is not saved', function () use ($toast) {
    $type = EventType::factory()->create(['name' => 'عرس']);
    $page = listsPage();

    $type->update(['name' => 'زفاف']);   // another user saves first

    $page->set("rows.{$type->id}.name", 'عرس كبير')->call('saveRow', $type->id)
        ->assertDispatched('dania-toast', $toast('E-905'))
        ->assertSet("rows.{$type->id}.name", 'عرس كبير');   // the input is kept
    expect($type->fresh()->name)->toBe('زفاف');
});

it('US-009 the shared lists link to bookings and teams', function () {
    $type = EventType::factory()->create();
    $color = CostumeColor::factory()->create();
    $role = FreelancerRole::factory()->create();
    $team = BookingAssignment::factory()->create(['role_id' => $role->id, 'costume_color_id' => $color->id]);
    $booking = Booking::factory()->create(['event_type_id' => $type->id]);

    expect($booking->eventType->is($type))->toBeTrue()
        ->and($team->role->is($role))->toBeTrue()
        ->and($team->costumeColor->is($color))->toBeTrue();

    // foreign keys: a booking cannot point at a type that does not exist
    expect(fn () => Booking::factory()->create(['event_type_id' => 999_999]))->toThrow(QueryException::class);
});
