{{-- SET-04 · القوائم المرجعية (US-009), as in the prototype: tabs, then one row per item that saves on its own. --}}
@php
    use App\Livewire\Settings\ReferenceListsPage as Page;
    $extra = Page::EXTRA[$tab] ?? null;
    $autoFill = ['' => 'لا شيء', 'venue' => 'المكان', 'time' => 'الوقت'];
@endphp
<div>
    @assets
        <script src="{{ asset('js/dania-sortable.js') }}?v={{ filemtime(public_path('js/dania-sortable.js')) }}"></script>
    @endassets

    <div class="ph"><h2>القوائم المرجعية</h2><div class="bar"><x-list.export /><x-list.import kind="lists" /></div></div>

    <div class="tabs" role="tablist">
        @foreach (Page::TABS as $key => [, $label])
            <button type="button" role="tab" aria-selected="{{ $key === $tab ? 'true' : 'false' }}" data-tab="{{ $key }}"
                    wire:click="showTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <section class="card fsec" role="tabpanel" aria-label="{{ Page::TABS[$tab][1] }}"
             x-data="{
                 setActive(id, on) {
                     if (on) return $wire.setActive(id, true);
                     Dania.confirm({ code: 'C-803', title: 'تعطيل', danger: true, vars: { 'الاسم': $wire.rows[id].name }, then: () => $wire.setActive(id, false) });
                 },
                 async remove(id) {
                     if (! await $wire.canDelete(id)) return;
                     Dania.confirm({ code: 'C-002', title: 'حذف', danger: true, vars: { 'الاسم': $wire.rows[id].name }, then: () => $wire.delete(id) });
                 },
             }">
        <div class="row" style="margin-bottom:8px">
            <span class="small muted grow">التعديل يُحفظ عند الخروج من الحقل. العنصر المعطّل لا يُختار في السجلات الجديدة ويبقى في السابقة.</span>
            <button type="button" class="btn sm" wire:click="add" data-add><x-icon name="plus" /> إضافة</button>
        </div>

        @if ($draft !== null)
            <div class="refrow" data-new wire:key="new-{{ $tab }}">
                <span class="drag" aria-hidden="true">⋮⋮</span>
                @include('livewire.settings.reference-row-fields', ['key' => 'draft', 'save' => null])
                <label class="check" style="min-height:0"><input type="checkbox" role="switch" checked disabled> نشط</label>
                <button type="button" class="ib" aria-label="حذف" wire:click="$set('draft', null)"><x-icon name="trash" /></button>
            </div>
        @endif

        <div data-rows x-data="daniaSortable(ids => $wire.reorder(ids))">
            @foreach ($rows as $id => $row)
                @php $on = $row['on']; @endphp
                <div @class(['refrow', 'off' => ! $on]) data-row="{{ $id }}" wire:key="row-{{ $tab }}-{{ $id }}">
                    <button type="button" class="drag" data-handle title="اسحب لإعادة الترتيب" aria-label="ترتيب {{ $row['name'] }}"
                            @disabled(count($rows) < 2)>⋮⋮</button>
                    @include('livewire.settings.reference-row-fields', ['key' => "rows.{$id}", 'save' => $id])
                    <label class="check" style="min-height:0">
                        {{-- keyed by the status, so the tick is redrawn after C-803 --}}
                        <input type="checkbox" role="switch" data-active @checked($on) wire:key="on-{{ $id }}-{{ (int) $on }}" x-on:click.prevent="setActive({{ $id }}, {{ $on ? 'false' : 'true' }})"> نشط
                    </label>
                    <button type="button" class="ib" data-del aria-label="حذف {{ $row['name'] }}" x-on:click="remove({{ $id }})"><x-icon name="trash" /></button>
                </div>
            @endforeach
        </div>

        @if (! $rows && $draft === null)
            <x-state kind="empty" text="لا توجد عناصر بعد." />
        @endif
    </section>
</div>
