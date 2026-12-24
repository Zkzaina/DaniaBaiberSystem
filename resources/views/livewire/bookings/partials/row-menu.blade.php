{{-- BKG-01 row «⋮» (US-049), as the prototype's SCR.rowMenu: «عرض», «تعديل» (editable statuses), «التنظيمات» (event, not
     cancelled), «طباعة العقد», «نسخ», «اتصال بالعميل» and «واتساب العميل» (a customer with a number). Items owned by later
     stories open «قيد البناء». --}}
@php
    $edit = \App\Livewire\Bookings\BookingsPage::editUrl($b);
    $phone = $b->customer?->phone;
@endphp
<div class="rmenu-w" x-data="{ open: false, top: 0, left: 0,
        toggle() { const r = $refs.btn.getBoundingClientRect(); this.top = r.bottom + 4; this.left = Math.max(8, Math.min(r.left, innerWidth - 228)); this.open = ! this.open; } }"
     x-on:keydown.escape="open = false" x-on:click.outside="open = false" x-on:scroll.window="open = false" x-on:resize.window="open = false">
    <button type="button" class="ib kebab" aria-label="إجراءات {{ $b->number }}" aria-haspopup="menu" :aria-expanded="open" x-ref="btn" x-on:click="toggle()" data-kebab="{{ $b->id }}">
        <x-icon name="more" />
    </button>
    <div class="rmenu card" role="menu" x-show="open" x-cloak x-bind:style="`top:${top}px;left:${left}px`">
        <a role="menuitem" data-view href="{{ route('bkg07', $b->id) }}"><x-icon name="eye" /> عرض</a>
        @if ($edit)
            <a role="menuitem" data-edit href="{{ $edit }}"><x-icon name="doc" /> تعديل</a>
        @endif
        @if ($b->type === \App\Enums\BookingType::Event && $b->status !== \App\Enums\BookingStatus::Cancelled)
            <a role="menuitem" data-org href="{{ route('org01', $b->id) }}"><x-icon name="list" /> التنظيمات</a>
        @endif
        <a role="menuitem" data-contract href="{{ route('doc01', $b->id) }}"><x-icon name="print" /> طباعة العقد</a>
        <a role="menuitem" data-copy href="{{ route('bkg17', $b->id) }}"><x-icon name="copy" /> نسخ</a>
        @if ($phone)
            <a role="menuitem" data-call href="{{ \App\Support\Phone::telHref($phone) }}"><x-icon name="phone" /> اتصال بالعميل</a>
            <a role="menuitem" data-wa href="{{ \App\Support\Phone::whatsappHref($phone) }}" target="_blank" rel="noopener"><x-icon name="wa" /> واتساب العميل</a>
        @endif
    </div>
</div>
