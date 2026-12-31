<?php

/* The shared demo data (docs/demo-data/demo-data.xlsx): `php artisan demo:load` fills an empty system with it. */

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Livewire\Settings\ImportPage;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\ImportJob;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\BookingBalance;
use App\Support\BookingNumbers;
use App\Support\DemoData;
use App\Support\Imports\ImportFile;
use App\Support\Imports\Imports;
use App\Support\SecurityDeposits;
use App\Support\Settings;
use App\Support\StandaloneEntries;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const DEMO_FILE = __DIR__.'/../../../docs/demo-data/demo-data.xlsx';

beforeEach(function () {
    Settings::forget();
    foreach (['فرع السوق', 'فرع المول'] as $i => $name) {
        Branch::create(['name' => $name, 'sort' => $i + 1]);
    }
});
afterEach(fn () => Settings::forget());

it('demo data: one load fills every list, and a second load adds nothing', function () {
    $added = DemoData::load(DEMO_FILE, 'Test12345');

    expect($added)->toBe(['المستخدمون' => 8, 'العملاء' => 15, 'الفري لانسرز' => 13, 'الموردون' => 4, 'الأغراض' => 8, 'المنتجات' => 4,
        'الخدمات' => 7, 'الكوشات' => 3, 'الباقات' => 3, 'الحجوزات' => 36, 'الدفعات' => 1])
        ->and(BookingAssignment::count())->toBe(30)
        ->and(BookingItem::whereNull('parent_line_id')->count() + DB::table('booking_external_payments')->count())->toBe(58)
        ->and(Transaction::where('direction', 'in')->count())->toBe(47)
        ->and(Transaction::where('kind', StandaloneEntries::KIND)->sole()->status)->toBe(TransactionStatus::Confirmed)
        ->and(array_sum(DemoData::load(DEMO_FILE, 'Test12345')))->toBe(0);
});

it('demo data: the bookings have the states, days and money of the workbook, counted from today', function () {
    DemoData::load(DEMO_FILE, 'Test12345');
    $of = fn (string $n) => Booking::where('number', $n)->sole();
    $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();

    expect($of('DB-2026-0090')->status)->toBe(BookingStatus::Completed)
        ->and($of('DB-2026-0090')->event_date->toDateString())->toBe($today->subDays(24)->toDateString())
        ->and(BookingBalance::remaining($of('DB-2026-0091')))->toBe(0)
        ->and(Booking::pluck('status')->unique()->count())->toBeGreaterThanOrEqual(5)
        ->and(Transaction::where('tx_at', '>', now()->addMinute())->count())->toBe(0)
        ->and(SecurityDeposits::available(SecurityDeposits::current($of('DB-2026-0101'))))->toBe(50_000)
        ->and($of('DB-2026-0124')->fines_fils)->toBe(20_000)
        ->and($of('DB-2026-0102')->items()->whereNotNull('parent_line_id')->count())->toBe(6)
        ->and(CarbonImmutable::hasTestNow())->toBeFalse();
});

it('demo data: a new booking takes a number after the workbook\'s', function () {
    DemoData::load(DEMO_FILE, 'Test12345');

    $last = Booking::where('number', 'like', 'DB-2026-%')->max('number');
    expect(BookingNumbers::next(CarbonImmutable::parse('2026-12-28', AmmanTime::ZONE)))->toBe(sprintf('DB-2026-%04d', (int) substr($last, -4) + 1));
});

it('demo data: what is there already stays as it is, and an account keeps its name and password', function () {
    $sa = User::factory()->create(['name' => 'مدير آخر', 'phone' => '962790000001']);
    $customer = Customer::factory()->create(['name' => 'اسم من قبل', 'phone' => '962790000999']);

    DemoData::load(DEMO_FILE, 'Test12345');

    expect($sa->fresh()->only(['name', 'password']))->toBe($sa->only(['name', 'password']))
        ->and($customer->fresh()->name)->toBe('اسم من قبل');
});

it('demo data: the command refuses a real server and a real WhatsApp provider', function () {
    config(['services.whatsapp.driver' => 'other']);
    $this->artisan('demo:load')->assertExitCode(1);

    config(['services.whatsapp.driver' => 'log']);
    app()->detectEnvironment(fn () => 'production');
    $this->artisan('demo:load')->assertExitCode(1);

    expect(Booking::count())->toBe(0);
});

/* ---------- demo and real (Zeina, 31-12-2026) ---------- */

it('demo data: the load flags the bookings and the people as demo data, and leaves the catalogue and the stock real', function () {
    DemoData::load(DEMO_FILE, 'Test12345');

    foreach (DemoData::DEMO as $class) {
        expect($class::query()->where('is_demo', false)->count())->toBe(0, $class);
    }
    foreach (DemoData::REAL as $class) {
        expect($class::query()->where('is_demo', true)->count())->toBe(0, $class);
    }
    expect(User::where('is_demo', true)->count())->toBe(8)
        ->and(DemoData::present())->toBeTrue();
});

it('demo data: the real lists reach an empty database through SET-08, «تصدير» then «استيراد», the same and unflagged', function () {
    Storage::fake('imports');
    $manager = User::factory()->role(Role::AD)->create();
    $kinds = ['items' => InventoryItem::class, 'products' => Product::class, 'services' => Service::class, 'koshas' => Kosha::class, 'packages' => Package::class];
    // every field of every record, with its prices, the options of a kosha and the content of a package by name
    $picture = function () use ($kinds) {
        $all = [];
        foreach ($kinds as $kind => $class) {
            foreach ($class::query()->get() as $record) {
                $all[$kind][$record->name] = Arr::except($record->getAttributes(), ['id', 'created_at', 'updated_at']) + [
                    'prices' => $record->priceMap(),
                    'options' => $record instanceof Kosha ? $record->groupList() : null,
                    'content' => $record instanceof Package ? array_map(fn ($line) => [$line[0], $line[3]->name, $line[2]], Package::resolve($record->itemList())) : null,
                ];
            }
        }

        return $all;
    };

    // a development machine: the whole workbook, then the five files «تصدير» writes
    DB::beginTransaction();
    DemoData::load(DEMO_FILE, 'Test12345');
    $before = $picture();
    $files = [];
    foreach (array_keys($kinds) as $kind) {
        $files[$kind] = tempnam(sys_get_temp_dir(), 'exp');
        ImportFile::template(Imports::make($kind), $files[$kind], Imports::make($kind)->rows());
    }
    DB::rollBack();
    Settings::forget();

    // the real server: the branches and a manager, nothing else; «استيراد» of the five files, a package after its content
    expect([Booking::count(), Customer::count(), InventoryItem::count(), Kosha::count()])->toBe([0, 0, 0, 0]);
    foreach ($files as $kind => $path) {
        Livewire::actingAs($manager)->test(ImportPage::class)->call('pick', $kind)->call('next')->call('next')
            ->set('file', UploadedFile::fake()->createWithContent('ملف.xlsx', file_get_contents($path)))
            ->assertSet('step', 4)->call('import');
        expect(ImportJob::latest('id')->first()->errors)->toBe([], $kind);
    }

    expect($picture())->toEqual($before)
        ->and(array_map('count', $before))->toBe(['items' => 8, 'products' => 4, 'services' => 7, 'koshas' => 3, 'packages' => 3])
        ->and([Booking::count(), Customer::count(), Transaction::count()])->toBe([0, 0, 0])
        ->and(DemoData::present())->toBeFalse();
    foreach (DemoData::REAL as $class) {
        expect($class::query()->where('is_demo', true)->count())->toBe(0, $class);
    }
});
