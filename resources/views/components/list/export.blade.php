{{-- «تصدير» (FSD CMP-11), placed by the screen in its header as in the prototype.
     Downloads «{اسم القائمة}_{yyyy-mm-dd}.xlsx» with every matching row; disabled while it runs. --}}
<button type="button" {{ $attributes->class(['btn', 'o']) }} wire:click="export" wire:loading.attr="disabled" wire:target="export" data-export>
    <x-icon name="dl" /> تصدير
</button>
