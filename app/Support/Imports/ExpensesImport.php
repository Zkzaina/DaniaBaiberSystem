<?php

namespace App\Support\Imports;

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Models\Payable;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\StandaloneEntries;

/**
 * «مصروف مستقل» of FIN-03, always «مستحق»: it is paid from FIN-02 («دفع المحدد»), so a file never takes money out of a
 * box. One with a booking number is a cost of that booking (A-67).
 */
class ExpensesImport extends EntriesImport
{
    public function label(): string
    {
        return 'المصاريف المستقلة';
    }

    public function screen(): string
    {
        return 'FIN-02';
    }

    public function columns(): array
    {
        return ['البيان', 'المبلغ', 'تاريخ الاستحقاق', 'رقم الحجز', 'ملاحظات'];
    }

    public function help(): array
    {
        return [
            ['البيان', 'إلزامي'],
            ['المبلغ', 'مبلغ أكبر من صفر'],
            ['تاريخ الاستحقاق', 'dd/mm/yyyy'],
            ['رقم الحجز', 'اختياري، مثل: DB-2026-0001'],
            ['بعد الاستيراد', 'تظهر «مستحق» في «المدفوعات»، والدفع من هناك'],
        ];
    }

    /** The standalone expenses still due with nothing paid: a paid one would come back as due. */
    public function rows(): iterable
    {
        $due = Payable::query()->where('type', PayableType::Standalone)->where('status', PayableStatus::Due)->where('paid_fils', 0)->orderBy('id');
        foreach ($due->lazy(500) as $p) {
            yield [(string) $p->description, Money::forInput((int) $p->amount_fils), $p->due_date ? AmmanTime::date($p->due_date) : '', '', ''];
        }
    }

    public function check(array $row, array &$seen): array
    {
        [$text, $amount, $due, $booking, $note] = $row;
        $errors = self::checkCommon($text, $amount, $booking, $note, [0, 1, 3]);
        $day = AmmanTime::parseDate($due);
        if (! $day) {
            $errors[] = [2, msg($due === '' ? 'E-001' : 'E-005')];
        }
        if ($errors) {
            return $errors;
        }

        $full = StandaloneEntries::text($text, $note);
        $fils = Money::parse(self::amount($amount));
        $key = implode('|', [$full, $fils, $day->toDateString(), $booking]);
        $same = isset($seen[$key]) || Payable::query()->whereIn('type', [PayableType::Standalone, PayableType::ExternalPayment])
            ->where('status', '!=', PayableStatus::Cancelled)->where('description', $full)->where('amount_fils', $fils)
            ->whereDate('due_date', $day->toDateString())->where('booking_id', self::bookingId($booking))->exists();
        $seen[$key] = true;

        return $same ? [[0, msg('IMP-DUP')]] : [];
    }

    public function commit(array $row): void
    {
        [$text, $amount, $due, $booking, $note] = $row;

        $this->write([
            'direction' => 'out', 'description' => $text, 'note' => $note, 'amount' => (int) Money::parse(self::amount($amount)),
            'booking_id' => self::bookingId($booking), 'status' => 'due', 'due_date' => AmmanTime::parseDate($due),
        ]);
    }
}
