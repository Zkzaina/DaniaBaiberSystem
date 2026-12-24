{{-- FRL-01 row «⋮» (US-021), as the prototype: «تعديل», «اتصال», «واتساب», «تعطيل» or «تفعيل», «حذف» (E-351 before C-002, as the prototype). --}}
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="إجراءات {{ $f->name }}" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $f->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        <button type="button" role="menuitem" data-edit x-on:click="open = false; Livewire.dispatch('open-freelancer-form', { id: {{ $f->id }} })"><x-icon name="doc" /> تعديل</button>
        <a role="menuitem" data-call href="{{ \App\Support\Phone::telHref($f->whatsapp) }}"><x-icon name="phone" /> اتصال</a>
        <a role="menuitem" data-wa href="{{ \App\Support\Phone::whatsappHref($f->whatsapp) }}" target="_blank" rel="noopener"><x-icon name="wa" /> واتساب</a>
        @if ($f->is_active)
            <button type="button" role="menuitem" data-disable
                    x-on:click="open = false; Dania.confirm({ code: 'C-351', title: 'تعطيل', vars: { 'الاسم': @js($f->name), 'العدد': {{ $f->upcomingCount() }} }, then: () => $wire.setActive({{ $f->id }}, false) })">
                <x-icon name="lock" /> تعطيل</button>
        @else
            <button type="button" role="menuitem" data-enable x-on:click="open = false; $wire.setActive({{ $f->id }}, true)"><x-icon name="check" /> تفعيل</button>
        @endif
        <button type="button" role="menuitem" class="danger" data-delete
                x-on:click="open = false; $wire.canDelete({{ $f->id }}).then(ok => ok && Dania.confirm({ code: 'C-002', title: 'حذف فري لانسر', danger: true, vars: { 'الاسم': @js($f->name) }, then: () => $wire.delete({{ $f->id }}) }))">
            <x-icon name="trash" /> حذف</button>
    </div>
</div>
