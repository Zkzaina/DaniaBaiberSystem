<?php

namespace App\Livewire\Notifications;

use App\Livewire\Concerns\HandlesNotices;
use App\Models\Notification;
use Livewire\Component;

/**
 * NTF-01 · الإشعارات, the full page (US-006): newest first, «الكل / غير المقروء» kept for the session
 * (A-21), 25 at a time with «تحميل المزيد» (CMP-03), no export.
 */
class NotificationsPage extends Component
{
    use HandlesNotices;

    private const KEY = 'ntf01.unread';

    public bool $unreadOnly = false;

    public int $shown = Notification::PAGE;

    public function mount(): void
    {
        $this->unreadOnly = (bool) session(self::KEY, false);
    }

    public function showOnly(bool $unread): void
    {
        $this->unreadOnly = $unread;
        $this->shown = Notification::PAGE;
        session([self::KEY => $unread]);
    }

    public function loadMore(): void
    {
        $this->shown += Notification::PAGE;
    }

    public function render()
    {
        $all = $this->notices();
        $total = (clone $all)->count();
        $unread = (clone $all)->whereNull('read_at')->count();
        $list = (clone $all)->when($this->unreadOnly, fn ($q) => $q->whereNull('read_at'));
        $count = (clone $list)->count();

        return view('livewire.notifications.page', [
            'total' => $total,
            'unread' => $unread,
            'count' => $count,
            'list' => $list->latest('created_at')->latest('id')->limit($this->shown)->get(),
        ])->layout('components.layouts.app', ['title' => 'الإشعارات', 'screen' => 'NTF-01']);
    }
}
