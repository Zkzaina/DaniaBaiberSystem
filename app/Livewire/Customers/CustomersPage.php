<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerSource;
use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Livewire\Customers\Concerns\DeletesCustomers;
use App\Support\AmmanTime;
use App\Support\CustomerStats;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * CUS-01 · العملاء (US-020): search by name, phone and WhatsApp number; filters; sort; pages; export (CMP-02, 03, 11).
 * The route lets SA, AD and EM in (WH never, BR-004). «حذف» is for SA and AD (A-08). No loyalty points here (BR-195).
 */
class CustomersPage extends Component
{
    use DeletesCustomers, WithList;

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    protected function listName(): string
    {
        return 'العملاء';
    }

    protected function listQuery(): Builder
    {
        return CustomerStats::query();
    }

    protected function listColumns(): array
    {
        return [
            Column::make('name', 'الاسم')->sortable('customers.name')->value(fn ($c) => $c->displayName()),
            Column::make('phone', 'الرقم')->value(fn ($c) => Phone::format($c->phone)),
            Column::make('area', 'المنطقة'),
            Column::make('source', 'المصدر')->value(fn ($c) => $c->source?->label()),
            Column::make('bookings_count', 'عدد الحجوزات')->number()->sortable(),
            Column::make('bookings_sum_fils', 'مجموع الحجوزات')->money()->sortable(),
            Column::make('credit_fils', 'الرصيد الدائن')->money()->sortable(),
            Column::make('last_booking_at', 'آخر حجز')->sortable()
                ->value(fn ($c) => $c->last_booking_at ? AmmanTime::date(CarbonImmutable::parse($c->last_booking_at, AmmanTime::ZONE)) : null),
        ];
    }

    /** CMP-11 «العملاء» adds the WhatsApp number, notes, date added and average rating. */
    protected function listExportColumns(): array
    {
        return [
            ...$this->listColumns(),
            Column::make('whatsapp', 'رقم واتساب')->exportOnly()->value(fn ($c) => Phone::format($c->whatsapp)),
            Column::make('notes', 'الملاحظات')->exportOnly(),
            Column::make('created_at', 'تاريخ الإضافة')->exportOnly()->value(fn ($c) => AmmanTime::date($c->created_at)),
            Column::make('rating', 'متوسط التقييم')->exportOnly()->value(fn ($c) => $c->rating === null ? null : (string) round((float) $c->rating, 1)),
        ];
    }

    protected function listSearchColumns(): array
    {
        return ['customers.name', 'customers.phone', 'customers.whatsapp'];
    }

    protected function listFilters(): array
    {
        return [
            Filter::multi('source', 'المصدر', CustomerSource::options())
                ->using(fn (Builder $q, array $v) => $q->whereIn('customers.source', $v)),
            Filter::text('area', 'المنطقة'),
            Filter::flag('credit', 'له رصيد دائن', fn (Builder $q) => CustomerStats::whereHasCredit($q)),
            Filter::flag('upcoming', 'له حجوزات قادمة', fn (Builder $q) => CustomerStats::whereHasUpcoming($q)),
            Filter::period('created_at', 'تاريخ الإضافة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn ($q, $from) => $q->where('customers.created_at', '>=', CarbonImmutable::parse($from, AmmanTime::ZONE)->startOfDay()))
                ->when($v['to'] ?? '', fn ($q, $to) => $q->where('customers.created_at', '<=', CarbonImmutable::parse($to, AmmanTime::ZONE)->endOfDay()))),
        ];
    }

    /** Last booking, newest first (gap log CUS-01). */
    protected function listDefaultSort(): array
    {
        return ['last_booking_at', 'desc'];
    }

    /** «⋮» → «حذف», after C-002 in the page. */
    public function delete(int $id): void
    {
        if ($this->deleteCustomer($id)) {
            $this->toast(msg('S-002'));
        }
    }

    /** CUS-02 saved: the list shows the change. */
    #[On('customer-saved')]
    public function refreshList(): void {}

    public function render()
    {
        return view('livewire.customers.customers')
            ->layout('components.layouts.app', ['title' => 'العملاء', 'screen' => 'CUS-01']);
    }
}
