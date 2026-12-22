# Developer prompts — EP03 · Customers and loyalty points

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP03 - Customers and loyalty points" (32 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 15 | US-019 Create and edit customers | Must | US-001 |
| 16 | US-020 View the customer list and customer file | Must | US-019 |
| 94 | US-083 Earn loyalty points on confirmed payments | Should | US-065, US-011 |
| 95 | US-084 Pay part of a booking with loyalty points | Should | US-035, US-083, US-011 |
| 96 | US-085 View a customer's points balance and history | Should | US-020, US-083 |
| 97 | US-086-a Reverse points when payments or bookings are cancelled | Should | US-041, US-084 |
| 98 | US-086-b Show points payments outside the boxes and as a cost in profit | Should | US-084, US-068, US-079 |

---

## US-019 · Create and edit customers

### PROJECT CONTEXT (read first; overrides any "agreed stack" wording below)
- App: Dania Baibars System, internal Arabic RTL app, 2 branches in Irbid. Roles: SA, AD, EM, WH.
- Stack: Laravel 12, PHP 8.5, MySQL 8.4 (databases dania_dev, dania_test). Frontend: Livewire 3 + Alpine.js, Blade views.
- Tests: Pest; browser-only criteria use the Pest browser plugin. Criteria that cannot be automated are marked "manual QA" in the PR.
  Name each test after its criterion: "<STORY> AC-n <short title>" in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).
- Repo: github.com/Zkzaina/DaniaBaiberSystem; local folder C:\Users\User\Documents\DaniaBaiberSystem (Windows).
- Git: never commit to main. Branch <name>/<story-id>-<slug> (e.g. zeina/us-001-sign-in); one story per branch; open a PR; all tests green.
  Never commit: references/ folder, .env, passwords, keys, real customer data.
- ERD v0.1 was written for PostgreSQL: translate it to MySQL 8.4 and list every deviation (partial unique indexes, jsonb, enums) in the PR.
- Money: integer fils (1 JOD = 1000) via one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar; RTL; mobile-first from 360 px.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801...), copied from the FSD .md, never from a PDF.
- Auth: phone-number login, no email. Session driver: database. Remember-me 30 days; idle session 12 h.
- WhatsApp, push and other providers: behind an interface; tests use a fake. Until US-090 is built, the "log" driver records the message and sends nothing; say so in the PR.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders; no real phone numbers.
- Sources, in priority order: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1. Where an acceptance criterion already picks the FSD, follow the criterion.
  Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and sample names.
- Items marked [تعديل مراجعة] were approved by the team on 22-12-2026 and override the sections below where they differ.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

### ROLE
You are a developer on the Dania Baibars System, an events management system for two branches in Irbid (Baianati client project). Build this one user story completely, test it, and build nothing beyond it.

### STORY
US-019 · Create and edit customers  
Epic: EP03 Customers and loyalty points · Priority: Must · Execution order: 15 of 99  
As a staff member (EM), I want to add a customer or edit one, from the customer list or from inside a booking form, so that each customer has one record that bookings, credit and points attach to.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): CUS-02 (all actions); CUS-03 actions #2  
Out of scope: customer file and list (US-020); loyalty history (US-085)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 0791234567 is registered to «أم أحمد», when it is typed for a new customer, then E-301 shows with her name and no duplicate customer is saved. (CUS-02, BR-101)  
AC-2. Given a form with neither name nor phone, when the user taps «حفظ», then E-302 shows. (CUS-02, A-60)  
AC-3. Given the phone typed as +962791234567, when saved, then it is stored as 962791234567 and shown as 079 123 4567. (CUS-02, CMP-08)  
AC-4. Given the customer picker inside a booking form, when the user types a number that already exists, then the existing customer is offered, with her credit and loyalty points balance under the field. (CMP-10, BR-101, BR-195)  
AC-5. Given a new customer with a phone and an empty WhatsApp field, when saved, then the WhatsApp number defaults to the phone number. (BR-100)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] There is no way to open CUS-02 yet: CUS-01 and CUS-03 are built in US-020 and the booking form in US-030. Build CUS-02 as a Livewire component tested with component tests; US-020 links it to «+ عميل», «⋮ ← تعديل» and CUS-03 «تعديل». Move «CUS-03 action #2» to US-020.
- [تعديل مراجعة] Build CMP-10 (customer picker) in this story; no other story owns it: search by name or number after two characters, up to 10 results, «+ عميل جديد» opens CUS-02 in the short mode (name and phone only) and returns with the customer chosen, «بدون عميل» leaves it empty, and a typed number of another customer shows C-301. Test it as a component; US-030 places it in the booking form.
- [تعديل مراجعة] AC-4: credit and points balances come from later stories (credit ledger in US-020/US-041, points in US-083). Show the line under the field only for balances that exist, and test it in US-020 (credit) and US-085 (points). Here, test only that typing an existing number offers that customer.
- [تعديل مراجعة] Phone uniqueness ignores soft-deleted customers (US-016 AC-1 needs a deleted customer's number to be reusable). MySQL has no partial unique index: add a unique index on a generated column that is the phone when deleted_at is NULL and NULL otherwise, and also validate in the form. Compare numbers in the stored 962… form.
- [تعديل مراجعة] Check for a duplicate when the phone field loses focus (FSD), not only on save. E-301 shows the existing customer's name with «فتح ملفه»; that link opens the «قيد البناء» placeholder until US-020 builds CUS-03, and asks C-001 if there are changes.
- [تعديل مراجعة] AC-5: the WhatsApp number follows the phone number until the user edits it, and on edit too (FSD field 3). Fields 3 to 6 do not show in the short mode. «المنطقة» suggests areas already saved.
- [تعديل مراجعة] When opened from CMP-10, the search text fills the name, or the phone if it is a number. Save shows S-301 and writes an audit line for the new customer and for each changed field.
- [تعديل مراجعة] WH has no access to customers (BR-004): test that WH is refused on the server for CUS-02 and CMP-10 search.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-100** صفحة العملاء للمديرة والموظفات: الاسم، الرقم، رقم واتساب (افتراضياً نفس…
- **BR-101** منع تكرار العميل برقم الهاتف إن وُجد، والبحث بالاسم أو الرقم أثناء إنشاء الحجز
- **BR-195** رصيد النقاط وسجلها في ملف العميل وعند الحجز أو الدفعة فقط…

Workflow (Workflow Document v1.3): WF-25, WF-85  
Data (ERD v0.1 tables): customers  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-13: BR-100 is used for two different rules: §15 (customer page) and §1.4 (customer credit movement log).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] CUS-02 #1 «حفظ»: S-301, E-002, E-301, E-302
- [ ] CUS-02 #2 «فتح ملفه»: E-301
- [ ] CUS-02 field 1 الاسم: E-302
- [ ] CUS-02 field 2 رقم الهاتف: E-002, E-301
- [ ] CUS-02 field 3 رقم واتساب: E-002
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-60 | العميل يحتاج اسماً أو رقماً على الأقل. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-301 | هذا الرقم مسجل للعميل {الاسم}. |
| E-302 | أدخل الاسم أو رقم الهاتف على الأقل. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-301 | تم حفظ بيانات العميل. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| customers | العملاء | name، phone (فريد إن وُجد)، whatsapp، area، source، notes | bookings، customer_credit_ledger، customer_points_ledger |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### CUS-02 · نموذج عميل

**التعريف**

- الوحدة: العملاء · المنصة: نافذة منبثقة بوضعين: كامل (من CUS-01 وCUS-03)، ومختصر بالاسم والرقم فقط (من CMP-10 داخل الحجز).

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: إضافة عميل أو تعديله (BR-100).

- الدخول من: CUS-01، CUS-03، CMP-10. الخروج إلى: الشاشة التي فتحتها (ومن CMP-10 يعود بالعميل محدداً).

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاسم · name | نص (100) | الاسم أو الرقم على الأقل | — | E-302 «أدخل الاسم أو رقم الهاتف على الأقل.»، E-009 | فارغ، أو نص البحث المكتوب في CMP-10 إن لم يكن رقماً | — | SA، AD، EM | يقبل لقباً (الملحق أ-3) \[ASSUMPTION A-60\] |
| 2 | رقم الهاتف · phone | CMP-08 | الاسم أو الرقم على الأقل | صيغة CMP-08، وغير مسجل لعميل آخر | E-002، E-301 «هذا الرقم مسجل للعميل {الاسم}.» مع رابط «فتح ملفه» | فارغ، أو نص البحث إن كان رقماً | — | SA، AD، EM | التحقق من التكرار فور مغادرة الحقل (BR-101) |
| 3 | رقم واتساب · whatsapp | CMP-08 | لا | صيغة CMP-08 | E-002 | نفس رقم الهاتف ويتبعه حتى يُعدَّل | — | SA، AD، EM | لا يظهر في الوضع المختصر. الرسائل تُرسل إليه |
| 4 | المنطقة · area | نص (100) مع اقتراحات من المناطق المسجلة | لا | — | E-009 | فارغ | — | SA، AD، EM | لا يظهر في الوضع المختصر |
| 5 | مصدر العميل · source | اختيار: إنستغرام، واتساب، زيارة، توصية، الموقع | لا | — | — | فارغ | BR-100 | SA، AD، EM | لا يظهر في الوضع المختصر |
| 6 | ملاحظات · notes | نص (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا يظهر في الوضع المختصر |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق ويحفظ | — | S-301 «تم حفظ بيانات العميل.» | E-002، E-009، E-301، E-302، E-905، E-900 | عميل جديد أو معدّل، وقيد سجل، والعودة للشاشة السابقة |
| 2 | «فتح ملفه» | داخل رسالة E-301 | SA، AD، EM | عند ظهور E-301 في الوضع الكامل | يفتح CUS-03 للعميل الموجود | C-001 إن وُجدت تغييرات | — | — | تنقّل |
| 3 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-100، BR-101، A-60. تغيير رقم العميل لا يغيّر الرسائل المرسلة سابقاً، والرسائل اللاحقة تُرسل للرقم الجديد. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء عميل، تعديل كل حقل.

**معايير القبول**

1. بافتراض الرقم 0791234567 مسجل للعميلة «أم أحمد»، عندما يُكتب لعميل جديد، فإن E-301 يظهر بالاسم ولا يُحفظ عميل مكرر.

2. بافتراض نموذج بلا اسم ولا رقم، عندما تنقر «حفظ»، فإن E-302 يظهر.

3. بافتراض رقم مكتوب بصيغة +962791234567، عند الحفظ، فإنه يُخزّن 962791234567 ويُعرض 079 123 4567.

(Only actions #2 of CUS-03 belong to this story; the other action rows are omitted.)

#### CUS-03 · ملف العميل

**التعريف**

- الوحدة: العملاء · المنصة: صفحة بتبويبات.

- الأدوار: SA وAD: كل الإجراءات وتبويب «السجل». EM: كلها عدا الحذف و«السجل». WH: لا وصول.

- الغرض: كل ما يخص العميل في مكان واحد (BR-100).

- الدخول من: CUS-01، BKG-07، GEN-01، REV-02. الخروج إلى: BKG-07، BKG-02، CUS-02، REV-02.

**التخطيط:** بطاقة الرأس (الاسم، الرقم مع «اتصال» و«واتساب»، المنطقة، المصدر، الملاحظات)؛ مؤشرات: عدد الحجوزات، مجموعها، المدفوع، المتبقي عليه، الرصيد الدائن، نقاط الولاء («{ن} نقطة = {ق} د.أ»، وبالأحمر إن كان سالباً)، متوسط تقييمه؛ الأزرار؛ التبويبات: «الحجوزات» (الرقم، النوع، التاريخ، الحالة، السعر النهائي، المتبقي، الأحدث أولاً)، «سجل الرصيد» (التاريخ، الحركة، المبلغ بإشارة، الرصيد بعدها، الحجز)، «سجل النقاط» (التاريخ، الحركة، النقاط بإشارة، الرصيد بعدها، الحجز، من نفّذ؛ الأحدث أولاً) (BR-195)، «التقييمات» (النجوم، الملاحظات، التاريخ، الحجز)، «السجل» (CMP-15).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 2 | «تعديل» | بطاقة الرأس | SA، AD، EM | دائماً | يفتح CUS-02 | — | — | — | — |

**الحالات:** CMP-04. فارغ لكل تبويب: «لا توجد حجوزات.»، «لا توجد حركات على الرصيد.»، «لا توجد حركات نقاط.»، «لا توجد تقييمات.». عميل محذوف: E-904.

**قواعد العمل:** BR-100، BR-080، BR-190 إلى BR-198 (6.4). **الإشعارات:** لا توجد. **سجل التدقيق:** حذف.

**معايير القبول**

1. بافتراض عميلة أُلغي حجزها بعربون 100 ثم استخدمت 60 في حجز جديد، عندما يُفتح «سجل الرصيد»، فإن الحركتين تظهران (+100 ثم −60) والرصيد 40.

2. بافتراض موظفة (EM)، عندما تفتح الملف، فإن زر «حذف» وتبويب «السجل» لا يظهران.

3. بافتراض عميلة دفعت عربون 45 ثم دفعة 35 نقداً على حجز واحد وأُكِّد القيدان، عندما يُفتح «سجل النقاط»، فإن الحركتين تظهران (+4 ثم +4) والرصيد 8 نقاط = 0.800 د.أ.

4. بافتراض عميلة رصيدها 10 نقاط استخدمتها كلها، عندما يُلغى قيد دفعة مؤكدة كسبت 5 نقاط، فإن حركة «خصم بعد إلغاء دفعة» −5 تظهر والرصيد −5 بالأحمر، ولا تظهر «نقاط الولاء» في طرق الدفع.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- CUS-02 «عميل جديد» (window)
  - Fields and filters: الاسم · رقم الهاتف · رقم واتساب · المنطقة · مصدر العميل · ملاحظات
  - Buttons: إغلاق · حفظ · إلغاء
- CUS-03 «رهف الشرع»
  - Tabs: الحجوزات · سجل الرصيد · سجل النقاط · التقييمات · السجل
  - Table columns: الرقم · النوع · التاريخ · الحالة · السعر النهائي · المتبقي
  - Buttons: تعديل · حجز جديد · حذف · اتصال · واتساب · الحجوزات · سجل الرصيد · سجل النقاط · التقييمات · السجل

### RULES FOR EVERY STORY
- Check the role on the server for every request; hiding a button is not security (NFR-08). Warehouse users never receive customer data, prices or amounts (BR-004).
- Arabic right-to-left interface; phone first, 360 px minimum width; dates, times and JOD amounts per FSD §7.3. Store money as integer fils (ERD T-02).
- Every create, edit, delete and money action writes an audit line (FSD §7.5). Delete means soft delete to the recycle bin (deleted_at). Saves check the record version and show E-905 on conflict.
- With no connection, keep the user's input, disable saving and show W-901 (FSD §7.4).
- Use the message texts above exactly. Do not add fields, buttons, rules or messages that are not in this prompt.
- If this prompt, the FSD text and the prototype disagree, stop and report the conflict; do not choose.
- Use the project's agreed technology stack and code conventions; the stack is not yet written in the project documents (UC-26).

### DEFINITION OF DONE
1. Every acceptance criterion passes as an automated test named AC-1, AC-2, and so on.
2. Every field rule, button state, message and audit entry in the screen specification is implemented for the actions in scope.
3. Permissions are tested for each role in this prompt, and refused for the others.
4. Database changes are migrations that follow ERD v0.1 (tables, keys, soft delete, version column).
5. The code is reviewed, merged and deployed to the test environment, where QA can run the criteria.

### OUTPUT REQUIRED
- The implementation (interface, server side, migrations).
- The automated tests, mapped to AC-1..AC-n.
- A short note listing any conflict, gap or assumption you met.

---

## US-020 · View the customer list and customer file

### PROJECT CONTEXT (read first; overrides any "agreed stack" wording below)
- App: Dania Baibars System, internal Arabic RTL app, 2 branches in Irbid. Roles: SA, AD, EM, WH.
- Stack: Laravel 12, PHP 8.5, MySQL 8.4 (databases dania_dev, dania_test). Frontend: Livewire 3 + Alpine.js, Blade views.
- Tests: Pest; browser-only criteria use the Pest browser plugin. Criteria that cannot be automated are marked "manual QA" in the PR.
  Name each test after its criterion: "<STORY> AC-n <short title>" in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).
- Repo: github.com/Zkzaina/DaniaBaiberSystem; local folder C:\Users\User\Documents\DaniaBaiberSystem (Windows).
- Git: never commit to main. Branch <name>/<story-id>-<slug> (e.g. zeina/us-001-sign-in); one story per branch; open a PR; all tests green.
  Never commit: references/ folder, .env, passwords, keys, real customer data.
- ERD v0.1 was written for PostgreSQL: translate it to MySQL 8.4 and list every deviation (partial unique indexes, jsonb, enums) in the PR.
- Money: integer fils (1 JOD = 1000) via one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar; RTL; mobile-first from 360 px.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801...), copied from the FSD .md, never from a PDF.
- Auth: phone-number login, no email. Session driver: database. Remember-me 30 days; idle session 12 h.
- WhatsApp, push and other providers: behind an interface; tests use a fake. Until US-090 is built, the "log" driver records the message and sends nothing; say so in the PR.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders; no real phone numbers.
- Sources, in priority order: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1. Where an acceptance criterion already picks the FSD, follow the criterion.
  Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and sample names.
- Items marked [تعديل مراجعة] were approved by the team on 22-12-2026 and override the sections below where they differ.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

### ROLE
You are a developer on the Dania Baibars System, an events management system for two branches in Irbid (Baianati client project). Build this one user story completely, test it, and build nothing beyond it.

### STORY
US-020 · View the customer list and customer file  
Epic: EP03 Customers and loyalty points · Priority: Must · Execution order: 16 of 99  
As a staff member (EM), I want to list, search and open customer files with their bookings, credit and reviews, so that I know a customer's history before I talk to her.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-019 Create and edit customers

### SCOPE
Functional requirements (FSD screen and action numbers): CUS-01 (all actions); CUS-03 actions #1, #3, #4, #5, #6, #7, #8  
Out of scope: add or edit (US-019); points history tab (US-085)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a customer with number 0791234567, when the user searches «1234567» in CUS-01, then the customer appears. (CUS-01, BR-100)  
AC-2. Given a staff member (EM), when she opens the «⋮» menu in CUS-01 or the customer file, then «حذف» is not shown, and CUS-03 has no «السجل» tab. (CUS-01, CUS-03, A-08)  
AC-3. Given a customer with one booking, when the manager tries to delete her, then E-303 shows and the customer is not deleted. (CUS-01, A-08)  
AC-4. Given a customer whose booking was cancelled with a 100 JOD deposit and who then used 60 JOD of credit on a new booking, when «سجل الرصيد» is opened, then two lines show (+100 then −60) and the balance is 40. (CUS-03, BR-080)  
AC-5. Given a filtered customer list, when the user taps «تصدير», then the Excel file holds only the filtered rows. (BR-140, CMP-11)  
AC-6. Given the customer list, when it is shown, then no loyalty points column or balance appears in CUS-01. (BR-195)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3 and the bookings parts depend on the bookings table from US-030 (order 24). Until then, the bookings count, total, last booking, the «الحجوزات» tab and the E-303 check have no data. Put them in one CustomerStats query, show 0 / «—» for now, and move AC-3 to US-030 (or mark it todo() and finish it there). Deleting a customer is blocked by a booking in any status (gap log).
- [تعديل مراجعة] AC-4: create customer_credit_ledger (ERD) in this story and test the «سجل الرصيد» tab with rows inserted directly; the rows are written later by US-041 (cancel) and US-035 (payment by credit). The balance is the sum of the rows and is never negative.
- [تعديل مراجعة] Count bookings and «آخر حجز» without drafts and cancelled bookings, and apply the same rule to the «له حجوزات قادمة» filter (gap log CUS-01).
- [تعديل مراجعة] CUS-01 search covers name, phone and WhatsApp number, with digits matched inside the stored 962… number so «1234567» finds 0791234567 (AC-1).
- [تعديل مراجعة] Show «بدون اسم» for a customer without a name. Default sort is last booking, newest first. Export (CMP-11, «العملاء») adds WhatsApp number, notes, date added and average rating, and holds only the filtered rows (AC-5).
- [تعديل مراجعة] Screens of later stories open the «قيد البناء» placeholder: «+ حجز جديد» (BKG-02, US-030), clicking a booking or ledger line (BKG-07, US-048), clicking a rating (REV-02, US-070). The «التقييمات» tab and average rating show their empty state until US-069.
- [تعديل مراجعة] Wire CUS-02 from US-019: «+ عميل», «⋮ ← تعديل» and CUS-03 «تعديل» (CUS-03 action #2 moved here).
- [تعديل مراجعة] The points indicator and the «سجل النقاط» tab are built in US-085; leave them out here. AC-2: also test that EM is refused on the server when calling delete directly, and that WH has no access to CUS-01 or CUS-03.
- [تعديل مراجعة] Sorting and paging on summed columns (total, credit, last booking) must stay under 2 s (NFR-01): compute them with grouped subqueries and index bookings.customer_id and the ledger's customer_id.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-080** العربون: دفعة من سعر الحجز، لا تُرد عند الإلغاء وتتحول رصيداً للعميل يستخدمه…
- **BR-100** صفحة العملاء للمديرة والموظفات: الاسم، الرقم، رقم واتساب (افتراضياً نفس…
- **BR-140** كل قائمة (حجوزات، عملاء، فري لانسرز، تقييمات، مخزون، إيرادات ومدفوعات)…
- **BR-195** رصيد النقاط وسجلها في ملف العميل وعند الحجز أو الدفعة فقط…

Workflow (Workflow Document v1.3): WF-25  
Data (ERD v0.1 tables): customers, bookings, customer_credit_ledger, reviews  
Non-functional constraints (FSD §12):
- NFR-01 (Performance): Any list (25 rows) or booking page opens in under 2 s on 4G for 95% of requests
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-13: BR-100 is used for two different rules: §15 (customer page) and §1.4 (customer credit movement log).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] CUS-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] CUS-01 #3 البحث، «فلترة»، «تطبيق»، «مسح الكل»، «×»: E-016
- [ ] CUS-01 #9 «⋮» ثم «حذف»: C-002, S-002, E-303
- [ ] CUS-03 #5 «حذف»: C-002, S-002, E-303
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-08 | حذف العميل للمديرة فقط، ولا يُحذف عميل له حجوزات. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-002 | سيُنقل «{الاسم}» إلى سلة المحذوفات، وتستطيع المديرة استعادته. هل تريد المتابعة؟ \[حذف\]\[تراجع\] |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-303 | لا يمكن حذف عميل له حجوزات. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-002 | تم الحذف ونُقل إلى سلة المحذوفات. |
| S-003 | تم تجهيز الملف. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| customers | العملاء | name، phone (فريد إن وُجد)، whatsapp، area، source، notes | bookings، customer_credit_ledger، customer_points_ledger |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| customer_credit_ledger | دفتر رصيد العميل | customer_id، booking_id، direction (in، out)، amount_fils، payment_id، note | customers، bookings |
| reviews | التقييمات | booking_id (فريد)، stars، comment، name، phone، event_type_id، submitted_at | bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### CUS-01 · قائمة العملاء

**التعريف**

- الوحدة: العملاء · المنصة: هاتف (بطاقات) وحاسوب (جدول).

- الأدوار: SA وAD: كل الإجراءات بما فيها الحذف. EM: عرض وإضافة وتعديل وتصدير، دون حذف \[ASSUMPTION A-08\]. WH: لا وصول (BR-004).

- الغرض: البحث عن العملاء وإدارتهم (BR-100).

- الدخول من: القائمة «العملاء». الخروج إلى: CUS-03، CUS-02.

**التخطيط:** الترويسة؛ الأزرار «+ عميل» و«تصدير»؛ البحث والفلاتر (CMP-02)؛ القائمة (CMP-03).

**القائمة**

- الأعمدة: الاسم (أو «بدون اسم»)، الرقم، المنطقة، المصدر، عدد الحجوزات (غير المسودة وغير الملغاة)، مجموع الحجوزات (مجموع الأسعار النهائية لها)، الرصيد الدائن، تاريخ آخر حجز.

- الترتيب الافتراضي: تاريخ آخر حجز تنازلياً؛ القابلة للترتيب: الاسم، عدد الحجوزات، المجموع، الرصيد، آخر حجز.

- الفلاتر: المصدر (متعدد)، المنطقة (نص)، «له رصيد دائن»، «له حجوزات قادمة»، تاريخ الإضافة (من، إلى؛ E-016).

- البحث في: الاسم، الرقم، رقم واتساب (BR-101).

- إجراءات الصف: النقر يفتح CUS-03؛ قائمة «⋮»: «تعديل»، «+ حجز جديد»، «اتصال»، «واتساب»، «حذف» (SA وAD). لا إجراءات جماعية.

- التصدير: CMP-11 باسم «العملاء»، ويضيف: رقم واتساب، الملاحظات، تاريخ الإضافة، متوسط التقييم.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ عميل» | أعلى القائمة | SA، AD، EM | دائماً | يفتح CUS-02 بوضع الإضافة | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | البحث، «فلترة»، «تطبيق»، «مسح الكل»، «×» الشرائح | أعلى القائمة | SA، AD، EM | دائماً | CMP-02 | — | — | E-016 | تحديث القائمة |
| 4 | عناوين الأعمدة والترقيم | الجدول | SA، AD، EM | دائماً | ترتيب، وCMP-03 | — | — | E-900 | — |
| 5 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح CUS-03 | — | — | E-904 | تنقّل |
| 6 | «⋮» ثم «تعديل» | الصف | SA، AD، EM | دائماً | يفتح CUS-02 بوضع التعديل | — | — | — | — |
| 7 | «⋮» ثم «+ حجز جديد» | الصف | SA، AD، EM | دائماً | يفتح BKG-02، والنموذج المختار يُفتح والعميل محدد | — | — | — | — |
| 8 | «⋮» ثم «اتصال» و«واتساب» | الصف | SA، AD، EM | للعميل رقم | CMP-08 | — | — | — | — |
| 9 | «⋮» ثم «حذف» | الصف | SA، AD | لا حجوزات للعميل | ينقله إلى سلة المحذوفات | C-002 | S-002 | E-303 «لا يمكن حذف عميل له حجوزات.»، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغ: «لا يوجد عملاء بعد.» مع «+ عميل».

**قواعد العمل:** BR-100، BR-101، BR-140، A-08. **الإشعارات:** لا توجد. **سجل التدقيق:** تصدير، حذف.

**معايير القبول**

1. بافتراض عميل رقمه 0791234567، عندما تبحث الموظفة عن «1234567»، فإن العميل يظهر.

2. بافتراض موظفة (EM)، عندما تفتح قائمة «⋮»، فإن «حذف» لا يظهر.

3. بافتراض عميل له حجز واحد، عندما تحاول المديرة حذفه، فإن E-303 يظهر.

(Only actions #1, #3, #4, #5, #6, #7, #8 of CUS-03 belong to this story; the other action rows are omitted.)

#### CUS-03 · ملف العميل

**التعريف**

- الوحدة: العملاء · المنصة: صفحة بتبويبات.

- الأدوار: SA وAD: كل الإجراءات وتبويب «السجل». EM: كلها عدا الحذف و«السجل». WH: لا وصول.

- الغرض: كل ما يخص العميل في مكان واحد (BR-100).

- الدخول من: CUS-01، BKG-07، GEN-01، REV-02. الخروج إلى: BKG-07، BKG-02، CUS-02، REV-02.

**التخطيط:** بطاقة الرأس (الاسم، الرقم مع «اتصال» و«واتساب»، المنطقة، المصدر، الملاحظات)؛ مؤشرات: عدد الحجوزات، مجموعها، المدفوع، المتبقي عليه، الرصيد الدائن، نقاط الولاء («{ن} نقطة = {ق} د.أ»، وبالأحمر إن كان سالباً)، متوسط تقييمه؛ الأزرار؛ التبويبات: «الحجوزات» (الرقم، النوع، التاريخ، الحالة، السعر النهائي، المتبقي، الأحدث أولاً)، «سجل الرصيد» (التاريخ، الحركة، المبلغ بإشارة، الرصيد بعدها، الحجز)، «سجل النقاط» (التاريخ، الحركة، النقاط بإشارة، الرصيد بعدها، الحجز، من نفّذ؛ الأحدث أولاً) (BR-195)، «التقييمات» (النجوم، الملاحظات، التاريخ، الحجز)، «السجل» (CMP-15).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | — | — | — | تنقّل |
| 3 | «+ حجز جديد» | بطاقة الرأس | SA، AD، EM | دائماً | يفتح BKG-02 والعميل محدد في النموذج | — | — | — | — |
| 4 | «اتصال» و«واتساب» | بطاقة الرأس | SA، AD، EM | يوجد رقم | CMP-08 | — | — | — | — |
| 5 | «حذف» | بطاقة الرأس | SA، AD | لا حجوزات | ينقله إلى السلة | C-002 | S-002 | E-303، E-900 | تنقّل إلى CUS-01، قيد سجل |
| 6 | التبويبات (5) | أسفل المؤشرات | SA، AD، EM؛ «السجل» SA وAD | دائماً | يعرض التبويب | — | — | — | — |
| 7 | النقر على حجز أو حركة رصيد أو حركة نقاط | التبويبات | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | — | تنقّل |
| 8 | النقر على تقييم | «التقييمات» | SA، AD، EM | دائماً | يفتح REV-02 | — | — | — | — |

**الحالات:** CMP-04. فارغ لكل تبويب: «لا توجد حجوزات.»، «لا توجد حركات على الرصيد.»، «لا توجد حركات نقاط.»، «لا توجد تقييمات.». عميل محذوف: E-904.

**قواعد العمل:** BR-100، BR-080، BR-190 إلى BR-198 (6.4). **الإشعارات:** لا توجد. **سجل التدقيق:** حذف.

**معايير القبول**

1. بافتراض عميلة أُلغي حجزها بعربون 100 ثم استخدمت 60 في حجز جديد، عندما يُفتح «سجل الرصيد»، فإن الحركتين تظهران (+100 ثم −60) والرصيد 40.

2. بافتراض موظفة (EM)، عندما تفتح الملف، فإن زر «حذف» وتبويب «السجل» لا يظهران.

3. بافتراض عميلة دفعت عربون 45 ثم دفعة 35 نقداً على حجز واحد وأُكِّد القيدان، عندما يُفتح «سجل النقاط»، فإن الحركتين تظهران (+4 ثم +4) والرصيد 8 نقاط = 0.800 د.أ.

4. بافتراض عميلة رصيدها 10 نقاط استخدمتها كلها، عندما يُلغى قيد دفعة مؤكدة كسبت 5 نقاط، فإن حركة «خصم بعد إلغاء دفعة» −5 تظهر والرصيد −5 بالأحمر، ولا تظهر «نقاط الولاء» في طرق الدفع.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- CUS-01 «العملاء»
  - Table columns: الاسم · الرقم · المنطقة · المصدر · عدد الحجوزات · مجموع الحجوزات · الرصيد الدائن · آخر حجز ▼
  - Buttons: عميل · تصدير · مسح · فلترة · إجراءات عائلة الروسان · إجراءات لانا القرعان · إجراءات رزان الملكاوي · إجراءات سلمى العمري · إجراءات عائلة الشبول · إجراءات فاطمة النعيمي · إجراءات دينا الزعبي · إجراءات جنى الخصاونة · إجراءات آلاء بني هاني · إجراءات أم يزن الحوراني · إجراءات أم فراس · إجراءات رهف الشرع · إجراءات ميس العزام · إجراءات منى الطعاني · إجراءات أم عمر
- CUS-03 «رهف الشرع»
  - Tabs: الحجوزات · سجل الرصيد · سجل النقاط · التقييمات · السجل
  - Table columns: الرقم · النوع · التاريخ · الحالة · السعر النهائي · المتبقي
  - Buttons: تعديل · حجز جديد · حذف · اتصال · واتساب · الحجوزات · سجل الرصيد · سجل النقاط · التقييمات · السجل

### RULES FOR EVERY STORY
- Check the role on the server for every request; hiding a button is not security (NFR-08). Warehouse users never receive customer data, prices or amounts (BR-004).
- Arabic right-to-left interface; phone first, 360 px minimum width; dates, times and JOD amounts per FSD §7.3. Store money as integer fils (ERD T-02).
- Every create, edit, delete and money action writes an audit line (FSD §7.5). Delete means soft delete to the recycle bin (deleted_at). Saves check the record version and show E-905 on conflict.
- With no connection, keep the user's input, disable saving and show W-901 (FSD §7.4).
- Use the message texts above exactly. Do not add fields, buttons, rules or messages that are not in this prompt.
- If this prompt, the FSD text and the prototype disagree, stop and report the conflict; do not choose.
- Use the project's agreed technology stack and code conventions; the stack is not yet written in the project documents (UC-26).

### DEFINITION OF DONE
1. Every acceptance criterion passes as an automated test named AC-1, AC-2, and so on.
2. Every field rule, button state, message and audit entry in the screen specification is implemented for the actions in scope.
3. Permissions are tested for each role in this prompt, and refused for the others.
4. Database changes are migrations that follow ERD v0.1 (tables, keys, soft delete, version column).
5. The code is reviewed, merged and deployed to the test environment, where QA can run the criteria.

### OUTPUT REQUIRED
- The implementation (interface, server side, migrations).
- The automated tests, mapped to AC-1..AC-n.
- A short note listing any conflict, gap or assumption you met.

---

## US-083 · Earn loyalty points on confirmed payments

### PROJECT CONTEXT (read first; overrides any "agreed stack" wording below)
- App: Dania Baibars System, internal Arabic RTL app, 2 branches in Irbid. Roles: SA, AD, EM, WH.
- Stack: Laravel 12, PHP 8.5, MySQL 8.4 (databases dania_dev, dania_test). Frontend: Livewire 3 + Alpine.js, Blade views.
- Tests: Pest; browser-only criteria use the Pest browser plugin. Criteria that cannot be automated are marked "manual QA" in the PR.
  Name each test after its criterion: "<STORY> AC-n <short title>" in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).
- Repo: github.com/Zkzaina/DaniaBaiberSystem; local folder C:\Users\User\Documents\DaniaBaiberSystem (Windows).
- Git: never commit to main. Branch <name>/<story-id>-<slug> (e.g. zeina/us-001-sign-in); one story per branch; open a PR; all tests green.
  Never commit: references/ folder, .env, passwords, keys, real customer data.
- ERD v0.1 was written for PostgreSQL: translate it to MySQL 8.4 and list every deviation (partial unique indexes, jsonb, enums) in the PR.
- Money: integer fils (1 JOD = 1000) via one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar; RTL; mobile-first from 360 px.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801...), copied from the FSD .md, never from a PDF.
- Auth: phone-number login, no email. Session driver: database. Remember-me 30 days; idle session 12 h.
- WhatsApp, push and other providers: behind an interface; tests use a fake. Until US-090 is built, the "log" driver records the message and sends nothing; say so in the PR.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders; no real phone numbers.
- Sources, in priority order: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1. Where an acceptance criterion already picks the FSD, follow the criterion.
  Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and sample names.
- Items marked [تعديل مراجعة] were approved by the team on 22-12-2026 and override the sections below where they differ.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

### ROLE
You are a developer on the Dania Baibars System, an events management system for two branches in Irbid (Baianati client project). Build this one user story completely, test it, and build nothing beyond it.

### STORY
US-083 · Earn loyalty points on confirmed payments  
Epic: EP03 Customers and loyalty points · Priority: Should · Execution order: 94 of 99  
As a staff member (EM), I want to customers to earn loyalty points automatically when their eligible payments are confirmed, so that loyal customers are rewarded without manual work.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-065 Record and confirm revenue
- US-011 Maintain loyalty points settings

### SCOPE
Functional requirements (FSD screen and action numbers): FIN-01 actions #5, #7  
Out of scope: paying with points (US-084); reversals (US-086)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a 100 JOD cash deposit pending on a booking that has a customer, when it is confirmed in FIN-01, then the customer earns 10 points. (FIN-01, BR-191)  
AC-2. Given the same deposit paid by «رصيد العميل», or a security entry, or a fine entry, when it is confirmed, then no points are earned. (BR-191, BR-194)  
AC-3. Given a deposit of 45 JOD and a payment of 35 JOD in cash on one booking, when both entries are confirmed, then «سجل النقاط» shows +4 then +4 and the balance is 8 points (0.800 JOD). (CUS-03, BR-192, A-103)  
AC-4. Given a 100 JOD booking with 20 JOD paid by points and 80 JOD in cash, when the 80 JOD entry is confirmed, then the customer earns 8 points only. (BR-194)  
AC-5. Given a booking without a customer, when its payments are confirmed, then no points are earned anywhere. (BR-190)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Create customer_points_ledger (ERD: kind, points, booking_id, payment_id, transaction_id, earn_amount_fils and points_per_jod snapshot, note, created_by). The CUS-03 tab (US-085) needs the balance after each line, so compute it inside the same transaction.
- [تعديل مراجعة] Booking points = floor(sum of confirmed qualifying payments on the booking in fils ÷ earn amount in fils). On each confirmation, add the difference from points already earned on that booking (by any customer) only when it is positive (A-103, A-109). The difference goes to the booking's current customer (A-107): test this here (moved from US-085 AC-4).
- [تعديل مراجعة] Qualifying payment: type deposit, payment or top-up (عربون، دفعة، تكملة), method cash, CliQ or bank transfer, on a booking with a customer. Never: security, fine, customer credit, loyalty points, «رصيد افتتاحي» (A-108). Add the opening-balance test moved from US-015-b AC-3.
- [تعديل مراجعة] Earn on both «تأكيد» (FIN-01 #5) and «تأكيد المحدد» (#7). Lock the customer and booking rows (SELECT … FOR UPDATE in InnoDB) during the recalculation so two people confirming at once cannot add the points twice.
- [تعديل مراجعة] Add the test moved from US-011 AC-4: after changing the earn amount from 10 to 20 JOD, a 100 JOD payment confirmed on a new booking earns 5 points, and points earned before do not change.
- [تعديل مراجعة] Write the ledger line «مكتسبة من الحجز {الرقم}» in Arabic from lang/ar, and include the points in the audit line of the confirmation.
- [تعديل مراجعة] Points never appear in lists, reports, the contract, the receipt, messages, or to WH (BR-195): check that no earlier screen shows them.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-190** نقاط ولاء لكل عميل مسجَّل؛ الحجز بدون عميل لا يكسب ولا يستبدل
- **BR-191** الكسب عند تأكيد كل دفعة من سعر الحجز نقداً أو كليك أو تحويلاً…
- **BR-192** نقاط الحجز = مجموع دفعاته المؤكدة المؤهلة ÷ مبلغ النقطة، والفرق عند كل تأكيد \[Q11\]
- **BR-194** المبلغ المدفوع بالنقاط لا يكسب نقاطاً (100 − 20 ← نقاط 80)

Workflow (Workflow Document v1.3): WF-51, WF-85, WF-27  
Data (ERD v0.1 tables): customer_points_ledger, transactions, booking_payments, customers  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-15: OQ-02 and OQ-03: loyalty rounding (per booking total or per payment) and point expiry or manual adjustment. Temporary rules: booking total (A-103); no expiry, no manual change (P-07 not adopted).
- Rounding on the booking total is assumption A-103 until open question OQ-02 is answered.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FIN-01 #5 «تأكيد»: S-401, E-401
- [ ] FIN-01 #7 «تأكيد المحدد»: C-404, S-407, E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-103 | نقاط الحجز تُحسب على مجموع دفعاته المؤهلة المؤكدة، لا على كل دفعة لحالها؛ الكسر يكتمل مع الدفعة التالية (BRD Q11، OQ-02). |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-403 | إلغاء الحركة بقيمة {المبلغ} د.أ؟ ستبقى ظاهرة بحالة «ملغاة». (سبب إلزامي) \[إلغاء الحركة\]\[تراجع\] |
| C-404 | تأكيد {العدد} حركات بمجموع {المبلغ} د.أ؟ \[تأكيد\]\[تراجع\] |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-401 | تم تأكيد الحركة. |
| S-407 | تم تأكيد {العدد} حركات. |
| W-127 | إلغاء هذه الدفعة يخصم {ن} نقطة من نقاط {العميل}، ويصبح رصيده {الرصيد} نقطة. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| customer_points_ledger | دفتر نقاط الولاء (BR-195) | customer_id، booking_id، kind (earned، redeemed، returned_payment، deducted، returned_booking)، points (موجب أو سالب)، payment_id، transaction_id، earn_amount_fils وpoints_per_jod (لقطة الإعداد وقت الحركة)، note، created_by | customers، bookings، booking_payments |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| customers | العملاء | name، phone (فريد إن وُجد)، whatsapp، area، source، notes | bookings، customer_credit_ledger، customer_points_ledger |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #5, #7 of FIN-01 belong to this story; the other action rows are omitted.)

#### FIN-01 · الإيرادات

**التعريف**

- الوحدة: المالية · المنصة: هاتف وحاسوب.

- الأدوار: SA وAD وEM: عرض وتأكيد وإلغاء وتصدير (BRD 5). WH: لا وصول.

- الغرض: مراجعة كل ما دخل وتأكيده (BR-090).

- الدخول من: القائمة «الإيرادات»، بطاقة DSH-01 رقم 10، FIN-04. الخروج إلى: BKG-07، DOC-02، FIN-03.

**القائمة**

- الأعمدة: مربع اختيار، التاريخ والوقت، النوع، المبلغ، الطريقة، الصندوق، الحجز ونوعه (أو البيان للمستقل)، العميل، المستلم، الحالة، من أكّد أو ألغى ومتى.

- الشرائح السريعة: «بانتظار التأكيد» (الافتراضية)، «اليوم»، «هذا الشهر»، «الكل».

- الترتيب الافتراضي: التاريخ تنازلياً؛ القابلة للترتيب: التاريخ، المبلغ.

- الفلاتر: الفترة، الفرع، الطريقة، النوع، نوع الحجز، الحالة، المستلم. البحث في: رقم الحجز، اسم العميل، البيان.

- شريط المجاميع للفلتر الحالي: مجموع المؤكد، مجموع بانتظار التأكيد.

- إجراءات الصف: «تأكيد»، «إلغاء»، «فتح الحجز»، «إيصال». إجراء جماعي: «تأكيد المحدد». التصدير: CMP-11 باسم «الإيرادات» ويضيف رقم المرجع وسبب الإلغاء.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 5 | «تأكيد» | الصف | SA، AD، EM | الحالة «بانتظار التأكيد»، واليوم غير مسكّر | يؤكد الحركة | — | S-401 | E-401، E-905، E-900 | «مؤكد»، مع المؤكِّد والوقت، ونقاط الولاء للدفعة المؤهلة (6.6.1)، وقيد سجل |
| 7 | «تأكيد المحدد» | فوق القائمة | SA، AD، EM | صف أو أكثر بانتظار التأكيد محدد | يؤكد المحدد، ويتجاوز ما يومه مسكّر مع ذكر عدده | C-404 | S-407 | E-401 (للمتجاوَزة)، E-900 | نقاط الولاء لكل دفعة مؤهلة (6.6.1)، وقيد سجل لكل حركة |

**الحالات:** CMP-04. فارغ شريحة «بانتظار التأكيد»: «لا توجد حركات بانتظار التأكيد.»؛ وغيرها: «لا توجد إيرادات في هذه الفترة.».

**قواعد العمل:** BR-090، BR-094، BR-095، BR-191، BR-192، BR-197، A-10، A-17، A-41. عمود «الطريقة» وفلترها يشملان «رصيد العميل» و«نقاط الولاء». **الإشعارات:** لا توجد. **سجل التدقيق:** تأكيد، إلغاء (مع السبب)، تصدير (BRD 5 ملاحظة 3)؛ حركات النقاط الناتجة تُسجَّل مع القيد.

**معايير القبول**

1. بافتراض عربون سُجّل اليوم، عند فتح FIN-01، فإنه يظهر في «بانتظار التأكيد»؛ وبعد «تأكيد» يصبح «مؤكداً» ويدخل في المقبوض المؤكد لصندوق الفرع.

2. بافتراض إيراد مؤكد، عندما يُلغى بسبب، فإنه يبقى ظاهراً بحالة «ملغى» مع اسم من ألغاه ومتى، ويزيد متبقي الحجز.

3. بافتراض يوم مسكّر، عند محاولة إلغاء حركة فيه، فإن E-401 يظهر.

4. بافتراض عربون 100 نقداً بانتظار التأكيد على حجز له عميل، عند «تأكيد»، فإن العميل يكسب 10 نقاط؛ وبافتراض العربون نفسه بطريقة «رصيد العميل» أو قيد تأمين أو غرامة، عند تأكيده، فإنه لا يكسب نقاطاً (BR-191).

5. بافتراض دفعة مؤكدة 100 كسبت 10 نقاط ورصيد العميل 4 نقاط، عندما تُلغى بسبب، فإن W-127 يظهر مع C-403، وبعد الإلغاء يصبح الرصيد −6 (BR-197).

6. بافتراض دفعة 20 بطريقة «نقاط الولاء»، عندما يُلغى قيدها، فإن 200 نقطة تعود لرصيد العميل.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FIN-01 «الإيرادات»
  - Table columns: التاريخ والوقت ▼ · النوع · المبلغ · الطريقة · الصندوق · الحجز أو البيان · العميل · المستلم · الحالة · من أكّد أو ألغى
  - Buttons: إيراد مستقل · تصدير · تقرير الفترة · بانتظار التأكيد · اليوم · هذا الشهر · الكل · مسح · فلترة · تأكيد · المزيد

### RULES FOR EVERY STORY
- Check the role on the server for every request; hiding a button is not security (NFR-08). Warehouse users never receive customer data, prices or amounts (BR-004).
- Arabic right-to-left interface; phone first, 360 px minimum width; dates, times and JOD amounts per FSD §7.3. Store money as integer fils (ERD T-02).
- Every create, edit, delete and money action writes an audit line (FSD §7.5). Delete means soft delete to the recycle bin (deleted_at). Saves check the record version and show E-905 on conflict.
- With no connection, keep the user's input, disable saving and show W-901 (FSD §7.4).
- Use the message texts above exactly. Do not add fields, buttons, rules or messages that are not in this prompt.
- If this prompt, the FSD text and the prototype disagree, stop and report the conflict; do not choose.
- Use the project's agreed technology stack and code conventions; the stack is not yet written in the project documents (UC-26).

### DEFINITION OF DONE
1. Every acceptance criterion passes as an automated test named AC-1, AC-2, and so on.
2. Every field rule, button state, message and audit entry in the screen specification is implemented for the actions in scope.
3. Permissions are tested for each role in this prompt, and refused for the others.
4. Database changes are migrations that follow ERD v0.1 (tables, keys, soft delete, version column).
5. The code is reviewed, merged and deployed to the test environment, where QA can run the criteria.

### OUTPUT REQUIRED
- The implementation (interface, server side, migrations).
- The automated tests, mapped to AC-1..AC-n.
- A short note listing any conflict, gap or assumption you met.

---

## US-084 · Pay part of a booking with loyalty points

### PROJECT CONTEXT (read first; overrides any "agreed stack" wording below)
- App: Dania Baibars System, internal Arabic RTL app, 2 branches in Irbid. Roles: SA, AD, EM, WH.
- Stack: Laravel 12, PHP 8.5, MySQL 8.4 (databases dania_dev, dania_test). Frontend: Livewire 3 + Alpine.js, Blade views.
- Tests: Pest; browser-only criteria use the Pest browser plugin. Criteria that cannot be automated are marked "manual QA" in the PR.
  Name each test after its criterion: "<STORY> AC-n <short title>" in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).
- Repo: github.com/Zkzaina/DaniaBaiberSystem; local folder C:\Users\User\Documents\DaniaBaiberSystem (Windows).
- Git: never commit to main. Branch <name>/<story-id>-<slug> (e.g. zeina/us-001-sign-in); one story per branch; open a PR; all tests green.
  Never commit: references/ folder, .env, passwords, keys, real customer data.
- ERD v0.1 was written for PostgreSQL: translate it to MySQL 8.4 and list every deviation (partial unique indexes, jsonb, enums) in the PR.
- Money: integer fils (1 JOD = 1000) via one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar; RTL; mobile-first from 360 px.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801...), copied from the FSD .md, never from a PDF.
- Auth: phone-number login, no email. Session driver: database. Remember-me 30 days; idle session 12 h.
- WhatsApp, push and other providers: behind an interface; tests use a fake. Until US-090 is built, the "log" driver records the message and sends nothing; say so in the PR.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders; no real phone numbers.
- Sources, in priority order: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1. Where an acceptance criterion already picks the FSD, follow the criterion.
  Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and sample names.
- Items marked [تعديل مراجعة] were approved by the team on 22-12-2026 and override the sections below where they differ.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

### ROLE
You are a developer on the Dania Baibars System, an events management system for two branches in Irbid (Baianati client project). Build this one user story completely, test it, and build nothing beyond it.

### STORY
US-084 · Pay part of a booking with loyalty points  
Epic: EP03 Customers and loyalty points · Priority: Should · Execution order: 95 of 99  
As a staff member (EM), I want to take part or all of a payment in loyalty points, so that customers can spend the points they earned.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment
- US-083 Earn loyalty points on confirmed payments
- US-011 Maintain loyalty points settings

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-10 (referenced, no actions)  
Out of scope: earning (US-083); reversals (US-086)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a customer with 8 points and a minimum of 10, when BKG-10 opens, then «نقاط الولاء» is not offered as a payment method. (BKG-10, BR-193)  
AC-2. Given a customer with 30 points and 10 points per JOD, when staff enter 3.05 JOD by points, and then 4 JOD, then E-129 shows for 3.05 (not whole points) and E-128 for 4 (above the balance). (BKG-10, BR-193)  
AC-3. Given a 100 JOD booking and a customer with 250 points, when 20 JOD is paid by points, then the balance becomes 50 points, the remaining becomes 80 JOD and no branch box total changes. (BKG-10, BR-193, BR-198)  
AC-4. Given a booking without a customer, when BKG-10 opens, then «نقاط الولاء» is not offered. (BKG-10, BR-190)  
AC-5. Given a points amount above the booking's remaining balance, when staff tap «تسجيل», then E-102 shows with the remaining amount. (BKG-10, BR-086)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] «نقاط الولاء» is a payment method wherever «رصيد العميل» is offered: BKG-03 field 23, BKG-04 to BKG-06, BKG-10 and BKG-12 (A-106), not only BKG-10. Test BKG-10 fully and at least the BKG-03 deposit.
- [تعديل مراجعة] Show the method only when the booking has a customer and the balance reaches the minimum (A-106), labelled like the prototype «نقاط الولاء (52 نقطة = 5.200 د.أ)». Also test E-127 (amount below the minimum redemption, e.g. 0.5 JOD with a minimum of 10 points) besides E-128, E-129 and E-102.
- [تعديل مراجعة] Check points in integers: points = amount in fils × points per JOD ÷ 1000; if (fils × points per JOD) is not a multiple of 1000, show E-129. No floats.
- [تعديل مراجعة] Deduct the points when the payment is saved, inside the same transaction with the customer row locked, so two payments cannot spend the same points. Store the points used and the points-per-JOD on the payment and the ledger line «استخدام في الحجز {الرقم}».
- [تعديل مراجعة] A points payment is a revenue entry «بانتظار التأكيد» with no box: hide and do not require «الصندوق», keep it out of every box total and FIN-04, and count it as paid in the booking's remaining amount (KPI-14).
- [تعديل مراجعة] DOC-02 shows «نقاط الولاء» as the method but never the points balance (BR-195).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-086** سجل الدفعات في صفحة الحجز: كل دفعة من الزبون (عربون، دفعة، تكملة) بمبلغها…
- **BR-190** نقاط ولاء لكل عميل مسجَّل؛ الحجز بدون عميل لا يكسب ولا يستبدل
- **BR-193** الاستبدال طريقة دفع «نقاط الولاء» في كل أنواع الحجز، بحد أدنى وقيمة من الإعدادات…
- **BR-194** المبلغ المدفوع بالنقاط لا يكسب نقاطاً (100 − 20 ← نقاط 80)
- **BR-198** قيمة النقاط المستبدلة خصم يُنقص ربح الحجز، خارج الصناديق، بند مستقل في التقرير المالي

Workflow (Workflow Document v1.3): WF-51, WF-16, WF-85  
Data (ERD v0.1 tables): booking_payments, customer_points_ledger, transactions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-02: A payment made with customer credit is created as Confirmed in the prototype. FSD BKG-10 says every payment is created as Pending (A-104). The prototype was not corrected.
- UC-13: BR-100 is used for two different rules: §15 (customer page) and §1.4 (customer credit movement log).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-116 | لا يمكن أن يكون التاريخ والوقت في المستقبل. |
| E-124 | أكمل بيانات الحجز الإلزامية قبل تسجيل العربون: {الحقول}. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-109 | تم تسجيل الدفعة {المبلغ} د.أ. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| customer_points_ledger | دفتر نقاط الولاء (BR-195) | customer_id، booking_id، kind (earned، redeemed، returned_payment، deducted، returned_booking)، points (موجب أو سالب)، payment_id، transaction_id، earn_amount_fils وpoints_per_jod (لقطة الإعداد وقت الحركة)، note، created_by | customers، bookings، booking_payments |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Referenced: the actions of BKG-10 belong to other stories; the specification is given for context.)

#### BKG-10 · تسجيل دفعة

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة.

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: تسجيل مبلغ دفعه العميل على الحجز (BR-086).

- الدخول من: BKG-07 («تسجيل دفعة» و«+ تسجيل دفعة»)، وبطاقات DSH-01 وDSH-02 للمبالغ غير المحصّلة.

- الخروج إلى: الشاشة السابقة، أو DOC-02 للإيصال.

**التخطيط:** سطر علوي: «المتبقي: {المبلغ} د.أ»؛ الحقول؛ الأزرار. بعد النجاح تتحول النافذة إلى رسالة نجاح مع «طباعة الإيصال» و«إغلاق».

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | المبلغ · amount | CMP-07 مع زر «المتبقي كاملاً» | نعم | أكبر من صفر ولا يتجاوز المتبقي | E-001، E-003، E-102 | فارغ | — | SA، AD، EM | BR-086 |
| 2 | النوع | للقراءة، يتحدث مع المبلغ | — | — | — | عربون، دفعة، تكملة، غرامة | — | لا أحد | \[ASSUMPTION A-34، A-49\] |
| 3 | طريقة الدفع · method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم | «رصيد العميل» لا يتجاوز الرصيد؛ «نقاط الولاء» كما في BKG-03 الحقل 23 | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر مع مبلغ الرصيد المتاح فقط إن وُجد (BR-080). «نقاط الولاء» تظهر مع «{ن} نقطة = {ق} د.أ» فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال (BR-190، BR-193، BR-195) |
| 4 | الصندوق · cash_branch_id | قائمة الفروع | نعم عدا «رصيد العميل» و«نقاط الولاء» | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 5 | تاريخ ووقت القبض · paid_at | تاريخ ووقت | نعم | ليس في المستقبل، ويومه غير مسكّر | E-001، E-116، E-401 | الآن | — | SA، AD، EM | — |
| 6 | المستلم · received_by | قائمة المستخدمين النشطين (AD، EM) | نعم | — | E-001 | المستخدم الحالي | SET-01 | SA، AD، EM | — |
| 7 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 8 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «المتبقي كاملاً» | بجانب الحقل 1 | SA، AD، EM | دائماً | يضع المتبقي في المبلغ | — | — | — | — |
| 2 | «تسجيل» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق؛ إن كان الحجز مسودة يتحقق من حقول التأكيد أولاً؛ ثم يسجل الدفعة | C-103 إذا كان الحجز مسودة، وإلا لا تأكيد | S-109 | E-001، E-003، E-102، E-103، E-116، E-124، E-127، E-128، E-129، E-401، E-905، E-900 | دفعة في سجل الدفعات، قيد إيراد «بانتظار التأكيد» (BR-090)، خصم من رصيد العميل إن استُخدم، وخصم النقاط من رصيد النقاط بحركة «استخدام في الحجز» إن استُخدمت (BR-193) \[ASSUMPTION A-104\]، وللمسودة تأكيد الحجز بآثاره (6.1.1)، وقيد سجل |
| 3 | «طباعة الإيصال» | بعد النجاح | SA، AD، EM | بعد التسجيل | يفتح DOC-02 لهذه الدفعة | — | — | — | — |
| 4 | «إغلاق»، «إلغاء»، «×» | النافذة | SA، AD، EM | دائماً | يغلق؛ قبل التسجيل دون تغيير | C-001 إن وُجد مُدخل لم يُسجَّل | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-080، BR-086، BR-090، BR-094، BR-096 (لا تسجيل على يوم مسكّر)، BR-190 إلى BR-195 (النقاط لا تُكسب عند التسجيل بل عند تأكيد القيد في FIN-01)، والإجمالي المستحق حسب BKG-07 القاعدة 2. إلغاء دفعة يتم من FIN-01 بإلغاء قيدها. **الإشعارات:** عند تأكيد مسودة: إشعارات التأكيد (N-01، N-02، N-10، N-17)؛ لا رسالة للعميل عن الدفعات الأخرى. **سجل التدقيق:** «إنشاء دفعة» بكل القيم.

**معايير القبول**

1. بافتراض متبقٍ 300 د.أ، عندما تُدخل الموظفة 350، فإن E-102 يظهر بالمتبقي 300.

2. بافتراض متبقٍ 300، عندما تُسجَّل 300 نقداً، فإن نوع الدفعة «تكملة» ويظهر قيد إيراد بانتظار التأكيد والمتبقي صفر.

3. بافتراض مسودة بلا مكان، عندما تُسجَّل دفعة، فإن E-124 يظهر باسم الحقل الناقص ولا تُسجَّل الدفعة.

4. بافتراض صندوق فرع السوق مسكّر ليوم أمس، عندما يُسجَّل قبض بتاريخ أمس على هذا الصندوق، فإن E-401 يظهر.

5. بافتراض عميل له رصيد 50، عندما تسجل دفعة 40 بـ «رصيد العميل»، فإن رصيده يصبح 10 ولا تتغير أرصدة الصندوق.

6. بافتراض حجز سعره 100 لعميل رصيده 250 نقطة والإعدادات الافتراضية، عندما تُسجَّل دفعة 20 بـ «نقاط الولاء»، فإن رصيده يصبح 50 نقطة ويصبح المتبقي 80 ولا تتغير أرصدة الصندوق؛ وعندما يُسجَّل الباقي 80 نقداً ويُؤكَّد قيده، فإن العميل يكسب 8 نقاط فقط (BR-194).

7. بافتراض عميل رصيده 8 نقاط، عند فتح النافذة، فإن «نقاط الولاء» لا تظهر في طرق الدفع؛ وبافتراض رصيد 30 نقطة، عندما تُدخل الموظفة 3.05 د.أ بالنقاط، فإن E-129 يظهر، وعندما تُدخل 4 د.أ فإن E-128 يظهر.

8. بافتراض حجز بدون عميل، عند فتح النافذة، فإن «نقاط الولاء» لا تظهر (BR-190).

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-10 «تسجيل دفعة — DB-2026-0101» (window)
  - Fields and filters: المبلغ · طريقة الدفع · نقداً · كليك · تحويل بنكي · نقاط الولاء (52 نقطة = 5.200 د.أ) · الصندوق · تاريخ ووقت القبض التاريخ · تاريخ ووقت القبض: الوقت · المستلم · ملاحظة
  - Buttons: إغلاق · المتبقي كاملاً · اختيار التاريخ · تسجيل · إلغاء

### RULES FOR EVERY STORY
- Check the role on the server for every request; hiding a button is not security (NFR-08). Warehouse users never receive customer data, prices or amounts (BR-004).
- Arabic right-to-left interface; phone first, 360 px minimum width; dates, times and JOD amounts per FSD §7.3. Store money as integer fils (ERD T-02).
- Every create, edit, delete and money action writes an audit line (FSD §7.5). Delete means soft delete to the recycle bin (deleted_at). Saves check the record version and show E-905 on conflict.
- With no connection, keep the user's input, disable saving and show W-901 (FSD §7.4).
- Use the message texts above exactly. Do not add fields, buttons, rules or messages that are not in this prompt.
- If this prompt, the FSD text and the prototype disagree, stop and report the conflict; do not choose.
- Use the project's agreed technology stack and code conventions; the stack is not yet written in the project documents (UC-26).

### DEFINITION OF DONE
1. Every acceptance criterion passes as an automated test named AC-1, AC-2, and so on.
2. Every field rule, button state, message and audit entry in the screen specification is implemented for the actions in scope.
3. Permissions are tested for each role in this prompt, and refused for the others.
4. Database changes are migrations that follow ERD v0.1 (tables, keys, soft delete, version column).
5. The code is reviewed, merged and deployed to the test environment, where QA can run the criteria.

### OUTPUT REQUIRED
- The implementation (interface, server side, migrations).
- The automated tests, mapped to AC-1..AC-n.
- A short note listing any conflict, gap or assumption you met.

---

## US-085 · View a customer's points balance and history

### PROJECT CONTEXT (read first; overrides any "agreed stack" wording below)
- App: Dania Baibars System, internal Arabic RTL app, 2 branches in Irbid. Roles: SA, AD, EM, WH.
- Stack: Laravel 12, PHP 8.5, MySQL 8.4 (databases dania_dev, dania_test). Frontend: Livewire 3 + Alpine.js, Blade views.
- Tests: Pest; browser-only criteria use the Pest browser plugin. Criteria that cannot be automated are marked "manual QA" in the PR.
  Name each test after its criterion: "<STORY> AC-n <short title>" in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).
- Repo: github.com/Zkzaina/DaniaBaiberSystem; local folder C:\Users\User\Documents\DaniaBaiberSystem (Windows).
- Git: never commit to main. Branch <name>/<story-id>-<slug> (e.g. zeina/us-001-sign-in); one story per branch; open a PR; all tests green.
  Never commit: references/ folder, .env, passwords, keys, real customer data.
- ERD v0.1 was written for PostgreSQL: translate it to MySQL 8.4 and list every deviation (partial unique indexes, jsonb, enums) in the PR.
- Money: integer fils (1 JOD = 1000) via one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar; RTL; mobile-first from 360 px.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801...), copied from the FSD .md, never from a PDF.
- Auth: phone-number login, no email. Session driver: database. Remember-me 30 days; idle session 12 h.
- WhatsApp, push and other providers: behind an interface; tests use a fake. Until US-090 is built, the "log" driver records the message and sends nothing; say so in the PR.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders; no real phone numbers.
- Sources, in priority order: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1. Where an acceptance criterion already picks the FSD, follow the criterion.
  Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and sample names.
- Items marked [تعديل مراجعة] were approved by the team on 22-12-2026 and override the sections below where they differ.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

### ROLE
You are a developer on the Dania Baibars System, an events management system for two branches in Irbid (Baianati client project). Build this one user story completely, test it, and build nothing beyond it.

### STORY
US-085 · View a customer's points balance and history  
Epic: EP03 Customers and loyalty points · Priority: Should · Execution order: 96 of 99  
As a staff member (EM), I want to see a customer's points balance and the full history of points movements, so that I can answer a customer's question about her points.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-020 View the customer list and customer file
- US-083 Earn loyalty points on confirmed payments

### SCOPE
Functional requirements (FSD screen and action numbers): CUS-03 actions #6  
Out of scope: settings (US-011)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a customer who used all her 10 points, when a confirmed payment that had earned 5 points is cancelled, then «سجل النقاط» shows «خصم بعد إلغاء دفعة» −5, the balance shows −5 in red, and «نقاط الولاء» is not offered as a payment method. (CUS-03, BR-197)  
AC-2. Given any customer, when her balance is looked for, then it shows only in CUS-03, in the customer picker (CMP-10) and in the payment method choices, never in CUS-01. (BR-195)  
AC-3. Given the points history, when any user opens it, then its lines are read-only and there is no manual adjustment action. (WF-85, P-07)  
AC-4. Given a booking whose customer is changed after points were earned, when both customers' histories are opened, then the earned points stay with the first customer. (A-107)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1: the «خصم بعد إلغاء دفعة» line is written by US-086-a (built after this story). Test the display with ledger rows inserted directly; the full flow is tested in US-086-a.
- [تعديل مراجعة] AC-4 tests earning logic; it moved to US-083. Here, test only that each customer's tab shows the lines written for her.
- [تعديل مراجعة] A negative balance is shown in red and with a minus sign, so the meaning is not carried by colour alone (NFR-14). Indicator format: «{ن} نقطة = {ق} د.أ».
- [تعديل مراجعة] Tab columns: date, movement, points with sign, balance after, booking, user; newest first; empty text «لا توجد حركات نقاط.»; clicking a line opens BKG-07.
- [تعديل مراجعة] Also add the points line to CMP-10 (built in US-019): results show «{ن} نقطة» and, after choosing, the line «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» for what exists. Add the test moved from US-015-a AC-4 (imported customers show 0).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-190** نقاط ولاء لكل عميل مسجَّل؛ الحجز بدون عميل لا يكسب ولا يستبدل
- **BR-195** رصيد النقاط وسجلها في ملف العميل وعند الحجز أو الدفعة فقط…
- **BR-197** إلغاء دفعة مؤكدة يُنقص نقاطها ولو سالبة؛ إلغاء دفعة بالنقاط يعيدها؛ إلغاء الحجز لا يمسها

Workflow (Workflow Document v1.3): WF-85  
Data (ERD v0.1 tables): customer_points_ledger  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-107 | نقاط الحجز للحجز كله: تغيير عميل الحجز لا ينقل النقاط المكتسبة، والفرق عند التأكيد التالي يذهب للعميل الحالي. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-904 | هذا السجل غير موجود أو تم حذفه. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| customer_points_ledger | دفتر نقاط الولاء (BR-195) | customer_id، booking_id، kind (earned، redeemed، returned_payment، deducted، returned_booking)، points (موجب أو سالب)، payment_id، transaction_id، earn_amount_fils وpoints_per_jod (لقطة الإعداد وقت الحركة)، note، created_by | customers، bookings، booking_payments |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #6 of CUS-03 belong to this story; the other action rows are omitted.)

#### CUS-03 · ملف العميل

**التعريف**

- الوحدة: العملاء · المنصة: صفحة بتبويبات.

- الأدوار: SA وAD: كل الإجراءات وتبويب «السجل». EM: كلها عدا الحذف و«السجل». WH: لا وصول.

- الغرض: كل ما يخص العميل في مكان واحد (BR-100).

- الدخول من: CUS-01، BKG-07، GEN-01، REV-02. الخروج إلى: BKG-07، BKG-02، CUS-02، REV-02.

**التخطيط:** بطاقة الرأس (الاسم، الرقم مع «اتصال» و«واتساب»، المنطقة، المصدر، الملاحظات)؛ مؤشرات: عدد الحجوزات، مجموعها، المدفوع، المتبقي عليه، الرصيد الدائن، نقاط الولاء («{ن} نقطة = {ق} د.أ»، وبالأحمر إن كان سالباً)، متوسط تقييمه؛ الأزرار؛ التبويبات: «الحجوزات» (الرقم، النوع، التاريخ، الحالة، السعر النهائي، المتبقي، الأحدث أولاً)، «سجل الرصيد» (التاريخ، الحركة، المبلغ بإشارة، الرصيد بعدها، الحجز)، «سجل النقاط» (التاريخ، الحركة، النقاط بإشارة، الرصيد بعدها، الحجز، من نفّذ؛ الأحدث أولاً) (BR-195)، «التقييمات» (النجوم، الملاحظات، التاريخ، الحجز)، «السجل» (CMP-15).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 6 | التبويبات (5) | أسفل المؤشرات | SA، AD، EM؛ «السجل» SA وAD | دائماً | يعرض التبويب | — | — | — | — |

**الحالات:** CMP-04. فارغ لكل تبويب: «لا توجد حجوزات.»، «لا توجد حركات على الرصيد.»، «لا توجد حركات نقاط.»، «لا توجد تقييمات.». عميل محذوف: E-904.

**قواعد العمل:** BR-100، BR-080، BR-190 إلى BR-198 (6.4). **الإشعارات:** لا توجد. **سجل التدقيق:** حذف.

**معايير القبول**

1. بافتراض عميلة أُلغي حجزها بعربون 100 ثم استخدمت 60 في حجز جديد، عندما يُفتح «سجل الرصيد»، فإن الحركتين تظهران (+100 ثم −60) والرصيد 40.

2. بافتراض موظفة (EM)، عندما تفتح الملف، فإن زر «حذف» وتبويب «السجل» لا يظهران.

3. بافتراض عميلة دفعت عربون 45 ثم دفعة 35 نقداً على حجز واحد وأُكِّد القيدان، عندما يُفتح «سجل النقاط»، فإن الحركتين تظهران (+4 ثم +4) والرصيد 8 نقاط = 0.800 د.أ.

4. بافتراض عميلة رصيدها 10 نقاط استخدمتها كلها، عندما يُلغى قيد دفعة مؤكدة كسبت 5 نقاط، فإن حركة «خصم بعد إلغاء دفعة» −5 تظهر والرصيد −5 بالأحمر، ولا تظهر «نقاط الولاء» في طرق الدفع.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- CUS-03 «رهف الشرع»
  - Tabs: الحجوزات · سجل الرصيد · سجل النقاط · التقييمات · السجل
  - Table columns: الرقم · النوع · التاريخ · الحالة · السعر النهائي · المتبقي
  - Buttons: تعديل · حجز جديد · حذف · اتصال · واتساب · الحجوزات · سجل الرصيد · سجل النقاط · التقييمات · السجل

### RULES FOR EVERY STORY
- Check the role on the server for every request; hiding a button is not security (NFR-08). Warehouse users never receive customer data, prices or amounts (BR-004).
- Arabic right-to-left interface; phone first, 360 px minimum width; dates, times and JOD amounts per FSD §7.3. Store money as integer fils (ERD T-02).
- Every create, edit, delete and money action writes an audit line (FSD §7.5). Delete means soft delete to the recycle bin (deleted_at). Saves check the record version and show E-905 on conflict.
- With no connection, keep the user's input, disable saving and show W-901 (FSD §7.4).
- Use the message texts above exactly. Do not add fields, buttons, rules or messages that are not in this prompt.
- If this prompt, the FSD text and the prototype disagree, stop and report the conflict; do not choose.
- Use the project's agreed technology stack and code conventions; the stack is not yet written in the project documents (UC-26).

### DEFINITION OF DONE
1. Every acceptance criterion passes as an automated test named AC-1, AC-2, and so on.
2. Every field rule, button state, message and audit entry in the screen specification is implemented for the actions in scope.
3. Permissions are tested for each role in this prompt, and refused for the others.
4. Database changes are migrations that follow ERD v0.1 (tables, keys, soft delete, version column).
5. The code is reviewed, merged and deployed to the test environment, where QA can run the criteria.

### OUTPUT REQUIRED
- The implementation (interface, server side, migrations).
- The automated tests, mapped to AC-1..AC-n.
- A short note listing any conflict, gap or assumption you met.

---

## US-086-a · Reverse points when payments or bookings are cancelled

### PROJECT CONTEXT (read first; overrides any "agreed stack" wording below)
- App: Dania Baibars System, internal Arabic RTL app, 2 branches in Irbid. Roles: SA, AD, EM, WH.
- Stack: Laravel 12, PHP 8.5, MySQL 8.4 (databases dania_dev, dania_test). Frontend: Livewire 3 + Alpine.js, Blade views.
- Tests: Pest; browser-only criteria use the Pest browser plugin. Criteria that cannot be automated are marked "manual QA" in the PR.
  Name each test after its criterion: "<STORY> AC-n <short title>" in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).
- Repo: github.com/Zkzaina/DaniaBaiberSystem; local folder C:\Users\User\Documents\DaniaBaiberSystem (Windows).
- Git: never commit to main. Branch <name>/<story-id>-<slug> (e.g. zeina/us-001-sign-in); one story per branch; open a PR; all tests green.
  Never commit: references/ folder, .env, passwords, keys, real customer data.
- ERD v0.1 was written for PostgreSQL: translate it to MySQL 8.4 and list every deviation (partial unique indexes, jsonb, enums) in the PR.
- Money: integer fils (1 JOD = 1000) via one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar; RTL; mobile-first from 360 px.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801...), copied from the FSD .md, never from a PDF.
- Auth: phone-number login, no email. Session driver: database. Remember-me 30 days; idle session 12 h.
- WhatsApp, push and other providers: behind an interface; tests use a fake. Until US-090 is built, the "log" driver records the message and sends nothing; say so in the PR.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders; no real phone numbers.
- Sources, in priority order: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1. Where an acceptance criterion already picks the FSD, follow the criterion.
  Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and sample names.
- Items marked [تعديل مراجعة] were approved by the team on 22-12-2026 and override the sections below where they differ.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

### ROLE
You are a developer on the Dania Baibars System, an events management system for two branches in Irbid (Baianati client project). Build this one user story completely, test it, and build nothing beyond it.

### STORY
US-086-a · Reverse points when payments or bookings are cancelled  
Epic: EP03 Customers and loyalty points · Priority: Should · Execution order: 97 of 99  
As a staff member (EM), I want to points to be reversed automatically when payments or bookings are cancelled, so that customer balances stay correct.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-041 Cancel a booking
- US-084 Pay part of a booking with loyalty points

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-14 (referenced, no actions); FIN-01 actions #6  
Out of scope: reports (US-086-b)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed 100 JOD payment that earned 10 points and a balance of 4 points, when the entry is cancelled with a reason, then W-127 shows with C-403, and after cancelling the balance is −6. (FIN-01, BR-197)  
AC-2. Given a 20 JOD payment made by points, when its revenue entry is cancelled, then 200 points return to the customer. (FIN-01, BR-197)  
AC-3. Given a booking with a points payment is cancelled, when the cancellation is saved, then the points of that payment return as «returned from cancelled booking», points already earned stay, and the rest of the paid amount becomes customer credit. (WF-51, A-105, BR-080)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3: write «إعادة من إلغاء الحجز {الرقم}» in Arabic from lang/ar, not the English words of the criterion. The points of non-cancelled points payments come back as points (A-105), not as customer credit.
- [تعديل مراجعة] AC-2: return exactly the points stored on the cancelled points payment («إعادة بعد إلغاء دفعة»), not the amount × the current points-per-JOD setting.
- [تعديل مراجعة] AC-1: the deduction is the drop in booking points after removing the cancelled payment: points earned on the booking − floor(remaining confirmed qualifying payments ÷ earn amount). Cancelling a pending payment that never earned points deducts nothing and shows no W-127.
- [تعديل مراجعة] Ask the team which earn amount to use for the deduction when the setting changed after the points were earned (the snapshot on the ledger line, or the current setting). Until answered, use the snapshot and say so in the PR.
- [تعديل مراجعة] W-127 shows inside the C-403 window with the points, the customer's name and the balance after. Lock the customer row while writing the ledger line.
- [تعديل مراجعة] UC-29: the BKG-14 cancel window does not mention returned points; build it as the prototype does (no mention) and report it.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-080** العربون: دفعة من سعر الحجز، لا تُرد عند الإلغاء وتتحول رصيداً للعميل يستخدمه…
- **BR-197** إلغاء دفعة مؤكدة يُنقص نقاطها ولو سالبة؛ إلغاء دفعة بالنقاط يعيدها؛ إلغاء الحجز لا يمسها

Workflow (Workflow Document v1.3): WF-51, WF-19, WF-27  
Data (ERD v0.1 tables): customer_points_ledger, transactions, customer_credit_ledger  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-15: OQ-02 and OQ-03: loyalty rounding (per booking total or per payment) and point expiry or manual adjustment. Temporary rules: booking total (A-103); no expiry, no manual change (P-07 not adopted).
- UC-29: The cancel window (BKG-14) does not say which loyalty points will return to the customer; the return happens and shows in «سجل النقاط» and the booking log. Gap recorded inside the prototype.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FIN-01 #6 «إلغاء»: C-403, W-127, S-403, E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-105 | عند إلغاء الحجز تعود الدفعات بالنقاط نقاطاً للعميل («إعادة من إلغاء الحجز») ولا تتحول رصيداً دائناً؛ باقي المدفوع يتحول رصيداً كما في A-28. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-107 | إلغاء الحجز {الرقم}؟ لا يمكن التراجع عن الإلغاء. \[إلغاء الحجز\]\[تراجع\] |
| C-403 | إلغاء الحركة بقيمة {المبلغ} د.أ؟ ستبقى ظاهرة بحالة «ملغاة». (سبب إلزامي) \[إلغاء الحركة\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-115 | تم إلغاء الحجز {الرقم}. |
| S-403 | تم إلغاء الحركة. |
| W-103 | يوجد تأمين مسترد بقيمة {المبلغ} د.أ لم يُرد بعد. |
| W-127 | إلغاء هذه الدفعة يخصم {ن} نقطة من نقاط {العميل}، ويصبح رصيده {الرصيد} نقطة. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-05 | إلغاء حجز مؤكد أو مؤجل | العميل، الفري لانسرز المعيّنون، الموردون | واتساب | للعميل: «تم إلغاء حجزك رقم {رقم_الحجز} ليوم {التاريخ}. رصيدك لدينا {الرصيد} د.أ يُستخدم في حجز لاحق.»؛ للفري لانسر والمورد: «تم إلغاء مناسبة يوم {التاريخ} الساعة {الوقت}. نعتذر عن أي إزعاج.» | — | BR-121، BR-122، BR-127 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| customer_points_ledger | دفتر نقاط الولاء (BR-195) | customer_id، booking_id، kind (earned، redeemed، returned_payment، deducted، returned_booking)، points (موجب أو سالب)، payment_id، transaction_id، earn_amount_fils وpoints_per_jod (لقطة الإعداد وقت الحركة)، note، created_by | customers، bookings، booking_payments |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| customer_credit_ledger | دفتر رصيد العميل | customer_id، booking_id، direction (in، out)، amount_fils، payment_id، note | customers، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Referenced: the actions of BKG-14 belong to other stories; the specification is given for context.)

#### BKG-14 · إلغاء الحجز

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة.

- الأدوار: SA وAD وEM (دون موافقة مسبقة، BRD 5 ملاحظة 4). WH: لا وصول.

- الغرض: إلغاء حجز مؤكد أو مؤجل مع تسجيل السبب (BR-032).

- الدخول من: «المزيد» في BKG-07. الخروج إلى: BKG-07.

**الحقول:** سبب الإلغاء · cancel_reason: نص (255)، إلزامي (E-001، E-009)، فارغ افتراضياً، مع شرائح تملؤه بنقرة: «طلب العميل»، «تغيير الخطة»، «عدم الدفع»، «أخرى».

**منطقة المعلومات:** «المدفوع {المبلغ} د.أ سيتحوّل رصيداً للعميل {الاسم}.» أو «لا يوجد عميل على الحجز؛ المدفوع يبقى إيراداً غير مسترد.» \[ASSUMPTION A-13، A-28\]؛ W-103 إن وُجد تأمين مسترد لم يُرد؛ «ستصل رسائل إلغاء إلى: {القائمة}»؛ «ستُلغى مستحقات غير مدفوعة بقيمة {المبلغ} د.أ ومهام المستودع.»

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | شرائح الأسباب (4) | تحت الحقل | SA، AD، EM | دائماً | تضع نص الشريحة في الحقل، والنص قابل للتعديل | — | — | — | — |
| 2 | «إلغاء الحجز» (أحمر) | أسفل النافذة | SA، AD، EM | السبب مكتوب | ينفذ الإلغاء وآثاره (6.1.1) | C-107 | S-115 | E-001، E-905، E-900 | الحالة «ملغى»، قيد رصيد دائن للعميل، إلغاء المستحقات غير المدفوعة ومهام المستودع (N-18)، عكس العمولة، إعادة المنتجات الجاهزة للمخزون، رسائل N-05، قيد سجل |
| 3 | «تراجع» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون تغيير | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-032، BR-064، BR-080، BR-150 (عكس العمولة بنسبتها الأصلية في الشهر الحالي)، A-13، A-28، A-29، A-33. **الإشعارات:** N-05، N-18. **سجل التدقيق:** «إلغاء حجز» بالسبب، وقيد لكل أثر مالي.

**معايير القبول**

1. بافتراض حجز مؤكد لعميلة دفعت عربون 100، عندما يُلغى بسبب، فإن رصيدها الدائن يزيد 100 ويظهر في CUS-03.

2. بافتراض عمولة محتسبة للحجز في شهر سابق، عندما يُلغى، فإن قيداً سالباً بالمبلغ نفسه يظهر في عمولات الشهر الحالي.

3. بافتراض مستحق فري لانسر غير مدفوع، عند الإلغاء، فإن المستحق يصبح «ملغى» وتصله N-05.

4. بافتراض السبب فارغ، عندما تنظر الموظفة للزر، فإن «إلغاء الحجز» معطل.

(Only actions #6 of FIN-01 belong to this story; the other action rows are omitted.)

#### FIN-01 · الإيرادات

**التعريف**

- الوحدة: المالية · المنصة: هاتف وحاسوب.

- الأدوار: SA وAD وEM: عرض وتأكيد وإلغاء وتصدير (BRD 5). WH: لا وصول.

- الغرض: مراجعة كل ما دخل وتأكيده (BR-090).

- الدخول من: القائمة «الإيرادات»، بطاقة DSH-01 رقم 10، FIN-04. الخروج إلى: BKG-07، DOC-02، FIN-03.

**القائمة**

- الأعمدة: مربع اختيار، التاريخ والوقت، النوع، المبلغ، الطريقة، الصندوق، الحجز ونوعه (أو البيان للمستقل)، العميل، المستلم، الحالة، من أكّد أو ألغى ومتى.

- الشرائح السريعة: «بانتظار التأكيد» (الافتراضية)، «اليوم»، «هذا الشهر»، «الكل».

- الترتيب الافتراضي: التاريخ تنازلياً؛ القابلة للترتيب: التاريخ، المبلغ.

- الفلاتر: الفترة، الفرع، الطريقة، النوع، نوع الحجز، الحالة، المستلم. البحث في: رقم الحجز، اسم العميل، البيان.

- شريط المجاميع للفلتر الحالي: مجموع المؤكد، مجموع بانتظار التأكيد.

- إجراءات الصف: «تأكيد»، «إلغاء»، «فتح الحجز»، «إيصال». إجراء جماعي: «تأكيد المحدد». التصدير: CMP-11 باسم «الإيرادات» ويضيف رقم المرجع وسبب الإلغاء.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 6 | «إلغاء» | الصف | SA، AD، EM | الحالة ليست «ملغى»، واليوم غير مسكّر | يطلب السبب ثم يلغي | C-403 مع سبب إلزامي، ومعه W-127 إن كان الإلغاء يخصم نقاطاً | S-403 | E-001، E-401، E-905، E-900 | «ملغى» مع الملغي والوقت والسبب، وآثاره على الحجز ونقاط الولاء (6.6.1)، وقيد سجل |

**الحالات:** CMP-04. فارغ شريحة «بانتظار التأكيد»: «لا توجد حركات بانتظار التأكيد.»؛ وغيرها: «لا توجد إيرادات في هذه الفترة.».

**قواعد العمل:** BR-090، BR-094، BR-095، BR-191، BR-192، BR-197، A-10، A-17، A-41. عمود «الطريقة» وفلترها يشملان «رصيد العميل» و«نقاط الولاء». **الإشعارات:** لا توجد. **سجل التدقيق:** تأكيد، إلغاء (مع السبب)، تصدير (BRD 5 ملاحظة 3)؛ حركات النقاط الناتجة تُسجَّل مع القيد.

**معايير القبول**

1. بافتراض عربون سُجّل اليوم، عند فتح FIN-01، فإنه يظهر في «بانتظار التأكيد»؛ وبعد «تأكيد» يصبح «مؤكداً» ويدخل في المقبوض المؤكد لصندوق الفرع.

2. بافتراض إيراد مؤكد، عندما يُلغى بسبب، فإنه يبقى ظاهراً بحالة «ملغى» مع اسم من ألغاه ومتى، ويزيد متبقي الحجز.

3. بافتراض يوم مسكّر، عند محاولة إلغاء حركة فيه، فإن E-401 يظهر.

4. بافتراض عربون 100 نقداً بانتظار التأكيد على حجز له عميل، عند «تأكيد»، فإن العميل يكسب 10 نقاط؛ وبافتراض العربون نفسه بطريقة «رصيد العميل» أو قيد تأمين أو غرامة، عند تأكيده، فإنه لا يكسب نقاطاً (BR-191).

5. بافتراض دفعة مؤكدة 100 كسبت 10 نقاط ورصيد العميل 4 نقاط، عندما تُلغى بسبب، فإن W-127 يظهر مع C-403، وبعد الإلغاء يصبح الرصيد −6 (BR-197).

6. بافتراض دفعة 20 بطريقة «نقاط الولاء»، عندما يُلغى قيدها، فإن 200 نقطة تعود لرصيد العميل.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-14 «إلغاء الحجز DB-2026-0101» (window)
  - Fields and filters: سبب الإلغاء
  - Buttons: إغلاق · طلب العميل · تغيير الخطة · عدم الدفع · أخرى · إلغاء الحجز · تراجع
- FIN-01 «الإيرادات»
  - Table columns: التاريخ والوقت ▼ · النوع · المبلغ · الطريقة · الصندوق · الحجز أو البيان · العميل · المستلم · الحالة · من أكّد أو ألغى
  - Buttons: إيراد مستقل · تصدير · تقرير الفترة · بانتظار التأكيد · اليوم · هذا الشهر · الكل · مسح · فلترة · تأكيد · المزيد

### RULES FOR EVERY STORY
- Check the role on the server for every request; hiding a button is not security (NFR-08). Warehouse users never receive customer data, prices or amounts (BR-004).
- Arabic right-to-left interface; phone first, 360 px minimum width; dates, times and JOD amounts per FSD §7.3. Store money as integer fils (ERD T-02).
- Every create, edit, delete and money action writes an audit line (FSD §7.5). Delete means soft delete to the recycle bin (deleted_at). Saves check the record version and show E-905 on conflict.
- With no connection, keep the user's input, disable saving and show W-901 (FSD §7.4).
- Use the message texts above exactly. Do not add fields, buttons, rules or messages that are not in this prompt.
- If this prompt, the FSD text and the prototype disagree, stop and report the conflict; do not choose.
- Use the project's agreed technology stack and code conventions; the stack is not yet written in the project documents (UC-26).

### DEFINITION OF DONE
1. Every acceptance criterion passes as an automated test named AC-1, AC-2, and so on.
2. Every field rule, button state, message and audit entry in the screen specification is implemented for the actions in scope.
3. Permissions are tested for each role in this prompt, and refused for the others.
4. Database changes are migrations that follow ERD v0.1 (tables, keys, soft delete, version column).
5. The code is reviewed, merged and deployed to the test environment, where QA can run the criteria.

### OUTPUT REQUIRED
- The implementation (interface, server side, migrations).
- The automated tests, mapped to AC-1..AC-n.
- A short note listing any conflict, gap or assumption you met.

---

## US-086-b · Show points payments outside the boxes and as a cost in profit

### PROJECT CONTEXT (read first; overrides any "agreed stack" wording below)
- App: Dania Baibars System, internal Arabic RTL app, 2 branches in Irbid. Roles: SA, AD, EM, WH.
- Stack: Laravel 12, PHP 8.5, MySQL 8.4 (databases dania_dev, dania_test). Frontend: Livewire 3 + Alpine.js, Blade views.
- Tests: Pest; browser-only criteria use the Pest browser plugin. Criteria that cannot be automated are marked "manual QA" in the PR.
  Name each test after its criterion: "<STORY> AC-n <short title>" in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).
- Repo: github.com/Zkzaina/DaniaBaiberSystem; local folder C:\Users\User\Documents\DaniaBaiberSystem (Windows).
- Git: never commit to main. Branch <name>/<story-id>-<slug> (e.g. zeina/us-001-sign-in); one story per branch; open a PR; all tests green.
  Never commit: references/ folder, .env, passwords, keys, real customer data.
- ERD v0.1 was written for PostgreSQL: translate it to MySQL 8.4 and list every deviation (partial unique indexes, jsonb, enums) in the PR.
- Money: integer fils (1 JOD = 1000) via one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar; RTL; mobile-first from 360 px.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801...), copied from the FSD .md, never from a PDF.
- Auth: phone-number login, no email. Session driver: database. Remember-me 30 days; idle session 12 h.
- WhatsApp, push and other providers: behind an interface; tests use a fake. Until US-090 is built, the "log" driver records the message and sends nothing; say so in the PR.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders; no real phone numbers.
- Sources, in priority order: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1. Where an acceptance criterion already picks the FSD, follow the criterion.
  Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and sample names.
- Items marked [تعديل مراجعة] were approved by the team on 22-12-2026 and override the sections below where they differ.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

### ROLE
You are a developer on the Dania Baibars System, an events management system for two branches in Irbid (Baianati client project). Build this one user story completely, test it, and build nothing beyond it.

### STORY
US-086-b · Show points payments outside the boxes and as a cost in profit  
Epic: EP03 Customers and loyalty points · Priority: Should · Execution order: 98 of 99  
As a manager (AD), I want to points payments to stay out of the branch boxes and lower the booking profit, so that the boxes match the cash and the profit is real.  
Roles that use it: Manager (AD), Staff member (EM), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-084 Pay part of a booking with loyalty points
- US-068 Close the daily cash box
- US-079 View the revenue and payments report

### SCOPE
Functional requirements (FSD screen and action numbers): FIN-04 (referenced, no actions)  
Out of scope: reversals (US-086-a)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a 100 JOD booking paid 20 JOD by points and 80 JOD in cash with no costs, when RPT-04 is built, then «نقاط الولاء» shows 20 in section 4 outside the box, confirmed receipts are 80 and the booking profit in section 6 is 80. (RPT-04, BR-198)  
AC-2. Given payments by points or customer credit on a day, when FIN-04 is opened for that branch and day, then they are not in the box totals. (BR-198, WF-30)  
AC-3. Given a booking partly paid by points, when its commission and henna share are calculated, then they use the final price and are not lowered by the points. (BR-198, WF-41)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Also add «خصم نقاط الولاء» to the profit details in BKG-07 (FSD BKG-07 finance, KPI-03): profit = final price + fines − costs − non-cancelled points payments.
- [تعديل مراجعة] Points payments, customer-credit payments, fines taken from the security deposit and «رصيد افتتاحي» stay out of every box total: FIN-04 summary, daily close and RPT-04 section 4 «لا تدخل الصندوق» (FSD §9).
- [تعديل مراجعة] AC-3: commission and henna share use the final price; test that a points payment does not lower them in COM-01 (US-081).
- [تعديل مراجعة] This story changes screens built in US-068, US-079 and US-081: run their tests too and keep them green.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-198** قيمة النقاط المستبدلة خصم يُنقص ربح الحجز، خارج الصناديق، بند مستقل في التقرير المالي

Workflow (Workflow Document v1.3): WF-51, WF-30, WF-41  
Data (ERD v0.1 tables): transactions, booking_payments, commissions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-15: OQ-02 and OQ-03: loyalty rounding (per booking total or per payment) and point expiry or manual adjustment. Temporary rules: booking total (A-103); no expiry, no manual change (P-07 not adopted).
- UC-29: The cancel window (BKG-14) does not say which loyalty points will return to the customer; the return happens and shows in «سجل النقاط» and the booking log. Gap recorded inside the prototype.

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-401 | تسكير صندوق {الفرع} ليوم {التاريخ}؟ بعد التسكير لا يمكن إضافة حركات أو تعديلها على هذا اليوم. \[تسكير\]\[تراجع\] |
| C-402 | إعادة فتح يوم {التاريخ} لصندوق {الفرع}؟ (سبب إلزامي) \[إعادة الفتح\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-402 | لا يمكن تسكير اليوم لوجود {العدد} حركات بانتظار التأكيد. |
| E-405 | لا يمكن تسكير يوم لم يأتِ بعد. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-404 | تم تسكير صندوق {الفرع} ليوم {التاريخ}. |
| S-405 | تمت إعادة فتح اليوم. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-12 | الطباعة وPDF والصورة | معاينة بحجم A4 (عمودي، أو أفقي للتقارير العريضة) بشعار دانيا بيبرس وبيانات الفرع في الأعلى، ورقم الصفحة وتاريخ ووقت الإصدار في الأسفل. الأزرار: «طباعة» (نافذة طباعة الجهاز)، «حفظ PDF» (تنزيل)، «حفظ صورة» (PNG، للتقارير فقط)، «مشاركة» على الهاتف (قائمة المشاركة في الجهاز مع ملف PDF أو الصورة)، «إغلاق» يعود للشاشة السابقة. خطأ التوليد E-900 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Referenced: the actions of FIN-04 belong to other stories; the specification is given for context.)

#### FIN-04 · الصندوق اليومي والتسكير

**التعريف**

- الوحدة: المالية · المنصة: صفحة بتبويبين: «اليوم» و«سجل التسكير».

- الأدوار: SA وAD وEM: العرض والتسكير (BR-096). SA وAD: إعادة فتح يوم مسكّر \[ASSUMPTION A-10\]. WH: لا وصول.

- الغرض: ملخص صندوق فرع ليوم حسب طريقة الدفع، وتسكيره (BR-093، BR-094، BR-096).

- الدخول من: القائمة «الصندوق اليومي»، بطاقة DSH-01 رقم 9. الخروج إلى: FIN-01، FIN-02.

**التخطيط:** الفرع (افتراضياً فرع المستخدم) والتاريخ (افتراضياً اليوم) مع شارة الحالة (مفتوح، مسكّر بواسطة {الاسم} في {الوقت})؛ جدول الملخص: لكل طريقة (نقداً، كليك، تحويل بنكي) وللمجموع: المقبوض المؤكد، بانتظار التأكيد، المدفوع، الصافي (= المقبوض المؤكد − المدفوع)؛ قائمة حركات اليوم (الوقت، داخل أو خارج، النوع، المبلغ، الطريقة، الحجز أو البيان، الحالة)؛ الأزرار. تبويب «سجل التسكير»: التاريخ، الفرع، المقبوض، المدفوع، الصافي، من سكّر ومتى، من أعاد الفتح ومتى ولماذا، الأحدث أولاً، مع فلتري الفرع والفترة.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع والتاريخ | الأعلى | SA، AD، EM | دائماً | يعيد حساب الملخص | — | — | E-005، E-900 | — |
| 2 | «مراجعة المعلّق» | تحت الملخص | SA، AD، EM | توجد حركات بانتظار التأكيد لليوم والفرع | يفتح FIN-01 بفلتر اليوم والفرع و«بانتظار التأكيد» | — | — | — | تنقّل |
| 3 | «تسكير اليوم» | أسفل الملخص | SA، AD، EM | اليوم مفتوح والتاريخ اليوم أو قبله | يتحقق من عدم وجود معلّق ثم يسكّر | C-401 | S-404 | E-402، E-405، E-905، E-900 | سجل تسكير بالمجاميع والمستخدم والوقت، واليوم مقفل، وقيد سجل |
| 4 | «إعادة فتح اليوم» | بجانب شارة الحالة | SA، AD | اليوم مسكّر | يطلب السبب ثم يفتح اليوم | C-402 مع سبب إلزامي | S-405 | E-001، E-900 | اليوم «مفتوح»، وسجل التسكير يحتفظ بالتسكير السابق وبإعادة الفتح، وقيد سجل |
| 5 | «طباعة الملخص» | أعلى الصفحة | SA، AD، EM | دائماً | CMP-12 | — | — | E-900 | — |
| 6 | النقر على حركة | القائمة | SA، AD، EM | دائماً | يفتح الحركة في FIN-01 أو FIN-02 | — | — | — | تنقّل |
| 7 | التبويبان وفلاتر السجل | أعلى المحتوى | SA، AD، EM | دائماً | يعرض التبويب ويرشّح السجل | — | — | E-016 | — |

**الحالات:** CMP-04. يوم بلا حركات: «لا توجد حركات لهذا الصندوق في هذا اليوم.» ويبقى التسكير متاحاً بمجاميع صفرية.

**قواعد العمل:** BR-093، BR-094، BR-096، A-10، A-17. حركات «رصيد العميل» و«نقاط الولاء» و«من التأمين» لا تدخل في ملخص الصندوق لأنها لا تحرّك نقداً. **الإشعارات:** لا توجد (انظر P-05). **سجل التدقيق:** تسكير، إعادة فتح مع السبب.

**معايير القبول**

1. بافتراض مقبوض مؤكد اليوم في فرع السوق: 200 نقداً و100 كليك، ومدفوع 50 نقداً، عند فتح FIN-04، فإن صافي النقد 150 وصافي كليك 100 والمجموع 250.

2. بافتراض حركتين بانتظار التأكيد، عند «تسكير اليوم»، فإن E-402 يظهر بالعدد 2.

3. بافتراض يوم مسكّر، عندما تفتحه موظفة (EM)، فإن زر «إعادة فتح اليوم» لا يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FIN-04 «الصندوق اليومي والتسكير»
  - Tabs: اليوم · سجل التسكير
  - Fields and filters: الفرع · التاريخ
  - Table columns: الطريقة · المقبوض المؤكد · بانتظار التأكيد · المدفوع · الصافي · الوقت · داخل أو خارج · النوع · المبلغ · الحجز أو البيان · الحالة
  - Buttons: طباعة الملخص · اليوم · سجل التسكير · اختيار التاريخ · مراجعة المعلّق (2) · تسكير اليوم

### RULES FOR EVERY STORY
- Check the role on the server for every request; hiding a button is not security (NFR-08). Warehouse users never receive customer data, prices or amounts (BR-004).
- Arabic right-to-left interface; phone first, 360 px minimum width; dates, times and JOD amounts per FSD §7.3. Store money as integer fils (ERD T-02).
- Every create, edit, delete and money action writes an audit line (FSD §7.5). Delete means soft delete to the recycle bin (deleted_at). Saves check the record version and show E-905 on conflict.
- With no connection, keep the user's input, disable saving and show W-901 (FSD §7.4).
- Use the message texts above exactly. Do not add fields, buttons, rules or messages that are not in this prompt.
- If this prompt, the FSD text and the prototype disagree, stop and report the conflict; do not choose.
- Use the project's agreed technology stack and code conventions; the stack is not yet written in the project documents (UC-26).

### DEFINITION OF DONE
1. Every acceptance criterion passes as an automated test named AC-1, AC-2, and so on.
2. Every field rule, button state, message and audit entry in the screen specification is implemented for the actions in scope.
3. Permissions are tested for each role in this prompt, and refused for the others.
4. Database changes are migrations that follow ERD v0.1 (tables, keys, soft delete, version column).
5. The code is reviewed, merged and deployed to the test environment, where QA can run the criteria.

### OUTPUT REQUIRED
- The implementation (interface, server side, migrations).
- The automated tests, mapped to AC-1..AC-n.
- A short note listing any conflict, gap or assumption you met.

---
