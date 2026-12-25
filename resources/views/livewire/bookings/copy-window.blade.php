{{-- BKG-17 «نسخ الحجز» (US-044-a): the new date and what to copy. «نسخ» makes a draft and opens it (S-118); its
     creator and follower are the current user. Nothing is copied that is paid, secured, fined or sent (BR-03A). --}}
<div class="page" data-copy-window>
    <div class="row" style="justify-content:space-between;align-items:center;margin-bottom:12px">
        <h1 style="font-size:1.25rem;margin:0">نسخ الحجز {{ $booking?->number }}</h1>
        <button type="button" class="ib" aria-label="إغلاق" wire:click="cancel" data-close><x-icon name="close" /></button>
    </div>

    <form class="card" wire:submit.prevent="save" data-dirty-guard data-copy-form style="max-width:560px">
        @if ($isEvent)
            <x-field name="event_type_id" label="نوع المناسبة" required>
                <select id="event_type_id" class="in" wire:model="event_type_id" aria-describedby="event_type_id-error" data-event-type>
                    <option value="">اختاري…</option>
                    @foreach ($eventTypes as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </x-field>
        @endif

        <x-date name="new_date" label="التاريخ الجديد" required wire:model="new_date" />

        @if ($isEvent)
            <div class="row" style="gap:12px;flex-wrap:wrap">
                <x-time name="start" label="وقت البداية" wire:model="start" />
                <x-time name="end" label="وقت النهاية" wire:model="end" />
            </div>
        @else
            <p class="muted" style="margin:8px 0">مواعيد الاستلام والإرجاع تُزاح بالفرق نفسه بين الأيام.</p>
        @endif

        <fieldset style="border:0;padding:0;margin:12px 0">
            <legend class="muted" style="margin-bottom:6px">ماذا تنسخ؟</legend>
            <label class="row" style="gap:8px;margin-bottom:6px"><input type="checkbox" wire:model="copy_lines" data-copy="lines"> <span>البنود والطلبات الأخرى والمدفوعات الخارجية، بأسعارها</span></label>
            @if ($isEvent)
                <label class="row" style="gap:8px;margin-bottom:6px"><input type="checkbox" wire:model="copy_team" data-copy="team"> <span>الفريق والمواصلات</span></label>
                <label class="row" style="gap:8px;margin-bottom:6px"><input type="checkbox" wire:model="copy_elements" data-copy="elements"> <span>عناصر الحفل</span></label>
            @endif
        </fieldset>

        <p class="muted" style="margin:0 0 12px">لا يُنسخ: الدفعات والتأمين والغرامات والحالة والرسائل ومهام المستودع.</p>

        <div class="row" style="gap:8px">
            <button type="submit" class="btn" wire:loading.attr="disabled" data-save>نسخ</button>
            <button type="button" class="btn o" wire:click="cancel" data-cancel>إلغاء</button>
        </div>
    </form>
</div>
