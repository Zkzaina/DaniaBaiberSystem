<?php

namespace App\Support;

use App\Enums\LineType;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Models\Booking;

/**
 * A booking's profit (BR-084, BKG-07 #22 «التفاصيل»): final price + active fines − (team payables + external payments +
 * external stock cost + product cost + loyalty points used, BR-198). The security deposit stays outside (OQ-01, UC-14).
 * Built with US-048a from the data stored today: cancelled payables and cancelled payment entries do not count, and a
 * product line counts its cost_fils. US-034-b/d refine the product and external lines here, in one place.
 */
final class BookingProfit
{
    /** @return array{price: int, fines: int, team: int, extpay: int, ext: int, prod: int, pts: int, total: int} */
    public static function of(Booking $b): array
    {
        $payables = $b->payables()->where('status', '!=', PayableStatus::Cancelled->value)
            ->selectRaw('type, SUM(amount_fils) AS s')->groupBy('type')->pluck('s', 'type')->map(fn ($v) => (int) $v);
        $sum = fn (PayableType ...$types) => array_sum(array_map(fn (PayableType $t) => $payables[$t->value] ?? 0, $types));

        $out = [
            'price' => (int) $b->final_price_fils,
            'fines' => BookingBalance::activeFines($b),
            'team' => $sum(PayableType::Freelancer, PayableType::UserAssignment),
            // «مدفوع خارجي» (US-034-d): a line with no payable yet is a draft's cost and counts now; once the booking is
            // confirmed its payable is counted instead (the line then has payable_id), so nothing is counted twice.
            'extpay' => $sum(PayableType::ExternalPayment)
                + (int) $b->externalPayments()->whereNull('payable_id')->sum('amount_fils'),
            'ext' => $sum(PayableType::ExternalStock),
            'prod' => (int) $b->items()->where('line_type', LineType::Product->value)->sum('cost_fils'),
            'pts' => (int) $b->payments()->where('method', PaymentMethod::LoyaltyPoints->value)
                ->whereHas('transaction', fn ($t) => $t->where('status', '!=', TransactionStatus::Cancelled->value))->sum('amount_fils'),
        ];
        $out['total'] = $out['price'] + $out['fines'] - $out['team'] - $out['extpay'] - $out['ext'] - $out['prod'] - $out['pts'];

        return $out;
    }
}
