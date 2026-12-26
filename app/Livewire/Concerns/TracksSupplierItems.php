<?php

namespace App\Livewire\Concerns;

use App\Exceptions\VersionConflict;
use App\Support\Refusal;
use App\Support\SupplierItems;

/**
 * The two actions on a supplier item, for every screen that shows one (US-028): INV-05 #3 to #5 and BKG-07 #25 and #26.
 * SupplierItems holds the rules; here is only what the user sees. The FSD gives each screen its own message after a change
 * of state (S-505 or S-001): supplierItemMoved(). Use with WithFormFeedback.
 */
trait TracksSupplierItems
{
    /** The code of the message shown once an item moved to its next state. */
    abstract protected function supplierItemMoved(): string;

    /** «مستلم من المورد» and «مُرجَع للمورد»: $to is the state the pressed button named. */
    public function moveSupplierItem(int $id, string $to): void
    {
        $this->onSupplierItem(fn () => SupplierItems::move($id, $to, auth()->user()), $this->supplierItemMoved());
    }

    /** «تأشير المورد مؤكداً» and «تأشير كمؤكد»: the item's supplier, for the whole booking (BR-162). */
    public function confirmSupplier(int $id): void
    {
        $this->onSupplierItem(fn () => SupplierItems::confirm($id, auth()->user()), 'S-119');
    }

    private function onSupplierItem(callable $write, string $saved): void
    {
        try {
            $write();
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0], $e->refusal[1]), 'e');

            return;
        }

        $this->toast(msg($saved));
    }
}
