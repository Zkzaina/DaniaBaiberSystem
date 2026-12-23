{{-- NTF-01 · الإشعارات, the full page (US-006) --}}
<div>
    <div class="ph">
        <h2>الإشعارات</h2>
        <div class="bar">
            <div class="seg" role="group" aria-label="الفلتر">
                <button type="button" aria-pressed="{{ $unreadOnly ? 'false' : 'true' }}" wire:click="showOnly(false)" data-f="all">الكل</button>
                <button type="button" aria-pressed="{{ $unreadOnly ? 'true' : 'false' }}" wire:click="showOnly(true)" data-f="unread">غير المقروء</button>
            </div>
            @if ($unread)
                <button type="button" class="btn o sm" data-all wire:click="markAllRead"><x-icon name="check" /> تعليم الكل كمقروء</button>
            @endif
        </div>
    </div>

    @if (! $total)
        <x-state kind="empty" text="لا توجد إشعارات." />
    @elseif (! $count)
        <x-state kind="noresults">
            <button type="button" class="btn o" wire:click="showOnly(false)">مسح البحث والفلاتر</button>
        </x-state>
    @else
        <div class="card ntf-l" data-list>
            @foreach ($list as $n)
                @include('livewire.notifications.item')
            @endforeach
        </div>
        @if ($count > $list->count())
            <div class="pager"><button type="button" class="btn o" wire:click="loadMore" data-load-more>تحميل المزيد</button></div>
        @endif
    @endif
</div>
