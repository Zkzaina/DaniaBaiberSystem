<?php

namespace App\Livewire\Notifications;

use App\Livewire\Concerns\HandlesNotices;
use App\Models\Notification;
use Livewire\Component;

/**
 * NTF-01 #1: the header bell with its unread counter and the list of the last 10 (US-006).
 * The counter refreshes every 60 seconds while the system is open (FSD NTF-01, AC-6).
 */
class Bell extends Component
{
    use HandlesNotices;

    public bool $open = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    /** In the bell list the prototype closes the list after «تعليم الكل كمقروء». */
    public function markAllInBell(): void
    {
        $this->markAllRead();
        $this->open = false;
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.notifications.bell', [
            'badge' => Notification::badge($user),
            'list' => $this->open ? $this->notices()->latest('created_at')->latest('id')->limit(Notification::BELL)->get() : collect(),
        ]);
    }
}
