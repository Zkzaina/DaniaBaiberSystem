<?php

namespace App\Livewire\Dashboards;

use App\Enums\Role;
use App\Models\Branch;
use App\Support\ManagementCards;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * DSH-01 · لوحة التحكم (US-062): the ten cards for the manager (AD) and the system administrator (SA), who see it
 * read-only. Each card loads on its own (ManagementCard, lazy), so one failing card does not stop the others. The
 * branch filter and «تحديث» load them again.
 */
class ManagementPage extends Component
{
    /** «all» or a branch id. */
    public string $branch = 'all';

    /** Changes on «تحديث» and on a new branch, so every card is loaded again. */
    public int $version = 0;

    /** Every request, Livewire's included: only SA and AD (E-903 for the rest, NFR-08). */
    public function boot(): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->role, [Role::SA, Role::AD], true), 403);
    }

    public function refresh(): void
    {
        $this->version++;
    }

    public function updatedBranch(): void
    {
        $this->version++;
    }

    public function render(): View
    {
        $branches = Branch::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get(['id', 'name']);

        return view('livewire.dashboards.management', [
            'branches' => $branches,
            'cards' => ManagementCards::KEYS,
        ])->layout('components.layouts.app', ['title' => 'لوحة التحكم', 'screen' => 'DSH-01']);
    }
}
