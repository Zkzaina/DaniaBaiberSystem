{{-- BKG-03 · نموذج حجز مناسبة (US-030), as the prototype: four steps on a phone, one page with a side index on a computer. --}}
@php
    use App\Support\Money;
    $bad = $this->stepsWithErrors();
    $choices = $this->elementChoices();
    $left = $choices->except(array_column($elements, 'id'));
    $totals = $this->totals();
@endphp
<div x-data="{
        today: @js(now(\App\Support\AmmanTime::ZONE)->toDateString()),
        menu: false,
        close() {
            const go = () => { Dania.markClean(); location.href = @js($backUrl); };
            Dania.isDirty() ? Dania.confirm({ code: 'C-001', title: 'تغييرات غير محفوظة', then: go }) : go();
        },
        draft() {
            this.menu = false;
            $wire.checkDraft().then(ok => ok === true && Dania.confirm({ code: 'C-102', title: 'حفظ كمسودة', then: () => { Dania.markClean(); return $wire.saveDraft(); } }));
        },
        confirmBooking() {
            $wire.checkConfirm().then(amount => typeof amount === 'string' && Dania.confirm({ code: 'C-103', title: 'تأكيد الحجز', vars: { 'المبلغ': amount }, then: () => { Dania.markClean(); return $wire.saveConfirm(); } }));
        },
        saveChanges() {
            // US-087b: the server lists who gets a message; C-113 asks first, and nothing is saved before the answer
            $wire.checkChanges().then(names => {
                if (! Array.isArray(names)) { return; }
                const save = () => { Dania.markClean(); return $wire.saveChanges(); };
                names.length > 0 ? Dania.confirm({ code: 'C-113', title: 'حفظ التعديلات', vars: { 'القائمة': names.join('، ') }, then: save }) : save();
            });
        },
        pastDate(input) {
            const d = Dania.parseDate(input.value);
            if (d && d < this.today) {
                Dania.confirm({ code: 'C-109', title: 'تاريخ في الماضي', vars: { 'التاريخ': Dania.fmtDate(d) }, onCancel: () => { $wire.set('event_date', ''); input.value = ''; input.focus(); } });
            }
        },
        endCheck(input) {
            const s = Dania.parseTime($wire.start), e = Dania.parseTime(input.value);
            if (s && e && e <= s && !$wire.ends_next_day) Dania.askNextDay(input).then(yes => $wire.set('ends_next_day', yes));
        },
    }">
    <div class="fhd">
        <button type="button" class="ib" data-close aria-label="إغلاق دون حفظ" x-on:click="close()"><x-icon name="close" /></button>
        <h2>{{ $title }}</h2>
        <div style="position:relative">
            <button type="button" class="ib" data-kebab aria-label="المزيد" aria-haspopup="menu" :aria-expanded="menu" x-on:click="menu = !menu"><x-icon name="more" /></button>
            <div class="menu card" role="menu" x-show="menu" x-cloak x-on:click.outside="menu = false" style="top:46px">
                @if ($editing)
                    <button type="button" role="menuitem" data-menu-save-changes x-on:click="saveChanges()"><x-icon name="check" /> حفظ التعديلات</button>
                @else
                    <button type="button" role="menuitem" data-menu-draft x-on:click="draft()"><x-icon name="doc" /> حفظ كمسودة</button>
                @endif
            </div>
        </div>
    </div>

    <nav class="steps" aria-label="الخطوات">
        @foreach (\App\Livewire\Bookings\EventBookingForm::STEPS as $n => $label)
            <button type="button" data-step="{{ $n }}" wire:click="goStep({{ $n }})" @class(['err' => in_array($n, $bad, true)]) @if ($step === $n) aria-current="step" @endif><b>{{ $n }}</b>{{ $label }}</button>
        @endforeach
    </nav>

    <div class="bfw">
        <nav class="bidx" aria-label="الأقسام">
            @foreach (\App\Livewire\Bookings\EventBookingForm::STEPS as $n => $label)
                <a href="#sec-{{ $n }}" data-goto="{{ $n }}" @class(['err' => in_array($n, $bad, true)])><b>{{ $n }}</b>{{ $label }}</a>
            @endforeach
        </nav>

        <form class="bf stepped" wire:submit="next" data-dirty-guard novalidate>
            {{-- 1 · الأساسيات --}}
            <section @class(['card', 'bsec', 'on' => $step === 1]) data-s="1" id="sec-1">
                <h3><span class="n">1</span>الأساسيات</h3>
                <x-field name="branch_id" label="الفرع" required>
                    <select id="branch_id" class="in" data-branch aria-label="الفرع"
                            x-on:change="const v = $el.value, cur = @js((string) $branch_id), name = $el.selectedOptions[0]?.textContent.trim() ?? ''; if ({{ count($lines) }} > 0) { $el.value = cur; Dania.confirm({ code: 'C-117', vars: { 'الفرع': name }, then: () => { $el.value = v; $wire.changeBranch(v) } }) } else { $wire.changeBranch(v) }">
                        <option value="">اختاري…</option>
                        @foreach ($this->branches() as $b)
                            <option value="{{ $b->id }}" @selected((string) $branch_id === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field name="event_type_id" label="نوع المناسبة" required>
                    <select id="event_type_id" class="in" wire:model="event_type_id">
                        <option value="">اختاري…</option>
                        @foreach ($this->eventTypes() as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <livewire:customers.customer-picker wire:model.live="customer_id" />
                <livewire:customers.customer-form />
                <div class="g2">
                    <x-date name="event_date" label="التاريخ" required wire:model="event_date" x-on:change="pastDate($event.target)" />
                    <x-time name="start" label="وقت البداية" wire:model.live.blur="start" />
                    <x-time name="end" label="وقت النهاية" wire:model.live.blur="end" x-on:change="endCheck($event.target)" />
                </div>
                @if ($ends_next_day)
                    <p class="hint" data-next-day>تنتهي في اليوم التالي.</p>
                @endif
                <x-field name="venue" label="المكان">
                    <input id="venue" class="in" maxlength="100" list="venues" autocomplete="off" wire:model="venue">
                    <datalist id="venues">
                        @foreach ($this->venues() as $v)
                            <option value="{{ $v }}">
                        @endforeach
                    </datalist>
                </x-field>
                <x-field name="map_url" label="رابط الخريطة">
                    <div class="row">
                        <input id="map_url" class="in" dir="ltr" style="text-align:left" maxlength="500" placeholder="https://" wire:model="map_url">
                        <button type="button" class="btn o" data-paste
                                x-on:click="(navigator.clipboard && navigator.clipboard.readText ? navigator.clipboard.readText() : Promise.reject()).then(x => { $wire.set('map_url', x.trim()); if (!/^https:\/\/\S+$/.test(x.trim())) Dania.toast(Dania.msg('E-017'), 'e'); }).catch(() => Dania.toast('لم يُسمح بقراءة الحافظة. الصقي الرابط يدوياً.', 'w'))">لصق</button>
                    </div>
                </x-field>
                <x-field name="address" label="العنوان التفصيلي">
                    <input id="address" class="in" maxlength="300" wire:model="address">
                </x-field>
                <x-field name="notes" label="ملاحظات">
                    <textarea id="notes" class="in" rows="3" maxlength="1000" wire:model="notes"></textarea>
                </x-field>
                <x-photos field="photos" label="صور مرفقة (حتى 10)" :items="$this->photoItems('photos')" />
            </section>

            {{-- 2 · البنود والأسعار (US-034-a): the package (12), the lines (13), the suggested price (14), the final price (15);
                 the elements (16) follow. A package or a kosha added over lines asks C-101 or C-104 first (JS). --}}
            <section @class(['card', 'bsec', 'on' => $step === 2]) data-s="2" id="sec-2">
                <h3><span class="n">2</span>البنود والأسعار</h3>

                @unless ($editing)
                <x-field name="package" label="الباقة">
                    <select id="package" class="in" data-package aria-label="اختيار باقة"
                            x-on:change="const id = $el.value; $el.value = ''; if (id === '') { return; } if ({{ count($lines) }} > 0) { Dania.confirm({ code: 'C-101', then: () => $wire.addPackage(id) }) } else { $wire.addPackage(id) }">
                        <option value="">اختاري باقة…</option>
                        @foreach ($packages as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                @endunless

                {{-- The lines in groups, as the prototype (B.GROUPS.event): each kind has its title and one «+» button on the
                     same line; a package's contents sit under the package. --}}
                <div data-lines>
                    @php
                        $lineGroups = [
                            ['type' => 'package', 'title' => 'الباقة', 'act' => null, 'label' => null],
                            ['type' => 'service', 'title' => 'الخدمات', 'act' => 'add-service', 'label' => 'خدمة'],
                            ['type' => 'kosha', 'title' => 'الكوشة', 'act' => 'add-kosha', 'label' => 'كوشة'],
                            ['type' => 'inventory_item', 'title' => 'أغراض المخزون', 'act' => 'add-inventory', 'label' => 'غرض من المخزون'],
                            ['type' => 'external_item', 'title' => 'المخزون الخارجي', 'act' => 'add-external', 'label' => 'غرض من مورد'],
                            ['type' => 'product', 'title' => 'المنتجات', 'act' => 'add-product', 'label' => 'منتج'],
                            ['type' => 'other_request', 'title' => 'طلبات أخرى', 'act' => 'add-other', 'label' => 'طلب آخر'],
                            ['type' => \App\Support\BookingLines::EXTERNAL_PAYMENT, 'title' => 'مدفوعات خارجية', 'act' => 'add-payment', 'label' => 'مدفوع خارجي'],
                        ];
                    @endphp
                    @foreach ($lineGroups as $g)
                        <div class="lgrp" data-group="{{ $g['type'] }}" @if ($loop->first) style="border:0;margin-top:0;padding-top:0" @endif>
                            <div class="hd">
                                <h4>{{ $g['title'] }}</h4>
                                @if ($g['act'] && ! $editing)
                                    <button type="button" class="btn sm o" data-act="{{ $g['act'] }}" wire:click="openLine('{{ $g['type'] }}')"><x-icon name="plus" /> {{ $g['label'] }}</button>
                                @endif
                            </div>
                            @forelse (array_values(array_filter($lineTree, fn ($n) => $n['row']['type'] === $g['type'])) as $node)
                                @include('livewire.bookings.partials.form-line', ['row' => $node['row'], 'index' => $node['index'], 'kid' => false, 'warning' => $node['warning']])
                                @foreach ($node['children'] as $child)
                                    @include('livewire.bookings.partials.form-line', ['row' => $child['row'], 'index' => $child['index'], 'kid' => true, 'warning' => $child['warning']])
                                @endforeach
                            @empty
                                <p class="emptyl">لا يوجد.</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>

                <div class="sep"></div>
                <dl class="sum" data-amounts>
                    <dt>السعر المقترح</dt><dd class="num" data-suggested>{{ Money::format($suggested) }}</dd>
                </dl>
                <x-amount name="final_price" label="السعر النهائي" required wire:model.live.blur="final_price" />
                @if ($finalDiff)
                    <p class="small" data-final-diff>{{ $finalDiff }}</p>
                @endif
                @if ($differs)
                    <button type="button" class="btn sm o" data-act="accept-suggested" wire:click="acceptSuggested">اعتماد السعر المقترح</button>
                @endif

                {{-- «+ مورد جديد» in BKG-08 (field 10) opens SUP-02 in its short form (US-034-c) --}}
                <livewire:suppliers.supplier-form />

                @if ($lineWindow !== null)
                    <livewire:bookings.line-editor :branch-id="(int) $branch_id" :kind="$lineWindow['kind']" :index="$lineWindow['index']" :prefill="$lineWindow['prefill']" :timing="$timing" :held="$lineWindow['held']" :event-date="$bookingDate" :booking-id="$bookingId" :key="'line-'.($lineWindow['index'] ?? 'new').'-'.$lineWindow['kind']" />
                @endif

                <div class="sep"></div>
                <div class="lgrp" style="border:0;margin:0;padding:0" data-elements>
                    <div class="hd">
                        <h4>عناصر الحفل</h4>
                        <div style="position:relative" x-data="{ open: false }">
                            <button type="button" class="btn sm o" data-addel x-on:click="open = !open" @disabled($left->isEmpty())><x-icon name="plus" /> عنصر</button>
                            <div class="menu card" role="menu" x-show="open" x-cloak x-on:click.outside="open = false" style="top:40px">
                                @foreach ($left as $el)
                                    <button type="button" role="menuitem" data-add-element="{{ $el->id }}" x-on:click="open = false; $wire.addElement({{ $el->id }})"><x-icon name="plus" /> {{ $el->name }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <p class="hint">أدخلي المطلوب فقط، والباقي يظهر في العقد «لا ينطبق».</p>
                    @forelse ($elements as $i => $el)
                        <div class="org-row" wire:key="el-{{ $el['id'] }}" data-element="{{ $el['id'] }}">
                            <b>{{ $choices[$el['id']]->name ?? '' }}</b>
                            <div @class(['f', 'bad' => $errors->has("elements.$i.value") || $errors->has("elements.$i.id")]) style="margin:0">
                                <input class="in" maxlength="300" placeholder="التفاصيل" aria-label="تفاصيل {{ $choices[$el['id']]->name ?? '' }}" wire:model="elements.{{ $i }}.value">
                                <div class="ferr" role="alert">{{ $errors->first("elements.$i.value") ?: $errors->first("elements.$i.id") }}</div>
                            </div>
                            <button type="button" class="btn sm g" data-remove-element wire:click="removeElement({{ $i }})">حذف</button>
                        </div>
                    @empty
                        <div class="emptyl">لا توجد عناصر مضافة.</div>
                    @endforelse
                </div>
            </section>

            {{-- 3 · الفريق (US-037-a): the team is kept here and saved with the booking; BKG-09 opens over the form --}}
            <section @class(['card', 'bsec', 'on' => $step === 3]) data-s="3" id="sec-3">
                <h3><span class="n">3</span>الفريق</h3>
                <dl class="sum">
                    <dt>مثبّتة الحجز</dt><dd data-creator>{{ $creator }}</dd>
                    <dt>المسؤولة عن المتابعة</dt><dd data-follower>{{ $follower }}</dd>
                </dl>

                @unless ($editing)
                <div class="row" style="margin:8px 0;flex-wrap:wrap;gap:6px">
                    <button type="button" class="btn sm" data-act="assign-form" wire:click="openTeam()"><x-icon name="plus" /> تعيين شخص</button>
                    @if (count($teamRows) >= 2)
                        <button type="button" class="btn sm o" data-act="colour-form" wire:click="openColour">لون اللباس للمجموعة</button>
                    @endif
                </div>
                @endunless
                @if ($editing)
                    <div class="row" style="margin:8px 0"><a class="btn sm o" href="{{ route('bkg07', ['booking' => $bookingId, 'tab' => 'team']) }}" data-act="manage-team">إدارة الفريق من صفحة الحجز</a></div>
                @endif
                @forelse ($teamRows as $i => $r)
                    <div class="trow" data-form-assignment="{{ $i }}">
                        <div>
                            <b>{{ $r['name'] }}</b> <span class="muted">· {{ $r['role'] }}</span>
                            <div class="small"><span class="num">{{ $r['amount'] }}</span>@if ($r['color']) · {{ $r['color'] }}@endif @if ($r['note']) · {{ $r['note'] }}@endif</div>
                        </div>
                        @unless ($editing)
                        <div class="row" style="gap:6px">
                            <button type="button" class="btn sm o" data-act="edit-form" wire:click="openTeam({{ $i }})">تعديل</button>
                            <button type="button" class="btn sm o" data-act="remove-form" style="color:var(--err)" wire:click="removeTeamRow({{ $i }})">إزالة</button>
                        </div>
                        @endunless
                    </div>
                @empty
                    <p class="muted small" data-team-empty>لم يُعيَّن أحد بعد.</p>
                @endforelse

                {{-- BKG-03 fields 18–19 «المواصلات» and «السائق» (US-037-c): a driver is a team row with the role «سائق» --}}
                <div class="sep"></div>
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

                @if ($teamWindow !== null)
                    <livewire:bookings.team-assignment :index="$teamWindow['index']" :prefill="$teamWindow['prefill']" :others="$teamOthers" :key="'team-form-'.($teamWindow['index'] ?? 'new')" />
                @endif
                @if ($colouring)
                    <livewire:bookings.group-colour :members="$colourMembers" :key="'colour-form-'.$bookingId" />
                @endif
            </section>

            {{-- 4 · الدفع والمراجعة (US-036): the deposit and the summary; the security section comes with US-038 --}}
            <section @class(['card', 'bsec', 'on' => $step === 4]) data-s="4" id="sec-4">
                <h3><span class="n">4</span>الدفع والمراجعة</h3>
                @unless ($editing)
                <x-amount name="deposit" label="العربون" required wire:model.live.blur="deposit" />
                <x-field name="pay_method" label="طريقة الدفع" required>
                    <div class="seg" role="radiogroup" aria-label="طريقة الدفع">
                        @foreach ($this->payMethods() as $value => $label)
                            <label class="chip pick"><input type="radio" name="pay_method" value="{{ $value }}" wire:model.live="pay_method" data-method="{{ $value }}"> {{ $label }}</label>
                        @endforeach
                    </div>
                </x-field>
                @if ($this->showsBox() || trim($security) !== '')
                    <x-field name="cash_branch_id" label="الصندوق" required>
                        <select id="cash_branch_id" class="in" wire:model="cash_branch_id">
                            <option value="">اختاري…</option>
                            @foreach ($this->branches() as $br)
                                <option value="{{ $br->id }}">{{ $br->name }}</option>
                            @endforeach
                        </select>
                    </x-field>
                @endif
                @if ($this->showsReference())
                    <x-field name="reference_no" label="رقم المرجع">
                        <input id="reference_no" class="in" dir="ltr" maxlength="50" wire:model="reference_no">
                    </x-field>
                @endif
                {{-- US-038 · fields 26–28, the security deposit (BKG-03 #26): a draft keeps it unrecorded; «حفظ وتأكيد» records it --}}
                @if ($securityOpen)
                    <x-amount name="security" label="مبلغ التأمين" wire:model.live.blur="security" />
                    <x-field name="security_type" label="النوع" required>
                        <div class="seg" role="radiogroup" aria-label="النوع">
                            @foreach (\App\Enums\SecurityType::cases() as $t)
                                <label class="chip pick"><input type="radio" name="security_type" value="{{ $t->value }}" wire:model.live="security_type" data-security-type="{{ $t->value }}"> {{ $t->label() }}</label>
                            @endforeach
                        </div>
                    </x-field>
                    <x-field name="security_method" label="طريقة الدفع" required>
                        <div class="seg" role="radiogroup" aria-label="طريقة دفع التأمين">
                            @foreach ([PaymentMethod::Cash, PaymentMethod::Cliq, PaymentMethod::Bank] as $m)
                                <label class="chip pick"><input type="radio" name="security_method" value="{{ $m->value }}" wire:model.live="security_method" data-security-method="{{ $m->value }}"> {{ $m->label() }}</label>
                            @endforeach
                        </div>
                    </x-field>
                @else
                    <div class="row" style="justify-content:flex-end"><button type="button" class="btn sm o" wire:click="$set('securityOpen', true)" data-act="sec-open"><x-icon name="plus" /> تأمين</button></div>
                @endif
                @endunless
                <div class="sep"></div>
                @if ($editing && $changes)
                    <h4 style="margin:0 0 6px;font-size:14px">مراجعة التغييرات</h4>
                    <dl class="sum" data-changes>
                        @foreach ($changes as $c)
                            <dt>{{ $c['field'] }}</dt><dd>{{ $c['from'] }} ← {{ $c['to'] }}</dd>
                        @endforeach
                    </dl>
                    <div class="sep"></div>
                @endif
                <h4 style="margin:0 0 6px;font-size:14px">الملخص</h4>
                <dl class="sum" data-summary>
                    @foreach ($this->summary() as $k => $v)
                        <dt>{{ $k }}</dt><dd>{{ $v }}</dd>
                    @endforeach
                    <dt>السعر النهائي</dt><dd class="num">{{ \App\Support\Money::format($totals['final']) }}</dd>
                    <dt>المتبقي</dt><dd class="num">{{ \App\Support\Money::format($totals['remaining']) }}</dd>
                </dl>
            </section>
        </form>
    </div>

    <div class="fbar">
        <div class="tot" data-totals><span>السعر النهائي<b data-tfinal>{{ \App\Support\Money::format($totals['final']) }}</b></span><span>المتبقي<b data-trem>{{ \App\Support\Money::format($totals['remaining']) }}</b></span></div>
        <div class="btns only-mob" data-bm>
            @if ($step > 1)<button type="button" class="btn o" data-prev wire:click="previous">السابق</button>@endif
            @if ($step < 4)
                <button type="button" class="btn" data-next wire:click="next">التالي</button>
            @elseif ($editing)
                <button type="button" class="btn" data-save data-save-changes x-on:click="saveChanges()" wire:loading.attr="disabled">حفظ التعديلات</button>
            @else
                <button type="button" class="btn" data-save data-saveconf x-on:click="confirmBooking()" wire:loading.attr="disabled">حفظ وتأكيد</button>
                <button type="button" class="btn o" data-save x-on:click="draft()" wire:loading.attr="disabled">حفظ كمسودة</button>
            @endif
        </div>
        <div class="btns only-desk" data-bd>
            @if ($editing)
                <button type="button" class="btn" data-save data-save-changes x-on:click="saveChanges()" wire:loading.attr="disabled">حفظ التعديلات</button>
            @else
                <button type="button" class="btn" data-save data-saveconf x-on:click="confirmBooking()" wire:loading.attr="disabled">حفظ وتأكيد</button>
                <button type="button" class="btn o" data-save x-on:click="draft()" wire:loading.attr="disabled">حفظ كمسودة</button>
            @endif
        </div>
    </div>
</div>
