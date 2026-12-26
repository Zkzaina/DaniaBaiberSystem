{{-- WH-04 · الشحنات الواردة (US-059), as the prototype: two tabs with their numbers and one large card per shipment. Pulling the page
     down reloads the list on a phone, «تحديث» on a computer (FSD #4). No price, line total or order total (BR-004). --}}
@php
    use App\Livewire\Warehouse\ShipmentsPage;
@endphp
<div x-data="daniaPull(() => $wire.refresh())">
    @assets
        <script src="{{ asset('js/dania-pull.js') }}?v={{ filemtime(public_path('js/dania-pull.js')) }}"></script>
    @endassets

    <div class="ph">
        <h2>الشحنات الواردة</h2>
        <div class="only-desk"><button type="button" class="btn o" wire:click="refresh" data-refresh>تحديث</button></div>
    </div>

    <div class="tabs" role="tablist" aria-label="الشحنات">
        @foreach (ShipmentsPage::TABS as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="show(@js($key))" data-tab="{{ $key }}">{{ $label }} <span class="num muted">({{ $this->counts[$key] }})</span></button>
        @endforeach
    </div>

    <x-skeleton rows="4" height="80" wire:loading.block wire:target="show, refresh" />
    <div role="tabpanel" wire:loading.remove wire:target="show, refresh">
        <x-list :list="$this->listView()" :tools="false" :empty-text="ShipmentsPage::NOTHING[$tab]">
            <div class="only-desk">
                <div class="wgrid">
                    @foreach ($this->listRows as $p)
                        @include('livewire.warehouse.partials.shipment-card', ['key' => 'd'.$p->id])
                    @endforeach
                </div>
            </div>
            <div class="only-mob">
                <div class="wgrid">
                    @foreach ($this->listCards as $p)
                        @include('livewire.warehouse.partials.shipment-card', ['key' => 'm'.$p->id])
                    @endforeach
                </div>
            </div>
        </x-list>
    </div>
</div>
