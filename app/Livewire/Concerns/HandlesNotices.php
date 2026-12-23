<?php

namespace App\Livewire\Concerns;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Builder;

/** NTF-01 actions shared by the bell list and the full page (US-006). */
trait HandlesNotices
{
    protected function notices(): Builder
    {
        return Notification::query()->visibleTo(auth()->user());
    }

    /** NTF-01 #2: mark it read and open its screen; E-904 when it is gone. */
    public function openNotice(int $id): void
    {
        $notice = $this->notices()->find($id);

        if (! $notice) {
            $this->dispatch('dania-toast', text: msg('E-904'), kind: 'e', persist: false);

            return;
        }

        if (! $notice->read_at) {
            $notice->forceFill(['read_at' => now()])->save();
        }

        $this->redirect($notice->target(auth()->user()));
    }

    /** NTF-01 #3: the counter goes to 0; the notices stay in the list. */
    public function markAllRead(): void
    {
        $this->notices()->whereNull('read_at')->update(['read_at' => now()]);
    }
}
