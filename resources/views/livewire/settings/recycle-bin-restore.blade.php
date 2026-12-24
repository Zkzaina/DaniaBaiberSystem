{{-- SET-09 #2 «استعادة»: asks C-808 with the record's name first. --}}
<button type="button" class="btn o sm" data-restore="{{ $e->entry_key }}" wire:loading.attr="disabled"
        x-data x-on:click="Dania.confirm({ code: 'C-808', title: 'استعادة', vars: { 'الاسم': @js($e->displayName()) }, then: () => $wire.restore(@js($e->entry_key)) })">استعادة</button>
