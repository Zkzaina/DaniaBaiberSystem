<?php

namespace App\Livewire\Documents;

use App\Enums\Role;
use App\Livewire\Concerns\WithDocPage;
use App\Models\Booking;
use App\Support\BookingContract;
use App\Support\ContractTerms;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * DOC-01 · معاينة العقد وطباعته (US-052): the contract of a booking on A4 pages, for every type and status (BR-070).
 * From «طباعة العقد» in BKG-07 (#9) and in the «⋮» of BKG-01 (#14). SA, AD and EM; never WH (BR-004).
 * What it shows is read by BookingContract, which never reads a cost, a payable, a supplier or a profit (BR-071).
 * With no terms to print, W-701 shows above the preview and is not printed. A missing or deleted booking: E-904.
 */
class ContractPage extends Component
{
    use WithDocPage;

    #[Locked]
    public int $bookingId;

    private ?Booking $booking = null;

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(int $booking): void
    {
        $this->bookingId = $booking;
    }

    private function booking(): ?Booking
    {
        return $this->booking ??= BookingContract::find($this->bookingId);
    }

    protected function printDocument(): PrintDocument
    {
        $b = $this->booking();
        abort_if($b === null, 404);

        return new PrintDocument(
            title: 'عقد الحجز '.$b->number,
            html: view('print.contract', [...BookingContract::data($b), 'logo' => Printer::logo()])->render(),
            filename: $b->number.'-عقد',
            entity: $b,
            letterhead: false,
        );
    }

    protected function docAudit(): array
    {
        return ['contract', $this->booking()->number];
    }

    public function render()
    {
        $b = $this->booking();
        $doc = $b ? $this->printDocument() : null;

        return view('livewire.documents.contract', [
            'sheet' => $doc ? app(Printer::class)->html($doc) : null,
            'warn' => $b && ContractTerms::isEmpty(ContractTerms::of($b)) ? msg('W-701') : null,
        ])->layout('components.layouts.app', ['title' => $doc->title ?? 'عقد الحجز', 'screen' => 'DOC-01']);
    }
}
