<?php

namespace App\Livewire\Documents;

use App\Enums\Role;
use App\Enums\TransactionDirection;
use App\Enums\TransactionStatus;
use App\Livewire\Concerns\WithDocPage;
use App\Models\BookingPayment;
use App\Support\BookingBalance;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * DOC-02 · إيصال قبض (US-053): the receipt of one customer payment, half an A4 sheet (A-84), numbered as the payment's
 * revenue entry. From «إيصال» in BKG-07 «الدفعات» and FIN-01, and «طباعة الإيصال» after a payment (S-109).
 * SA, AD and EM; never WH (BR-004). A payment that is cancelled prints with «ملغى» across it; one still waiting to be
 * confirmed prints as usual. An outgoing movement («رد تأمين», an expense) has no receipt: E-904, like a missing one.
 */
class ReceiptPage extends Component
{
    use WithDocPage;

    #[Locked]
    public int $paymentId;

    private ?BookingPayment $payment = null;

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(int $payment): void
    {
        $this->paymentId = $payment;
    }

    protected function findPayment(): ?BookingPayment
    {
        return BookingPayment::query()
            ->with(['transaction', 'receiver:id,name', 'booking.customer', 'booking.eventType:id,name', 'booking.branch'])
            ->find($this->paymentId);
    }

    /** The payment with what its receipt shows, or null when there is no receipt for it. */
    private function payment(): ?BookingPayment
    {
        $this->payment ??= $this->findPayment();

        return $this->payment?->booking && $this->payment->transaction?->direction === TransactionDirection::In ? $this->payment : null;
    }

    protected function printDocument(): PrintDocument
    {
        $p = $this->payment();
        abort_if($p === null, 404);

        $b = $p->booking;
        $number = $p->transaction->number;
        $paid = BookingBalance::paidUpTo($p);

        return new PrintDocument(
            title: 'إيصال قبض '.$number,
            html: view('print.receipt', [
                'p' => $p,
                'b' => $b,
                'number' => $number,
                'paid' => $paid,
                'after' => max(0, BookingBalance::due($b) - $paid),
                'cancelled' => $p->transaction->status === TransactionStatus::Cancelled,
                'logo' => Printer::logo(),
            ])->render(),
            filename: $b->number.'-إيصال-'.$number,
            entity: $b,
            letterhead: false,
        );
    }

    protected function docAudit(): array
    {
        return ['receipt', $this->payment()->transaction->number];
    }

    public function render()
    {
        $doc = $this->payment() ? $this->printDocument() : null;

        return view('livewire.documents.receipt', ['sheet' => $doc ? app(Printer::class)->html($doc) : null])
            ->layout('components.layouts.app', ['title' => $doc->title ?? 'إيصال قبض', 'screen' => 'DOC-02']);
    }
}
