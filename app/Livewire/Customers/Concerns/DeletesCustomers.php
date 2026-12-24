<?php

namespace App\Livewire\Customers\Concerns;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Customer;
use Throwable;

/**
 * «حذف» a customer from CUS-01 «⋮» and from CUS-03 (US-020): SA and AD only (A-08), checked on the server;
 * refused with E-303 while she has a booking in any status, the trash included (gap log); else she goes to the
 * recycle bin (soft delete) with S-002, and the Audited trait writes the «حذف» line. C-002 is asked in the page.
 */
trait DeletesCustomers
{
    public function canDelete(): bool
    {
        return in_array(auth()->user()->role, [Role::SA, Role::AD], true);
    }

    /** True when the customer went to the recycle bin. */
    protected function deleteCustomer(int $id): bool
    {
        abort_unless($this->canDelete(), 403);

        $customer = Customer::find($id);
        if (! $customer) {
            $this->toast(msg('E-904'), 'e');

            return false;
        }

        if (Booking::withTrashed()->where('customer_id', $customer->id)->exists()) {
            $this->toast(msg('E-303'), 'e');

            return false;
        }

        try {
            $customer->delete();
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return false;
        }

        return true;
    }
}
