{{-- BKG-07 #34 «تعديل المواصلات» (US-037-c): the transport (BKG-03 field 18) and the driver (field 19). Saves at once.
     A driver who is a freelancer and not in the team yet opens BKG-09 with the role «سائق» first. --}}
<div x-data x-on:keydown.escape.window="$wire.close()">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="transport-title" data-transport-window>
            <div class="mdl-h">
                <h2 id="transport-title">تعديل المواصلات</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" wire:submit.prevent="save" data-transport-form>
                <fieldset class="f" data-trans-type>
                    <legend class="lbl req">المواصلات</legend>
                    <div class="segw" role="radiogroup" aria-label="المواصلات">
                        @foreach ($types as $t)
                            <label><input type="radio" name="t-type" value="{{ $t->value }}" wire:model.live="type"><span>{{ $t->label() }}</span></label>
                        @endforeach
                    </div>
                </fieldset>

                @if ($type === 'driver')
                    <div class="f" data-drvf>
                        <label class="lbl req" for="t-driver">السائق</label>
                        <select id="t-driver" class="in" wire:model="driver" aria-describedby="driver-error" data-driver-select>
                            <option value="">اختر السائق</option>
                            @foreach ($options as $o)
                                <option value="{{ $o['key'] }}">{{ $o['name'] }}</option>
                            @endforeach
                        </select>
                        @error('driver')<div class="ferr" role="alert" id="driver-error" data-driver-error>{{ $message }}</div>@enderror
                    </div>
                @endif

                <div class="row" style="gap:6px">
                    <button type="submit" class="btn" data-ok data-save>حفظ</button>
                    <button type="button" class="btn o" wire:click="close" data-x>تراجع</button>
                </div>
            </form>
        </div>
    </div>
</div>
