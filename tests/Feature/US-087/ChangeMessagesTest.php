<?php

/*
 * US-087b · The messages and updates of a saved change to a confirmed or postponed event (BKG-03 «حفظ التعديلات»): C-113,
 * N-03, N-07, N-11, the open warehouse tasks (N-18) and the commission. AC-1 and AC-2 are the criteria here. AC-5 (supplier
 * item dates, N-11) waits until the lines of a confirmed booking can be edited: US-087a keeps them read only.
 */

use App\Enums\BookingStatus;
use App\Enums\CommissionKind;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\EventBookingForm;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseTask;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'branch_id' => $this->souq->id]);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->customer = Customer::factory()->create(['name' => 'ليلى', 'phone' => '962795550001', 'whatsapp' => '962795550001']);
});

/** A confirmed event on 20/06/2027, 19:00–23:00, venue «قاعة الياسمين», 600 د.أ final price. */
function changeEvent(array $attrs = []): Booking
{
    return Booking::factory()->event()->create(array_merge([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_type_id' => test()->wedding->id,
        'customer_id' => test()->customer->id, 'event_date' => '2027-06-20', 'starts_at' => '2027-06-20 19:00',
        'ends_at' => '2027-06-20 23:00', 'venue' => 'قاعة الياسمين', 'final_price_fils' => 600_000, 'paid_fils' => 350_000,
        'created_by' => test()->em->id, 'responsible_user_id' => test()->em->id,
    ], $attrs));
}

/** The BKG-03 form opened on a saved booking, as the «تعديل» entry opens it. */
function changeForm(Booking $b)
{
    return Livewire::actingAs(test()->em)->test(EventBookingForm::class, ['booking' => $b]);
}

/** A freelancer on the team of the booking, in the given role. */
function changeFreelancer(Booking $b, string $name, string $role): Freelancer
{
    $f = Freelancer::factory()->withRole($role)->create(['name' => $name]);
    BookingAssignment::create([
        'booking_id' => $b->id, 'person_type' => PersonType::Freelancer->value, 'freelancer_id' => $f->id,
        'role_id' => FreelancerRole::query()->where('name', $role)->value('id'), 'amount_fils' => 0, 'confirmation_status' => 'unconfirmed',
    ]);

    return $f;
}

it('US-087 AC-1 a changed start time lists the customer and both freelancers in C-113; after the save N-03 reaches the freelancers and N-07 the customer', function () {
    $b = changeEvent();
    $hiba = changeFreelancer($b, 'هبة', 'طبالة');
    $nour = changeFreelancer($b, 'نور', 'رسامة حنة');

    $form = changeForm($b)->set('start', '8:00 م');
    expect($form->instance()->checkChanges())->toEqualCanonicalizing(['ليلى', 'هبة', 'نور']);

    $form->call('saveChanges')->assertHasNoErrors();

    expect(Message::query()->where('template_code', 'N-03')->pluck('recipient_id')->sort()->values()->all())
        ->toEqualCanonicalizing([$hiba->id, $nour->id]);
    $n07 = Message::query()->where('template_code', 'N-07')->sole();
    expect($n07->recipient_type)->toBe('customer')
        ->and($n07->body)->toContain('تم تحديث حجزك رقم '.$b->number)->toContain('الوقت من 7:00 م – 11:00 م إلى 8:00 م – 11:00 م');
    expect(Message::query()->where('template_code', 'N-11')->count())->toBe(0);
});

it('US-087 AC-2 a changed final price alone saves without C-113 or messages, and the commission line follows the new price', function () {
    $b = changeEvent();
    changeFreelancer($b, 'هبة', 'طبالة');
    Commission::create([
        'user_id' => test()->em->id, 'month' => '2027-06', 'kind' => CommissionKind::Commission, 'booking_id' => $b->id,
        'source_date' => '2026-12-24', 'base_fils' => 600_000, 'rate' => 500, 'amount_fils' => 30_000,
    ]);

    $form = changeForm($b)->set('final_price', '550');
    expect($form->instance()->checkChanges())->toBe([]);

    $form->call('saveChanges')->assertHasNoErrors();

    expect(Message::query()->count())->toBe(0)
        ->and(Commission::query()->where('booking_id', $b->id)->sole())
        ->base_fils->toBe(550_000)
        ->amount_fils->toBe(27_500);
});

it('US-087 a changed venue is a change of place: N-07 and N-03 go out with the old and the new place in the text', function () {
    $b = changeEvent();
    changeFreelancer($b, 'هبة', 'طبالة');

    changeForm($b)->set('venue', 'قاعة الفل')->call('saveChanges')->assertHasNoErrors();

    expect(Message::query()->where('template_code', 'N-07')->sole()->body)->toContain('المكان من «قاعة الياسمين» إلى «قاعة الفل»');
    expect(Message::query()->where('template_code', 'N-03')->count())->toBe(1);
});

it('US-087 a changed event type sends N-03, N-07 and N-11 to the supplier of the booking (FSD BKG-03 rule 4)', function () {
    $b = changeEvent();
    changeFreelancer($b, 'هبة', 'طبالة');
    $supplier = Supplier::factory()->create(['name' => 'مورد الورد']);
    BookingItem::factory()->externalItem()->create(['booking_id' => $b->id, 'supplier_id' => $supplier->id, 'name_snapshot' => 'ورد']);
    $party = EventType::factory()->create(['name' => 'حفلة']);

    changeForm($b)->set('event_type_id', (string) $party->id)->call('saveChanges')->assertHasNoErrors();

    $n11 = Message::query()->where('template_code', 'N-11')->sole();
    expect($n11->recipient_type)->toBe('supplier')
        ->and($n11->body)->toContain('نوع المناسبة من «عرس» إلى «حفلة»');
    expect(Message::query()->whereIn('template_code', ['N-03', 'N-07'])->count())->toBe(2);
});

it('US-087 a moved date moves the open warehouse tasks: the due day follows, the task shows «معدّلة», and N-18 reaches the warehouse', function () {
    $b = changeEvent();
    $wh = User::factory()->role(Role::WH)->create();
    $task = WarehouseTask::create([
        'number' => 'T-9101', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Prep,
        'due_at' => '2027-06-19 19:00', 'status' => WarehouseTaskStatus::New,
    ]);

    changeForm($b)->set('event_date', '22/06/2027')->call('saveChanges')->assertHasNoErrors();

    $task->refresh();
    expect($task->due_at->toDateString())->toBe('2027-06-21')
        ->and($task->is_modified)->toBeTrue()
        ->and($task->change_summary)->toBe('الموعد تغيّر')
        ->and($task->status)->toBe(WarehouseTaskStatus::New);
    expect(Notification::query()->where('user_id', $wh->id)->where('code', 'N-18')->count())->toBe(1);
});

it('US-087 a save refused by E-905 sends no message and moves no task', function () {
    $b = changeEvent();
    changeFreelancer($b, 'هبة', 'طبالة');
    $task = WarehouseTask::create([
        'number' => 'T-9102', 'booking_id' => $b->id, 'type' => WarehouseTaskType::Prep,
        'due_at' => '2027-06-19 19:00', 'status' => WarehouseTaskStatus::New,
    ]);
    $form = changeForm($b)->set('start', '8:00 م');
    Booking::query()->whereKey($b->id)->update(['version' => $b->version + 1]);

    $form->call('saveChanges')->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-905'));

    expect(Message::query()->count())->toBe(0)
        ->and($task->fresh()->due_at->toDateString())->toBe('2027-06-19')
        ->and($task->fresh()->is_modified)->toBeFalse();
});
