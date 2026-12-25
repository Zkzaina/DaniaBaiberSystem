{{-- A list screen's frame, as the prototype's lists (FSD CMP-02 search and filters, CMP-03 paging):
     search box, «فلترة», chips of the applied filters with «×», «{العدد} نتيجة», then the screen's own
     table (computer) and cards (phone) in the slot, then the page numbers with 25/50/100 (computer) or
     «تحميل المزيد» (phone). Nothing at all: the screen's empty state (emptyTitle, emptyText, and its
     create button in the «empty» slot). Nothing matching: «لا توجد نتائج مطابقة.».
     :tools="false" leaves out the search, the filters and the count (WH-01, whose tabs show their numbers).
     For a Livewire component that uses App\Livewire\Concerns\WithList:
     <x-list :list="$this->listView()" placeholder="الاسم أو الرقم" empty-title="لا يوجد عملاء" empty-text="…"> … </x-list> --}}
@props(['list', 'placeholder' => 'بحث', 'emptyTitle' => null, 'emptyText' => null, 'noResultsText' => null, 'tools' => true])
@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $rows */
    $rows = $list['rows'];
    $last = $rows->lastPage();
    $current = $rows->currentPage();
    // all page numbers, shortened with «…» when there are many
    $pages = $last <= 9 ? range(1, $last) : array_values(array_unique(array_merge(
        [1, 2], range(max(1, $current - 2), min($last, $current + 2)), [$last - 1, $last])));
    sort($pages);
@endphp
<div {{ $attributes->class(['list']) }} data-list>
    @if ($tools)
    <div class="ltools">
        @if ($list['searchable'] || $list['filters'])
            <div class="row">
                @if ($list['searchable'])
                    <div class="sbox grow">
                        <x-icon name="search" />
                        <input wire:model.live.debounce.300ms="search" placeholder="{{ $placeholder }}" aria-label="بحث" data-q>
                        <button type="button" class="ib sm" wire:click="clearSearch" aria-label="مسح"><x-icon name="close" /></button>
                    </div>
                @endif
                @if ($list['filters'])
                    <button type="button" class="btn o" wire:click="openFilters" data-filters><x-icon name="filter" /> فلترة</button>
                @endif
            </div>
        @endif
        @if ($list['chips'])
            <div class="chips" data-chips>
                @foreach ($list['chips'] as $chip)
                    <span class="chip" wire:key="chip-{{ $chip['key'] }}-{{ $chip['value'] }}">{{ $chip['text'] }}<button type="button" class="x"
                        wire:click="removeFilter(@js($chip['key']), @js($chip['value']))" aria-label="إزالة">×</button></span>
                @endforeach
            </div>
        @endif
        <div class="rcrow"><div class="rc" data-count>{{ $list['total'] }} نتيجة</div></div>
    </div>
    @endif

    @if ($list['total'] === 0)
        @if ($list['narrowed'])
            <x-state kind="noresults" :text="$noResultsText">
                <button type="button" class="btn o" wire:click="clearSearchAndFilters">مسح البحث والفلاتر</button>
            </x-state>
        @else
            <x-state kind="empty" :title="$emptyTitle" :text="$emptyText">{{ $empty ?? '' }}</x-state>
        @endif
    @else
        {{ $slot }}

        <div class="pager pg-mob">
            @if ($list['shown'] < $list['total'])
                <button type="button" class="btn o" wire:click="loadMore" data-more>تحميل المزيد</button>
            @endif
        </div>
        <div class="pager pg-desk" aria-label="الصفحات">
            @if ($last > 1)
                @foreach ($pages as $i => $p)
                    @if ($i > 0 && $p - $pages[$i - 1] > 1)
                        <span class="gap" aria-hidden="true">…</span>
                    @endif
                    <button type="button" wire:click="gotoPage({{ $p }})" aria-current="{{ $p === $current ? 'true' : 'false' }}"
                            aria-label="صفحة {{ $p }}">{{ $p }}</button>
                @endforeach
            @endif
            @if ($list['paged'] ?? true)
                <select class="sel" wire:model.live="perPage" aria-label="عدد الصفوف" data-size>
                    @foreach ([25, 50, 100] as $size)
                        <option value="{{ $size }}">{{ $size }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    @endif

    {{-- «فلترة»: a drawer from the bottom on a phone, a side panel on a computer --}}
    @if ($list['filtersOpen'])
        <div class="ov sheet sidep" data-filter-panel x-data x-init="$el.querySelector('.mdl-h .ib').focus()"
             x-on:keydown.escape.window="$wire.closeFilters()" x-on:click.self="$wire.closeFilters()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="filters-title">
                <div class="mdl-h">
                    <h2 id="filters-title">فلترة</h2>
                    <button type="button" class="ib" wire:click="closeFilters" aria-label="إغلاق"><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    @foreach ($list['filters'] as $f)
                        @switch($f->type)
                            @case('multi')
                            @case('one')
                                <div class="f" role="group" aria-labelledby="flt-{{ $f->key }}">
                                    <div class="lbl" id="flt-{{ $f->key }}">{{ $f->label }}</div>
                                    <div class="chips">
                                        @foreach ($f->options as $value => $label)
                                            <label class="chip pick">
                                                <input type="{{ $f->type === 'one' ? 'radio' : 'checkbox' }}" wire:model="draft.{{ $f->key }}"
                                                       name="flt-{{ $f->key }}" value="{{ $value }}"> {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                @break
                            @case('text')
                                <x-field :name="'draft.'.$f->key" :label="$f->label">
                                    <input id="draft.{{ $f->key }}" class="in" wire:model="draft.{{ $f->key }}" maxlength="100">
                                </x-field>
                                @break
                            @case('flag')
                                <label class="check"><input type="checkbox" wire:model="draft.{{ $f->key }}"> {{ $f->label }}</label>
                                @break
                            @case('period')
                                <div class="lbl">{{ $f->label }}</div>
                                <div class="g2">
                                    <x-date :name="'draft.'.$f->key.'.from'" label="من" wire:model="draft.{{ $f->key }}.from" />
                                    <x-date :name="'draft.'.$f->key.'.to'" label="إلى" wire:model="draft.{{ $f->key }}.to" />
                                </div>
                                @break
                        @endswitch
                    @endforeach
                </div>
                <div class="mdl-f">
                    <button type="button" class="btn" wire:click="applyFilters" data-apply>تطبيق</button>
                    <button type="button" class="btn o" wire:click="clearFilters">مسح الكل</button>
                </div>
            </div>
        </div>
    @endif
</div>
