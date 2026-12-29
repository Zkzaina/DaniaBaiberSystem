<?php

namespace App\Livewire\Bookings;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Livewire\Bookings\Concerns\WithBookingParts;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Livewire\Concerns\WithVersion;
use App\Models\Booking;
use App\Models\BookingContractElement;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\ContractElement;
use App\Models\CostumeColor;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Freelancer;
use App\Models\Media;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Rules\Amount;
use App\Rules\DateField;
use App\Rules\TimeField;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\BookingBalance;
use App\Support\BookingChanges;
use App\Support\BookingDifference;
use App\Support\BookingLineChanges;
use App\Support\BookingLines;
use App\Support\BookingNumbers;
use App\Support\BookingTeam;
use App\Support\BookingTransport;
use App\Support\Money;
use App\Support\PaymentRecorder;
use App\Support\Refusal;
use App\Support\SecurityDeposits;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

/**
 * BKG-03 · نموذج حجز مناسبة (US-030), in create mode and in draft edit mode («تعديل مسودة (كالإنشاء)»).
 *
 * Built here: step 1 (fields 1–11), «عناصر الحفل» (field 16, #19, #20), the read-only creator and follower (20, 21),
 * the step indicator with «التالي»/«السابق» (format checks only) and «حفظ كمسودة» (#28, C-102, S-101), in step 4 and
 * in the header «⋮». US-036 added «السعر النهائي» (field 15), the deposit (fields 22–25), the summary (29) and
 * «حفظ وتأكيد» (#27, C-103, S-102). Lines and the suggested price (US-034-a…d), team (US-037-a) and the security
 * section (US-038) are added to the same form by those stories.
 *
 * On a phone the four steps show one at a time with a red dot on a step with an error; on a computer they are
 * sections of one page with a side index (FSD BKG-03 layout).
 */
class EventBookingForm extends Component
{
    use WithBookingParts, WithFormFeedback, WithPhotos, WithVersion;

    public const STEPS = [1 => 'الأساسيات', 2 => 'البنود والأسعار', 3 => 'الفريق', 4 => 'الدفع والمراجعة'];

    /** End time = start + 3 hours when the start is chosen (BKG-03 field 6). */
    public const DEFAULT_HOURS = 3;

    #[Locked]
    public ?int $bookingId = null;

    /** Where «×» goes back to (the previous screen). */
    #[Locked]
    public string $backUrl = '';

    public int $step = 1;

    public string $branch_id = '';

    public string $event_type_id = '';

    public ?int $customer_id = null;

    public string $event_date = '';

    public string $start = '';

    public string $end = '';

    /** «نعم، في اليوم التالي» to C-004 (A-22). */
    public bool $ends_next_day = false;

    public string $venue = '';

    public string $map_url = '';

    public string $address = '';

    public string $notes = '';

    /** @var list<array{id: int, value: string}> «عناصر الحفل» chosen, in order */
    public array $elements = [];

    /** BKG-03 #24 «لون اللباس للمجموعة»: the window over the form is open. */
    public bool $colouring = false;

    /** US-087: a confirmed or postponed booking is edited here. The team and the transport are read only; «حفظ التعديلات» saves the rest. */
    public bool $editing = false;

    /** US-087b: what the last saved change sends and moves, read after the commit (never sent from inside the transaction). */
    private array $changePlan = [];

    /** @var list<array{0: WarehouseTask, 1: string}> */
    private array $changeTasks = [];

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(?Booking $booking = null)
    {
        $this->backUrl = $this->previousUrl();

        if ($booking?->exists) {
            if (in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Completed], true)) {
                session()->flash('toast', ['text' => msg('E-118'), 'kind' => 'e']);

                return $this->redirectRoute('bkg07', $booking, navigate: false);
            }
            // Other booking types have their own forms; drafts (US-030) and confirmed or postponed events (US-087a) open here.
            // A postponed event with no date gets its date in BKG-13 first (US-040), so it does not open here.
            $withoutDate = $booking->status === BookingStatus::Postponed && $booking->postponed_without_date;
            if ($booking->type !== BookingType::Event || $withoutDate || ! in_array($booking->status, [BookingStatus::Draft, BookingStatus::Confirmed, BookingStatus::Postponed], true)) {
                return $this->redirectRoute('bkg07', $booking, navigate: false);
            }
            $this->editing = $booking->status !== BookingStatus::Draft;
            $this->fillFrom($booking);
            $this->fillSecurity($booking);
            // «حفظ وتأكيد» and the copy (BKG-17, US-044-a) open a new draft at step 4
            if ((int) request()->query('step') === 4) {
                $this->step = 4;
            }

            return null;
        }

        $this->branch_id = (string) (Branch::choices()->firstWhere('id', auth()->user()->branch_id)?->id ?? '');
        // BKG-02 opened from a calendar day (CAL-02): ?date=yyyy-mm-dd
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) request()->query('date'), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $this->event_date = $m[3].'/'.$m[2].'/'.$m[1];
        }
        // «+ حجز جديد» from a customer (CUS-01 «⋮», CUS-03)
        $customer = request()->query('customer');
        if (ctype_digit((string) $customer) && Customer::whereKey((int) $customer)->exists()) {
            $this->customer_id = (int) $customer;
        }
        $this->photos['photos'] = [];
        $this->cash_branch_id = $this->branch_id;

        return null;
    }

    private function previousUrl(): string
    {
        $prev = url()->previous();

        return $prev && $prev !== url()->current() && str_starts_with($prev, url('/')) ? $prev : route('bkg01');
    }

    private function fillFrom(Booking $b): void
    {
        $this->bookingId = $b->id;
        $this->keepVersion($b);
        $this->branch_id = (string) $b->branch_id;
        $this->event_type_id = (string) ($b->event_type_id ?? '');
        $this->customer_id = $b->customer_id;
        $this->event_date = $b->event_date ? AmmanTime::date($b->event_date) : '';
        $this->start = $b->starts_at ? AmmanTime::time($b->starts_at->format('H:i')) : '';
        $this->end = $b->ends_at ? AmmanTime::time($b->ends_at->format('H:i')) : '';
        $this->ends_next_day = $b->ends_at && $b->event_date && $b->ends_at->toDateString() > $b->event_date->toDateString();
        $this->venue = (string) $b->venue;
        $this->map_url = (string) $b->map_url;
        $this->address = (string) $b->address;
        $this->notes = (string) $b->notes;
        $this->elements = $b->contractElements->map(fn ($e) => ['id' => (int) $e->element_id, 'value' => (string) $e->value])->all();
        $this->final_price = (int) $b->final_price_fils > 0 ? Money::forInput((int) $b->final_price_fils) : '';
        $this->cash_branch_id = $this->branch_id;
        $this->team = BookingTeam::rowsOf($b);
        $this->transport_type = ($b->transport_type ?? TransportType::None)->value;
        $driver = BookingTransport::driverOf($b);
        $this->transport_key = $driver ? BookingTransport::keyOf($driver) : '';
        $this->lines = BookingLines::rowsOf($b);
        // a price that differs from the lines was agreed by hand, also when an older booking does not say so
        $this->finalEdited = (bool) $b->final_price_edited
            || ($this->editing && (int) $b->final_price_fils !== BookingLines::suggested($this->lines));
        $this->loadPhotos('photos', $b, Booking::PHOTOS);
    }

    /** «لون اللباس للمجموعة» (#24) on the rows: the chosen colour goes on the checked rows, saved with the booking. */
    public function openColour(): void
    {
        if (count($this->team) >= 2) {
            $this->colouring = true;
        }
    }

    #[On('group-colour-closed')]
    public function closeColour(): void
    {
        $this->colouring = false;
    }

    #[On('group-colour-applied')]
    public function applyColourRows(array $ids, int $colorId): void
    {
        $this->colouring = false;
        if (! CostumeColor::choices()->contains('id', $colorId)) {
            return;
        }
        foreach ($ids as $i) {
            if (isset($this->team[$i])) {
                $this->team[$i]['color_id'] = $colorId;
            }
        }
    }

    public function booking(): ?Booking
    {
        return $this->bookingId ? Booking::find($this->bookingId) : null;
    }

    /* ---------- pick lists ---------- */

    public function branches(): Collection
    {
        return Branch::choices($this->booking()?->branch_id);
    }

    public function eventTypes(): Collection
    {
        return EventType::choices($this->booking()?->event_type_id);
    }

    /** SET-04 «عناصر الحفل»: the active ones, plus those this booking already holds (A-58). */
    public function elementChoices(): Collection
    {
        $held = $this->booking()?->contractElements()->pluck('element_id')->all() ?? [];

        return ContractElement::choices()->concat(ContractElement::whereIn('id', $held)->where('is_active', false)->get())->keyBy('id');
    }

    /** Venue suggestions while typing: the venues used before (BKG-03 field 7). */
    public function venues(): Collection
    {
        return Booking::query()->whereNotNull('venue')->where('venue', '!=', '')
            ->orderByDesc('id')->limit(300)->pluck('venue')->unique()->take(50)->values();
    }

    /** The bottom bar and the summary: the final price, and what is left after the deposit entered. */
    public function totals(): array
    {
        $final = max(0, (int) Money::parse($this->final_price));
        $fines = ($b = $this->booking()) ? BookingBalance::activeFines($b) : 0;
        $paid = (int) ($this->booking()?->paid_fils ?? 0) + max(0, (int) Money::parse($this->deposit));

        return ['final' => $final, 'remaining' => max(0, $final + $fines - $paid)];
    }

    /** Field 29 «الملخص» (prototype): type, date and time, customer, lines and team counts. */
    public function summary(): array
    {
        $type = $this->event_type_id !== '' ? EventType::find((int) $this->event_type_id)?->name : null;
        $when = trim($this->event_date.' '.($this->start !== '' ? $this->start.($this->end !== '' ? ' – '.$this->end : '') : ''));

        return [
            'النوع' => BookingType::Event->label().($type ? ' · '.$type : ''),
            'التاريخ والوقت' => $when !== '' ? $when : '—',
            'العميل' => $this->customer_id ? (Customer::find($this->customer_id)?->name ?? '—') : 'بدون عميل',
            'عدد البنود' => (string) count($this->lines),
            'عدد المعيّنين' => (string) count($this->team),
        ];
    }

    /* ---------- BKG-03 step 2: the lines, the suggested and the final price (US-034-a) ---------- */

    /** The event's times as the form has them now (Amman local, the end on the next day after midnight, A-22); [] while incomplete. */
    public function timing(): array
    {
        $date = AmmanTime::parseDate($this->event_date);
        $start = AmmanTime::parseTime($this->start);
        $end = AmmanTime::parseTime($this->end);
        if (! $date || $start === null || $end === null) {
            return [];
        }
        $nextDay = $end <= $start && $this->ends_next_day;

        return [
            'date' => $date->toDateString(),
            'start' => $date->setTimeFromTimeString($start)->format('Y-m-d H:i:s'),
            'end' => $date->addDays($nextDay ? 1 : 0)->setTimeFromTimeString($end)->format('Y-m-d H:i:s'),
        ];
    }

    /** The booking date (Y-m-d) once field 4 is valid: the default delivery date of a made-to-order product (A-72). */
    public function bookingDate(): ?string
    {
        return AmmanTime::parseDate($this->event_date)?->toDateString();
    }

    /**
     * BKG-03 #7 «اختيار باقة» (after C-101 when lines exist): one package line at its branch price, and its contents under
     * it («ضمن الباقة», price 0). Lines already there stay. Inactive contents are left out (W-651), and the package's
     * booking note is copied to the notes.
     */
    public function addPackage(int $id): void
    {
        $pkg = Package::selectable()->whereKey($id)->first();
        if (! $pkg) {
            $this->toast(msg('E-904'), 'e', true);

            return;
        }

        $head = BookingLines::uid();
        $rows = [[
            'uid' => $head, 'id' => null, 'type' => LineType::Package->value, 'ref_id' => $pkg->id, 'name' => $pkg->name,
            'qty' => 1, 'unit' => (int) ($pkg->priceFor((int) $this->branch_id) ?? 0), 'edited' => false,
            'options' => null, 'note' => null, 'parent' => null,
        ]];
        foreach (Package::resolve($pkg->itemList()) as [$type, $refId, $qty, $item]) {
            if (! $item || ! $item->is_active || $item->trashed()) {
                continue;
            }
            $rows[] = [
                'uid' => BookingLines::uid(), 'id' => null, 'type' => $type, 'ref_id' => $refId, 'name' => $item->name,
                'qty' => $type === LineType::Kosha->value ? 1 : $qty, 'unit' => 0, 'edited' => false,
                'options' => null, 'note' => null, 'parent' => $head,
                'due' => $item instanceof Product && ! $item->isReady() ? BookingLines::defaultDue($item, $this->bookingDate()) : null,
            ];
        }
        $this->lines = [...$this->lines, ...$rows];

        $note = trim((string) $pkg->booking_note);
        if ($note !== '' && ! str_contains($this->notes, $note)) {
            $this->notes = trim($this->notes === '' ? $note : $this->notes."\n".$note);
        }
        if ($inactive = Package::inactiveNames($pkg->itemList())) {
            $this->toast(msg('W-651', ['الأسماء' => implode('، ', $inactive)]), 'w');
        }
        $this->syncFinal();
    }

    /** The lines as the form shows them: each package line with its contents under it. */
    private function lineTree(): array
    {
        $tree = [];
        $at = [];
        foreach ($this->lines as $i => $r) {
            if ($r['parent'] === null) {
                $at[$r['uid']] = count($tree);
                $tree[] = ['index' => $i, 'row' => $r, 'warning' => $this->clashFor($r), 'children' => []];
            }
        }
        foreach ($this->lines as $i => $r) {
            if ($r['parent'] !== null && isset($at[$r['parent']])) {
                $tree[$at[$r['parent']]]['children'][] = ['index' => $i, 'row' => $r, 'warning' => $this->clashFor($r)];
            }
        }

        return $tree;
    }

    /* ---------- live behaviour ---------- */

    /** Start chosen with no end: the end is start + 3 hours (and the next day after midnight). */
    public function updatedStart(): void
    {
        $start = AmmanTime::parseTime($this->start);
        if ($start === null || trim($this->end) !== '') {
            return;
        }
        $end = CarbonImmutable::createFromFormat('H:i', $start, AmmanTime::ZONE)->addHours(self::DEFAULT_HOURS)->format('H:i');
        $this->end = AmmanTime::time($end);
        $this->ends_next_day = $end <= $start;
    }

    public function updatedEnd(): void
    {
        $start = AmmanTime::parseTime($this->start);
        $end = AmmanTime::parseTime($this->end);
        if ($start !== null && $end !== null && $end > $start) {
            $this->ends_next_day = false;
        }
    }

    /** «+ عنصر» (#19): the element is added once (E-014). */
    public function addElement(int $id): void
    {
        if (in_array($id, array_column($this->elements, 'id'), true)) {
            $this->toast(msg('E-014'), 'e');

            return;
        }
        if (! $this->elementChoices()->has($id)) {
            $this->toast(msg('E-904'), 'e');

            return;
        }
        $this->elements[] = ['id' => $id, 'value' => ''];
    }

    /** «حذف» on an element (#20): it prints «لا ينطبق» again. */
    public function removeElement(int $index): void
    {
        unset($this->elements[$index]);
        $this->elements = array_values($this->elements);
    }

    /** «التالي» (#3): checks the format of the step's fields, not whether they are filled. */
    public function next(): void
    {
        $this->checkStep();
        $this->step = min(4, $this->step + 1);
    }

    public function previous(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    /** The step indicator (#2): to any step without losing the input; forward checks the current step first. */
    public function goStep(int $n): void
    {
        $n = max(1, min(4, $n));
        if ($n > $this->step) {
            $this->checkStep();
        }
        $this->step = $n;
    }

    /** The formats of the current step's fields (steps 3 and 4 have none here). */
    private function checkStep(): void
    {
        $this->resetErrorBag();
        if ($rules = $this->fieldRules($this->step, false)) {
            $this->validateForm($rules, $this->messages());
        }
    }

    /* ---------- rules ---------- */

    /** The steps whose fields have an error: their dot turns red. */
    public function stepsWithErrors(): array
    {
        $bad = [];
        foreach ($this->getErrorBag()->keys() as $key) {
            $bad[self::stepOf($key)] = true;
        }

        return array_keys($bad);
    }

    private static function stepOf(string $key): int
    {
        return match (true) {
            str_starts_with($key, 'elements'), $key === 'final_price' => 2,
            $key === 'transport_key' => 3,
            in_array($key, ['deposit', 'pay_method', 'cash_branch_id', 'reference_no'], true) => 4,
            default => 1,
        };
    }

    /**
     * $step null = steps 1 and 2 (the draft's fields); $required = the draft's required fields (branch, type, date: A-35).
     */
    private function fieldRules(?int $step = null, bool $required = true): array
    {
        $req = fn () => $required ? 'required' : 'nullable';
        $rules = [];

        if ($step === null || $step === 1) {
            $rules += [
                'branch_id' => [$req(), 'in:'.$this->branches()->pluck('id')->implode(',')],
                'event_type_id' => [$req(), 'in:'.$this->eventTypes()->pluck('id')->implode(',')],
                'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
                'event_date' => [$req(), new DateField],
                'start' => ['nullable', new TimeField],
                'end' => ['nullable', new TimeField, function ($a, $v, $fail) {
                    $s = AmmanTime::parseTime($this->start);
                    $e = AmmanTime::parseTime($v);
                    if ($s !== null && $e !== null && AmmanTime::checkEnd($s, $e, $this->ends_next_day)) {
                        $fail(msg('E-007'));
                    }
                }],
                'venue' => ['nullable', 'string', 'max:100'],
                'map_url' => ['nullable', 'string', 'max:500', 'regex:#^https://\S+$#'],
                'address' => ['nullable', 'string', 'max:300'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ];
        }

        if ($step === null || $step === 2) {
            $rules += [
                'elements' => ['array'],
                'elements.*.id' => ['required', 'integer', 'distinct', 'in:'.$this->elementChoices()->keys()->implode(',')],
                'elements.*.value' => ['nullable', 'string', 'max:300'],
                'final_price' => ['nullable', Amount::positive()],
            ];
        }

        if ($step === 4) {
            $rules += $this->depositRules(false);
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'branch_id.required' => msg('E-001'), 'event_type_id.required' => msg('E-001'), 'event_date.required' => msg('E-001'),
            'branch_id.in' => msg('E-001'), 'event_type_id.in' => msg('E-001'), 'customer_id.exists' => msg('E-904'),
            'venue.max' => msg('E-009', ['الحد' => 100]), 'address.max' => msg('E-009', ['الحد' => 300]),
            'notes.max' => msg('E-009', ['الحد' => 1000]), 'map_url.regex' => msg('E-017'), 'map_url.max' => msg('E-017'),
            'elements.*.id.distinct' => msg('E-014'), 'elements.*.id.in' => msg('E-904'),
            'elements.*.value.max' => msg('E-009', ['الحد' => 300]),
            'start.required' => msg('E-001'), 'end.required' => msg('E-001'), 'venue.required' => msg('E-001'),
            'final_price.required' => msg('E-001'), 'deposit.required' => msg('E-101'),
            'pay_method.required' => msg('E-001'), 'pay_method.in' => msg('E-001'),
            'cash_branch_id.required' => msg('E-001'), 'cash_branch_id.in' => msg('E-001'),
            'reference_no.max' => msg('E-009', ['الحد' => 50]),
        ];
    }

    private function trimInputs(): void
    {
        foreach (['venue', 'map_url', 'address', 'event_date', 'start', 'end', 'final_price', 'deposit', 'reference_no'] as $f) {
            $this->{$f} = trim($this->{$f});
        }
        $this->notes = trim($this->notes);
        foreach ($this->elements as $i => $e) {
            $this->elements[$i]['value'] = trim((string) $e['value']);
        }
    }

    /* ---------- «حفظ كمسودة» (#28) ---------- */

    /** Before C-102: checks branch, type and date only (A-35) and every format. */
    public function checkDraft(): bool
    {
        $this->trimInputs();
        $this->resetErrorBag();
        try {
            $this->validateForm($this->fieldRules() + $this->securityRules(), $this->messages());
            $this->checkTransport();
            $this->checkSecurity(false);
        } catch (ValidationException $e) {
            // on a phone, the first step with an error opens
            $this->step = self::stepOf((string) array_key_first($e->errors()));
            throw $e;
        }

        return true;
    }

    /** After C-102: saved as Draft with no message, task, payable or commission (A-25); then BKG-07 with S-101. */
    public function saveDraft()
    {
        if ($this->editing) {
            return null;   // a confirmed or postponed booking is saved with «حفظ التعديلات» (US-087a)
        }
        $this->checkDraft();
        if (! $this->bookingId && ! $this->once('saveDraft', $this->values())) {
            return null;
        }

        try {
            $booking = DB::transaction(function () {
                $creating = ! $this->bookingId;
                $b = $this->bookingId ? $this->update() : $this->create();
                if ($b) {
                    BookingTeam::syncDraft($b, $this->team, auth()->user());   // no message or payable on a draft (BR-033, BKG-09 #1)
                    self::saveTransport($b, $this->transport_type, $this->transport_key);
                    BookingLines::syncDraft($b, $this->lines, auth()->user(), $creating);
                    SecurityDeposits::keepDraft($b, (int) Money::parse($this->security), $this->securityType(), null);
                }

                return $b;
            });
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }
        if (! $booking) {
            return null;   // E-904 or E-905: the inputs stay
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-101', ['الرقم' => $booking->number]), 'kind' => 's']);

        return $this->redirectRoute('bkg07', $booking, navigate: false);
    }

    /* ---------- the security deposit (US-038, fields 26–28) ---------- */

    /* ---------- «حفظ وتأكيد» (#27) ---------- */

    /**
     * Before C-103: every confirmation field (FSD BKG-03 rule 1: branch, event type, date, start, end, venue, final
     * price, deposit), the deposit's method and box, then E-102 (deposit above the final price), E-103 (customer
     * credit) and E-401 (the box's day is closed). Returns the deposit as C-103 shows it.
     */
    public function checkConfirm(): string
    {
        $this->trimInputs();
        $this->resetErrorBag();
        try {
            $rules = $this->fieldRules() + $this->depositRules(true);
            foreach (['start', 'end', 'venue', 'final_price'] as $f) {
                $rules[$f] = ['required', ...array_values(array_filter($rules[$f], fn ($r) => $r !== 'nullable'))];
            }
            $this->validateForm($rules + $this->securityRules(), $this->messages());
            $this->checkTransport();
            $this->checkSecurity(true);

            $deposit = (int) Money::parse($this->deposit);
            $left = $this->totals()['final'] - (int) ($this->booking()?->paid_fils ?? 0);
            if ($deposit > $left) {
                $this->failField('deposit', msg('E-102', ['المتبقي' => Money::number(max(0, $left))]));
            }
            if ($this->pay_method === PaymentMethod::CustomerCredit->value && $deposit > ($credit = PaymentRecorder::creditOf($this->customer_id))) {
                $this->failField('pay_method', msg('E-103', ['الرصيد' => Money::number($credit)]));
            }
            if ($this->showsBox() && CashClosing::isClosed((int) $this->cash_branch_id, CarbonImmutable::now(AmmanTime::ZONE))) {
                $this->failField('cash_branch_id', msg('E-401', ['الفرع' => Branch::find((int) $this->cash_branch_id)?->name]));
            }
        } catch (ValidationException $e) {
            $this->step = self::stepOf((string) array_key_first($e->errors()));
            throw $e;
        }

        return Money::number($deposit);
    }

    /**
     * After C-103: the booking (new or the draft) and its «عربون» in one transaction; PaymentRecorder records the
     * payment with its revenue entry «بانتظار التأكيد» and confirms the booking through BookingConfirmation (6.1.1).
     * Then BKG-07 with S-102.
     */
    public function saveConfirm()
    {
        if ($this->editing) {
            return null;   // a confirmed or postponed booking is saved with «حفظ التعديلات» (US-087a)
        }
        $this->checkConfirm();
        $deposit = (int) Money::parse($this->deposit);
        $method = PaymentMethod::from($this->pay_method);
        if (! $this->once('saveConfirm', [...$this->values(), 'booking' => $this->bookingId, 'deposit' => $deposit, 'method' => $method->value])) {
            return null;
        }

        try {
            $booking = DB::transaction(function () use ($deposit, $method) {
                $creating = ! $this->bookingId;
                $booking = $this->bookingId ? $this->update() : $this->create();
                if (! $booking) {
                    return null;   // E-904 or E-905: the inputs stay
                }
                BookingTeam::syncDraft($booking, $this->team, auth()->user());   // the confirmation then sends N-02/N-27 and makes the payables
                self::saveTransport($booking, $this->transport_type, $this->transport_key);
                BookingLines::syncDraft($booking, $this->lines, auth()->user(), $creating);
                PaymentRecorder::record($booking->id, [
                    'amount' => $deposit,
                    'method' => $method,
                    'branch_id' => $method->movesBox() ? (int) $this->cash_branch_id : null,
                    'paid_at' => CarbonImmutable::now(AmmanTime::ZONE),
                    'received_by' => auth()->id(),
                    'reference_no' => $this->showsReference() && $this->reference_no !== '' ? $this->reference_no : null,
                    'note' => null,
                ], auth()->user());
                $this->recordSecurity($booking->fresh());

                return $booking->fresh();
            });
        } catch (ValidationException $e) {
            // a rule checked again on the locked row (another payment or a box closed meanwhile)
            $map = ['amount' => 'deposit', 'method' => 'pay_method', 'paid_date' => 'cash_branch_id'];
            $errors = [];
            foreach ($e->errors() as $key => $messages) {
                $errors[$map[$key] ?? $key] = $messages;
            }
            if (isset($errors['booking'])) {
                $this->toast($errors['booking'][0], 'e', true);
            }
            $this->step = self::stepOf((string) array_key_first($errors));
            $this->dispatch('dania-invalid');
            throw ValidationException::withMessages($errors);
        } catch (Refusal $e) {
            // E-401 or E-905 on the deposit: the booking and its deposit roll back together
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e', true);

            return null;
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }
        if (! $booking) {
            return null;
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-102', ['الرقم' => $booking->number]), 'kind' => 's']);

        return $this->redirectRoute('bkg07', $booking, navigate: false);
    }

    /** The columns, with the event start and end as full date-times (the end may be the next day, A-22). */
    private function values(): array
    {
        $date = AmmanTime::parseDate($this->event_date);
        $start = AmmanTime::parseTime($this->start);
        $end = AmmanTime::parseTime($this->end);
        $at = fn (?string $hm, bool $nextDay = false) => $date && $hm !== null
            ? $date->addDays($nextDay ? 1 : 0)->setTimeFromTimeString($hm) : null;
        $nextDay = $start !== null && $end !== null && $end <= $start && $this->ends_next_day;

        return [
            'branch_id' => (int) $this->branch_id,
            'event_type_id' => (int) $this->event_type_id,
            'customer_id' => $this->customer_id,
            'event_date' => $date?->toDateString(),
            'starts_at' => $at($start),
            'ends_at' => $at($end, $nextDay),
            'venue' => $this->venue === '' ? null : $this->venue,
            'map_url' => $this->map_url === '' ? null : $this->map_url,
            'address' => $this->address === '' ? null : $this->address,
            'notes' => $this->notes === '' ? null : $this->notes,
            'final_price_fils' => max(0, (int) Money::parse($this->final_price)),
            'final_price_edited' => $this->finalEdited,
        ];
    }

    private function elementsText(array $rows): string
    {
        $names = $this->elementChoices();

        return collect($rows)->map(fn ($e) => ($names[$e['id']]->name ?? $e['id']).($e['value'] !== '' ? ': '.$e['value'] : ''))
            ->implode('، ') ?: Audit::NONE;
    }

    private function create(): Booking
    {
        $user = auth()->user();
        $booking = new Booking([
            ...$this->values(),
            'number' => BookingNumbers::next(),
            'type' => BookingType::Event,
            'status' => BookingStatus::Draft,
            'created_by' => $user->id,            // «مثبّتة الحجز» (BR-039)
            'responsible_user_id' => $user->id,   // «المسؤولة عن المتابعة»
        ]);
        $extra = [];
        if ($this->elements) {
            $extra[] = Audit::row('عناصر الحفل', null, $this->elementsText($this->elements));
        }
        if ($this->lines) {
            $extra[] = Audit::row('البنود', null, BookingLines::itemsText($this->lines));
        }
        if ($count = count($this->photos['photos'] ?? [])) {
            $extra[] = Audit::row('الصور', null, $count.' صور');
        }
        $booking->extraAuditRows = $extra;
        $booking->save();

        $this->saveElements($booking);
        $this->savePhotos('photos', $booking, Booking::PHOTOS);

        return $booking;
    }

    private function update(): ?Booking
    {
        $b = Booking::lockForUpdate()->find($this->bookingId);
        if (! $b) {
            $this->toast(msg('E-904'), 'e', true);

            return null;
        }
        // a draft is edited as a draft; a confirmed or postponed event only through «حفظ التعديلات» (US-087a)
        $editable = $this->editing ? in_array($b->status, [BookingStatus::Confirmed, BookingStatus::Postponed], true) : $b->status === BookingStatus::Draft;
        if (! $editable) {
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        if ((int) $b->version !== $this->version) {   // before anything: the team and the lines are saved after the booking
            $this->toast(msg('E-905'), 'e', true);

            return null;
        }

        $values = $this->values();
        // US-087b: the change is worked out against the saved booking, before anything is written (review change)
        $plan = $this->editing ? BookingChanges::plan($b, $values, $this->lines) : null;
        $stock = $this->editing ? BookingLineChanges::reserve($b, $this->lines) : [];
        $b->fill($values);
        $b->withAuditRows([...$this->elementAndPhotoRows($b), ...($plan['audit'] ?? []), ...($this->editing ? BookingDifference::rows($b) : [])]);
        if (! $b->isDirty() && $b->extraAuditRows === []) {
            if (! $this->editing) {   // the team or the lines may change: another open copy of the draft must see it (E-905)
                Booking::query()->whereKey($b->id)->update(['version' => ++$this->version]);
                $b->setRawAttributes(array_merge($b->getAttributes(), ['version' => $this->version]), true);
            }

            return $b;   // nothing changed
        }
        if (! $this->saveVersioned($b)) {
            return null;
        }
        $this->saveElements($b);
        $this->savePhotos('photos', $b, Booking::PHOTOS);
        if ($plan !== null) {
            BookingDifference::move($b, auth()->user());   // paid above the new price: to her credit (BR-080)
            $this->changeTasks = BookingChanges::apply($b, $plan, $stock, auth()->user());
            $this->changePlan = $plan;
        }

        return $b;
    }

    /** The rows of the elements and the photos, which are kept outside the booking's own columns (US-087a). */
    private function elementAndPhotoRows(Booking $b): array
    {
        $rows = [];
        $before = $b->contractElements->map(fn ($e) => ['id' => (int) $e->element_id, 'value' => (string) $e->value])->all();
        if ($before !== array_values($this->elements)) {
            $rows[] = Audit::row('عناصر الحفل', $this->elementsText($before), $this->elementsText($this->elements));
        }
        $photosBefore = Media::of($b, Booking::PHOTOS)->pluck('id')->all();
        $photosAfter = array_column($this->photos['photos'] ?? [], 'id');
        if ($photosBefore !== $photosAfter) {
            $rows[] = Audit::row('الصور', count($photosBefore).' صور', count($this->photos['photos'] ?? []).' صور');
        }

        return $rows;
    }

    /** BKG-03 step 4 in edit mode (US-087a): the changes the save would write, the same rows as the audit trail. */
    public function changeRows(): array
    {
        $b = $this->booking();
        if (! $this->editing || $b === null) {
            return [];
        }

        $values = $this->values();

        return [...$b->previewChanges($values), ...BookingLines::changes($b, $this->lines), ...$this->elementAndPhotoRows($b), ...BookingDifference::rows((clone $b)->fill($values))];
    }

    /**
     * Before «حفظ التعديلات» (#29): the confirmation fields of BKG-03 rule 1 (no deposit, which a confirmed booking
     * already has), and E-021 with the first step that has an error opened.
     */
    /**
     * Before C-113 (JS, US-087b): the check of «حفظ التعديلات» (E-021, E-007 …). Returns the names C-113 lists: an empty list
     * when no message goes out, and null when the form is not ready.
     *
     * @return list<string>|null
     */
    public function checkChanges(): ?array
    {
        $b = $this->booking();
        if (! $this->editing || $b === null) {
            return null;
        }
        $this->trimInputs();
        $this->resetErrorBag();
        try {
            $rules = $this->fieldRules();
            foreach (['start', 'end', 'venue', 'final_price'] as $f) {
                $rules[$f] = ['required', ...array_values(array_filter($rules[$f], fn ($r) => $r !== 'nullable'))];
            }
            $this->validateForm($rules, $this->messages());
        } catch (ValidationException $e) {
            $this->step = self::stepOf((string) array_key_first($e->errors()));
            throw $e;
        }

        return BookingChanges::names(BookingChanges::plan($b, $this->values(), $this->lines));
    }

    /**
     * «حفظ التعديلات» (#29, US-087) for a confirmed or postponed event: the basics, the lines, the elements, the photos and
     * the final price are saved in one transaction under the version check (E-905). The status, the team and the transport
     * stay as they are. update() audits every changed field; the messages leave after the commit.
     * Then BKG-07 with S-103.
     */
    public function saveChanges()
    {
        if (! $this->editing) {
            return null;
        }
        $this->changePlan = [];
        $this->changeTasks = [];
        $this->checkChanges();

        $opened = $this->version;
        try {
            $booking = DB::transaction(fn () => $this->update());
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1] ?? []), 'e', true);   // E-109: nothing was written

            return null;
        } catch (Throwable $e) {
            $this->version = $opened;   // rolled back
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return null;
        }
        if (! $booking) {
            return null;   // E-904 or E-905: the inputs stay
        }
        // US-087b: the messages and the warehouse notices go out only now, after the commit
        if ($this->changePlan !== [] || $this->changeTasks !== []) {
            BookingChanges::notify($booking, $this->changePlan, $this->changeTasks);
        }

        $this->formSaved();
        session()->flash('toast', ['text' => msg('S-103', ['الرقم' => $booking->number]), 'kind' => 's']);

        return $this->redirectRoute('bkg07', $booking, navigate: false);
    }

    private function saveElements(Booking $booking): void
    {
        BookingContractElement::where('booking_id', $booking->id)->delete();
        foreach (array_values($this->elements) as $i => $e) {
            BookingContractElement::create([
                'booking_id' => $booking->id, 'element_id' => $e['id'],
                'value' => $e['value'] === '' ? null : $e['value'], 'sort' => $i + 1,
            ]);
        }
    }

    public function render()
    {
        $b = $this->booking();
        $title = $b ? 'تعديل الحجز '.$b->number : 'حجز مناسبة جديد';

        $teamRows = collect($this->team)->map(fn (array $r) => [
            'name' => (string) ($r['kind'] === PersonType::Freelancer->value ? Freelancer::withTrashed()->find($r['person_id'])?->name : User::find($r['person_id'])?->name),
            'role' => (string) $r['role'],
            'amount' => Money::format((int) (Money::parse((string) ($r['amount'] ?? '')) ?? 0)),
            'color' => (string) CostumeColor::find((int) ($r['color_id'] ?? 0))?->name,
            'note' => (string) ($r['note'] ?? ''),
        ])->all();
        $editing = $this->teamWindow['index'] ?? null;
        $teamOthers = collect($this->team)->reject(fn (array $r, int $i) => $i === $editing)
            ->map(fn (array $r) => ['kind' => $r['kind'], 'person_id' => (int) $r['person_id'], 'role' => (string) $r['role']])
            ->values()->all();

        $colourMembers = collect($this->team)->map(fn (array $r, int $i) => ['id' => $i, 'name' => $teamRows[$i]['name'], 'role' => (string) $r['role']])->values()->all();

        return view('livewire.bookings.event-booking-form', [
            'title' => $title,
            'transportOptions' => BookingTransport::options(),
            'transportTypes' => TransportType::cases(),
            'colourMembers' => $colourMembers,
            'lineTree' => $this->lineTree(),
            'suggested' => $this->suggested(),
            'finalDiff' => $this->finalDiff(),
            'differs' => trim($this->final_price) !== '' && (int) (Money::parse($this->final_price) ?? 0) !== $this->suggested(),
            'packages' => Package::selectable()->get(),
            'timing' => $this->timing(),
            'bookingDate' => $this->bookingDate(),
            'bookingId' => $this->bookingId,
            'teamRows' => $teamRows,
            'teamOthers' => $teamOthers,
            'creator' => $b?->creator?->name ?? auth()->user()->name,
            'follower' => $b?->responsible?->name ?? auth()->user()->name,
            'changes' => $this->changeRows(),
        ])->layout('components.layouts.app', ['title' => $title, 'screen' => 'BKG-03']);
    }
}
