{{-- Catalogue and stock row «⋮» (CAT-01, CAT-03, CAT-05, INV-01, INV-03), as the prototype's shared list: «تعديل» and
     «نسخ» (catalogue only: pass $edit and $copy URLs), «+ أمر شراء» (products: pass $purchase), «تعطيل» (C-504) or «تفعيل», «حذف» (E-651 or E-501 before C-002). --}}
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="إجراءات {{ $row->name }}" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $row->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        @isset($edit)<a role="menuitem" data-edit href="{{ $edit }}"><x-icon name="doc" /> تعديل</a>@endisset
        @isset($copy)<a role="menuitem" data-copy href="{{ $copy }}"><x-icon name="copy" /> نسخ</a>@endisset
        @if (! empty($purchase))<a role="menuitem" data-purchase href="{{ $purchase }}"><x-icon name="ship" /> + أمر شراء</a>@endif
        @if ($row->is_active)
            <button type="button" role="menuitem" data-disable
                    x-on:click="open = false; Dania.confirm({ code: 'C-504', title: 'تعطيل', danger: true, vars: { 'الاسم': @js($row->name) }, then: () => $wire.setActive({{ $row->id }}, false) })">
                <x-icon name="eyeoff" /> تعطيل</button>
        @else
            <button type="button" role="menuitem" data-enable x-on:click="open = false; $wire.setActive({{ $row->id }}, true)"><x-icon name="eye" /> تفعيل</button>
        @endif
        <button type="button" role="menuitem" class="danger" data-delete
                x-on:click="open = false; $wire.canDelete({{ $row->id }}).then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف', danger: true, vars: { 'الاسم': @js($row->name) }, then: () => $wire.delete({{ $row->id }}) }))">
            <x-icon name="trash" /> حذف</button>
    </div>
</div>
