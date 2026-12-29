<?php

namespace App\Livewire\Documents;

use App\Enums\PaymentKind;
use App\Models\BookingPayment;
use App\Models\BookingSecurity;

/**
 * DOC-02 for a security deposit: the prototype gives every entry of a booking a receipt, «تأمين» too. A deposit is not a
 * booking payment (US-038), so it is shown as one that is never saved: «المدفوع حتى هذه الدفعة» and «المتبقي بعدها» stay
 * those of the booking's own payments at that moment. {payment} is the booking_security id.
 */
class SecurityReceiptPage extends ReceiptPage
{
    protected function findPayment(): ?BookingPayment
    {
        $deposit = BookingSecurity::query()->with(['transaction.branch', 'booking.customer', 'booking.eventType:id,name', 'booking.branch', 'recorder:id,name'])
            ->whereNotNull('transaction_id')->find($this->paymentId);
        if (! $deposit?->transaction) {
            return null;
        }

        $tx = $deposit->transaction;
        $p = new BookingPayment;
        $p->forceFill([
            'id' => PHP_INT_MAX,   // after every payment of the same minute
            'booking_id' => $deposit->booking_id, 'kind' => PaymentKind::Security, 'method' => $tx->method,
            'amount_fils' => (int) $deposit->amount_fils, 'paid_at' => $tx->tx_at, 'reference_no' => null,
        ]);
        $p->setAttribute('created_at', $tx->created_at);

        return $p->setRelation('transaction', $tx)->setRelation('booking', $deposit->booking)->setRelation('receiver', $deposit->recorder);
    }
}
