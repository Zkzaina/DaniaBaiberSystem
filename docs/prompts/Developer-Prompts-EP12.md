# Developer prompts — EP12 · Commissions and salaries

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP12 - Commissions and salaries" (9 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 61 | US-081 Review the monthly commission statement | Must | US-036, US-037-a, US-045, US-010 |
| 93 | US-082 Review the monthly salary statement | Should | US-081 |

---

## US-081 · Review the monthly commission statement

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
US-081 · Review the monthly commission statement  
Epic: EP12 Commissions and salaries · Priority: Must · Execution order: 61 of 99  
As a manager (AD), I want to see each staff member's monthly commission and henna share, so that commissions are paid correctly and staff see what they earned.  
Roles that use it: Manager (AD), Staff member (EM), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-036 Confirm an event booking after the deposit
- US-037-a Assign, edit and remove team members
- US-045 Book a henna session
- US-010 Maintain general business settings

### SCOPE
Functional requirements (FSD screen and action numbers): COM-01 (all actions)  
Out of scope: salary statement (US-082)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a staff member confirmed two event bookings in March at 1000 and 1500 with a 2% rate, when March opens, then her commission is 50. (COM-01, BR-150)  
AC-2. Given her henna bookings total 40 on the 5th and 30 on the 6th, when the month opens, then her henna share is 12 for the 5th and «دون الحد» for the 6th. (COM-01, BR-151)  
AC-3. Given February is marked paid and a confirmed February booking is lowered from 1000 to 800, when March opens, then an adjustment line of −4 shows for her. (COM-01, A-90)  
AC-4. Given a staff member (EM) opens COM-01, when it loads, then only her own row shows. (COM-01, A-11)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Commission owner: follow the team's decision on creator vs confirmer, written in PROJECT CONTEXT. FSD 6.14's overview says «التي ثبّتتها» (the staff member who confirmed). The calculation rules, KPI-04, A-59 and the prototype say the creator. Do not start until the decision is written down.
- [تعديل مراجعة] Remove the two «Open decision: build as FSD v1.5 states…» lines and the ERD C-27 note. The FSD already answers them: no commission on henna, rental or sale bookings; none on bookings registered by a manager (AD); none on a cancelled booking. Do as the prototype does: imported bookings (SET-08) earn no commission.
- [تعديل مراجعة] Calculation rules (FSD 6.14, not in the prompt). (1) A commission line is created when an event booking is confirmed (first deposit), for its owner if she is an EM. Store the rate that applied that day on the line (SET-07 commission_rate). Later rate changes do not touch existing lines. (2) A change to the final price recalculates the line with its stored rate (A-37). Cancelling the booking sets the line to 0. (3) Henna share (KPI-11): per staff member and per day, the total of her non-cancelled henna bookings on that day. If the total ≥ SET-07 henna_threshold, the share is total × henna_rate; otherwise 0 and «دون الحد». Recalculate on every henna edit or cancel. (4) Deactivating a staff member does not remove her commissions (BR-005).
- [تعديل مراجعة] A-90: when the line's month has a paid salary statement, do not edit it. Add an automatic adjustment line (kind = adjustment) in the current month for the difference, tagged «تسوية». The «مصروف» (paid) state is built in US-082, which comes later. Create the payroll_sheets table here with user_id, month, status, paid_on and paid_by, unique on (user_id, month). US-082 adds the screen. Test AC-3 with a factory that sets February to paid.
- [تعديل مراجعة] Wire the recalculation into the code that already exists: booking confirmation (US-036), cancellation (US-041), henna booking create, edit and cancel (US-045). The price edit on a confirmed booking is built later in US-087: test AC-3 by updating final_price_fils through the booking service, and write in the PR that US-087 must call the same recalculation.
- [تعديل مراجعة] Money: work in integer fils. Commission = round(final_price_fils × rate / 100), half up to the fils. Store the rate as DECIMAL(5,2). Put the rounding rule in one helper and report it in the PR. Store month as a DATE (first day of the month) and index (user_id, month, kind).
- [تعديل مراجعة] Screen rules: EM sees only her own row and no filters, enforced on the server (A-11). «التالي» is disabled on the current month and a future month gives E-781. The commission column includes automatic adjustment lines (gap log §9). Export (SA, AD) has two sheets: summary and details. Every change to a commission line writes an audit line with its cause (confirmation, price change, cancellation).
- [تعديل مراجعة] Turn on the commission figure on DSH-02 «إنجازي هذا الشهر» (left out in US-063) and finish US-063 AC-4.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-150** عمولة 2% (قابلة للتعديل من الإعدادات) من السعر النهائي لحجوزات «المناسبة»…
- **BR-151** نسبة رسم الحنة: إذا بلغ مجموع حجوزات رسم الحنة التي سجّلتها الموظفة في اليوم…
- **BR-153** مؤشرات شهرية لكل موظفة: عدد الحجوزات، المبيعات، العمولة

Workflow (Workflow Document v1.3): WF-41, WF-79  
Data (ERD v0.1 tables): commissions, bookings, users  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Whether commission also applies to products, and to the owner's bookings, is ERD conflict C-27.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] COM-01 #1 «السابق» و«التالي» ومحدد الشهر: E-781
- [ ] COM-01 #7 «تصدير»: S-003, E-019
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-11 | الموظفة لا ترى عمولات غيرها ولا كشوف رواتبهن. |
| A-90 | تغيير عمولة شهر مصروف يظهر تسوية في الشهر الجاري. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-019 | لا يوجد ما يُصدَّر. |
| E-781 | لا يمكن اختيار شهر قادم. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-003 | تم تجهيز الملف. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| users | المستخدمون الداخليون | name، phone (فريد)، password_hash، role (sa، admin، employee، warehouse)، branch_id، base_salary_fils، is_active، must_change_password، failed_attempts، locked_until، last_login_at | branches؛ bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### COM-01 · العمولات الشهرية

**التعريف**

- المنصة: صفحة على الحاسوب والهاتف.

- الأدوار: SA وAD: كل الموظفات وتصدير؛ EM: صفها وتفاصيلها فقط \[ASSUMPTION A-11\]؛ WH: لا وصول.

- الغرض: عمولات ونسب الحنة لكل موظفة لشهر، والمؤشرات الشهرية (BR-153).

- الدخول من: القائمة «العمولات والرواتب»، RPT-01، DSH-02 بطاقة «إنجازي هذا الشهر».

- الخروج إلى: COM-02، BKG-07.

**التخطيط:** محدد الشهر (سهما السابق والتالي)؛ جدول الموظفات؛ وعند النقر على صف تنفتح تحته التفاصيل بتبويبين: «العمولات» (رقم الحجز، تاريخ التأكيد، تاريخ المناسبة، السعر النهائي، النسبة، العمولة، وسم «تسوية» لسطور A-90) و«نسب الحنة» (اليوم، عدد حجوزات رسم الحنة، المجموع، النسبة المستحقة أو «دون الحد»).

**القائمة**

- الأعمدة: الموظفة، عدد حجوزات المناسبة المؤكدة في الشهر، المبيعات (مجموع أسعارها النهائية)، العمولة، نسب الحنة، الإجمالي، حالة الكشف.

- الترتيب الافتراضي: الإجمالي تنازلياً؛ القابلة للترتيب: كل الأعمدة الرقمية. الفلاتر: الشهر، الفرع التعريفي، «يشمل المعطّلات». البحث: اسم الموظفة.

- لا إجراءات جماعية. التصدير CMP-11 (SA، AD). لا ترقيم (عدد الموظفات محدود).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «السابق» و«التالي» ومحدد الشهر | أعلى الصفحة | SA، AD، EM | «التالي» معطل في الشهر الجاري | يغيّر الشهر | — | — | E-781، E-900 | — |
| 2 | الفلاتر والبحث والترتيب | أعلى الجدول | SA، AD (EM لا ترى الفلاتر) | دائماً | CMP-02 | — | — | E-900 | — |
| 3 | النقر على صف | الجدول | SA، AD، EM (صفها) | دائماً | يفتح التفاصيل أو يغلقها | — | — | E-900 | — |
| 4 | تبويبا «العمولات» و«نسب الحنة» | التفاصيل | SA، AD، EM | دائماً | يبدّل الجدول | — | — | — | — |
| 5 | رقم الحجز | سطر التفاصيل | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | E-904 | تنقّل |
| 6 | «كشف الراتب» | الصف | SA، AD، EM (كشفها) | دائماً | يفتح COM-02 للموظفة والشهر | — | — | — | تنقّل |
| 7 | «تصدير» | أعلى الصفحة | SA، AD | دائماً | CMP-11 بورقتين: الملخص والتفاصيل | — | S-003 | E-019، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغ: «لا توجد عمولات في هذا الشهر.». **قواعد العمل:** BR-150، BR-151، BR-153، BR-005، A-11، A-31، A-37، A-90. **الإشعارات:** لا توجد. **سجل التدقيق:** تصدير؛ وكل تغيير على سطر عمولة يُسجَّل تلقائياً بسببه (تأكيد، تعديل سعر، إلغاء).

**معايير القبول**

1. بافتراض موظفة ثبّتت حجزي مناسبة في آذار بسعرين 1000 و1500 والنسبة 2%، عند فتح آذار، فإن عمولتها 50.

2. بافتراض حجوزات رسم حنة لموظفة يوم 5 مجموعها 40 ويوم 6 مجموعها 30، عند فتح الشهر، فإن نسبة الحنة 12 ليوم 5 و«دون الحد» ليوم 6.

3. بافتراض كشف شباط مؤشَّر «مصروف» ثم خُفّض سعر حجز مؤكد في شباط من 1000 إلى 800، عند فتح آذار، فإن سطر تسوية بقيمة −4 يظهر للموظفة.

4. بافتراض EM تفتح COM-01، عند التحميل، فإن صفها فقط يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- COM-01 «العمولات الشهرية»
  - Fields and filters: الفرع التعريفي · يشمل المعطّلات
  - Table columns: الموظفة · حجوزات المناسبة المؤكدة · المبيعات · العمولة · نسب الحنة · الإجمالي ▼ · حالة الكشف
  - Buttons: الشهر السابق · الشهر التالي · تصدير · كشف الراتب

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

## US-082 · Review the monthly salary statement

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
US-082 · Review the monthly salary statement  
Epic: EP12 Commissions and salaries · Priority: Should · Execution order: 93 of 99  
As a manager (AD), I want to prepare each staff member's monthly salary statement and mark it paid, so that salaries are documented and frozen once paid.  
Roles that use it: Manager (AD), Staff member (EM), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-081 Review the monthly commission statement

### SCOPE
Functional requirements (FSD screen and action numbers): COM-02 (all actions)  
Out of scope: commission rules (US-081)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a base salary of 300, commissions of 50, a henna share of 12 and an adjustment of −20, when saved, then the total is 342. (COM-02, BR-152)  
AC-2. Given a statement marked paid, when EM or AD tries to edit it, then the fields are read-only and «حفظ» is not shown. (COM-02, BR-152)  
AC-3. Given a statement marked paid, when FIN-04 is opened, then no new box movement exists. (COM-02, A-66)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Remove the «Open decision: build as FSD v1.5 states…» lines. For ERD C-13, follow the FSD: build the manual adjustment lines.
- [تعديل مراجعة] Statements exist for EM users (base salary is shown for EM only, US-004). Create a statement when it is first opened: the base salary for the month defaults to users.base_salary_fils and can be changed for that month only. Use the payroll_sheets table from US-081 and add payroll_adjustments (label up to 100 characters, signed amount in fils, not zero → E-003).
- [تعديل مراجعة] Status cycle: open → «مصروف» (C-780 asks for the date paid_on, not after today) → open again through «إلغاء التأشير» (SA and AD only; C-781 with a required reason of up to 255 characters, written to the audit log). «تأشير مصروف» is enabled only when the statement is open, saved, and its month has ended or is the current month.
- [تعديل مراجعة] When a statement is marked «مصروف», save its figures as they are (the prototype freezes them, gap log §9). Any server-side edit of a paid statement returns E-780; the read-only screen alone is not enough. Automatic A-90 adjustment lines show under «التسويات» tagged as automatic and cannot be deleted.
- [تعديل مراجعة] AC-2: EM can never edit (view and print her own statement only). AD sees read-only fields once the statement is paid. AC-3: assert that the transactions table has no new row after marking paid (A-66).
- [تعديل مراجعة] Print and PDF: A4 with the Dania Baibars logo and signature lines for the manager and the staff member, using the EN-01d PDF engine. EM can print her own statement. Write an audit line for the print.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-152** كشف شهري لكل موظفة: الراتب الأساسي + عمولات المناسبات + نسب الحنة = الإجمالي،…

Workflow (Workflow Document v1.3): WF-41, WF-78  
Data (ERD v0.1 tables): payroll_sheets, payroll_adjustments, commissions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Manual adjustment lines are in the FSD but not the BRD (ERD conflict C-13).
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] COM-02 #4 «حفظ»: S-780, E-003, E-004, E-780
- [ ] COM-02 #5 «تأشير مصروف»: C-780, S-781, E-005, E-780
- [ ] COM-02 #6 «إلغاء التأشير»: C-781, S-782
- [ ] COM-02 #7 «طباعة» و«تنزيل PDF»: S-003, E-701
- [ ] COM-02 field 1 الراتب الأساسي للشهر: E-004
- [ ] COM-02 field 3 مبلغ التسوية: E-003
- [ ] COM-02 field 4 تاريخ الصرف: E-005
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-66 | التأشير على كشف الراتب «مصروف» لا ينشئ حركة صندوق. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-780 | التأشير على كشف {الاسم} لشهر {الشهر} «مصروف» بمبلغ {المبلغ} د.أ؟ لا تُنشأ حركة صندوق تلقائياً. \[تأشير\]\[تراجع\] |
| C-781 | إلغاء تأشير «مصروف» لكشف {الاسم}؟ اكتب السبب. \[إلغاء التأشير\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-701 | تعذّر تجهيز المستند. حاول مرة أخرى. |
| E-780 | لا يمكن تعديل كشف مؤشَّر عليه «مصروف». ألغِ التأشير أولاً. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-003 | تم تجهيز الملف. |
| S-780 | تم حفظ الكشف. |
| S-781 | تم التأشير على الكشف «مصروف». |
| S-782 | أُلغي تأشير «مصروف» وأصبح الكشف مفتوحاً. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### COM-02 · كشف الراتب الشهري

**التعريف:** صفحة لكل موظفة وشهر. SA وAD: عرض وتعديل الراتب الأساسي للشهر والتسويات اليدوية والتأشير «مصروف» وإلغاؤه والطباعة؛ EM: عرض كشفها وطباعته؛ WH: لا وصول. الدخول من COM-01. الخروج إليها.

**التخطيط:** ترويسة (الموظفة، الشهر، الحالة)؛ جدول الكشف: الراتب الأساسي، عمولات المناسبات (رابط لتفاصيل COM-01)، نسب الحنة، التسويات (سطر لكل تسوية: البيان، المبلغ موجب أو سالب)، الإجمالي؛ ثم سطر «مصروف بتاريخ {التاريخ} من {المستخدمة}» عند التأشير.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الراتب الأساسي للشهر · base_salary | CMP-07 | نعم | صفر أو أكثر | E-001، E-004 | الراتب الأساسي في ملف الموظفة (SET-02) | SET-02 | SA، AD والكشف مفتوح | تعديله هنا للشهر فقط |
| 2 | بيان التسوية · adjustment.label | نص (100) | نعم لكل تسوية | — | E-001، E-009 | فارغ | — | SA، AD والكشف مفتوح | مثل «سلفة» أو «مكافأة» |
| 3 | مبلغ التسوية · adjustment.amount | CMP-07 مع إشارة | نعم لكل تسوية | لا يساوي صفراً | E-001، E-003 | فارغ | — | SA، AD والكشف مفتوح | السالب خصم |
| 4 | تاريخ الصرف · paid_on | تاريخ | نعم عند التأشير | لا يتجاوز اليوم | E-001، E-005 | اليوم | — | SA، AD | داخل نافذة التأكيد C-780 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | يعود إلى COM-01 | C-001 إن وُجدت تغييرات | — | — | تنقّل |
| 2 | «+ تسوية» | تحت التسويات | SA، AD | الكشف مفتوح | يضيف سطراً | — | — | — | — |
| 3 | «×» على تسوية يدوية | السطر | SA، AD | الكشف مفتوح | يحذف السطر من النموذج | — | — | — | تسويات A-90 التلقائية لا تُحذف |
| 4 | «حفظ» | أسفل الكشف | SA، AD | الكشف مفتوح ويوجد تغيير | يحفظ | — | S-780 | E-001، E-003، E-004، E-009، E-780، E-905، E-900 | قيد سجل |
| 5 | «تأشير مصروف» | أسفل الكشف | SA، AD | الكشف مفتوح ومحفوظ والشهر انتهى أو هو الجاري | يفتح نافذة التأكيد بالتاريخ | C-780 | S-781 | E-005، E-780، E-905، E-900 | الحالة «مصروف» ويُقفل الكشف، قيد سجل |
| 6 | «إلغاء التأشير» | أسفل الكشف | SA، AD | الحالة «مصروف» | يعيده مفتوحاً | C-781 (يطلب سبباً، نص 255 إلزامي، E-001) | S-782 | E-900 | قيد سجل بالسبب |
| 7 | «طباعة» و«تنزيل PDF» | أعلى الكشف | SA، AD، EM (كشفها) | دائماً | نسخة A4 بشعار دانيا بيبرس وتوقيعَي المديرة والموظفة | — | S-003 | E-701، E-900 | قيد سجل |

**الحالات:** CMP-04. الكشف المؤشَّر للقراءة فقط مع شريط «صُرف بتاريخ {التاريخ}.». **قواعد العمل:** BR-152، A-66، A-90. **الإشعارات:** لا توجد. **سجل التدقيق:** تعديل الراتب الأساسي والتسويات، التأشير وإلغاؤه بالسبب، الطباعة.

**معايير القبول:** (1) بافتراض راتب أساسي 300 وعمولات 50 ونسب حنة 12 وتسوية −20، عند الحفظ، فإن الإجمالي 342. (2) بافتراض كشف مؤشَّر «مصروف»، عند محاولة EM أو AD التعديل، فإن الحقول للقراءة فقط وزر «حفظ» لا يظهر. (3) بافتراض التأشير «مصروف»، عند فتح FIN-04، فإنه لا توجد حركة صندوق جديدة.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- COM-02 «كشف الراتب — رنا الخطيب»
  - Table columns: الراتب الأساسي · عمولات المناسبات · نسب الحنة · التسويات · الإجمالي
  - Buttons: رجوع · طباعة · تنزيل PDF · تسوية · حفظ · تأشير مصروف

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
