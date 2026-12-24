{{-- SET-07 · الإعدادات العامة (US-010), as in the prototype: «النشاط», «العمولات ونسبة الحنة», «الأوقات والتنبيهات»,
     «نقاط الولاء» (US-011), and «حفظ» and «إلغاء» in the bottom bar, enabled only when something changed.
     ask-rates: the server asks C-806 when field 3, 4, 5, 10, 11 or 12 changed; «حفظ» in it saves. --}}
@php($dirty = $this->dirty())
<div x-on:ask-rates.window="Dania.confirm({ code: 'C-806', title: 'تأكيد التغيير', then: () => $wire.save(true) })">
    <div class="ph"><h2>الإعدادات العامة</h2></div>

    <form wire:submit="save" id="general-form" data-dirty-guard novalidate>
        <section class="card fsec">
            <h3>النشاط</h3>
            <x-field name="business_name" label="اسم النشاط في المستندات" required>
                <input id="business_name" class="in" wire:model.live.debounce.400ms="business_name" maxlength="100" autocomplete="off">
            </x-field>
            <div @class(['bad' => $errors->has('logo')])>
                <x-photos field="logo" label="شعار النشاط" :items="$this->photoItems('logo')" :max="1" required />
                <div class="small muted">صورة واحدة، PNG بخلفية شفافة مفضلة</div>
                <div class="ferr" id="logo-error" role="alert">{{ $errors->first('logo') }}</div>
            </div>
        </section>

        <section class="card fsec">
            <h3>العمولات ونسبة الحنة</h3>
            <div class="g2">
                <x-field name="commission_rate" label="نسبة عمولة المناسبات" required>
                    <div class="row"><input id="commission_rate" class="in num" inputmode="decimal" dir="ltr" autocomplete="off"
                           wire:model.live.debounce.400ms="commission_rate" aria-describedby="commission_rate-error"><span class="muted">%</span></div>
                </x-field>
                <x-amount name="henna_threshold" label="حد نسبة الحنة اليومي" required wire:model.live.debounce.400ms="henna_threshold" />
                <x-field name="henna_rate" label="نسبة الحنة" required>
                    <div class="row"><input id="henna_rate" class="in num" inputmode="decimal" dir="ltr" autocomplete="off"
                           wire:model.live.debounce.400ms="henna_rate" aria-describedby="henna_rate-error"><span class="muted">%</span></div>
                </x-field>
            </div>
            <p class="hint">التغيير يسري على ما يُحتسب بعد الحفظ فقط.</p>
        </section>

        <section class="card fsec">
            <h3>الأوقات والتنبيهات</h3>
            <div class="g2">
                <x-time name="morning_summary_time" label="وقت الملخص الصباحي" required wire:model.live.debounce.400ms="morning_summary_time" />
                <x-time name="event_reminder_time" label="وقت تذكير يوم المناسبة" required wire:model.live.debounce.400ms="event_reminder_time" />
                <x-field name="alert_hours" label="مهلة تنبيهات الحجوزات القريبة بالساعات" required>
                    <input id="alert_hours" class="in num" inputmode="numeric" dir="ltr" autocomplete="off"
                           wire:model.live.debounce.400ms="alert_hours" aria-describedby="alert_hours-error">
                </x-field>
            </div>
            <label class="check"><input type="checkbox" id="auto_review_link" role="switch" wire:model.live="auto_review_link"> إرسال رابط التقييم تلقائياً</label>
        </section>

        <section class="card fsec" data-points>
            <h3>نقاط الولاء</h3>
            <div class="g2">
                <x-amount name="points_earn_amount" label="مبلغ نقطة الولاء (نقطة لكل)" required wire:model.live.debounce.400ms="points_earn_amount" />
                <x-field name="points_min_redeem" label="أقل استبدال بالنقاط" required>
                    <div class="row"><input id="points_min_redeem" class="in num" inputmode="numeric" dir="ltr" autocomplete="off"
                           wire:model.live.debounce.400ms="points_min_redeem" aria-describedby="points_min_redeem-error"><span class="muted">نقطة</span></div>
                </x-field>
                <x-field name="points_per_jod" label="عدد النقاط مقابل الدينار" required>
                    <div class="row"><input id="points_per_jod" class="in num" inputmode="numeric" dir="ltr" autocomplete="off"
                           wire:model.live.debounce.400ms="points_per_jod" aria-describedby="points_per_jod-error"><span class="muted nowrap">نقطة = 1 د.أ</span></div>
                </x-field>
            </div>
            <p class="hint">تُكسب النقاط عند تأكيد دفعات سعر الحجز نقداً أو كليك أو تحويلاً. التغيير يسري على ما يُحتسب بعد الحفظ، ولا يغيّر النقاط المكتسبة.</p>
        </section>

        <div class="fbar">
            <span class="grow"></span>
            <div class="btns">
                <button type="submit" class="btn" data-save @disabled(! $dirty) wire:loading.attr="disabled">حفظ</button>
                <button type="button" class="btn o" data-cancel @disabled(! $dirty)
                        x-on:click="Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: () => { Dania.markClean(); return $wire.cancel(); } })">إلغاء</button>
            </div>
        </div>
    </form>
</div>
