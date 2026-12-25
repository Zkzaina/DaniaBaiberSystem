<?php

namespace App\Livewire\Bookings;

use App\Enums\Role;
use App\Models\CostumeColor;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * «لون اللباس للمجموعة» (US-037-c, BKG-07 #33 and BKG-03 #24): the checked team members get one costume colour.
 * The window only checks its fields (E-001) and hands the choice to its page: BKG-07 saves it at once, BKG-03 puts it
 * on the unsaved rows.
 */
class GroupColour extends Component
{
    /** The team members to pick from: [id, name, role]. The id is the assignment (BKG-07) or the row (BKG-03). */
    #[Locked]
    public array $members = [];

    /** The members checked; all of them at the start. */
    public array $picked = [];

    public string $colorId = '';

    /** Checked on every request: the warehouse has no access (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $this->picked = array_map(fn (array $m) => (string) $m['id'], $this->members);
    }

    public function apply(): void
    {
        $this->resetErrorBag();
        $ids = array_values(array_map('intval', $this->picked));
        $bad = false;

        if ($this->colorId === '') {
            $this->addError('colorId', msg('E-001'));
            $bad = true;
        }
        if ($ids === []) {
            $this->addError('picked', msg('E-001'));
            $bad = true;
        }
        if ($bad) {
            $this->dispatch('dania-invalid');

            return;
        }

        $this->dispatch('group-colour-applied', ids: $ids, colorId: (int) $this->colorId);
    }

    public function close(): void
    {
        $this->dispatch('group-colour-closed');
    }

    public function render()
    {
        return view('livewire.bookings.group-colour', ['colors' => CostumeColor::choices()]);
    }
}
