<?php

namespace App\Livewire\Suppliers;

use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Concerns\TracksSupplierItems;
use App\Livewire\Concerns\WithList;
use App\Models\BookingItem;
use App\Models\Supplier;
use App\Support\AmmanTime;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\SupplierItems;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * INV-05 · المخزون الخارجي (US-028): the items rented from suppliers for every booking, to follow their pick-up, their return
 * and the supplier's confirmation (BR-068, BR-162). Items are only added in BKG-08. SA, AD and EM; WH has no access.
 * «الحالة» starts at everything not yet back with its supplier. The row actions are SupplierItems, shared with BKG-07.
 */
class ExternalStockPage extends Component
{
    use TracksSupplierItems;
    use WithList { listView as baseListView; }

    public const ROLES = [Role::SA, Role::AD, Role::EM];

    /** The badge of each state (prototype). */
    public const BADGE = [
        SupplierItems::ORDERED => 'st-pending', SupplierItems::RECEIVED => 'st-confirmed', SupplierItems::RETURNED => 'st-ok',
    ];

    /** Every request, the row actions and «تصدير» included (BR-004, NFR-08). */
    public function boot(): void
    {
        abort_unless(in_array(auth()->user()?->role, self::ROLES, true), 403);
    }

    public function mount(): void
    {
        // unless the screen kept other filters this session
        if (! session()->has($this->listSessionKey())) {
            $this->filters = ['st' => [SupplierItems::ORDERED, SupplierItems::RECEIVED]];
            $this->rememberList();
        }
    }

    protected function listName(): string
    {
        return 'المخزون الخارجي';
    }

    protected function listQuery(): Builder
    {
        return SupplierItems::query()
            ->leftJoin('suppliers', 'suppliers.id', '=', 'booking_items.supplier_id')
            ->select('booking_items.*')
            ->selectRaw('COALESCE(booking_items.cost_fils, 0) * booking_items.qty AS cost_total')
            // an item with no time comes after every other, as the prototype
            ->selectRaw("COALESCE(booking_items.supplier_receive_at, '9999-12-31') AS pickup_sort")
            ->selectRaw("COALESCE(booking_items.supplier_return_at, '9999-12-31') AS back_sort")
            ->with(['booking:id,number,status,list_at', 'supplier:id,name']);
    }

    protected function listColumns(): array
    {
        return [
            Column::make('supplier', 'المورد')->sortable('suppliers.name'),
            Column::make('item', 'الغرض'),
            Column::make('qty', 'الكمية'),
            Column::make('booking', 'الحجز')->sortable('bookings.list_at'),
            Column::make('cost', 'التكلفة')->sortable('cost_total'),
            Column::make('price', 'السعر على الزبون')->sortable('booking_items.total_fils'),
            Column::make('pickup', 'موعد الاستلام')->sortable('pickup_sort'),
            Column::make('back', 'موعد الإرجاع')->sortable('back_sort'),
            Column::make('status', 'الحالة'),
            Column::make('confirmed', 'تأكيد المورد'),
        ];
    }

    /** As the prototype: the booking takes two columns. */
    protected function listExportColumns(): array
    {
        return [
            Column::make('supplier', 'المورد')->value(fn (BookingItem $i) => $i->supplier?->name),
            Column::make('name_snapshot', 'الغرض'),
            Column::make('qty', 'الكمية')->number(),
            Column::make('number', 'رقم الحجز')->value(fn (BookingItem $i) => $i->booking->number),
            Column::make('date', 'تاريخ الحجز')->date()->value(fn (BookingItem $i) => $i->booking->list_at),
            Column::make('cost_total', 'التكلفة')->money(),
            Column::make('total_fils', 'السعر على الزبون')->money(),
            Column::make('pickup', 'موعد الاستلام')->value(fn (BookingItem $i) => self::moment($i->supplier_receive_at)),
            Column::make('back', 'موعد الإرجاع')->value(fn (BookingItem $i) => self::moment($i->supplier_return_at)),
            Column::make('status', 'الحالة')->value(fn (BookingItem $i) => BookingPage::EXTERNAL_STATUS[SupplierItems::status($i)]),
            Column::make('confirmed', 'تأكيد المورد')->value(fn (BookingItem $i) => $i->supplier_confirmed_at ? 'مؤكد' : 'غير مؤكد'),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['booking_items.name_snapshot', 'suppliers.name', 'bookings.number'];
    }

    protected function listFilters(): array
    {
        $day = fn (string $ymd) => CarbonImmutable::parse($ymd, AmmanTime::ZONE);

        return [
            Filter::multi('st', 'الحالة', BookingPage::EXTERNAL_STATUS)->using(fn (Builder $q, array $v) => SupplierItems::inStatus($q, $v)),
            Filter::multi('sup', 'المورد', Supplier::query()->orderBy('name')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('booking_items.supplier_id', $v)),
            Filter::period('per', 'الفترة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn (Builder $q, string $from) => $q->where('booking_items.supplier_receive_at', '>=', $day($from)))
                ->when($v['to'] ?? '', fn (Builder $q, string $to) => $q->where('booking_items.supplier_receive_at', '<', $day($to)->addDay()))),
            Filter::one('ok', 'تأكيد المورد', ['y' => 'مؤكد', 'n' => 'غير مؤكد'])
                ->using(fn (Builder $q, array $v) => reset($v) === 'y'
                    ? $q->whereNotNull('booking_items.supplier_confirmed_at') : $q->whereNull('booking_items.supplier_confirmed_at')),
            Filter::flag('late', 'متأخر', fn (Builder $q) => SupplierItems::late($q)),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['pickup', 'asc'];
    }

    /** With no supplier item at all, the empty text shows even under the filter the list starts with. */
    public function listView(): array
    {
        $view = $this->baseListView();
        if ($view['total'] === 0 && ! SupplierItems::query()->exists()) {
            $view['narrowed'] = false;
        }

        return $view;
    }

    protected function supplierItemMoved(): string
    {
        return 'S-505';
    }

    /** «19/06/2027 10:00 ص», or «—» with no time. */
    public static function moment(?CarbonInterface $at): string
    {
        return $at ? AmmanTime::dateTime($at) : '—';
    }

    public function render()
    {
        return view('livewire.suppliers.external-stock')
            ->layout('components.layouts.app', ['title' => 'المخزون الخارجي', 'screen' => 'INV-05']);
    }
}
