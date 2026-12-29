<?php

namespace App\Livewire\Warehouse;

use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Livewire\Warehouse\Concerns\ConfirmsWithPhotos;
use App\Models\Media;
use App\Models\Product;
use App\Models\Purchase;
use App\Support\Audit;
use App\Support\ShipmentReceipt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * WH-05 · استلام شحنة (US-059): the keeper checks a shipment outside the system, photographs it, adds a note and confirms
 * the receipt (BR-065). The photos, the note and the confirmation come from ConfirmsWithPhotos, the same as WH-02 and
 * WH-03. The shipment's lines show the name, the photo and the ordered quantity: never a price, a cost or a total (BR-004).
 */
class ShipmentPage extends Component
{
    use ConfirmsWithPhotos;

    #[Locked]
    public int $purchaseId;

    /** Every request, Livewire's included (NFR-08). */
    public function boot(): void
    {
        abort_unless(in_array(auth()->user()?->role, [Role::SA, Role::WH], true), 403);
    }

    /** A shipment that is not there says E-904; a cancelled or received one opens to read. */
    public function mount(string $purchase): void
    {
        $record = Purchase::query()->findOrFail($purchase);
        $this->purchaseId = $record->id;
        $this->openProof($record);
    }

    /* ---------- the photos, the note and the confirmation (ConfirmsWithPhotos) ---------- */

    protected function lockedRecord(): ?Purchase
    {
        return Purchase::query()->lockForUpdate()->find($this->purchaseId);
    }

    /** Cancelled: E-504 as written in the spec. Received meanwhile by someone else: E-905, the record changed. */
    protected function closed(Model $record): ?string
    {
        return match ($record->status) {
            PurchaseStatus::Awaiting => null,
            PurchaseStatus::Cancelled => 'E-504',
            default => 'E-905',
        };
    }

    protected function noteColumn(): string
    {
        return 'wh_note';
    }

    protected function photoCollection(): string
    {
        return Purchase::PHOTOS;
    }

    protected function logPhoto(string $action, Model $record, int $before, int $after): void
    {
        Audit::log($action, $record, [Audit::row((string) $record->number, $before.' صور', $after.' صور')]);
    }

    protected function confirmed(Model $record): void
    {
        ShipmentReceipt::receive($record, auth()->user());
    }

    protected function leave(): void
    {
        session()->flash('toast', ['text' => msg('S-503'), 'kind' => 's']);
        $this->redirectRoute('wh04');
    }

    /** The thumbnail of each product: its first photo, by the product id. */
    private function thumbs(Collection $productIds): Collection
    {
        return Media::query()
            ->where('owner_type', (new Product)->getMorphClass())
            ->whereIn('owner_id', $productIds)
            ->where('collection', Product::PHOTOS)
            ->orderBy('sort')->orderBy('id')
            ->get()
            ->groupBy('owner_id')
            ->map(fn (Collection $photos) => $photos->first());
    }

    public function render()
    {
        $purchase = Purchase::query()
            ->select(['id', 'number', 'supplier_id', 'expected_date', 'notes', 'status', 'wh_note', 'received_at', 'received_by'])
            ->with([
                'supplier:id,name',
                'receiver:id,name',
                'photos',
                'lines' => fn ($lines) => $lines->select(['id', 'purchase_id', 'product_id', 'qty', 'sort'])
                    ->with('product:id,name')->orderBy('sort')->orderBy('id'),
            ])
            ->findOrFail($this->purchaseId);
        $this->photos['photos'] = $purchase->photos->map(fn ($photo) => ['id' => $photo->id, 'tmp' => null])->values()->all();

        return view('livewire.warehouse.shipment', [
            'purchase' => $purchase,
            'live' => $purchase->status === PurchaseStatus::Awaiting,
            'thumbs' => $this->thumbs($purchase->lines->pluck('product_id')),
        ])->layout('components.layouts.app', ['title' => 'شحنة '.$purchase->number.' — '.($purchase->supplier?->name ?? '—'), 'screen' => 'WH-05']);
    }
}
