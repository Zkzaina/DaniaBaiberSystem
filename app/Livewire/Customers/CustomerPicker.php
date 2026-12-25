<?php

namespace App\Livewire\Customers;

use App\Enums\Role;
use App\Models\Customer;
use App\Support\ArabicText;
use App\Support\CustomerStats;
use App\Support\LoyaltyPoints;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * CMP-10 · اختيار العميل (US-019): search by name or number from 2 characters, up to 10 results (name, number,
 * bookings), «+ عميل جديد» opens CUS-02 in its short mode and comes back with the customer chosen, «بدون عميل»
 * leaves it empty. US-030 places it in the booking form: <livewire:customers.customer-picker wire:model="customer_id" />.
 * The credit and points line under the field (BR-195) comes with those balances (US-020/US-041, US-083).
 */
class CustomerPicker extends Component
{
    public const MIN = 2;

    public const LIMIT = 10;

    #[Modelable]
    public ?int $customerId = null;

    public string $q = '';

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    #[Computed]
    public function results(): Collection
    {
        $text = trim(mb_substr($this->q, 0, 100));
        if (mb_strlen($text) < self::MIN) {
            return new Collection;
        }

        $folded = ArabicText::normalize($text);
        $digits = ArabicText::digits($text);

        $customers = Customer::query()
            ->withCount('bookings')
            ->where(function ($q) use ($folded, $digits) {
                $q->where('name_search', 'like', ArabicText::contains($folded));
                if (strlen($digits) >= self::MIN) {
                    $q->orWhere('phone', 'like', ArabicText::contains($digits));
                }
            })
            ->orderBy('name')->orderBy('id')->limit(self::LIMIT)->get();

        // the credit and points shown in each result (BR-195): one points query for all of them
        $points = LoyaltyPoints::signedBalances($customers->pluck('id')->all());
        foreach ($customers as $c) {
            $c->setAttribute('credit', CustomerStats::credit($c));
            $c->setAttribute('points', $points[$c->id] ?? 0);
        }

        return $customers;
    }

    #[Computed]
    public function chosen(): ?Customer
    {
        return $this->customerId ? Customer::find($this->customerId) : null;
    }

    /** The line under the chosen customer (BR-195): «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ», only the parts that exist. */
    public function balanceLine(Customer $c): string
    {
        $parts = [];
        if (($credit = CustomerStats::credit($c)) > 0) {
            $parts[] = 'رصيد '.Money::number($credit).' د.أ';
        }
        if (($points = LoyaltyPoints::signedBalanceOf($c->id)) !== 0) {
            $parts[] = 'نقاط الولاء '.LoyaltyPoints::figure($points);
        }

        return implode(' · ', $parts);
    }

    public function choose(int $id): void
    {
        if (! Customer::whereKey($id)->exists()) {
            $this->dispatch('dania-toast', text: msg('E-904'), kind: 'e', persist: false);

            return;
        }
        $this->customerId = $id;
        $this->q = '';
        unset($this->chosen);
    }

    /** «بدون عميل» and «تغيير»: the field is empty again. */
    public function clear(): void
    {
        $this->customerId = null;
        unset($this->chosen);
    }

    /** «+ عميل جديد»: CUS-02 in its short mode, filled with the search text (sent along: it may not have reached the server yet). */
    public function newCustomer(?string $text = null): void
    {
        $this->dispatch('open-customer-form', short: true, text: mb_substr($text ?? $this->q, 0, 100), picker: $this->getId());
    }

    /** CUS-02 saved a customer for this picker. */
    #[On('customer-saved')]
    public function saved(int $id, ?string $picker = null): void
    {
        if ($picker === $this->getId()) {
            $this->choose($id);
        }
    }

    public function render()
    {
        return view('livewire.customers.customer-picker');
    }
}
