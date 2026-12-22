<form wire:submit="save" data-dirty-guard novalidate>
    <x-field name="name" label="الاسم" required>
        <input id="name" class="in" wire:model="name" maxlength="100">
    </x-field>
    <x-field name="note" label="ملاحظة" required>
        <textarea id="note" class="in" wire:model="note" maxlength="1000"></textarea>
    </x-field>
    <button type="submit" class="btn" id="save" data-save>حفظ</button>
</form>
