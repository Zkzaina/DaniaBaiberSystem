{{-- Fields 18–19 «المواصلات» and «السائق» (US-037-c): BKG-03, BKG-05 and BKG-06. Needs $editing, $transportTypes, $transportOptions. --}}
<fieldset class="f" data-trans-form>
    <legend class="lbl req">المواصلات</legend>
    <div class="segw" role="radiogroup" aria-label="المواصلات">
        @foreach ($transportTypes as $t)
            <label><input type="radio" name="f-tr" value="{{ $t->value }}" wire:model.live="transport_type" data-transport-type="{{ $t->value }}" @disabled($editing)><span>{{ $t->label() }}</span></label>
        @endforeach
    </div>
</fieldset>
@if ($transport_type === 'driver')
    <div class="f" data-driver-field>
        <label class="lbl req" for="f-driver">السائق</label>
        <select id="f-driver" class="in" wire:model.live="transport_key" @disabled($editing) aria-describedby="transport-key-error" data-driver-select>
            <option value="">اختر السائق</option>
            @foreach ($transportOptions as $o)
                <option value="{{ $o['key'] }}">{{ $o['name'] }}</option>
            @endforeach
        </select>
        @error('transport_key')<div class="ferr" role="alert" id="transport-key-error" data-driver-error>{{ $message }}</div>@enderror
    </div>
@endif
