<?php

namespace App\Livewire\Bookings\Concerns;

use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\PersonType;
use App\Enums\SecurityType;
use App\Enums\TransportType;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Rules\Amount;
use App\Support\AmmanTime;
use App\Support\BookingConflicts;
use App\Support\BookingLineChanges;
use App\Support\BookingLines;
use App\Support\BookingTeam;
use App\Support\BookingTransport;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use App\Support\PaymentRecorder;
use App\Support\SecurityDeposits;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;

/**
 * What the booking forms share: BKG-03 (events), BKG-05 (rentals) and BKG-06 (sales) hold the same fields by the same numbers
 * (FSD): the lines with BKG-08 (13), the suggested and the final price (14, 15), the transport and its driver (18, 19), the
 * deposit (22–25) and the security deposit (26–28). A form that lacks one of them simply does not show it.
 */
trait WithBookingParts
{
    /** BKG-03 step 3: the team, as BKG-09 hands it back (id of the assignment when it exists, kind, person_id, role, amount, color_id, note). Saved with the booking. */
    public array $team = [];

    /** The BKG-09 window over the form: the row index being edited (null for a new one) and its values. */
    public ?array $teamWindow = null;

    /** BKG-03 field 18 «المواصلات» (none, driver, ride app) and field 19 «السائق» (the driver's key «freelancer:12» or «user:5»). Saved with the booking (US-037-c). */
    public string $transport_type = 'none';

    public string $transport_key = '';

    /** A freelancer chosen as driver whose BKG-09 window is open: the choice stays only when he is saved there. */
    public string $pending_driver = '';

    /** Step 2 (US-034-a): the lines in their order; a package line is followed by its contents («ضمن الباقة»). */
    public array $lines = [];

    /** BKG-08 open over the form: ['kind' => service|kosha, 'index' => int|null, 'prefill' => row] or null. */
    public ?array $lineWindow = null;

    /** «السعر النهائي» was typed by hand: then it no longer follows the suggested price (BR-034). */
    public bool $finalEdited = false;

    /** Field 15 «السعر النهائي» (US-036; follows the suggested price once US-034-a adds the lines). */
    public string $final_price = '';

    /** Fields 22–25: the deposit taken by «حفظ وتأكيد». Not saved with a draft. */
    public string $deposit = '';

    public string $pay_method = 'cash';

    public string $cash_branch_id = '';

    public string $reference_no = '';

    /** Fields 26–28 (US-038): the security deposit. A draft keeps it unrecorded (team decision 4); «حفظ وتأكيد» records it. */
    public bool $securityOpen = false;

    public string $security = '';

    public string $security_type = '';

    public string $security_method = 'cash';

    /** BKG-03 field 18: a type other than driver forgets the driver. */
    public function updatedTransportType(string $type): void
    {
        if ($type !== TransportType::Driver->value) {
            $this->transport_key = '';
            $this->pending_driver = '';
        }
    }

    /**
     * BKG-03 field 19: a user is added to the team as a driver at once (amount 0, N-27 on confirmation). A freelancer
     * opens BKG-09 with the role «سائق» and the usual fee; the choice stays only when he is saved there (review change).
     */
    public function updatedTransportKey(string $key): void
    {
        $parsed = BookingTransport::parseKey($key);
        if ($parsed === null || collect($this->team)->contains(fn (array $r) => self::rowKey($r) === $key && BookingTransport::isDriverRole($r['role'] ?? null))) {
            return;
        }

        if ($parsed['kind'] === PersonType::User->value) {
            $this->team[] = ['id' => null, 'kind' => $parsed['kind'], 'person_id' => $parsed['person_id'], 'role' => BookingTransport::ROLE, 'amount' => '0', 'color_id' => null, 'note' => ''];

            return;
        }

        $fee = BookingTransport::usualFee($parsed['kind'], $parsed['person_id']);
        $this->pending_driver = $key;
        $this->openTeam(null, ['id' => null, 'kind' => $parsed['kind'], 'person_id' => $parsed['person_id'], 'role' => BookingTransport::ROLE, 'amount' => $fee === null ? '' : Money::forInput($fee), 'color_id' => null, 'note' => '']);
    }

    /** The row's key «kind:id», as the transport field keeps it. */
    private static function rowKey(array $row): string
    {
        return $row['kind'].':'.(int) $row['person_id'];
    }

    /** BKG-03 #21 «+ تعيين شخص» (no index) and #22 «تعديل» on a row: BKG-09 over the form. */
    public function openTeam(?int $index = null, ?array $prefill = null): void
    {
        $this->teamWindow = [
            'index' => $index,
            'prefill' => $prefill ?? ($index !== null && isset($this->team[$index]) ? $this->team[$index] : []),
        ];
    }

    /** BKG-09 handed back a checked row: it stays with the form until the booking is saved. */
    #[On('team-row-saved')]
    public function saveTeamRow(array $row, ?int $index = null): void
    {
        $this->pending_driver = '';
        if ($index !== null && isset($this->team[$index])) {
            $this->team[$index] = $row;
        } else {
            $this->team[] = $row;
        }
        $this->teamWindow = null;
    }

    #[On('team-closed')]
    public function closeTeam(): void
    {
        $this->teamWindow = null;
        if ($this->pending_driver !== '') {
            $this->transport_key = '';
            $this->pending_driver = '';
        }
    }

    #[On('team-row-removed')]
    public function dropTeamRow(?int $index = null): void
    {
        if ($index !== null) {
            $this->removeTeamRow($index);
        }
        $this->teamWindow = null;
    }

    /** BKG-03 #23 «إزالة»: the row leaves the form; nothing is sent (the booking is a draft, BR-055). */
    public function removeTeamRow(int $index): void
    {
        if (isset($this->team[$index]) && self::rowKey($this->team[$index]) === $this->transport_key) {
            $this->transport_key = '';
        }
        unset($this->team[$index]);
        $this->team = array_values($this->team);
    }

    /** Field 23: cash, CliQ, bank, and «رصيد العميل» only when the customer has credit. «نقاط الولاء» when the customer's balance reaches the minimum (US-084). */
    public function payMethods(): array
    {
        $methods = [];
        foreach ([PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank] as $m) {
            $methods[$m->value] = $m->label();
        }
        if (($credit = PaymentRecorder::creditOf($this->customer_id)) > 0) {
            $methods[PaymentMethod::CustomerCredit->value] = PaymentMethod::CustomerCredit->label().' (المتاح '.Money::format($credit).')';
        }
        $customer = $this->customer_id ? (int) $this->customer_id : null;
        if (LoyaltyPoints::offered($customer)) {
            $methods[PaymentMethod::LoyaltyPoints->value] = LoyaltyPoints::methodLabel($customer);
        }

        return $methods;
    }

    public function showsBox(): bool
    {
        return PaymentMethod::tryFrom($this->pay_method)?->movesBox() ?? true;
    }

    public function showsReference(): bool
    {
        return in_array($this->pay_method, [PaymentMethod::Cliq->value, PaymentMethod::Bank->value], true);
    }

    /** Field 14 «السعر المقترح»: every line at its price (BR-034; team amounts and external payments are costs, A-36). */
    public function suggested(): int
    {
        return BookingLines::suggested($this->lines);
    }

    /** Under field 15: «أقل من المقترح بـ {س} د.أ» or «أعلى من المقترح بـ {س} د.أ»; null when equal or empty. */
    public function finalDiff(): ?string
    {
        if (trim($this->final_price) === '') {
            return null;
        }
        $diff = (int) (Money::parse($this->final_price) ?? 0) - $this->suggested();

        return $diff === 0 ? null : msg($diff < 0 ? 'PRICE-LOW' : 'PRICE-HIGH', ['س' => Money::number(abs($diff))]);
    }

    /** BKG-03 #18 «اعتماد السعر المقترح»: the final price is the suggested one again, and follows it. */
    public function acceptSuggested(): void
    {
        $this->finalEdited = false;
        $this->syncFinal();
    }

    /** Typed by hand: from now on the final price no longer follows the suggested price. */
    public function updatedFinalPrice(): void
    {
        $this->finalEdited = true;
    }

    /** Keeps the final price on the suggested price until it is typed by hand. */
    private function syncFinal(): void
    {
        if (! $this->finalEdited) {
            $suggested = $this->suggested();
            $this->final_price = $suggested > 0 ? Money::forInput($suggested) : '';
        }
    }

    /** BKG-03 #8 and #17 (after C-104): a package takes its contents with it; a content line goes alone. */
    public function removeLine(int $index): void
    {
        $row = $this->lines[$index] ?? null;
        if ($row === null) {
            return;
        }
        $this->lines = array_values(array_filter(
            $this->lines,
            fn (array $r) => $r['uid'] !== $row['uid'] && $r['parent'] !== $row['uid'],
        ));
        $this->syncFinal();
    }

    /** BKG-03 #9 «+ خدمة», #10 «+ كوشة» (no index) and #16 «تعديل» on a line (its index): BKG-08 over the form. */
    public function openLine(string $kind, ?int $index = null): void
    {
        if ($index !== null) {
            $kind = (string) ($this->lines[$index]['type'] ?? '');
        }
        if (! in_array($kind, $this->lineKinds(), true)) {
            return;
        }
        $this->lineWindow = [
            'kind' => $kind,
            'index' => $index,
            'prefill' => $index !== null ? $this->lines[$index] : [],
            'held' => $this->heldFor($index),
        ];
    }

    /** What the other lines hold, less what the saved booking has already taken out of stock (US-087): that is hers to use again. */
    private function heldFor(?int $index): array
    {
        $held = BookingLines::heldElsewhere($this->lines, $index !== null ? $this->lines[$index]['uid'] : null);
        foreach ($this->editing ? BookingLineChanges::held(Booking::query()->find($this->bookingId)) : [] as $key => $qty) {
            $held[$key] = ($held[$key] ?? 0) - $qty;
        }

        return $held;
    }

    /** BKG-08 handed back a checked row: a new line is added, a changed one keeps its id and its place. */
    #[On('line-saved')]
    public function saveLine(array $row, ?int $index = null): void
    {
        if ($index !== null && isset($this->lines[$index])) {
            $old = $this->lines[$index];
            $this->lines[$index] = [...$row, 'uid' => $old['uid'], 'id' => $old['id'], 'parent' => $old['parent']];
        } else {
            $this->lines[] = [...$row, 'uid' => BookingLines::uid(), 'id' => null, 'parent' => null];
        }
        $this->lineWindow = null;
        $this->syncFinal();
    }

    #[On('line-closed')]
    public function closeLine(): void
    {
        $this->lineWindow = null;
    }

    #[On('line-removed')]
    public function dropLine(?int $index = null): void
    {
        if ($index !== null) {
            $this->removeLine($index);
        }
        $this->lineWindow = null;
    }

    /** Field 1 after C-117 (or with no lines): the branch changes and the catalogue lines are re-priced at its prices. */
    public function changeBranch(string $id): void
    {
        $old = (int) $this->branch_id;
        $new = (int) $id;
        if ($new === 0 || $new === $old) {
            return;
        }
        $this->branch_id = (string) $new;
        if ($this->cash_branch_id === (string) $old) {
            $this->cash_branch_id = (string) $new;
        }
        $this->lines = BookingLines::reprice($this->lines, $new);
        $this->syncFinal();
    }

    /** W-101 for a kosha line at the event's time (BKG-03 #13): beside the line, never blocking. */
    private function clashFor(array $row): ?string
    {
        return BookingConflicts::warning(
            $row['type'],
            (int) $row['ref_id'],
            (string) $row['name'],
            (int) $row['qty'],
            $this->timing(),
            BookingLines::heldElsewhere($this->lines, $row['uid']),
            $this->bookingId,
        );
    }

    /** The box follows the booking's branch (field 24 default) until it is changed by hand. */
    public function updatingBranchId($value): void
    {
        if ($this->cash_branch_id === $this->branch_id) {
            $this->cash_branch_id = (string) $value;
        }
    }

    /** Fields 22–25; $required: «حفظ وتأكيد» needs the deposit (E-101), its method and box. */
    private function depositRules(bool $required): array
    {
        return [
            'deposit' => [$required ? 'required' : 'nullable', Amount::positive()],
            'pay_method' => [$required ? 'required' : 'nullable', 'in:'.implode(',', array_keys($this->payMethods()))],
            'cash_branch_id' => $required && $this->showsBox()
                ? ['required', 'in:'.$this->branches()->pluck('id')->implode(',')] : ['nullable'],
            'reference_no' => ['nullable', 'string', 'max:50'],
        ];
    }

    /** A draft's kept deposit opens in the form; a recorded one is changed in BKG-11, not here. */
    private function fillSecurity(Booking $b): void
    {
        $s = SecurityDeposits::current($b);
        if ($s && $s->transaction_id === null) {
            $this->security = Money::number((int) $s->amount_fils);
            $this->security_type = $s->type->value;
            $this->securityOpen = true;
        }
    }

    /** Fields 26–28: an amount needs a type (E-120); a confirmation also needs a box for the deposit (E-001). */
    private function checkSecurity(bool $confirm): void
    {
        if ((int) Money::parse($this->security) <= 0) {
            return;
        }
        if ($this->security_type === '') {
            $this->failField('security_type', msg('E-120'));
        }
        if ($confirm && $this->cash_branch_id === '') {
            $this->failField('cash_branch_id', msg('E-001'));
        }
    }

    private function securityRules(): array
    {
        return [
            'security' => ['nullable', Amount::positive()],
            'security_type' => ['nullable', 'in:'.implode(',', array_column(SecurityType::cases(), 'value'))],
            'security_method' => ['nullable', 'in:cash,cliq,bank'],
        ];
    }

    private function securityType(): ?SecurityType
    {
        return $this->security_type === '' ? null : SecurityType::from($this->security_type);
    }

    /** «حفظ وتأكيد»: the deposit is recorded in the same transaction as the booking and its «عربون» (team decision 4). */
    private function recordSecurity(Booking $b): void
    {
        $amount = (int) Money::parse($this->security);
        if ($amount <= 0) {
            SecurityDeposits::keepDraft($b, 0, null, null);

            return;
        }
        SecurityDeposits::record($b, $amount, $this->securityType(), PaymentMethod::from($this->security_method), (int) $this->cash_branch_id, CarbonImmutable::now(AmmanTime::ZONE), auth()->user(), null);
    }

    /** Fields 18–19 with the team already saved: the driver is the team row of that key (US-037-c). */
    private static function saveTransport(Booking $b, string $type, string $key): void
    {
        BookingTransport::set($b, TransportType::from($type), $type === TransportType::Driver->value && $key !== '' ? $key : null, auth()->user());
    }

    /** Field 19 (E-001): a driver chosen in field 18 must be on the team with the role «سائق». */
    private function checkTransport(): void
    {
        if ($this->transport_type !== TransportType::Driver->value) {
            return;
        }
        $onTeam = collect($this->team)->contains(fn (array $r) => self::rowKey($r) === $this->transport_key && BookingTransport::isDriverRole($r['role'] ?? null));
        if (! $onTeam) {
            $this->failField('transport_key', msg('E-001'));
        }
    }

    /** The saved transport and its driver, with his team row. */
    private function fillTransport(Booking $b): void
    {
        $this->team = BookingTeam::rowsOf($b);
        $this->transport_type = ($b->transport_type ?? TransportType::None)->value;
        $driver = BookingTransport::driverOf($b);
        $this->transport_key = $driver ? BookingTransport::keyOf($driver) : '';
    }

    /** BKG-05 and BKG-06 have no team list: the only person on the booking is its driver. */
    private function saveDriver(Booking $b): void
    {
        $driving = $this->transport_type === TransportType::Driver->value;
        $this->team = array_values(array_filter($this->team, fn (array $r) => $driving && self::rowKey($r) === $this->transport_key));
        BookingTeam::syncDraft($b, $this->team, auth()->user(), announce: false);   // ConfirmationEffects announces him, once
        self::saveTransport($b, $this->transport_type, $this->transport_key);
    }

    /** Fields 22–25 before saving: E-102 above $left, E-103 on her credit, E-401 on a closed box. */
    private function checkDeposit(int $left): void
    {
        $deposit = (int) Money::parse($this->deposit);
        if ($deposit > $left) {
            $this->failField('deposit', msg('E-102', ['المتبقي' => Money::number(max(0, $left))]));
        }
        if ($this->pay_method === PaymentMethod::CustomerCredit->value && $deposit > ($credit = PaymentRecorder::creditOf($this->customer_id))) {
            $this->failField('pay_method', msg('E-103', ['الرصيد' => Money::number($credit)]));
        }
        if ($this->showsBox() && CashClosing::isClosed((int) $this->cash_branch_id, CarbonImmutable::now(AmmanTime::ZONE))) {
            $this->failField('cash_branch_id', msg('E-401', ['الفرع' => Branch::find((int) $this->cash_branch_id)?->name]));
        }
    }

    /** «عربون»: PaymentRecorder writes the payment with its revenue entry and confirms the draft (BR-032). */
    private function recordDeposit(Booking $b): void
    {
        $method = PaymentMethod::from($this->pay_method);
        PaymentRecorder::record($b->id, [
            'amount' => (int) Money::parse($this->deposit),
            'method' => $method,
            'branch_id' => $method->movesBox() ? (int) $this->cash_branch_id : null,
            'paid_at' => CarbonImmutable::now(AmmanTime::ZONE),
            'received_by' => auth()->id(),
            'reference_no' => $this->showsReference() && $this->reference_no !== '' ? $this->reference_no : null,
            'note' => null,
        ], auth()->user());
    }

    /** The kinds of line the form takes (BK.GROUPS of the prototype). */
    protected function lineKinds(): array
    {
        return [LineType::Service->value, LineType::Kosha->value, LineType::InventoryItem->value, LineType::Product->value, LineType::ExternalItem->value, LineType::OtherRequest->value, BookingLines::EXTERNAL_PAYMENT];
    }

    /** «إزالة التأمين» (#26): the section closes and its fields are emptied. */
    public function removeSecurity(): void
    {
        $this->reset('securityOpen', 'security', 'security_type', 'security_method');
        $this->resetErrorBag(['security', 'security_type', 'security_method']);
    }

    private function failField(string $field, string $message): never
    {
        $this->dispatch('dania-invalid');
        throw ValidationException::withMessages([$field => $message]);
    }
}
