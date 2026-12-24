{{-- SET-10 · سجل التدقيق (US-017), as in the prototype: «تصدير», the list (table on a computer, cards on a phone)
     and the details panel. Read-only: no action changes or deletes a line. --}}
@php
    use App\Support\AmmanTime;
    use App\Support\AuditHistory;
    use App\Support\AuditTrail;
    $list = $this->listView();
@endphp
<div>
    <div class="ph">
        <h2>سجل التدقيق</h2>
        <div class="bar"><x-list.export /></div>
    </div>

    <x-list :list="$list" placeholder="المرجع" empty-text="لا توجد سجلات في هذه الفترة." no-results-text="لا توجد سجلات في هذه الفترة.">
        <div class="card scroll only-desk">
            <table class="tbl btbl">
                <thead>
                    <tr>
                        <x-list.th :list="$list" key="at" label="الوقت" sortable />
                        <x-list.th :list="$list" key="user" label="المستخدم" />
                        <x-list.th :list="$list" key="action" label="الإجراء" />
                        <x-list.th :list="$list" key="type" label="نوع السجل" />
                        <x-list.th :list="$list" key="ref" label="المرجع" />
                        <x-list.th :list="$list" key="summary" label="ملخص التغيير" />
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->listRows as $line)
                        <tr class="clk" data-line="{{ $line->id }}" wire:key="r{{ $line->id }}" wire:click="openLine({{ $line->id }})">
                            <td class="num">{{ AmmanTime::dateTime($line->created_at) }}</td>
                            <td>{{ AuditHistory::actor($line) }}</td>
                            <td>{{ AuditHistory::action($line->action) }}</td>
                            <td>{{ AuditTrail::typeLabel($line->entity_type) }}</td>
                            <td>@include('livewire.settings.audit-ref', ['line' => $line])</td>
                            <td class="small">@foreach (AuditTrail::summary($line) as $s)<div>{{ $s }}</div>@endforeach</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="only-mob">
            @foreach ($this->listCards as $line)
                <article class="card bcard clk" data-card="{{ $line->id }}" wire:key="c{{ $line->id }}" wire:click="openLine({{ $line->id }})">
                    <div class="row"><b>{{ AuditHistory::action($line->action) }}</b><span class="grow"></span><span class="small num">{{ AmmanTime::dateTime($line->created_at) }}</span></div>
                    <div class="small">{{ AuditHistory::actor($line) }} · {{ AuditTrail::typeLabel($line->entity_type) }} · @include('livewire.settings.audit-ref', ['line' => $line])</div>
                    <div class="small muted">{{ implode('، ', AuditTrail::summary($line)) }}</div>
                </article>
            @endforeach
        </div>
    </x-list>

    {{-- the details panel: every changed field with its old and new value, and the device --}}
    @if ($line = $this->line)
        <div class="ov sheet sidep" data-line-panel wire:key="line-{{ $line->id }}"
             x-data x-init="$nextTick(() => $el.querySelector('[data-close]').focus())"
             x-on:keydown.escape.window="$wire.closeLine()" x-on:click.self="$wire.closeLine()">
            <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="line-title">
                <div class="mdl-h">
                    <h2 id="line-title">{{ AuditHistory::action($line->action) }} · {{ AuditTrail::typeLabel($line->entity_type) }}</h2>
                    <button type="button" class="ib" aria-label="إغلاق" wire:click="closeLine"><x-icon name="close" /></button>
                </div>
                <div class="mdl-b">
                    <dl class="kv">
                        <dt>الوقت</dt><dd class="num">{{ AmmanTime::dateTime($line->created_at) }}</dd>
                        <dt>المستخدم</dt><dd>{{ AuditHistory::actor($line) }}</dd>
                        <dt>المرجع</dt><dd>@include('livewire.settings.audit-ref', ['line' => $line])</dd>
                    </dl>
                    <h4 class="sh">ما تغيّر</h4>
                    <table class="tbl" data-changes>
                        <thead><tr><th>الحقل</th><th>القيمة القديمة</th><th>القيمة الجديدة</th></tr></thead>
                        <tbody>
                            @foreach (AuditTrail::rows($line) as $r)
                                <tr><td>{{ $r['field'] }}</td><td>{{ $r['from'] }}</td><td>{{ $r['to'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <h4 class="sh">الجهاز</h4>
                    <p class="small" data-device>{{ AuditTrail::device($line) }}</p>
                </div>
                <div class="mdl-f">
                    <button type="button" class="btn o" wire:click="closeLine" data-close>إغلاق</button>
                </div>
            </div>
        </div>
    @endif
</div>
