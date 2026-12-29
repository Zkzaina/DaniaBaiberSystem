{{-- NTF-01 #1 the bell and its list of the last 10 (US-006). Refreshes every 60 s (AC-6), and at once when this browser receives a
     notice (US-003, public/sw.js). --}}
<div class="bell-w" wire:poll.60s
     x-init="navigator.serviceWorker?.addEventListener('message', (e) => e.data === 'dania-notice' && $wire.$refresh())"
     x-on:click.outside="if ($wire.open) $wire.close()"
     x-on:keydown.escape.window="if ($wire.open) $wire.close()">
    <button type="button" class="ib" data-bell aria-label="الإشعارات" aria-haspopup="true" aria-expanded="{{ $open ? 'true' : 'false' }}" wire:click="toggle">
        <x-icon name="bell" />
        @if ($badge)
            <span class="cnt" data-count>{{ $badge }}</span>
        @endif
    </button>

    @if ($open)
        <div class="ndd card" data-bell-list>
            <div class="hd">
                <b>الإشعارات</b>
                @if ($badge)
                    <button type="button" class="btn sm g" data-all wire:click="markAllInBell">تعليم الكل كمقروء</button>
                @endif
            </div>
            <div class="ndd-l">
                @forelse ($list as $n)
                    @include('livewire.notifications.item')
                @empty
                    <p class="muted ndd-e" data-empty>لا توجد إشعارات.</p>
                @endforelse
            </div>
            <div class="ndd-f"><a class="btn o" href="{{ route('ntf01') }}" data-all-page>كل الإشعارات</a></div>
        </div>
    @endif
</div>
