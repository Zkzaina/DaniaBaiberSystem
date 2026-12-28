{{-- SET-11 · الإعدادات التقنية (US-013), SA only, as in the prototype: three tabs in one card.
     ask-provider: the server asks C-809 when the provider changed; «حفظ» in it saves. --}}
<div x-on:ask-provider.window="Dania.confirm({ code: 'C-809', title: 'تغيير المزوّد', then: () => $wire.saveWhatsApp(true) })">
    <div class="ph"><h2>الإعدادات التقنية</h2></div>

    <div class="tabs" role="tablist">
        @foreach (\App\Livewire\Settings\TechnicalSettingsPage::TABS as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="show('{{ $key }}')" data-tab="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>

    <section class="card fsec" role="tabpanel" data-pane="{{ $tab }}">
        @if ($tab === 'whatsapp')
            <form wire:submit="saveWhatsApp" id="whatsapp-form" data-dirty-guard novalidate>
                <x-field name="wa_provider" label="مزوّد واتساب" required>
                    <select id="wa_provider" class="in" wire:model="wa_provider" aria-describedby="wa_provider-error">
                        <option value="">اختاري</option>
                        @foreach ($providers as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <div class="g2">
                    <x-field name="wa_account_id" label="معرّف حساب واتساب (WABA ID)" required>
                        <input id="wa_account_id" class="in" wire:model="wa_account_id" maxlength="200" autocomplete="off" dir="ltr"
                               placeholder="{{ $saved ? 'محفوظ — اكتبي لاستبداله' : '' }}" aria-describedby="wa_account_id-error">
                    </x-field>
                    <x-field name="wa_api_key" label="مفتاح الربط" required>
                        <input id="wa_api_key" type="password" class="in" wire:model="wa_api_key" maxlength="500" autocomplete="new-password" dir="ltr"
                               placeholder="{{ $saved ? 'محفوظ — اكتبي لاستبداله' : '' }}" aria-describedby="wa_api_key-error">
                    </x-field>
                </div>
                <x-field name="wa_phone_number_id" label="معرّف رقم الهاتف (Phone Number ID)" required>
                    <input id="wa_phone_number_id" class="in" wire:model="wa_phone_number_id" maxlength="100" autocomplete="off" dir="ltr"
                           placeholder="{{ $saved ? 'محفوظ — اكتبي لاستبداله' : '' }}" aria-describedby="wa_phone_number_id-error">
                </x-field>
                <x-phone name="wa_sender" label="رقم الإرسال" required wire:model="wa_sender" />
                @if ($halted)
                    <div class="banner w" role="status" data-halted><x-icon name="alert" /><span>الإرسال موقوف حتى ينجح اختبار الاتصال.</span></div>
                @endif
                <div class="row" style="gap:8px">
                    <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
                    <button type="button" class="btn o" data-test @disabled(! $canTest) wire:click="testConnection" wire:loading.attr="disabled">اختبار الاتصال</button>
                </div>
            </form>
        @elseif ($tab === 'backup')
            <div @if ($running) wire:poll.3s @endif>
                <form wire:submit="saveBackup" id="backup-form" data-dirty-guard novalidate>
                    <div class="g2">
                        <x-time name="backup_time" label="وقت النسخ الاحتياطي اليومي" required wire:model="backup_time" />
                        <x-field name="backup_retention" label="مدة الاحتفاظ بالنسخ بالأيام" required>
                            <input id="backup_retention" class="in num" inputmode="numeric" dir="ltr" autocomplete="off"
                                   wire:model="backup_retention" aria-describedby="backup_retention-error">
                        </x-field>
                    </div>
                    <div class="row" style="gap:8px;margin-bottom:12px">
                        <button type="submit" class="btn" data-save wire:loading.attr="disabled">حفظ</button>
                        <button type="button" class="btn o" data-now @disabled($running) wire:click="backupNow" wire:loading.attr="disabled">نسخة احتياطية الآن</button>
                    </div>
                </form>
                <div class="scroll">
                    <table class="tbl" data-backups>
                        <thead><tr><th>الوقت</th><th>الحجم</th><th>الحالة</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($backups as $b)
                                <tr wire:key="bk-{{ $b->id }}" data-backup="{{ $b->id }}">
                                    <td class="num">{{ \App\Support\AmmanTime::dateTime($b->started_at) }}</td>
                                    <td>{{ $b->sizeLabel() }}</td>
                                    <td>@if ($b->status === \App\Models\Backup::DONE)<span class="bd st-ok">مكتملة</span>@else<span class="bd st-pending">جارية</span>@endif</td>
                                    <td>@if ($b->status === \App\Models\Backup::DONE)<a class="btn sm o" href="{{ route('set11download', $b) }}" data-dl>تنزيل</a>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="muted">لا توجد نسخ احتياطية.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="scroll">
                <table class="tbl" data-errors>
                    <thead><tr><th>الوقت</th><th>المصدر</th><th>الخطأ</th></tr></thead>
                    <tbody>
                        @forelse ($errorLogs as $e)
                            <tr class="clk" wire:key="er-{{ $e->id }}" data-error="{{ $e->id }}" wire:click="showError({{ $e->id }})"
                                tabindex="0" x-on:keydown.enter="$wire.showError({{ $e->id }})">
                                <td class="num">{{ \App\Support\AmmanTime::dateTime($e->occurred_at) }}</td>
                                <td dir="auto">{{ $e->source }}</td>
                                <td dir="auto">{{ $e->message }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">لا توجد أخطاء.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($error)
                <div class="ov" data-error-details x-on:keydown.escape.window="$wire.closeError()" x-on:click.self="$wire.closeError()">
                    <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="error-title">
                        <div class="mdl-h">
                            <h2 id="error-title" dir="auto">{{ $error->source }}</h2>
                            <button type="button" class="ib" aria-label="إغلاق" wire:click="closeError"><x-icon name="close" /></button>
                        </div>
                        <div class="mdl-b">
                            <p dir="auto">{{ $error->message }}</p>
                            <pre class="code">{{ $error->details }}</pre>
                        </div>
                    </div>
                </div>
            @endif
        @endif
    </section>
</div>
