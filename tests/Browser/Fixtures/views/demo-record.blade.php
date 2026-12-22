<form wire:submit="save" data-dirty-guard id="record" novalidate class="card">
    <x-field name="name" label="الاسم" required>
        <input id="name" class="in" wire:model="name" maxlength="100">
    </x-field>
    <div class="row" style="gap:8px">
        <button type="submit" class="btn" id="save" data-save>حفظ</button>
        <button type="button" class="btn o" id="confirm" data-save data-once wire:click="confirm">تأكيد</button>
    </div>
</form>