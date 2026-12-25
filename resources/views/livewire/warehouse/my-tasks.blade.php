{{-- WH-01 · مهامي (US-055), as the prototype: the three tabs with their numbers and one large card per task. Pulling the page
     down reloads the tasks on a phone, «تحديث» on a computer (FSD #4). No customer, booking, venue or price (BR-004, A-75). --}}
@php
    use App\Livewire\Warehouse\MyTasksPage;
@endphp
<div x-data="daniaPull(() => $wire.refresh())">
    @assets
        <script src="{{ asset('js/dania-pull.js') }}?v={{ filemtime(public_path('js/dania-pull.js')) }}"></script>
    @endassets

    <div class="ph">
        <h2>مهامي</h2>
        <div class="only-desk"><button type="button" class="btn o" wire:click="refresh" data-refresh>تحديث</button></div>
    </div>

    <div class="tabs" role="tablist" aria-label="المهام">
        @foreach (MyTasksPage::TABS as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="show(@js($key))" data-tab="{{ $key }}">{{ $label }} <span class="num muted">({{ $this->counts[$key] }})</span></button>
        @endforeach
    </div>

    <x-skeleton rows="4" height="80" wire:loading.block wire:target="show, refresh" />
    <div role="tabpanel" wire:loading.remove wire:target="show, refresh">
        <x-list :list="$this->listView()" :tools="false" :empty-text="MyTasksPage::NOTHING[$tab]">
            <div class="only-desk">
                <div class="wgrid">
                    @foreach ($this->listRows as $t)
                        @include('livewire.warehouse.partials.task-card', ['key' => 'd'.$t->id])
                    @endforeach
                </div>
            </div>
            <div class="only-mob">
                <div class="wgrid">
                    @foreach ($this->listCards as $t)
                        @include('livewire.warehouse.partials.task-card', ['key' => 'm'.$t->id])
                    @endforeach
                </div>
            </div>
        </x-list>
    </div>
</div>
