<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\FineCollection;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\ProductKind;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\SecurityType;
use App\Enums\TransportType;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CostumeColor;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\Kosha;
use App\Models\Package;
use App\Models\Product;
use App\Models\Service;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ViolationType;
use App\Support\Imports\CustomersImport;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Fills the development database from the shared workbook docs/demo-data/demo-data.xlsx (`php artisan demo:load`), so Leen
 * and Zeina test on the same data. The names and numbers are the prototype's samples.
 *
 * Bookings are built with the same classes the screens use (PaymentRecorder, BookingConfirmation, BookingTeam …), with the
 * clock set to the day each thing happened, so their tasks, payables, commissions, points and history are real ones. The
 * days are «بعد كم يوم»: 0 is today, whatever the day of the load. What is there already (same name, phone or booking
 * number) is left as it is: a second load adds only what is missing.
 *
 * Demo and real (Zeina, 31-12-2026): the bookings, customers, freelancers and suppliers of a development machine, with
 * their money, are demo data and never reach the real server, which starts empty. The catalogue and the stock are real
 * from the start: they are never flagged, and they reach the server through SET-08, «تصدير» here and «استيراد» there.
 */
final class DemoData
{
    /** The real lists: never flagged as demo. */
    public const REAL = [InventoryItem::class, Product::class, Service::class, Kosha::class, Package::class];

    /** The lists whose every row on a development machine is demo data. */
    public const DEMO = [Booking::class, Customer::class, Freelancer::class, Supplier::class];

    /** The workbook's words. */
    private const TYPES = ['مناسبة' => BookingType::Event, 'رسم حنة' => BookingType::Henna, 'تأجير' => BookingType::Rental, 'بيع منتجات' => BookingType::Sale];

    private const ROLES = ['مدير النظام' => Role::SA, 'مديرة' => Role::AD, 'موظفة' => Role::EM, 'المستودع' => Role::WH];

    private const METHODS = ['نقداً' => PaymentMethod::Cash, 'كليك' => PaymentMethod::Cliq, 'تحويل بنكي' => PaymentMethod::Bank];

    private const LINES = ['باقة' => LineType::Package, 'خدمة' => LineType::Service, 'كوشة' => LineType::Kosha, 'غرض' => LineType::InventoryItem,
        'منتج' => LineType::Product, 'غرض من مورد' => LineType::ExternalItem, 'طلب آخر' => LineType::OtherRequest];

    private const EXTERNAL_PAYMENT = 'مدفوع خارجي';

    /** The prototype's colours of «لون اللباس». */
    private const COLORS = ['عنابي' => '#851934', 'أخضر' => '#19654a', 'وردي' => '#df90ac', 'ذهبي' => '#c39446', 'أبيض' => '#fff9ef', 'أزرق ملكي' => '#244dbd'];

    /** @var array<string, list<array<string, string>>> sheet name => its rows, by column title */
    private array $sheets;

    private CarbonImmutable $now;

    /** @var array<string, int> what was added, by sheet */
    private array $added = [];

    private function __construct(string $path, private string $password)
    {
        $this->sheets = self::read($path);
        $this->now = CarbonImmutable::now(AmmanTime::ZONE);
    }

    /** True while the loader creates rows: MarksDemo then flags each new record as demo (is_demo). */
    public static bool $marking = false;

    /**
     * Whether a new record is demo data (MarksDemo asks for every new row): never a row of a real list; a row the loader
     * makes; and, on a development machine, every row of a demo list, made by hand or imported. Nothing on the real server.
     */
    public static function marks(Model $model): bool
    {
        if (in_array($model::class, self::REAL, true)) {
            return false;
        }

        return self::$marking || (app()->environment('local') && in_array($model::class, self::DEMO, true));
    }

    /** Whether demo bookings are in the database: every inner screen then says so on top (the demo-bar component). */
    public static function present(): bool
    {
        return Booking::query()->where('is_demo', true)->exists();
    }

    /**
     * Applies the rule to what is already in the database (`php artisan demo:mark`): every booking, customer, freelancer
     * and supplier is flagged as demo data, and the real lists lose the flag an earlier version gave them. Creates nothing
     * and changes no other field, the time of the last change included. Returns the count of rows changed per table.
     *
     * @return array<string, int>
     */
    public static function markExisting(): array
    {
        $counts = [];
        foreach ([[self::DEMO, true], [self::REAL, false]] as [$classes, $demo]) {
            foreach ($classes as $class) {
                $table = (new $class)->getTable();
                $counts[$table] = DB::table($table)->where('is_demo', ! $demo)->update(['is_demo' => $demo]);
            }
        }

        return $counts;
    }

    /** @return array<string, int> sheet name => rows added */
    public static function load(string $path, string $password, ?Closure $progress = null): array
    {
        $self = new self($path, $password);
        $user = auth()->user();
        self::$marking = true;
        try {
            foreach (['المستخدمون' => 'users', 'العملاء' => 'customers', 'الفري لانسرز' => 'freelancers', 'الموردون' => 'suppliers',
                'الأغراض' => 'items', 'المنتجات' => 'products', 'الخدمات' => 'services', 'الكوشات' => 'koshas', 'الباقات' => 'packages',
                'الحجوزات' => 'bookings', 'الدفعات' => 'standalone'] as $sheet => $method) {
                $self->added[$sheet] = 0;
                foreach ($self->rows($sheet) as $row) {
                    DB::transaction(function () use ($self, $method, $sheet, $row) {
                        $self->added[$sheet] += $self->{$method}($row) ? 1 : 0;
                    });
                }
                $progress && $progress($sheet, $self->added[$sheet]);
            }
        } finally {
            self::$marking = false;
            self::clock(null);
            $user ? auth()->setUser($user) : auth()->forgetUser();
        }

        return $self->added;
    }

    /* ---------- the workbook ---------- */

    private static function read(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $out = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $titles = null;
                $out[$sheet->getName()] = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = array_map(self::text(...), $row->toArray());
                    if ($titles === null) {
                        $titles = $cells;
                    } elseif (implode('', $cells) !== '') {
                        $out[$sheet->getName()][] = array_combine($titles, array_pad(array_slice($cells, 0, count($titles)), count($titles), ''));
                    }
                }
            }
        } finally {
            $reader->close();
        }

        return $out;
    }

    /** A cell as text: Google Sheets writes whole numbers as «4.0», and a date typed again as a real date. */
    private static function text(mixed $v): string
    {
        return match (true) {
            $v instanceof DateTimeInterface => $v->format('d/m/Y'),
            is_float($v) && floor($v) === $v => (string) (int) $v,
            default => trim((string) $v),
        };
    }

    private function rows(string $sheet, ?string $booking = null): array
    {
        if (! isset($this->sheets[$sheet])) {
            throw new RuntimeException('The workbook has no sheet «'.$sheet.'».');
        }

        return $booking === null ? $this->sheets[$sheet]
            : array_values(array_filter($this->sheets[$sheet], fn ($r) => $r['رقم الحجز'] === $booking));
    }

    /** The value of a map, or an error that names the word and where it stands. */
    private static function word(array $map, string $word, string $where): mixed
    {
        return $map[$word] ?? throw new RuntimeException('«'.$word.'» is not known in '.$where.'.');
    }

    /** The row of a table with this name; a name that is missing stops the load. */
    private static function named(string $class, string $name, string $where): Model
    {
        return $class::query()->where('name', $name)->first()
            ?? throw new RuntimeException('«'.$name.'» ('.$where.') is not in the workbook\'s lists.');
    }

    /** One cell of the first row that has this name, or null. */
    private function cell(string $sheet, string $name, string $column): ?string
    {
        foreach ($this->rows($sheet) as $r) {
            if ($r['الاسم'] === $name) {
                return $r[$column];
            }
        }

        return null;
    }

    /** A user of the workbook, found by the login number: the account may have another name on this machine. */
    private function user(string $name): User
    {
        return User::query()->where('phone', Phone::parse($this->cell('المستخدمون', $name, 'رقم الدخول')))->first()
            ?? throw new RuntimeException('«'.$name.'» is not in the sheet «المستخدمون».');
    }

    /** A SET-04 list item, made when it is missing. */
    private static function listed(string $class, string $name, array $values = []): Model
    {
        return $class::query()->where('name', $name)->first()
            ?? $class::create(['name' => $name, 'sort' => $class::nextSort(), 'is_active' => true, ...$values]);
    }

    private static function fils(string $amount): int
    {
        return (int) Money::parse($amount);
    }

    private static function yes(string $cell): bool
    {
        return $cell !== 'لا';
    }

    private static function clock(?CarbonImmutable $at): void
    {
        Carbon::setTestNow($at);
        CarbonImmutable::setTestNow($at);
    }

    /** The day n days from today at this hour, never after the real time of the load. */
    private function past(string $days, string $time = '12:00'): CarbonImmutable
    {
        $at = $this->now->addDays((int) $days)->setTimeFromTimeString($time);

        return $at->gt($this->now) ? $this->now : $at;
    }

    /* ---------- people and catalogue ---------- */

    private function users(array $r): bool
    {
        $phone = Phone::parse($r['رقم الدخول']);
        if (User::query()->where('phone', $phone)->exists()) {
            return false;
        }
        User::create([
            'name' => $r['الاسم'], 'phone' => $phone, 'password' => $this->password, 'role' => self::word(self::ROLES, $r['الدور'], 'المستخدمون'),
            'branch_id' => self::named(Branch::class, $r['الفرع'], 'المستخدمون')->id, 'is_active' => self::yes($r['نشط']),
        ]);

        return true;
    }

    private function customers(array $r): bool
    {
        $phone = Phone::parse($r['رقم الهاتف']);
        if (Customer::query()->where($phone ? ['phone' => $phone] : ['name' => $r['الاسم']])->exists()) {
            return false;
        }
        (new CustomersImport)->commit([$r['الاسم'], $r['رقم الهاتف'], $r['رقم واتساب'], $r['المنطقة'], $r['مصدر العميل'], $r['ملاحظات']]);

        return true;
    }

    private function freelancers(array $r): bool
    {
        $phone = Phone::parse($r['رقم واتساب']);
        if (Freelancer::query()->where('whatsapp', $phone)->exists()) {
            return false;
        }
        $fees = [];   // «طبالة: 25، عضو فرقة: 15»
        foreach (array_filter(array_map('trim', explode('،', $r['الأجر المعتاد']))) as $part) {
            [$role, $fee] = array_map('trim', explode(':', $part, 2)) + [1 => ''];
            $fees[self::listed(FreelancerRole::class, $role)->id] = ['usual_fee_fils' => $fee === '' ? null : self::fils($fee)];
        }
        Freelancer::create(['name' => $r['الاسم'], 'whatsapp' => $phone, 'notes' => $r['ملاحظات'] ?: null, 'is_active' => self::yes($r['نشط'])])
            ->roles()->sync($fees);

        return true;
    }

    private function suppliers(array $r): bool
    {
        if (Supplier::query()->where('name', $r['الاسم'])->exists()) {
            return false;
        }
        Supplier::create(['name' => $r['الاسم'], 'supplies' => $r['ما يورّده'] ?: null, 'phone' => Phone::parse($r['رقم الهاتف']),
            'whatsapp' => Phone::parse($r['رقم واتساب']), 'notes' => $r['ملاحظات'] ?: null]);

        return true;
    }

    /** @return array<int, int> branch id => fils, from the «السعر — {الفرع}» columns */
    private static function prices(array $r): array
    {
        $prices = [];
        foreach (Branch::query()->pluck('name', 'id') as $id => $name) {
            if (($r['السعر — '.$name] ?? '') !== '') {
                $prices[$id] = self::fils($r['السعر — '.$name]);
            }
        }

        return $prices;
    }

    /** Makes a catalogue row with its branch prices, unless one has this name. */
    private static function catalogue(string $class, array $r, array $values): ?Model
    {
        if ($class::query()->where('name', $r['الاسم بالعربية'])->exists()) {
            return null;
        }
        $row = $class::create(['name' => $r['الاسم بالعربية'], 'name_en' => $r['الاسم بالإنجليزية'] ?: null, ...$values]);
        $row->savePrices(self::prices($r));

        return $row;
    }

    private static function location(string $name): int
    {
        return array_search($name, StockLocation::choices(), true) ?: throw new RuntimeException('«'.$name.'» is not a stock location.');
    }

    private function items(array $r): bool
    {
        $item = self::catalogue(InventoryItem::class, $r, [
            'location_id' => self::location($r['الموقع']), 'quantity' => (int) $r['الكمية'], 'is_rentable' => self::yes($r['يُؤجَّر']), 'is_active' => true,
        ]);
        $item?->recordMovement((int) $r['الكمية'], InventoryMovement::OPENING, null);

        return $item !== null;
    }

    private function products(array $r): bool
    {
        $ready = $r['النوع'] === 'جاهز';
        $cost = $ready ? self::fils($r['التكلفة الافتتاحية']) : null;
        $product = self::catalogue(Product::class, $r, [
            'kind' => $ready ? ProductKind::Ready : ProductKind::MadeToOrder, 'location_id' => self::location($r['الموقع']),
            'quantity' => $ready ? (int) $r['الكمية'] : 0, 'opening_cost_fils' => $cost, 'avg_cost_fils' => $cost ?? 0, 'is_active' => true,
        ]);
        if ($product && $ready) {
            $product->recordMovement((int) $r['الكمية'], InventoryMovement::OPENING, null);
        }

        return $product !== null;
    }

    private function services(array $r): bool
    {
        return self::catalogue(Service::class, $r, ['is_active' => self::yes($r['نشط'])]) !== null;
    }

    private function koshas(array $r): bool
    {
        $kosha = self::catalogue(Kosha::class, $r, ['location_id' => self::location($r['الموقع'])]);
        $groups = [];   // «الثيمة: تراثي، عصري ؛ الورد: ورد أحمر»
        foreach (array_filter(array_map('trim', explode('؛', $r['الخيارات']))) as $part) {
            [$name, $values] = array_map('trim', explode(':', $part, 2)) + [1 => ''];
            $groups[] = [$name, array_values(array_filter(array_map('trim', explode('،', $values))))];
        }
        $kosha?->saveGroups($groups);

        return $kosha !== null;
    }

    private function packages(array $r): bool
    {
        $package = self::catalogue(Package::class, $r, ['booking_note' => $r['ملاحظة للحجز'] ?: null]);
        if (! $package) {
            return false;
        }
        $lines = [];   // «كوشة الذهبي × 1؛ زفة نسائية × 1»
        foreach (array_filter(array_map('trim', explode('؛', $r['المحتوى']))) as $part) {
            [$name, $qty] = array_map('trim', explode('×', $part, 2)) + [1 => '1'];
            foreach (Package::ITEM_TYPES as $type => [, $class]) {
                if ($item = $class::query()->where('name', $name)->first()) {
                    $lines[] = [$type, $item->id, (int) $qty];

                    continue 2;
                }
            }
            throw new RuntimeException('«'.$name.'» (الباقات) is not in the catalogue.');
        }
        $package->saveItems($lines);

        return true;
    }

    /* ---------- bookings ---------- */

    private function bookings(array $r): bool
    {
        $number = $r['الرقم'];
        if (Booking::withTrashed()->where('number', $number)->exists()) {
            return false;
        }
        $creator = $this->user($r['أنشأتها']);
        $keeper = $this->user($r['الموظفة المسؤولة']);
        $type = self::word(self::TYPES, $r['نوع الحجز'], $number);
        $status = $r['الحالة'];
        auth()->setUser($creator);

        $payments = $this->rows('الدفعات', $number);
        usort($payments, fn ($a, $b) => (int) $a['بعد كم يوم'] <=> (int) $b['بعد كم يوم']);
        self::clock($this->past((string) ($payments ? (int) $payments[0]['بعد كم يوم'] : min(-1, (int) $r['بعد كم يوم'] - 7)), '10:00'));

        $b = $this->booking($r, $type, $creator, $keeper);
        BookingLines::syncDraft($b, $this->lines($b), $creator, true);
        $this->lineStates($b);
        $this->team($b);
        if ($status === 'مسودة') {
            return true;
        }

        if ($type === BookingType::Henna || $type === BookingType::Sale) {   // these are never drafts: as BKG-04 and BKG-06 save them
            $b->forceFill(['status' => BookingStatus::Confirmed])->saveQuietly();
            ConfirmationEffects::apply($b->fresh(), $creator);
        } else {
            BookingConfirmation::confirm($b, $creator);
        }
        if ($type === BookingType::Henna) {
            HennaShare::refresh($creator->id, $b->event_date->toDateString());
        }
        foreach ($this->rows('البنود', $number) as $l) {
            if ($l['حالة البند'] === ProductStatus::Ready->label()) {
                $b->items()->where('line_type', LineType::Product->value)->where('name_snapshot', $l['الاسم'])->update(['product_status' => ProductStatus::Ready]);
            }
        }
        foreach ($b->assignments()->get() as $a) {
            if (self::yes($this->confirmed[$a->id] ?? '')) {
                BookingTeam::confirm($b, $a, $creator);
            }
        }

        foreach ($payments as $p) {
            $this->payment($b->fresh(), $p, $keeper);
        }
        $this->finish($b->fresh(), $status, $r, $keeper);

        return true;
    }

    /** @var array<int, string> assignment id => «أكّد الحضور» */
    private array $confirmed = [];

    private function booking(array $r, BookingType $type, User $creator, User $keeper): Booking
    {
        // a postponed booking with no date had one first: two weeks from today
        $day = $this->now->startOfDay()->addDays($r['بعد كم يوم'] === '' ? 14 : (int) $r['بعد كم يوم']);
        $from = $day->setTimeFromTimeString($r['من'] ?: '19:00');
        $to = $day->setTimeFromTimeString($r['إلى'] ?: '23:00');
        $customer = match (true) {
            $r['رقم العميل'] !== '' => Customer::query()->where('phone', Phone::parse($r['رقم العميل']))->firstOrFail(),
            $r['اسم العميل'] !== '' => self::named(Customer::class, $r['اسم العميل'], $r['الرقم']),
            default => null,
        };
        $times = match ($type) {
            BookingType::Rental => ['delivery_at' => $from, 'return_at' => $back = $this->now->startOfDay()->addDays((int) $r['يوم الإرجاع (تأجير)'])->setTimeFromTimeString($r['إلى'] ?: '12:00'),
                'starts_at' => $from, 'ends_at' => $back, 'delivery_method' => 'pickup'],
            BookingType::Sale => ['delivery_method' => 'pickup'],
            default => ['starts_at' => $from, 'ends_at' => $to->lte($from) ? $to->addDay() : $to],
        };

        $b = Booking::create([
            'number' => $r['الرقم'], 'type' => $type, 'status' => BookingStatus::Draft,
            'branch_id' => self::named(Branch::class, $r['الفرع'], $r['الرقم'])->id, 'customer_id' => $customer?->id,
            'event_type_id' => $r['نوع المناسبة'] !== '' ? self::listed(EventType::class, $r['نوع المناسبة'])->id : null,
            'event_date' => $day->toDateString(), 'venue' => $r['المكان'] ?: null,
            'final_price_fils' => self::fils($r['السعر النهائي']), 'final_price_edited' => true,
            'created_by' => $creator->id, 'responsible_user_id' => $keeper->id, ...$times,
        ]);
        $this->keepCounter($r['الرقم']);

        return $b;
    }

    /** The next booking made on the screens takes a number after the workbook's. */
    private function keepCounter(string $number): void
    {
        [, $year, $n] = explode('-', $number);
        DB::table('booking_number_counters')->insertOrIgnore(['year' => (int) $year, 'last_number' => 0]);
        DB::table('booking_number_counters')->where('year', (int) $year)->where('last_number', '<', (int) $n)->update(['last_number' => (int) $n]);
    }

    /** The rows of «البنود» as BKG-03 keeps them (BookingLines), a package with its contents under it. */
    private function lines(Booking $b): array
    {
        $rows = [];
        foreach ($this->rows('البنود', $b->number) as $l) {
            $row = ['uid' => BookingLines::uid(), 'id' => null, 'type' => BookingLines::EXTERNAL_PAYMENT, 'ref_id' => null, 'name' => $l['الاسم'],
                'qty' => max(1, (int) $l['الكمية']), 'unit' => self::fils($l['سعر الوحدة']), 'edited' => false, 'options' => $l['الخيارات'] ?: null,
                'note' => null, 'due' => null, 'parent' => null];
            if ($l['النوع'] === self::EXTERNAL_PAYMENT) {
                $rows[] = [...$row, 'payee' => $l['المورد أو المستفيد']];

                continue;
            }

            $type = self::word(self::LINES, $l['النوع'], $b->number);
            $row['type'] = $type->value;
            if ($type === LineType::ExternalItem) {
                $supplier = self::named(Supplier::class, $l['المورد أو المستفيد'], $b->number);
                $row += ['supplier' => $supplier->id, 'supplier_name' => $supplier->name, 'cost' => self::fils($l['التكلفة على المورد']),
                    'pickup' => $b->event_date->format('Y-m-d').' 12:00', 'back' => $b->event_date->addDay()->format('Y-m-d').' 12:00'];
            } elseif ($type !== LineType::OtherRequest) {
                $class = $type === LineType::Package ? Package::class : Package::ITEM_TYPES[$type->value][1];
                $item = self::named($class, $l['الاسم'], $b->number);
                $row['ref_id'] = $item->id;
                $row['due'] = $item instanceof Product && ! $item->isReady() ? $b->event_date->toDateString() : null;
            }
            $rows[] = $row;
            if ($type === LineType::Package) {
                foreach (Package::resolve($item->itemList()) as [$kind, $id, $qty, $content]) {
                    $rows[] = [...$row, 'uid' => BookingLines::uid(), 'type' => $kind, 'ref_id' => $id, 'name' => $content->name,
                        'qty' => $kind === LineType::Kosha->value ? 1 : $qty, 'unit' => 0, 'parent' => $row['uid']];
                }
            }
        }

        return $rows;
    }

    /** «حالة البند» of a supplier item; the state of a product is written after the confirmation. */
    private function lineStates(Booking $b): void
    {
        $done = ['مستلم من المورد' => 'received', 'مُرجَع للمورد' => 'returned'];
        foreach ($this->rows('البنود', $b->number) as $l) {
            if (isset($done[$l['حالة البند']])) {
                $b->items()->where('line_type', LineType::ExternalItem->value)->where('name_snapshot', $l['الاسم'])->update([
                    'supplier_return_status' => $done[$l['حالة البند']], 'supplier_confirmed_at' => now(), 'supplier_confirmed_by' => $b->created_by,
                ]);
            }
        }
    }

    private function team(Booking $b): void
    {
        foreach ($this->rows('فريق الحجوزات', $b->number) as $t) {
            $phone = $this->cell('الفري لانسرز', $t['الشخص'], 'رقم واتساب');
            $freelancer = $phone ? Freelancer::query()->where('whatsapp', Phone::parse($phone))->first() : null;
            $person = $freelancer ?? $this->user($t['الشخص']);
            $kind = $freelancer ? PersonType::Freelancer : PersonType::User;
            $a = BookingTeam::save($b, null, [
                'kind' => $kind->value, 'person_id' => $person->id, 'role' => $t['الدور'], 'amount' => $t['المبلغ'], 'note' => null,
                'color_id' => $t['لون اللباس'] !== '' ? self::listed(CostumeColor::class, $t['لون اللباس'], ['color' => self::COLORS[$t['لون اللباس']] ?? '#851934'])->id : null,
            ], auth()->user());
            $this->confirmed[$a->id] = $t['أكّد الحضور'];
            if ($t['الدور'] === BookingTransport::ROLE) {
                BookingTransport::set($b, TransportType::Driver, $kind->value.':'.$person->id, auth()->user());
                $b->refresh();
            }
        }
    }

    private function payment(Booking $b, array $p, User $by): void
    {
        $at = $this->past($p['بعد كم يوم']);
        self::clock($at);
        $amount = self::fils($p['المبلغ']);
        $method = self::word(self::METHODS, $p['الطريقة'], $b->number);
        $branch = self::named(Branch::class, $p['الفرع'], $b->number)->id;

        if ($p['النوع'] === 'تأمين') {
            $type = str_starts_with($p['البيان'], 'غير مسترد') ? SecurityType::NonRefundable : SecurityType::Refundable;
            SecurityDeposits::record($b, $amount, $type, $method, $branch, $at, $by, null);
            $entry = SecurityDeposits::current($b)->transaction_id;
        } elseif ($p['النوع'] === 'غرامة') {
            $fine = BookingFines::add($b, ['violation_type_id' => self::listed(ViolationType::class, $p['البيان'], ['default_amount_fils' => $amount])->id,
                'amount' => $amount, 'collection' => FineCollection::Now, 'method' => $method, 'branch_id' => $branch, 'note' => null], $by);
            $entry = $fine->payment->transaction_id;
        } else {
            [$payment] = PaymentRecorder::record($b->id, ['amount' => $amount, 'method' => $method, 'branch_id' => $branch, 'paid_at' => $at,
                'received_by' => $by->id, 'reference_no' => null, 'note' => null], $by);
            $entry = $payment->transaction_id;
        }

        $this->settle($entry, $p, $by);
    }

    /** An income with no booking (FIN-03), from the rows of «الدفعات» with no booking number. */
    private function standalone(array $p): bool
    {
        if ($p['رقم الحجز'] !== '' || Transaction::query()->where('kind', StandaloneEntries::KIND)->where('description', $p['البيان'])->exists()) {
            return false;
        }
        $branch = self::named(Branch::class, $p['الفرع'], 'الدفعات')->id;
        $by = User::query()->where('role', Role::EM->value)->where('is_active', true)->orderByRaw('branch_id = ? desc', [$branch])->orderBy('id')->firstOrFail();
        auth()->setUser($by);
        $at = $this->past($p['بعد كم يوم']);
        self::clock($at);
        $refusal = StandaloneEntries::save(['direction' => 'in', 'booking_id' => null, 'branch' => $branch, 'at' => $at, 'note' => null,
            'description' => $p['البيان'], 'amount' => self::fils($p['المبلغ']), 'method' => self::word(self::METHODS, $p['الطريقة'], 'الدفعات')->value], $by);
        if ($refusal) {
            throw new RuntimeException(msg($refusal[0], $refusal[1]));
        }
        $this->settle((int) Transaction::query()->where('kind', StandaloneEntries::KIND)->max('id'), $p, $by);

        return true;
    }

    /** «الحالة» of an entry: confirmed or cancelled as FIN-01 does. */
    private function settle(int $entry, array $p, User $by): void
    {
        $refusal = match ($p['الحالة']) {
            'مؤكد' => RevenueEntries::confirm($entry, $by),
            'ملغى' => RevenueEntries::cancel($entry, $p['البيان'] ?: 'إلغاء تجريبي', $by),
            default => null,
        };
        if ($refusal) {
            throw new RuntimeException($p['رقم الحجز'].': '.msg($refusal[0], $refusal[1]));
        }
    }

    /** From «مؤكد» to the state of the workbook, on the day it would have happened. */
    private function finish(Booking $b, string $status, array $r, User $by): void
    {
        $day = $r['بعد كم يوم'];
        if ($status === 'مُسلَّم' || $status === 'مُرجَع') {
            self::clock($this->past($day, $r['من']));
            $b->update(['status' => BookingStatus::Delivered]);
            $this->tasksDone($b, [WarehouseTaskType::Prep]);
        }
        if ($status === 'مُرجَع') {
            self::clock($this->past($r['يوم الإرجاع (تأجير)'], $r['إلى']));
            $b->update(['status' => BookingStatus::Returned]);
            $this->tasksDone($b, [WarehouseTaskType::Return]);
        }
        if ($status === 'منتهٍ') {
            self::clock($this->past((string) ((int) $day + 1), '11:00'));
            $this->tasksDone($b, [WarehouseTaskType::Prep, WarehouseTaskType::Return]);
            foreach ($this->rows('الدفعات', $b->number) as $p) {
                if ($p['النوع'] === 'تأمين' && str_ends_with($p['البيان'], 'رُدّ')) {
                    SecurityDeposits::refund($b, self::word(self::METHODS, $p['الطريقة'], $b->number), $b->branch_id, CarbonImmutable::now(AmmanTime::ZONE), $by, null);
                }
            }
            $b = $b->fresh();
            BookingCompletion::complete($b, (int) $b->version, $by);
        }
        if ($status === 'ملغى') {
            self::clock($this->now);
            BookingCancellation::cancel($b, (int) $b->version, 'طلب العميل', $by);
        }
        if ($status === 'مؤجل') {
            self::clock($this->now);
            BookingPostponement::postpone($b, (int) $b->version, null, null, $by);
        }
        $want = ['مُسلَّم' => BookingStatus::Delivered, 'مُرجَع' => BookingStatus::Returned, 'منتهٍ' => BookingStatus::Completed,
            'ملغى' => BookingStatus::Cancelled, 'مؤجل' => BookingStatus::Postponed, 'مؤكد' => BookingStatus::Confirmed];
        if ($b->fresh()->status !== self::word($want, $status, $b->number)) {
            throw new RuntimeException($b->number.' did not reach «'.$status.'».');
        }
    }

    /** The warehouse finished these tasks: with no photo, since the workbook has none. */
    private function tasksDone(Booking $b, array $types): void
    {
        $keeper = User::query()->where('role', Role::WH->value)->orderBy('id')->value('id');
        foreach ($b->warehouseTasks()->get() as $task) {
            if (in_array($task->type, $types, true)) {
                $task->update(['status' => $task->type === WarehouseTaskType::Prep ? WarehouseTaskStatus::Ready : WarehouseTaskStatus::Returned,
                    'confirmed_by' => $keeper, 'confirmed_at' => now()]);
            }
        }
    }
}
