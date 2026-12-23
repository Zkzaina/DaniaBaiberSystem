{{-- US-019 test page: the customer picker (CMP-10) and the customer form (CUS-02), before US-020 and US-030 place them. --}}
<x-layouts.app title="عملاء تجريبي">
    <div class="card">
        <livewire:customers.customer-picker />
        <button type="button" class="btn o" data-edit-first
                x-data x-on:click="Livewire.dispatch('open-customer-form', { id: {{ (int) ($editId ?? 0) }} })">تعديل</button>
    </div>
    <livewire:customers.customer-form />
</x-layouts.app>
