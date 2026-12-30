<?php

namespace App\Support\Imports;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Transaction;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\StandaloneEntries;
use Carbon\CarbonImmutable;

/** «إيراد مستقل» of FIN-03: each row is a pending entry of a box, confirmed in FIN-01 like any other. */
class IncomeImport extends EntriesImport
{
    public function label(): string
    {
        return 'الإيرادات المستقلة';
    }

    public function screen(): string
    {
        return 'FIN-01';
    }

    public function columns(): array
    {
        return ['البيان', 'المبلغ', 'طريقة الدفع', 'الصندوق', 'التاريخ', 'الوقت', 'رقم الحجز', 'ملاحظات'];
    }

    public function help(): array
    {
        return [
            ['البيان', 'إلزامي'],
            ['المبلغ', 'مبلغ أكبر من صفر'],
            ['طريقة الدفع', implode('، ', self::methods())],
            ['الصندوق', Branch::choices()->pluck('name')->implode('، ')],
            ['التاريخ', 'dd/mm/yyyy، اليوم أو قبله، ويوم صندوقه غير مسكّر'],
            ['الوقت', 'اختياري'],
            ['رقم الحجز', 'اختياري، مثل: DB-2026-0001'],
            ['بعد الاستيراد', 'تظهر «بانتظار التأكيد» في «الإيرادات»'],
        ];
    }

    public function rows(): iterable
    {
        $entries = Transaction::query()->where('kind', StandaloneEntries::KIND)->where('status', '!=', TransactionStatus::Cancelled)
            ->with(['branch', 'booking'])->orderBy('id');
        foreach ($entries->lazy(500) as $t) {
            yield [
                (string) $t->description, Money::forInput((int) $t->amount_fils), $t->method->label(), (string) $t->branch?->name,
                AmmanTime::date($t->tx_at), AmmanTime::time($t->tx_at->format('H:i')), (string) $t->booking?->number, '',
            ];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$text, $amount, $method, $branch, $date, $time, $booking, $note] = $row;
        $errors = self::checkCommon($text, $amount, $booking, $note, [0, 1, 6]);

        if (! self::method($method)) {
            $errors[] = [2, self::notOneOf($method, self::methods())];
        }
        $branchId = self::branchId($branch);
        if (! $branchId) {
            $errors[] = [3, self::notOneOf($branch, Branch::choices()->pluck('name')->all())];
        }
        if (! AmmanTime::parseDate($date)) {
            $errors[] = [4, msg($date === '' ? 'E-001' : 'E-005')];
        }
        if ($time !== '' && ! AmmanTime::parseTime($time)) {
            $errors[] = [5, msg('E-006')];
        }
        $at = self::at($date, $time);
        if ($at?->isFuture()) {
            $errors[] = [4, msg('E-116')];
        } elseif ($at && $branchId && CashClosing::isClosed($branchId, $at)) {
            $errors[] = [4, msg('E-401', ['الفرع' => Branch::find($branchId)->name])];
        }
        if ($errors) {
            return $errors;
        }

        $full = StandaloneEntries::text($text, $note);
        $fils = Money::parse(self::amount($amount));
        $key = implode('|', [$full, $fils, $method, $branchId, $at->toDateString(), $booking]);
        $same = isset($seen[$key]) || Transaction::query()->where('kind', StandaloneEntries::KIND)->where('status', '!=', TransactionStatus::Cancelled)
            ->where('description', $full)->where('amount_fils', $fils)->where('method', self::method($method))->where('branch_id', $branchId)
            ->whereDate('box_date', $at->toDateString())->where('booking_id', self::bookingId($booking))->exists();
        $seen[$key] = true;

        return $same ? [[0, msg('IMP-DUP')]] : [];
    }

    public function commit(array $row): void
    {
        [$text, $amount, $method, $branch, $date, $time, $booking, $note] = $row;

        $this->write([
            'direction' => 'in', 'description' => $text, 'note' => $note, 'amount' => (int) Money::parse(self::amount($amount)),
            'booking_id' => self::bookingId($booking), 'status' => 'paid', 'method' => self::method($method)->value,
            'branch' => self::branchId($branch), 'at' => self::at($date, $time),
        ]);
    }

    /** @return list<string> */
    private static function methods(): array
    {
        return array_map(fn (PaymentMethod $m) => $m->label(), StandaloneEntries::METHODS);
    }

    private static function method(string $cell): ?PaymentMethod
    {
        $i = self::byName(self::methods(), $cell);

        return $i === null ? null : StandaloneEntries::METHODS[$i];
    }

    private static function branchId(string $name): ?int
    {
        return self::byName(Branch::choices()->pluck('name', 'id')->all(), $name);
    }

    /** With no time: now for today, noon for an earlier day. */
    private static function at(string $date, string $time): ?CarbonImmutable
    {
        $day = AmmanTime::parseDate($date);
        if (! $day) {
            return null;
        }
        $now = CarbonImmutable::now(AmmanTime::ZONE);
        if ($time === '') {
            return $day->isSameDay($now) ? $now : $day->setTime(12, 0);
        }

        return AmmanTime::parseMoment($date, $time);
    }
}
