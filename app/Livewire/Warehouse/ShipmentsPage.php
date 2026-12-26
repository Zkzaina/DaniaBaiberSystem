<?php

namespace App\Livewire\Warehouse;

use App\Enums\PurchaseStatus;
use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\Purchase;
use App\Support\AmmanTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * WH-04 · الشحنات الواردة (US-059): the purchase orders the warehouse waits for, as the shipments of the keeper. Two tabs,
 * «منتظرة» (by expected date, the late ones marked «متأخرة») and «مستلمة» (the last 30 days); a row opens WH-05.
 * No search, filter or export, and no price, line total or order total: the query reads the number, the supplier's
 * name, the count of lines, the expected date and the status only (BR-004, BR-065, A-77).
 */
class ShipmentsPage extends Component
{
    use WithList;

    public const ROLES = [Role::SA, Role::WH];

    public const TABS = ['awaiting' => 'منتظرة', 'received' => 'مستلمة'];

    public const NOTHING = [
        'awaiting' => 'لا توجد شحنات منتظرة.',
        'received' => 'لا توجد شحنات مستلمة في آخر 30 يوماً.',
    ];

    /** «مستلمة» goes back this many days. */
    private const RECEIVED_DAYS = 30;

    #[Locked]
    public string $tab = 'awaiting';

    /** Every request, Livewire's included (NFR-08). */
    public function boot(): void
    {
        abort_unless(in_array(auth()->user()?->role, self::ROLES, true), 403);
    }

    public function show(string $tab): void
    {
        if (isset(self::TABS[$tab])) {
            $this->tab = $tab;
            $this->restartList();
        }
    }

    /** Pulling the page down on a phone, «تحديث» on a computer. Drawing the page again reads the shipments again. */
    public function refresh(): void
    {
        $this->toast(msg('REFRESHED'));
    }

    /** The shipments of a tab. A cancelled order is in neither tab. */
    private function shipments(string $tab): Builder
    {
        $purchases = Purchase::query();

        return match ($tab) {
            'awaiting' => $purchases->where('purchases.status', PurchaseStatus::Awaiting->value),
            'received' => $purchases->where('purchases.status', PurchaseStatus::Received->value)
                ->where('purchases.received_at', '>=', CarbonImmutable::now(AmmanTime::ZONE)->startOfDay()->subDays(self::RECEIVED_DAYS)),
        };
    }

    /** @return array<string, int> the number beside each tab */
    #[Computed]
    public function counts(): array
    {
        return collect(self::TABS)->map(fn (string $label, string $tab) => $this->shipments($tab)->count())->all();
    }

    /* ---------- the list (CMP-03) ---------- */

    protected function listName(): string
    {
        return 'الشحنات الواردة';
    }

    /** Cards only: there is no table, so no columns. */
    protected function listColumns(): array
    {
        return [];
    }

    protected function listQuery(): Builder
    {
        return $this->shipments($this->tab)
            ->select(['purchases.id', 'purchases.number', 'purchases.supplier_id', 'purchases.expected_date', 'purchases.status'])
            ->with('supplier:id,name')
            ->withCount('lines');
    }

    /** By expected date, the oldest first; «مستلمة» by receipt, the newest first. */
    protected function filteredListQuery(): Builder
    {
        $shipments = $this->listQuery();

        return match ($this->tab) {
            'received' => $shipments->orderByDesc('purchases.received_at')->orderByDesc('purchases.id'),
            default => $shipments->orderBy('purchases.expected_date')->orderBy('purchases.id'),
        };
    }

    #[Computed]
    public function listTotal(): int
    {
        return $this->counts[$this->tab];
    }

    /** WH-04 has no «تصدير» (FSD), so the server refuses one too. */
    protected function canExport(): bool
    {
        return false;
    }

    public function render()
    {
        return view('livewire.warehouse.shipments')
            ->layout('components.layouts.app', ['title' => 'الشحنات الواردة', 'screen' => 'WH-04']);
    }
}
