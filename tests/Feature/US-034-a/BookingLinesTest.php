<?php

/*
 * US-034-a · Add catalogue lines (package, service, kosha) with editable prices: BKG-03 step 2 (#7–#10, #16–#18) and
 * BKG-08 (fields 1–7, service and kosha). AC-1 to AC-4 are the story's criteria; the other tests pin the review
 * changes: the package rules (C-101, W-651, «ضمن الباقة»), the branch change (C-117), the removals (C-104), the price
 * snapshot, the audit of changed prices, and the window's checks.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\Role;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\LineEditor;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Service;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->zaffa = Service::factory()->create(['name' => 'زفة']);
    $this->zaffa->savePrices([$this->souq->id => 150_000, $this->mall->id => 160_000]);
    $this->golden = Kosha::factory()->withGroups(['الثيمة' => ['زفاف', 'تراثي'], 'الورد' => ['أحمر']])
        ->withPrices([$this->souq->id => 100_000, $this->mall->id => 120_000])->create(['name' => 'الذهبية']);
});

/** The form with the step 1 fields a draft needs, at the Souq branch, for 20/06/2027 (or the saved draft $b). */
function linesForm(?Booking $b = null)
{
    $lw = Livewire::actingAs(test()->em)->test(EventBookingForm::class, $b ? ['booking' => $b] : []);
    if ($b) {
        return $lw;
    }

    return $lw->set('branch_id', (string) test()->souq->id)->set('event_type_id', (string) test()->wedding->id)
        ->set('event_date', '20/06/2027');
}

/** A booking that holds the kosha from 19:00 to 23:00 on the same day. */
function linesHolder(BookingStatus $status): Booking
{
    $b = Booking::factory()->event()->create([
        'status' => $status, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00', 'ends_at' => '2027-06-20 23:00',
        'final_price_fils' => 300_000, 'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ]);
    $b->items()->create([
        'line_type' => LineType::Kosha->value, 'ref_id' => test()->golden->id, 'name_snapshot' => 'الذهبية',
        'qty' => 1, 'unit_price_fils' => 100_000, 'total_fils' => 100_000,
    ]);

    return $b;
}

/** The form's event time 9 pm to midnight, the same day (A-22). */
function linesNightForm()
{
    return linesForm()->set('start', '9 م')->set('end', '12 ص')->set('ends_next_day', true);
}

/** The row BKG-08 hands back, captured from its dispatched event. */
function linesRowOf($window): array
{
    $row = null;
    $window->assertDispatched('line-saved', function ($name, $params) use (&$row) {
        $row = $params['row'];

        return true;
    });

    return $row;
}

function linesService(int $unit = 150_000): array
{
    return ['type' => 'service', 'ref_id' => test()->zaffa->id, 'name' => 'زفة', 'qty' => 1, 'unit' => $unit, 'edited' => false, 'options' => null, 'note' => null];
}

function linesKosha(int $unit = 100_000): array
{
    return ['type' => 'kosha', 'ref_id' => test()->golden->id, 'name' => 'الذهبية', 'qty' => 1, 'unit' => $unit, 'edited' => false, 'options' => null, 'note' => null];
}

it('US-034-a AC-1 a kosha at a changed price shows «سعر معدّل» and the catalogue price stays', function () {
    $window = Livewire::actingAs(test()->em)->test(LineEditor::class, ['branchId' => test()->souq->id, 'kind' => 'kosha'])
        ->call('pick', (string) test()->golden->id)
        ->assertSet('unit', Money::forInput(100_000))
        ->set('unit', '15')
        ->call('save')->assertHasNoErrors();
    $row = linesRowOf($window);

    expect($row)->toMatchArray(['type' => 'kosha', 'ref_id' => test()->golden->id, 'unit' => 15_000, 'edited' => true, 'qty' => 1]);

    linesForm()->call('saveLine', $row, null)
        ->assertSeeHtml('سعر معدّل')
        ->assertSee(Money::format(15_000));

    expect(test()->golden->fresh()->priceFor(test()->souq->id))->toBe(100_000);
});

it('US-034-a AC-2 a kosha held at the same time by a confirmed booking shows W-101 and can still be added', function () {
    $holder = linesHolder(BookingStatus::Confirmed);
    $form = linesNightForm();
    $warning = msg('W-101', ['الغرض' => 'الذهبية', 'الحجز' => $holder->number, 'المتاح' => 0]);

    $window = Livewire::actingAs(test()->em)->test(LineEditor::class, [
        'branchId' => test()->souq->id, 'kind' => 'kosha', 'timing' => $form->instance()->timing(),
    ])->call('pick', (string) test()->golden->id)->assertSee($warning)->call('save')->assertHasNoErrors();

    $form->call('saveLine', linesRowOf($window), null)
        ->assertSee($warning)
        ->assertSet('lines.0.ref_id', test()->golden->id);
});

it('US-034-a AC-2 a draft holding the kosha at the same time does not clash (A-24)', function () {
    linesHolder(BookingStatus::Draft);
    $form = linesNightForm();

    Livewire::actingAs(test()->em)->test(LineEditor::class, [
        'branchId' => test()->souq->id, 'kind' => 'kosha', 'timing' => $form->instance()->timing(),
    ])->call('pick', (string) test()->golden->id)->assertDontSee('W-101');
});

it('US-034-a AC-3 choosing a package with lines asks C-101 first, keeps the lines and adds the package with its contents', function () {
    $form = linesForm()->call('saveLine', linesService(), null);
    $form->assertSeeHtml("code: 'C-101'");

    $pkg = Package::factory()->withPrices([$this->souq->id => 300_000])
        ->withItems([[test()->zaffa, 2], [test()->golden, 1]])->create(['name' => 'باقة العروس', 'booking_note' => 'تصل قبل الساعة ٦']);
    $form->call('addPackage', $pkg->id);

    $lines = $form->get('lines');
    expect($lines)->toHaveCount(4);
    expect($lines[0])->toMatchArray(['name' => 'زفة', 'type' => 'service']);
    expect($lines[1])->toMatchArray(['type' => 'package', 'name' => 'باقة العروس', 'unit' => 300_000, 'parent' => null]);
    expect($lines[2])->toMatchArray(['type' => 'service', 'qty' => 2, 'unit' => 0, 'parent' => $lines[1]['uid']]);
    expect($lines[3])->toMatchArray(['type' => 'kosha', 'qty' => 1, 'unit' => 0, 'parent' => $lines[1]['uid']]);
    expect($form->get('notes'))->toBe('تصل قبل الساعة ٦');
});

it('US-034-a AC-4 «اعتماد السعر المقترح» sets the final price to the suggested one again, and it follows the lines', function () {
    $form = linesForm()->call('saveLine', linesService(), null)
        ->assertSet('final_price', Money::forInput(150_000))->assertSet('finalEdited', false);

    $form->set('final_price', '140')->assertSet('finalEdited', true)
        ->assertSee(msg('PRICE-LOW', ['س' => Money::number(10_000)]))
        ->assertSeeHtml('اعتماد السعر المقترح');

    $form->call('acceptSuggested')->assertSet('final_price', Money::forInput(150_000))->assertSet('finalEdited', false)
        ->assertDontSeeHtml('data-act="accept-suggested"');

    $form->call('saveLine', linesKosha(), null)->assertSet('final_price', Money::forInput(250_000));
});

/* ---------- the rules around the four criteria ---------- */

it('US-034-a the window checks the quantity (E-008, E-001), the price (E-001, E-004) and the note length (E-009)', function () {
    $w = Livewire::actingAs(test()->em)->test(LineEditor::class, ['branchId' => test()->souq->id, 'kind' => 'service'])
        ->call('pick', (string) test()->zaffa->id);

    $w->set('qty', '0')->call('save')->assertHasErrors(['qty'])->assertSee(msg('E-008'));
    $w->set('qty', '')->call('save')->assertSee(msg('E-001'));
    $w->set('qty', '2')->set('unit', '-1')->call('save')->assertHasErrors(['unit'])->assertSee(msg('E-004'));
    $w->set('unit', '')->call('save')->assertSee(msg('E-001'));
    $w->set('unit', '10')->set('note', str_repeat('م', 256))->call('save')->assertHasErrors(['note']);
    $w->set('note', '')->call('save')->assertHasNoErrors();

    expect(linesRowOf($w))->toMatchArray(['qty' => 2, 'unit' => 10_000, 'edited' => true]);
});

it('US-034-a a kosha has quantity 1 and its chosen options are kept as text with the group name', function () {
    $w = Livewire::actingAs(test()->em)->test(LineEditor::class, ['branchId' => test()->souq->id, 'kind' => 'kosha'])
        ->call('pick', (string) test()->golden->id)
        ->set('choices.الثيمة', 'تراثي')->set('choices.الورد', 'أحمر')
        ->call('save')->assertHasNoErrors();

    expect(linesRowOf($w))->toMatchArray(['qty' => 1, 'options' => 'الثيمة: تراثي، الورد: أحمر', 'edited' => false]);
});

it('US-034-a W-651 a package with an inactive content adds the others and warns', function () {
    $off = Service::factory()->inactive()->create(['name' => 'معطّلة']);
    $pkg = Package::factory()->withPrices([$this->souq->id => 300_000])
        ->withItems([[test()->zaffa, 1], [$off, 1]])->create(['name' => 'باقة']);

    $form = linesForm()->call('addPackage', $pkg->id)
        ->assertDispatched('dania-toast', fn ($name, $p) => str_contains($p['text'], msg('W-651', ['الأسماء' => 'معطّلة'])));

    expect($form->get('lines'))->toHaveCount(2);
});

it('US-034-a the draft keeps its lines with the price snapshot: a later catalogue change does not reach them', function () {
    linesForm()->call('saveLine', [...linesKosha(15_000), 'edited' => true, 'options' => 'الثيمة: تراثي'], null)
        ->set('venue', 'قاعة الياسمين')->call('saveDraft')->assertHasNoErrors();

    $item = BookingItem::where('ref_id', test()->golden->id)->sole();
    expect($item)->toMatchArray(['unit_price_fils' => 15_000, 'total_fils' => 15_000, 'price_edited' => true, 'kosha_options' => 'الثيمة: تراثي']);

    test()->golden->savePrices([$this->souq->id => 200_000]);
    expect($item->fresh()->unit_price_fils)->toBe(15_000);

    $b = Booking::sole();
    linesForm($b)->assertSet('lines.0.unit', 15_000)->assertSet('lines.0.edited', true);
});

it('US-034-a C-117: a branch change re-prices the catalogue lines and drops «سعر معدّل»; a package keeps its price', function () {
    $form = linesForm()->call('saveLine', [...linesKosha(15_000), 'edited' => true], null);
    $pkg = Package::factory()->withPrices([$this->souq->id => 300_000])->create(['name' => 'باقة']);
    $form->call('addPackage', $pkg->id);

    $form->call('changeBranch', (string) test()->mall->id)
        ->assertSet('branch_id', (string) test()->mall->id)
        ->assertSet('cash_branch_id', (string) test()->mall->id);

    expect($form->get('lines')[0])->toMatchArray(['unit' => 120_000, 'edited' => false]);
    expect($form->get('lines')[1])->toMatchArray(['type' => 'package', 'unit' => 300_000]);
});

it('US-034-a C-104: removing a package takes its contents; removing one content line leaves the package', function () {
    $pkg = Package::factory()->withPrices([$this->souq->id => 300_000])
        ->withItems([[test()->zaffa, 1], [test()->golden, 1]])->create(['name' => 'باقة']);
    $form = linesForm()->call('addPackage', $pkg->id);
    expect($form->get('lines'))->toHaveCount(3);

    $form->call('removeLine', 2)->assertSet('lines', fn ($lines) => count($lines) === 2);
    $form->call('removeLine', 0)->assertSet('lines', fn ($lines) => count($lines) === 0);
});

it('US-034-a the audit of a saved draft lists a changed line price with its old and new value', function () {
    linesForm()->call('saveLine', linesKosha(), null)
        ->set('venue', 'قاعة الياسمين')->call('saveDraft')->assertHasNoErrors();
    $b = Booking::sole();
    $id = $b->items()->sole()->id;

    linesForm($b)->call('saveLine', [...linesKosha(15_000), 'edited' => true, 'id' => $id], 0)
        ->call('saveDraft')->assertHasNoErrors();

    $found = AuditLog::query()->get()->contains(fn ($l) => str_contains(json_encode($l->changes, JSON_UNESCAPED_UNICODE), 'سعر «الذهبية»'));
    expect($found)->toBeTrue();
});
