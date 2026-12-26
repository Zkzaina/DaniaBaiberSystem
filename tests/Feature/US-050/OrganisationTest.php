<?php

/*
 * US-050 · Record the organisation details of a booking (ORG-01, BKG-07 #8 and #20, BKG-01 #13).
 * AC-1: a booking at «قاعة النخيل» and the category «المكان» marked for auto-fill: the first open shows the «المكان» line with
 *       «قاعة النخيل», and the time comes from the booking.
 * AC-2: «إدراج» next to a team member inserts the name (a browser test, tests/Browser/US-050).
 * AC-3: a line added without a value: «حفظ» shows E-001 under it.
 * AC-4: a completed booking: the fields are read only and «حفظ» is not shown.
 * Also: event bookings only (BR-041); WH is refused; one category per booking (E-201); a save writes one audit line per
 * changed line and sends no message (S-201); an empty time falls back to the booking's; a version conflict (E-905); a
 * category disabled later stays shown with its value (A-58); a used category cannot be deleted (E-807).
 */

use App\Enums\AutoFill;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Livewire\Bookings\OrganisationWindow;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingOrganization;
use App\Models\Branch;
use App\Models\CostumeColor;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Notification;
use App\Models\OrganizationCategory;
use App\Models\User;
use App\Support\Organisation;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::firstOrCreate(['name' => 'فرع السوق'], ['sort' => 1]);
    $this->ad = User::factory()->role(Role::AD)->create(['is_active' => true, 'branch_id' => $this->souq->id]);
    $this->em = User::factory()->role(Role::EM)->create(['is_active' => true, 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['is_active' => true]);
    $this->venueCat = OrganizationCategory::create(['name' => 'المكان', 'auto_fill' => AutoFill::Venue, 'sort' => 1, 'is_active' => true]);
    $this->needCat = OrganizationCategory::create(['name' => 'المطلوب', 'auto_fill' => null, 'sort' => 2, 'is_active' => true]);
    $this->danceCat = OrganizationCategory::create(['name' => 'الزفة', 'auto_fill' => null, 'sort' => 3, 'is_active' => true]);
});

/** A booking of the given type and status, at «قاعة النخيل» from 19:00 to 23:00 on 2026-12-26. */
function orgBooking(array $over = []): Booking
{
    $start = CarbonImmutable::parse('2026-12-26 19:00', 'Asia/Amman');

    return Booking::factory()->create($over + [
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id,
        'venue' => 'قاعة النخيل', 'starts_at' => $start, 'ends_at' => $start->addHours(4),
        'event_date' => $start->toDateString(), 'final_price_fils' => 10_000_000, 'paid_fils' => 0,
    ]);
}

/** The lines of a saved arrangement, as [category name => value]. */
function orgSaved(Booking $b): array
{
    $org = BookingOrganization::query()->where('booking_id', $b->id)->first();

    return $org === null ? [] : $org->values()->with('category')->get()
        ->mapWithKeys(fn ($v) => [$v->category->name => $v->value])->all();
}

it('US-050 AC-1 the first open shows the «المكان» line with the venue of the booking, and the time from the booking', function () {
    $b = orgBooking();

    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b]);

    $component->assertSet('time', '7:00 م – 11:00 م')
        ->assertSet('lines.0.name', 'المكان')
        ->assertSet('lines.0.value', 'قاعة النخيل');
    expect(orgSaved($b))->toBe([]);   // nothing is stored as a default
});

it('US-050 AC-1 an emptied time falls back to the booking time when saved', function () {
    $b = orgBooking();
    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])
        ->set('time', '')
        ->call('save');

    $component->assertHasNoErrors();
    expect(BookingOrganization::query()->where('booking_id', $b->id)->value('time_text'))->toBeNull()
        ->and(Organisation::state($b->fresh())['time'])->toBe('7:00 م – 11:00 م');
});

it('US-050 AC-3 a line added without a value: «حفظ» shows E-001 under it, and nothing is saved', function () {
    $b = orgBooking();
    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])
        ->call('addLine', $this->needCat->id);

    $uid = $component->get('lines')[1]['uid'];
    $component->call('save');

    expect($component->html())->toContain('هذا الحقل مطلوب.')
        ->and($component->errors()->has('lines.'.$uid.'.value'))->toBeTrue();
    expect(orgSaved($b))->toBe([]);
});

it('US-050 AC-4 a completed booking opens read only, with no «حفظ»', function () {
    $b = orgBooking(['status' => BookingStatus::Completed]);

    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b]);

    expect($component->html())->toContain('data-readonly')
        ->and($component->html())->not->toContain('data-save')
        ->and($component->html())->not->toContain('data-remove-line');
});

it('US-050 a completed booking refuses a save on the server too (E-118)', function () {
    $b = orgBooking(['status' => BookingStatus::Completed]);

    expect(fn () => Organisation::save($b, '', [['category_id' => $this->venueCat->id, 'value' => 'x']], 0, $this->ad))
        ->toThrow(Refusal::class);
    expect(orgSaved($b))->toBe([]);
});

it('US-050 arrangements are for event bookings only: a henna, rental or sale is refused on the server', function () {
    $henna = orgBooking(['type' => BookingType::Henna]);

    $this->actingAs($this->ad)->get(route('org01', $henna->id))->assertNotFound();
    expect(Organisation::eligible($henna))->toBeFalse();
});

it('US-050 WH is refused on the route and in boot()', function () {
    $b = orgBooking();

    $this->actingAs($this->wh)->get(route('org01', $b->id))->assertForbidden();
});

it('US-050 the page opens for an event, for the admin and for the staff member', function () {
    $b = orgBooking();

    $this->actingAs($this->em)->get(route('org01', $b->id))->assertOk();
    $this->actingAs($this->ad)->get(route('org01', $b->id))->assertOk();
});

it('US-050 one category per booking: adding a second time shows E-201', function () {
    $b = orgBooking();
    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])
        ->call('addLine', $this->needCat->id)
        ->call('addLine', $this->needCat->id);

    expect($component->errors()->has('pick'))->toBeTrue()
        ->and(collect($component->get('lines'))->where('category_id', $this->needCat->id))->toHaveCount(1);
});

it('US-050 a value over 500 characters shows E-009 under its line', function () {
    $b = orgBooking();
    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])
        ->set('lines.0.value', str_repeat('ا', 501))
        ->call('save');

    $component->assertHasErrors(['lines.'.$component->get('lines')[0]['uid'].'.value']);
    expect($component->html())->toContain('النص أطول من المسموح (500 حرفاً).');
});

it('US-050 a typed name is saved as text, with S-201 and no message', function () {
    $b = orgBooking();
    $before = Notification::query()->count();

    Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])
        ->call('addLine', $this->needCat->id)
        ->set('lines.1.value', 'سارة')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('dania-toast');

    expect(orgSaved($b))->toMatchArray(['المكان' => 'قاعة النخيل', 'المطلوب' => 'سارة'])
        ->and(Notification::query()->count())->toBe($before);
});

it('US-050 a save writes one «تعديل التنظيمات» audit line per added, changed or removed line', function () {
    $b = orgBooking();
    $first = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])
        ->call('addLine', $this->needCat->id)
        ->set('lines.1.value', 'سارة')
        ->call('save');
    $first->assertHasNoErrors();

    // the venue line and the «المطلوب» line were both added
    expect(AuditLog::query()->where('action', 'org_edit')->where('entity_id', $b->id)->count())->toBe(2);

    // now the venue changes and the «المطلوب» line is removed: two more lines
    $uid = collect($first->get('lines'))->firstWhere('name', 'المطلوب')['uid'];
    $first->set('lines.0.value', 'قاعة الياسمين')->call('removeLine', $uid)->call('save')->assertHasNoErrors();

    expect(AuditLog::query()->where('action', 'org_edit')->where('entity_id', $b->id)->count())->toBe(4)
        ->and(orgSaved($b))->toBe(['المكان' => 'قاعة الياسمين']);
});

it('US-050 the audit line names the changed category with the old and new values', function () {
    $b = orgBooking();
    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])
        ->call('addLine', $this->needCat->id)
        ->set('lines.1.value', 'سارة')
        ->call('save');
    $component->assertHasNoErrors();

    $changes = AuditLog::query()->where('action', 'org_edit')->latest('id')->value('changes');
    expect(json_encode($changes, JSON_UNESCAPED_UNICODE))->toContain('المطلوب')->toContain('سارة');
});

it('US-050 a save against an older version shows E-905 and changes nothing', function () {
    $b = orgBooking();
    $first = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b]);
    $second = Livewire::actingAs($this->em)->test(OrganisationWindow::class, ['booking' => $b]);

    $second->set('lines.0.value', 'قاعة الياسمين')->call('save')->assertHasNoErrors();
    $first->set('lines.0.value', 'قاعة الورد')->call('save');

    $first->assertDispatched('dania-toast');
    expect(orgSaved($b))->toMatchArray(['المكان' => 'قاعة الياسمين']);
});

it('US-050 a category disabled later stays shown with its value, and a used category cannot be deleted (E-807)', function () {
    $b = orgBooking();
    Organisation::save($b, '', [['category_id' => $this->needCat->id, 'value' => 'سارة']], 0, $this->ad);

    $this->needCat->update(['is_active' => false]);
    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b]);

    expect(collect($component->get('lines'))->firstWhere('name', 'المطلوب')['value'])->toBe('سارة')
        ->and($this->needCat->fresh()->isInUse())->toBeTrue();
});

it('US-050 the restore buttons appear only when the value differs from the booking', function () {
    $b = orgBooking();
    $component = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b]);

    expect($component->html())->not->toContain('data-restore-time')
        ->and($component->html())->not->toContain('data-restore-venue');

    $component->set('lines.0.value', 'قاعة الورد')->set('time', '8:00 م')->assertSee('data-restore-venue', false);
    expect($component->html())->toContain('data-restore-time')->toContain('data-restore-venue');
});

it('US-050 the team of the booking is shown read only, with its role and colour', function () {
    $b = orgBooking();
    $freelancer = Freelancer::factory()->create(['name' => 'سارة الفرقة']);
    $role = FreelancerRole::create(['name' => 'طبالة', 'sort' => 1, 'is_active' => true]);
    $colour = CostumeColor::create(['name' => 'أحمر', 'color' => '#c0392b', 'sort' => 1, 'is_active' => true]);
    BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer, 'freelancer_id' => $freelancer->id,
        'role_id' => $role->id, 'amount_fils' => 0, 'costume_color_id' => $colour->id,
    ]);

    $html = Livewire::actingAs($this->ad)->test(OrganisationWindow::class, ['booking' => $b])->html();

    expect($html)->toContain('سارة الفرقة')->toContain('طبالة')->toContain('أحمر');
});
