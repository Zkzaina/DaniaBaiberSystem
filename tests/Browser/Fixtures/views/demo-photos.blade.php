<form wire:submit="save" data-dirty-guard novalidate>
    <x-photos field="photos" label="الصور" :items="$this->photoItems('photos')" />
    <button type="submit" class="btn" id="save" data-save>حفظ</button>
    @if ($stored)
        <pre id="stored" dir="ltr">{{ json_encode($stored) }}</pre>
    @endif
</form>
