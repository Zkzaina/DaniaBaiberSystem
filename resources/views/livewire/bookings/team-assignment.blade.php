{{-- BKG-09 · تعيين شخص في الفريق (US-037-a), as the prototype: a window (a sheet on a phone) to assign a freelancer or an
     internal user with a role, an amount (CMP-07), a costume colour and a note. Over BKG-07 it saves at once; over BKG-03
     it hands the row back to the form. «إلغاء التعيين» asks C-105 first. --}}
@php
    use App\Enums\Role;
    use App\Support\Money;
@endphp
<div x-data x-on:keydown.escape.window="$wire.close()">
    <div class="ov sheet" x-on:click.self="$wire.close()">
        <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="team-title" data-team-window>
            <div class="mdl-h">
                <h2 id="team-title">{{ $editing ? 'تعديل التعيين' : 'تعيين شخص في الفريق' }}</h2>
                <button type="button" class="ib" aria-label="إغلاق" wire:click="close" data-close><x-icon name="close" /></button>
            </div>

            <form class="mdl-b" data-dirty-guard wire:submit.prevent="save" data-team-form>
                @unless ($editing)
                    <div class="f" data-kind>
                        <div class="lbl req">نوع الشخص</div>
                        <div class="segw" role="radiogroup" aria-label="نوع الشخص">
                            <label><input type="radio" name="team-kind" value="freelancer" @checked($kind === 'freelancer') wire:click="setKind('freelancer')" data-kind-freelancer><span>فري لانسر</span></label>
                            <label><input type="radio" name="team-kind" value="user" @checked($kind === 'user') wire:click="setKind('user')" data-kind-user><span>مستخدم</span></label>
                        </div>
                    </div>
                @endunless

                <div class="f" data-pf>
                    <div class="lbl req">الشخص</div>
                    @if ($editing)
                        <div><b data-person-name>{{ $person?->name ?? '—' }}</b></div>
                    @else
                        <div class="sbox">
                            <x-icon name="search" />
                            <input type="search" wire:model.live.debounce.200ms="search" placeholder="بحث بالاسم أو الرقم" aria-label="بحث عن شخص" data-pq>
                        </div>
                        <div class="pickl" data-pl>
                            @forelse ($people as $p)
                                <button type="button" data-p="{{ $p->id }}" wire:click="pick({{ $p->id }})" aria-pressed="{{ $personId === $p->id ? 'true' : 'false' }}">
                                    <span class="thumb" aria-hidden="true"></span>
                                    <span class="grow">{{ $p->name }}<br>
                                        <span class="small muted">
                                            @if ($isFreelancer)
                                                {{ $p->roles->map(fn ($r) => $r->name.($r->pivot->usual_fee_fils !== null ? ' '.Money::format((int) $r->pivot->usual_fee_fils) : ''))->join('، ') }}
                                            @else
                                                {{ $p->role === Role::AD ? 'المديرة' : 'موظفة' }}
                                            @endif
                                        </span>
                                    </span>
                                    @if ($p->phone)<span class="num muted small" dir="ltr">{{ \App\Support\Phone::format($p->phone) }}</span>@endif
                                </button>
                            @empty
                                @if ($isFreelancer)
                                    <div class="emptyl" style="padding:8px">لا يوجد فري لانسرز بعد.</div>
                                @endif
                            @endforelse
                        </div>
                        @if ($isFreelancer)
                            <button type="button" class="btn sm g" style="margin-top:4px" data-newfl
                                    x-data x-on:click="Livewire.dispatch('open-freelancer-form', { short: true, role: $wire.role })">+ فري لانسر جديد</button>
                        @endif
                    @endif
                    @error('person_id')<div class="ferr" role="alert" data-person-error>{{ $message }}</div>@enderror
                </div>

                <x-field name="role" label="الدور" required>
                    <input id="role" class="in" list="team-roles" maxlength="50" autocomplete="off" wire:model="role" wire:change="fillAmount" aria-describedby="role-error" @readonly($driverKey !== null)>
                    <datalist id="team-roles">
                        @foreach ($roleNames as $name)
                            <option value="{{ $name }}"></option>
                        @endforeach
                    </datalist>
                    @if ($newRole)
                        <div class="hint" data-newrole>إضافة «{{ trim($role) }}» كدور جديد</div>
                    @endif
                </x-field>

                <x-amount name="amount" label="المبلغ" zero :required="$isFreelancer" wire:model="amount" :disabled="$amountLocked" data-amount-input />
                @if ($amountLocked)
                    <div class="infobox" data-e123><x-icon name="alert" /><span>{{ msg('E-123') }}</span></div>
                @endif

                <div class="f" data-seg="team-col">
                    <div class="lbl">لون اللباس</div>
                    <div class="segw">
                        <label><input type="radio" name="team-col" value="" wire:model="colorId"><span>بدون</span></label>
                        @foreach ($colors as $c)
                            <label><input type="radio" name="team-col" value="{{ $c->id }}" wire:model="colorId"><span class="sw" style="background:{{ $c->color }}"></span><span>{{ $c->name }}</span></label>
                        @endforeach
                    </div>
                </div>

                <x-field name="note" label="ملاحظة للشخص" hint="تُضمَّن في رسالة التعيين.">
                    <input id="note" class="in" maxlength="255" autocomplete="off" wire:model="note" aria-describedby="note-error">
                </x-field>
            </form>

            <div class="mdl-f">
                <button type="button" class="btn" wire:click="save" wire:loading.attr="disabled" data-save data-ok>{{ $editing ? 'حفظ' : 'تعيين' }}</button>
                @if ($editing)
                    <button type="button" class="btn o" style="color:var(--err)" data-unassign
                            x-on:click="Dania.confirm({ code: 'C-105', title: 'إلغاء التعيين', danger: true, vars: { 'الاسم': @js($person?->name ?? ''), 'الدور': @js(trim($role)) }, then: () => $wire.remove() })">إلغاء التعيين</button>
                @endif
                <button type="button" class="btn o" wire:click="close" data-cancel>إلغاء</button>
            </div>
        </div>
    </div>
</div>
