<?php

namespace App\Livewire\Dashboards;

use App\Enums\Role;
use App\Support\ManagementCards;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One card of DSH-01 (US-062), loaded on its own (the page places it with `lazy`): the grey shape while it loads, and
 * its own E-900 with «إعادة المحاولة» when its figures cannot be read, without stopping the other cards.
 */
class ManagementCard extends Component
{
    /** One of ManagementCards::KEYS. */
    #[Locked]
    public string $card;

    /** «all» or a branch id, from the page's filter. */
    #[Locked]
    public string $branch = 'all';

    /** Every request, Livewire's included: only SA and AD. */
    public function boot(): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->role, [Role::SA, Role::AD], true), 403);
    }

    public function placeholder(): View
    {
        return view('livewire.dashboards.card-placeholder', ['title' => $this->title(), 'icon' => $this->icon()]);
    }

    public function render(): View
    {
        try {
            $data = ManagementCards::for($this->card, ManagementCards::scope($this->branch));
        } catch (\Throwable $e) {
            report($e);
            $data = null;
        }

        return view('livewire.dashboards.card', [
            'data' => $data,
            'title' => $this->title(),
            'icon' => $this->icon(),
            'key' => $this->card,
        ]);
    }

    /** The card's icon from the prototype's set; an alert when the key is not one of the ten. */
    private function icon(): string
    {
        return in_array($this->card, ManagementCards::KEYS, true) ? ManagementCards::icon($this->card) : 'alert';
    }

    /** The card's title, or the page's name when the card key is not one of the ten. */
    private function title(): string
    {
        return in_array($this->card, ManagementCards::KEYS, true) ? ManagementCards::title($this->card) : 'لوحة التحكم';
    }
}
