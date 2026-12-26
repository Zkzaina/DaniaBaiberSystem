{{-- INV-05 #3 to #6 on one item ($i), in the prototype's order: the next state only, the supplier's confirmation, the booking. --}}
@php
    $next = \App\Support\SupplierItems::next($i);
@endphp
@if (\App\Support\SupplierItems::canMove($i->booking, $i))
    <button type="button" class="btn sm" data-save data-act="{{ $next }}" wire:click="moveSupplierItem({{ $i->id }}, '{{ $next }}')"
            wire:loading.attr="disabled" wire:target="moveSupplierItem, confirmSupplier">{{ \App\Livewire\Bookings\BookingPage::EXTERNAL_STATUS[$next] }}</button>
@endif
@if (\App\Support\SupplierItems::canConfirm($i->booking, $i))
    <button type="button" class="btn sm o" data-save data-act="confirm" wire:click="confirmSupplier({{ $i->id }})"
            wire:loading.attr="disabled" wire:target="moveSupplierItem, confirmSupplier">تأشير المورد مؤكداً</button>
@endif
<a class="btn sm g" data-act="open" href="{{ route('bkg07', $i->booking_id) }}">فتح الحجز</a>
