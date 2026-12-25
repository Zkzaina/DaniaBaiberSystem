{{-- «لون اللباس للمجموعة» (US-037-c, BKG-07 #33, BKG-03 #24): a window; the checked members get the chosen colour at once.
     Without a colour or a member E-001 shows under the field. --}}
<div x-data x-on:keydown.escape.window="$wire.close()">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="colour-title" data-colour-window>
            <div class="mdl-h">
                <h2 id="colour-title">لون اللباس للمجموعة</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" wire:submit.prevent="apply" data-colour-form>
                <div class="f" data-colour-members>
                    <div class="lbl">المعيّنون</div>
                    @foreach ($members as $m)
                        <label class="check"><input type="checkbox" value="{{ $m['id'] }}" wire:model="picked" data-member="{{ $m['id'] }}"> {{ $m['name'] }} <span class="muted small">· {{ $m['role'] }}</span></label>
                    @endforeach
                    @error('picked')<div class="ferr" role="alert" data-picked-error>{{ $message }}</div>@enderror
                </div>

                <fieldset class="f" data-colour-field>
                    <legend class="lbl req">اللون</legend>
                    <div class="segw" role="radiogroup" aria-label="اللون">
                        @foreach ($colors as $c)
                            <label><input type="radio" name="gc" value="{{ $c->id }}" wire:model="colorId"><span class="sw" style="background:{{ $c->color }}"></span><span>{{ $c->name }}</span></label>
                        @endforeach
                    </div>
                    @error('colorId')<div class="ferr" role="alert" data-colour-error>{{ $message }}</div>@enderror
                </fieldset>

                <div class="row" style="gap:6px">
                    <button type="submit" class="btn" data-ok data-save>تطبيق</button>
                    <button type="button" class="btn o" wire:click="close" data-x>إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>
