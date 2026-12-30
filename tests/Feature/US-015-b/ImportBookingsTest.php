<?php

/*
 * US-015-b · SET-08 «الحجوزات القادمة»: existing bookings imported confirmed, with what was paid as a «رصيد افتتاحي»
 * payment outside the boxes (A-91), no WhatsApp message, warehouse tasks and payables as usual, no N-17 (team
 * decision 16) and no commission (review change). AC-3 (no points) moved to US-083: here the payment only carries
 * its own kind and method. Columns: the prototype's, agreed by Zeina on 24-12-2026.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Settings\ImportPage;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\ImportJob;
use App\Models\InventoryItem;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Imports\BookingsImport;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('imports');
    $this->wa = FakeWhatsApp::install();
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00', 'Asia/Amman'));
    $this->manager = User::factory()->role(Role::AD)->create(['name' => 'المديرة']);
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'المستودع']);
    $this->wedding = EventType::factory()->create(['name' => 'عرس']);
    $this->stand = InventoryItem::factory()->create(['name' => 'ستاند ورد', 'location_id' => StockLocation::warehouse()->id]);
    $this->stand->savePrices([$this->souq->id => 15_000]);
    $this->box = Product::factory()->create(['name' => 'علبة ملبس', 'quantity' => 50, 'location_id' => StockLocation::warehouse()->id]);
    $this->box->savePrices([$this->souq->id => 2_000]);
    Settings::put('commission_rate', '200');
});

function bookingsFile(array $rows): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'imp');
    $w = new Writer;
    $w->openToFile($path);
    $w->addRow(Row::fromValues((new BookingsImport)->columns()));
    foreach ($rows as $r) {
        $w->addRow(Row::fromValues($r));
    }
    $w->close();

    return UploadedFile::fake()->createWithContent('حجوزات.xlsx', file_get_contents($path));
}

function importBookings(array $rows)
{
    return Livewire::actingAs(test()->manager)->test(ImportPage::class)
        ->call('pick', 'bookings')->call('next')->call('next')
        ->set('file', bookingsFile($rows));
}

/** A valid event row: 20/06/2027 19:00–23:00, price 500, paid 200, by the staff member ريم. */
function eventRow(array $over = []): array
{
    $row = ['مناسبة', 'عرس', 'فرع السوق', 'سلمى', '0791111111', '20/06/2027', '19:00', '23:00', 'قاعة الياسمين', '500', '200', 'ستاند ورد × 2؛ علبة ملبس × 10', 'ريم'];
    foreach ($over as $i => $v) {
        $row[$i] = $v;
    }

    return $row;
}

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

test('US-015-b the fifth kind «الحجوزات القادمة» is offered with the agreed columns', function () {
    Livewire::actingAs($this->manager)->test(ImportPage::class)->assertSeeHtml('data-kind="bookings"')->assertSee('الحجوزات القادمة');

    expect((new BookingsImport)->columns())->toBe(['نوع الحجز', 'نوع المناسبة', 'الفرع', 'اسم العميل', 'رقم العميل', 'التاريخ', 'من', 'إلى', 'المكان', 'السعر النهائي', 'المدفوع', 'البنود', 'الموظفة المسؤولة']);
    $this->actingAs($this->manager)->get(route('set08template', 'bookings'))->assertOk();
});

test('US-015-b AC-2 imported bookings are confirmed with an opening-balance payment, and no WhatsApp message is sent', function () use ($toast) {
    $known = Customer::factory()->create(['name' => 'هبة', 'phone' => '962792222222']);

    importBookings([
        eventRow(),
        ['تأجير', '', 'فرع السوق', 'هبة', '0792222222', '05/01/2027', '10:00', '18:00', '', '30', '', 'ستاند ورد', ''],
    ])->assertSeeHtml('data-ok>2<')
        ->call('import')->assertDispatched('dania-toast', $toast('S-807', ['العدد' => 2, 'المتخطى' => 0]));

    $event = Booking::where('type', BookingType::Event)->sole();
    expect($event->status)->toBe(BookingStatus::Confirmed)
        ->and($event->is_imported)->toBeTrue()
        ->and($event->number)->toStartWith('DB-2026-')
        ->and($event->event_type_id)->toBe($this->wedding->id)
        ->and($event->starts_at->format('Y-m-d H:i'))->toBe('2027-06-20 19:00')
        ->and($event->ends_at->format('Y-m-d H:i'))->toBe('2027-06-20 23:00')
        ->and($event->venue)->toBe('قاعة الياسمين')
        ->and($event->final_price_fils)->toBe(500_000)
        ->and($event->paid_fils)->toBe(200_000)
        ->and($event->responsible_user_id)->toBe($this->em->id)
        ->and($event->customer->name)->toBe('سلمى')
        ->and($event->customer->phone)->toBe('962791111111')
        ->and($event->items()->orderBy('sort_order')->get()->map(fn ($l) => [$l->line_type, $l->name_snapshot, $l->qty, $l->unit_price_fils, $l->total_fils])->all())
        ->toBe([[LineType::InventoryItem, 'ستاند ورد', 2, 15_000, 30_000], [LineType::Product, 'علبة ملبس', 10, 2_000, 20_000]]);

    $payment = $event->payments()->sole();
    expect($payment->kind)->toBe(PaymentKind::Opening)
        ->and($payment->method)->toBe(PaymentMethod::Opening)
        ->and($payment->amount_fils)->toBe(200_000)
        ->and($payment->transaction->status)->toBe(TransactionStatus::Confirmed)
        ->and($payment->transaction->kind)->toBe('opening');

    // the rental: the customer is found by phone, nothing paid, times on the hand-over day
    $rental = Booking::where('type', BookingType::Rental)->sole();
    expect($rental->customer_id)->toBe($known->id)
        ->and($rental->status)->toBe(BookingStatus::Confirmed)
        ->and($rental->delivery_at->format('Y-m-d H:i'))->toBe('2027-01-05 10:00')
        ->and($rental->return_at->format('Y-m-d H:i'))->toBe('2027-01-05 18:00')
        ->and($rental->responsible_user_id)->toBe($this->manager->id)
        ->and($rental->payments()->count())->toBe(0)
        ->and(Customer::count())->toBe(2);

    // no message of any kind (A-91), no N-17 (team decision 16), no commission (review change)
    expect(Message::count())->toBe(0)
        ->and($this->wa->sent)->toBe([])
        ->and(Notification::where('code', 'N-17')->count())->toBe(0)
        ->and(Commission::count())->toBe(0);

    // warehouse tasks as usual; stock untouched (the prototype)
    expect($event->warehouseTasks()->pluck('type')->all())->toBe([WarehouseTaskType::Prep, WarehouseTaskType::Return])
        ->and($event->warehouseTasks()->where('type', WarehouseTaskType::Prep)->sole()->due_at->format('Y-m-d H:i'))->toBe('2027-06-19 19:00')
        ->and($this->box->fresh()->quantity)->toBe(50);
});

test('US-015-b AC-1 the opening-balance payment is not in the import day\'s box movement', function () {
    importBookings([eventRow()])->call('import');

    $today = CarbonImmutable::now('Asia/Amman')->toDateString();
    expect((int) Transaction::where('box_date', $today)->sum('amount_fils'))->toBe(200_000)   // the entry exists today …
        ->and((int) Transaction::query()->movesBox()->where('box_date', $today)->sum('amount_fils'))->toBe(0)   // … outside every box
        ->and(PaymentMethod::Opening->movesBox())->toBeFalse();
});

test('US-015-b rows with a past date, an unknown line or responsible user, and other wrong cells are skipped', function () {
    importBookings([
        eventRow([5 => '23/12/2026']),                       // IMP-PAST
        eventRow([11 => 'ستاند ورد؛ كرسي طائر × 3']),        // IMP-NOCAT
        eventRow([12 => 'موظفة غائبة']),                     // IMP-NOUSER
        eventRow([12 => 'المستودع']),                        // a warehouse user cannot be responsible
        eventRow([0 => 'حنة']),                              // IMP-ONEOF type
        eventRow([1 => 'تخرج']),                             // IMP-ONEOF event type
        eventRow([2 => 'فرع الشرق']),                        // IMP-ONEOF branch
        eventRow([3 => '', 4 => '']),                        // E-001 customer
        eventRow([4 => '07999']),                            // E-002
        eventRow([5 => '31/02/2027', 6 => '25:00']),         // E-005, E-006
        eventRow([9 => '', 10 => 'abc']),                    // E-001 price, E-004 paid
        eventRow([10 => '600']),                             // E-102 paid above the price
        eventRow([11 => 'ستاند ورد × 0']),                   // E-008
        eventRow([9 => '0', 10 => '']),                      // E-003 a price of zero (decision of 29-12-2026)
    ])->call('import');

    expect(collect(ImportJob::sole()->errors)->mapWithKeys(fn ($e) => [$e['row'] => $e['errors']])->all())->toBe([
        2 => [[5, msg('IMP-PAST')]],
        3 => [[11, msg('IMP-NOCAT', ['الاسم' => 'كرسي طائر'])]],
        4 => [[12, msg('IMP-NOUSER')]],
        5 => [[12, msg('IMP-NOUSER')]],
        6 => [[0, msg('IMP-ONEOF', ['القيمة' => 'حنة', 'الخيارات' => 'مناسبة، تأجير'])]],
        7 => [[1, msg('IMP-ONEOF', ['القيمة' => 'تخرج', 'الخيارات' => 'عرس'])]],
        8 => [[2, msg('IMP-ONEOF', ['القيمة' => 'فرع الشرق', 'الخيارات' => 'فرع السوق'])]],
        9 => [[3, msg('E-001')]],
        10 => [[4, msg('E-002')]],
        11 => [[5, msg('E-005')], [6, msg('E-006')]],
        12 => [[9, msg('E-001')], [10, msg('E-004')]],
        13 => [[10, msg('E-102', ['المتبقي' => '500'])]],
        14 => [[11, msg('E-008')]],
        15 => [[9, msg('E-003')]],
    ]);
    expect(Booking::count())->toBe(0)->and(Transaction::count())->toBe(0)->and(Customer::count())->toBe(0);
});

test('US-015-b a row that fails while it is created leaves nothing behind', function () {
    // the booking number is taken by a booking created meanwhile: the unique number fails inside the row's transaction
    Booking::factory()->create(['number' => 'DB-2026-0001']);

    importBookings([eventRow()])->call('import');

    expect(Booking::where('is_imported', true)->count())->toBe(0)
        ->and(Transaction::count())->toBe(0)
        ->and(Customer::where('phone', '962791111111')->exists())->toBeFalse()
        ->and(ImportJob::sole()->errors[0]['errors'])->toBe([[1, msg('IMP-DUP')]]);
});
