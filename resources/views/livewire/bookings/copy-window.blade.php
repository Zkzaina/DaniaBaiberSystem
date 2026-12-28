{{-- BKG-17 «نسخ الحجز» (US-044-a), as the prototype's window: the new date and what to copy. «نسخ» makes a draft and opens it
     (S-118); its creator and follower are the current user. Nothing is copied that is paid, secured, fined or sent (BR-03A).
     It has an address of its own (from BKG-07 #16 and the BKG-01 row), so nothing is drawn behind it. --}}
<div class="ov sheet" data-copy-window x-data x-on:keydown.escape.window="if (! document.querySelector('.ov.cf')) $wire.cancel()">
    <div class="mdl" role="dialog" aria-modal="true" aria-labelledby="copy-title">
        <div class="mdl-h">
            <h2 id="copy-title">نسخ الحجز {{ $booking?->number }}</h2>
            <button type="button" class="ib" aria-label="إغلاق" wire:click="cancel" data-close><x-icon name="close" /></button>
        </div>

        <form class="mdl-b" id="copy-form" wire:submit.prevent="save" data-dirty-guard data-copy-form>
            <x-date name="new_date" label="التاريخ الجديد" required wire:model="new_date" />

            @if ($isEvent)
                <div class="g2">
                    <x-time name="start" label="وقت البداية" wire:model="start" />
                    <x-time name="end" label="وقت النهاية" wire:model="end" />
                </div>
                <x-field name="event_type_id" label="نوع المناسبة" required>
                    <select id="event_type_id" class="in" wire:model="event_type_id" aria-describedby="event_type_id-error" data-event-type>
                        <option value="">اختاري…</option>
                        @foreach ($eventTypes as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </x-field>
            @endif

            <label class="check"><input type="checkbox" wire:model="copy_lines" data-copy="lines"> نسخ البنود والطلبات الأخرى والمدفوعات الخارجية والسعر النهائي</label>
            @if ($isEvent)
                <label class="check"><input type="checkbox" wire:model="copy_team" data-copy="team"> نسخ الفريق والمواصلات</label>
                <label class="check"><input type="checkbox" wire:model="copy_elements" data-copy="elements"> نسخ عناصر الحفل والتنظيمات</label>
            @endif

            <p class="hint" style="margin-top:8px">يُنسخ دائماً: الفرع، العميل، المكان والعنوان ورابط الخريطة، الملاحظات. لا يُنسخ أبداً: الدفعات، التأمين، الغرامات، الحالة، الرسائل، مهام المستودع، التقييم، السجل.@unless ($isEvent) مواعيد الاستلام والإرجاع تُزاح بالفرق نفسه.@endunless</p>
        </form>

        <div class="mdl-f">
            <button type="submit" form="copy-form" class="btn" wire:loading.attr="disabled" data-save>نسخ</button>
            <button type="button" class="btn o" wire:click="cancel" data-cancel>إلغاء</button>
        </div>
    </div>
</div>
