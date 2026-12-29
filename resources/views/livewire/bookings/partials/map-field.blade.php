{{-- Field 8 «رابط الخريطة» with «لصق» (#5): BKG-03, BKG-05 and BKG-06. --}}
<x-field name="map_url" label="رابط الخريطة">
    <div class="row">
        <input id="map_url" class="in" dir="ltr" style="text-align:left" maxlength="500" placeholder="https://" wire:model="map_url">
        <button type="button" class="btn o" data-paste
                x-on:click="(navigator.clipboard && navigator.clipboard.readText ? navigator.clipboard.readText() : Promise.reject()).then(x => { $wire.set('map_url', x.trim()); if (!/^https:\/\/\S+$/.test(x.trim())) Dania.toast(Dania.msg('E-017'), 'e'); }).catch(() => Dania.toast('لم يُسمح بقراءة الحافظة. الصقي الرابط يدوياً.', 'w'))">لصق</button>
    </div>
</x-field>
