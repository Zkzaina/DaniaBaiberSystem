<?php

namespace App\Livewire\Customers;

use App\Enums\Role;
use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Customers\Concerns\DeletesCustomers;
use App\Models\Booking;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Support\CustomerStats;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * CUS-03 · ملف العميل (US-020): the header card, the figures, and the tabs «الحجوزات», «سجل الرصيد», «التقييمات»
 * and «السجل» (SA and AD only). «سجل النقاط» and the points figure come with US-085 (BR-195).
 * SA, AD and EM; never WH (BR-004). «حذف» for SA and AD (A-08). A deleted customer shows E-904.
 */
class CustomerPage extends Component
{
    use DeletesCustomers, WithFormFeedback;

    public const TABS = ['bookings' => 'الحجوزات', 'credit' => 'سجل الرصيد', 'reviews' => 'التقييمات', 'log' => 'السجل'];

    #[Locked]
    public int $customerId;

    public string $tab = 'bookings';

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(int $customer): void
    {
        $this->customerId = $customer;
    }

    /** The tabs this user sees: «السجل» for SA and AD only (CMP-15). */
    public function tabs(): array
    {
        return $this->canDelete() ? self::TABS : array_diff_key(self::TABS, ['log' => true]);
    }

    public function show(string $tab): void
    {
        $this->tab = array_key_exists($tab, $this->tabs()) ? $tab : 'bookings';
    }

    /** «حذف» after C-002: to the recycle bin, then back to CUS-01 with S-002. */
    public function delete(): void
    {
        if ($this->deleteCustomer($this->customerId)) {
            session()->flash('toast', ['text' => msg('S-002'), 'kind' => 's']);
            $this->redirectRoute('cus01');
        }
    }

    /** CUS-02 saved: the header shows the change. */
    #[On('customer-saved')]
    public function refreshCustomer(): void {}

    public function render()
    {
        $customer = Customer::find($this->customerId);
        if (! array_key_exists($this->tab, $this->tabs())) {
            $this->tab = 'bookings';
        }

        $data = ['customer' => $customer];
        if ($customer) {
            $data['stats'] = CustomerStats::for($customer);
            $data['bookings'] = $this->tab === 'bookings' ? $this->bookings($customer) : collect();
            $data['credit'] = $this->tab === 'credit' ? $this->creditLines($customer) : [];
        }

        return view('livewire.customers.customer', $data)
            ->layout('components.layouts.app', ['title' => $customer?->displayName() ?? 'ملف العميل', 'screen' => 'CUS-03']);
    }

    /** «الحجوزات»: every booking of hers, newest first (no date first), with what remains on each. */
    private function bookings(Customer $customer)
    {
        $bookings = Booking::query()->where('customer_id', $customer->id)
            ->orderByRaw('starts_at IS NULL DESC')->orderByDesc('starts_at')->orderByDesc('id')->get();
        $paid = CustomerStats::paidByBooking($bookings->pluck('id')->all());

        return $bookings->each(fn (Booking $b) => $b->setAttribute('remaining_fils', max(0, (int) $b->final_price_fils - ($paid[$b->id] ?? 0))));
    }

    /** «سجل الرصيد»: newest first, each line with the balance after it. */
    private function creditLines(Customer $customer): array
    {
        $entries = CreditEntry::query()->with('booking:id,number')->where('customer_id', $customer->id)
            ->orderBy('created_at')->orderBy('id')->get();

        $lines = [];
        $balance = 0;
        foreach ($entries as $e) {
            $balance += $e->signedFils();
            $lines[] = ['entry' => $e, 'balance' => $balance];
        }

        return array_reverse($lines);
    }
}
