{{-- SUP-01 row «⋮» (US-031), as the prototype: «تعديل», «اتصال» and «واتساب» (with a number), «تعطيل» or «تفعيل», «حذف» (E-601 before C-002). --}}
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="إجراءات {{ $s->name }}" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $s->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        <button type="button" role="menuitem" data-edit x-on:click="open = false; Livewire.dispatch('open-supplier-form', { id: {{ $s->id }} })"><x-icon name="doc" /> تعديل</button>
        @if ($s->phone)
            <a role="menuitem" data-call href="{{ \App\Support\Phone::telHref($s->phone) }}"><x-icon name="phone" /> اتصال</a>
        @endif
        @if ($s->whatsapp || $s->phone)
            <a role="menuitem" data-wa href="{{ \App\Support\Phone::whatsappHref($s->whatsapp ?: $s->phone) }}" target="_blank" rel="noopener"><x-icon name="wa" /> واتساب</a>
        @endif
        @if ($s->is_active)
            <button type="button" role="menuitem" data-disable
                    x-on:click="open = false; Dania.confirm({ code: 'C-603', title: 'تعطيل المورد', danger: true, vars: { 'الاسم': @js($s->name) }, then: () => $wire.setActive({{ $s->id }}, false) })">
                <x-icon name="eyeoff" /> تعطيل</button>
        @else
            <button type="button" role="menuitem" data-enable x-on:click="open = false; $wire.setActive({{ $s->id }}, true)"><x-icon name="eye" /> تفعيل</button>
        @endif
        <button type="button" role="menuitem" class="danger" data-delete
                x-on:click="open = false; $wire.canDelete({{ $s->id }}).then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف مورد', danger: true, vars: { 'الاسم': @js($s->name) }, then: () => $wire.delete({{ $s->id }}) }))">
            <x-icon name="trash" /> حذف</button>
    </div>
</div>
