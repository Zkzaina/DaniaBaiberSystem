# Developer prompts — EP04 · Team and freelancers

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP04 - Team and freelancers" (12 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 17 | US-021 Manage freelancers | Must | US-001, US-009 |
| 70 | US-022 View a freelancer's file and statement | Should | US-021, US-066 |

---

## US-021 · Manage freelancers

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
US-021 · Manage freelancers  
Epic: EP04 Team and freelancers · Priority: Must · Execution order: 17 of 99  
As a staff member (EM), I want to add, edit, deactivate and delete freelancers with their roles and usual fees, so that the right people are ready to assign to bookings.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password
- US-009 Maintain reference lists

### SCOPE
Functional requirements (FSD screen and action numbers): FRL-01 (all actions); FRL-02 (all actions); FRL-03 actions #2, #4, #5  
Out of scope: statement and payments (US-022)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given the role filter «طبالة», when it is applied, then only freelancers who have the role «طبالة» are listed. (FRL-01, BR-050)  
AC-2. Given a freelancer with an earlier assignment, when the user tries to delete him, then E-351 shows. (FRL-01, A-61)  
AC-3. Given a deactivated freelancer, when staff search in BKG-09, then he does not appear. (FRL-01, A-58)  
AC-4. Given a staff member (EM) types a role that does not exist, when she uses the full form, and then the short form opened from BKG-09, then «إضافة كدور جديد» is not offered in the full form and is offered in the short form. (FRL-02, BR-054)  
AC-5. Given a phone number already used by another freelancer, when saved, then E-352 shows with that freelancer's name. (FRL-02, A-62)  
AC-6. Given a usual fee of 20 for «رسامة حنة», when it is changed to 25, then earlier assignments keep 20. (FRL-02, BR-051)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-09 (team assignment) is built in US-037-a (order 32), after this story. AC-3: here, build one shared «assignable freelancers» query that returns active, non-deleted freelancers only and test that query; the BKG-09 search check moves to US-037-a.
- [تعديل مراجعة] AC-4: build FRL-02 as one Livewire component with a full mode and a short mode (name, WhatsApp number, one role; no usual fee, notes or status). Test both modes by mounting the component directly; opening the short mode from BKG-09 comes in US-037-a. The server, not only the screen, must refuse a new role from EM in full mode. The option text is «إضافة «{الدور}» كدور جديد» with the typed role, as in FRL-02 button 1.
- [تعديل مراجعة] AC-2 and AC-6 need booking_assignments, which US-037-a creates. Move both criteria to US-037-a. Here, put the «has assignments» check behind one method (it returns false until US-037-a) and do not create the assignments table in this story. As decided in the gaps log, any assignment in any booking, or any payable, blocks deletion (E-351).
- [تعديل مراجعة] FRL-03 (freelancer file) is built in US-022 (order 70). Clicking a row in FRL-01 opens the «قيد البناء» placeholder until then. Move FRL-03 actions #2, #4 and #5 to US-022: edit, deactivate/activate and delete are already available here from the «⋮» menu (FRL-01 #6, #8 to #10).
- [تعديل مراجعة] The columns «تعيينات هذا الشهر» and «المستحق غير المدفوع», the filter «له مستحقات», sorting on these columns and the export column «إجمالي المدفوع» need assignments (US-037-a) and payables (US-066). Show 0 until then, and list in the PR that US-037-a and US-066 must fill them. C-351 shows {العدد} = 0 until US-037-a.
- [تعديل مراجعة] Tables: freelancer_roles is the reference list from US-009 (SET-04 «أدوار الفري لانسرز»). Store each freelancer's roles and usual fees in freelancer_role_fees (freelancer_id, role_id, usual_fee_fils nullable), the ERD v0.1 name for the FSD §10 «freelancer_role» row. A new role typed in the form is created in freelancer_roles only when the form is saved, and is audited as «إضافة دور جديد».
- [تعديل مراجعة] E-352 (WhatsApp number used by another freelancer) compares the stored 962… form from CMP-08 and ignores deleted freelancers. MySQL has no partial unique index: check in the application, or add a unique index on a generated column that is NULL when deleted_at is set. Record your choice in the PR.
- [تعديل مراجعة] Messages to use: E-351, E-352 (with {الاسم}), E-353, C-351, S-351, S-352, S-353, and the empty-list text «لا يوجد فري لانسرز بعد.» with the «+ فري لانسر» button. The status filter defaults to «نشط».
- [تعديل مراجعة] Audit: create, each edited field (with roles and fees), new role added, deactivate, activate, delete, export. WH gets no access to FRL-01 or FRL-02 (test that it is refused on the server).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-050** صفحة للمديرة والموظفات لإضافة الفري لانسرز وتعديلهم وحذفهم: الاسم، رقم…
- **BR-051** عند التعيين أو إعادة التعيين تُدخل الموظفة المبلغ المستحق له في هذا الحجز…
- **BR-054** عند التعيين تختار الموظفة دور الشخص في هذا الحجز من أدواره، أو تكتب دوراً…
- **BR-140** كل قائمة (حجوزات، عملاء، فري لانسرز، تقييمات، مخزون، إيرادات ومدفوعات)…

Workflow (Workflow Document v1.3): WF-26, WF-81  
Data (ERD v0.1 tables): freelancers, freelancer_role_fees, freelancer_roles  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FRL-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] FRL-01 #8 «⋮» ثم «تعطيل»: C-351, S-352
- [ ] FRL-01 #9 «⋮» ثم «تفعيل»: S-353
- [ ] FRL-01 #10 «⋮» ثم «حذف»: C-002, S-002, E-351
- [ ] FRL-02 #2 «حفظ»: S-351, E-002, E-004, E-352, E-353
- [ ] FRL-02 field 2 رقم واتساب: E-002, E-352
- [ ] FRL-02 field 3 الأدوار: E-353
- [ ] FRL-02 field 4 الأجر المعتاد لكل دور: E-004
- [ ] FRL-03 #4 «تعطيل» أو «تفعيل»: C-351, S-352, S-353
- [ ] FRL-03 #5 «حذف»: C-002, S-002, E-351
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-58 | العنصر المعطّل في القوائم المرجعية لا يُختار مجدداً ويبقى في السجلات السابقة. |
| A-61 | الفري لانسر الذي له تعيينات يُعطَّل ولا يُحذف. |
| A-62 | رقم واتساب الفري لانسر فريد. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-002 | سيُنقل «{الاسم}» إلى سلة المحذوفات، وتستطيع المديرة استعادته. هل تريد المتابعة؟ \[حذف\]\[تراجع\] |
| C-351 | تعطيل {الاسم}؟ لن يظهر عند التعيين، وتبقى تعييناته الحالية ({العدد} قادمة). \[تعطيل\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-351 | لا يمكن حذف فري لانسر له تعيينات. يمكنك تعطيله بدلاً من ذلك. |
| E-352 | هذا الرقم مسجل لفري لانسر آخر: {الاسم}. |
| E-353 | اختر دوراً واحداً على الأقل. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-002 | تم الحذف ونُقل إلى سلة المحذوفات. |
| S-003 | تم تجهيز الملف. |
| S-351 | تم حفظ بيانات الفري لانسر. |
| S-352 | تم تعطيل {الاسم}. |
| S-353 | تم تفعيل {الاسم}. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| freelancers | الفري لانسرز | name، whatsapp (فريد)، notes، is_active | freelancer_roles، booking_assignments |
| freelancer_role | أدوار الشخص وأجوره | freelancer_id، role_id، usual_fee_fils | freelancers، freelancer_roles |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### FRL-01 · قائمة الفري لانسرز

**التعريف**

- الوحدة: الفري لانسرز · المنصة: هاتف وحاسوب.

- الأدوار: SA وAD وEM: عرض وإضافة وتعديل وحذف وتصدير (BR-050، BRD 5). WH: لا وصول.

- الغرض: إدارة الفري لانسرز.

- الدخول من: القائمة «الفري لانسرز». الخروج إلى: FRL-02، FRL-03.

**القائمة**

- الأعمدة: الاسم، رقم واتساب، الأدوار (شرائح)، الحالة (نشط، غير نشط)، تعيينات هذا الشهر، المستحق غير المدفوع.

- الترتيب الافتراضي: الاسم تصاعدياً؛ القابلة للترتيب: الاسم، التعيينات، المستحق.

- الفلاتر: الدور (متعدد)، الحالة (افتراضياً «نشط»)، «له مستحقات». البحث في: الاسم، الرقم.

- إجراءات الصف: النقر يفتح FRL-03؛ «⋮»: «تعديل»، «اتصال»، «واتساب»، «تعطيل» أو «تفعيل»، «حذف». لا إجراءات جماعية.

- التصدير: CMP-11 باسم «الفري لانسرز»، ويضيف: الأجور المعتادة، الملاحظات، إجمالي المدفوع.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ فري لانسر» | أعلى القائمة | SA، AD، EM | دائماً | يفتح FRL-02 | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | البحث والفلاتر والشرائح | أعلى القائمة | SA، AD، EM | دائماً | CMP-02 | — | — | — | — |
| 4 | عناوين الأعمدة والترقيم | الجدول | SA، AD، EM | دائماً | ترتيب، CMP-03 | — | — | E-900 | — |
| 5 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح FRL-03 | — | — | E-904 | تنقّل |
| 6 | «⋮» ثم «تعديل» | الصف | SA، AD، EM | دائماً | يفتح FRL-02 | — | — | — | — |
| 7 | «⋮» ثم «اتصال» و«واتساب» | الصف | SA، AD، EM | دائماً | CMP-08 | — | — | — | — |
| 8 | «⋮» ثم «تعطيل» | الصف | SA، AD، EM | الحالة «نشط» | يجعله غير نشط فلا يظهر في BKG-09، وتبقى تعييناته | C-351 | S-352 | E-900 | قيد سجل |
| 9 | «⋮» ثم «تفعيل» | الصف | SA، AD، EM | الحالة «غير نشط» | يجعله نشطاً | — | S-353 | E-900 | قيد سجل |
| 10 | «⋮» ثم «حذف» | الصف | SA، AD، EM | لا تعيينات له | ينقله إلى السلة | C-002 | S-002 | E-351، E-900 | قيد سجل \[ASSUMPTION A-61\] |

**الحالات:** CMP-04. فارغ: «لا يوجد فري لانسرز بعد.» مع «+ فري لانسر».

**قواعد العمل:** BR-050، BR-140، A-61. **الإشعارات:** لا توجد. **سجل التدقيق:** تعطيل، تفعيل، حذف، تصدير.

**معايير القبول**

1. بافتراض فلتر الدور «طبالة»، عند التطبيق، فإن القائمة لا تعرض إلا من في أدوارهم «طبالة».

2. بافتراض فري لانسر له تعيين سابق، عند محاولة حذفه، فإن E-351 يظهر.

3. بافتراض تعطيل فري لانسر، عند فتح BKG-09، فإنه لا يظهر في البحث.

#### FRL-02 · نموذج فري لانسر

**التعريف**

- الوحدة: الفري لانسرز · المنصة: نافذة بوضعين: كامل، ومختصر (الاسم، الرقم، دور واحد) من BKG-09.

- الأدوار: SA وAD وEM. إضافة دور جديد غير موجود في القائمة: SA وAD في الوضعين، وEM في الوضع المختصر من BKG-09 فقط (BRD 5، BR-054). WH: لا وصول.

- الغرض: إضافة فري لانسر أو تعديله (BR-050).

- الدخول من: FRL-01، FRL-03، BKG-09. الخروج إلى: الشاشة التي فتحتها.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاسم · name | نص (100) | نعم | — | E-001، E-009 | فارغ | — | SA، AD، EM | — |
| 2 | رقم واتساب · whatsapp | CMP-08 | نعم | غير مسجل لفري لانسر آخر | E-001، E-002، E-352 | فارغ | — | SA، AD، EM | لازم للرسائل التلقائية (BR-052) \[ASSUMPTION A-62\] |
| 3 | الأدوار · roles | اختيار متعدد بشرائح، مع كتابة دور جديد حسب الصلاحية | نعم، دور واحد على الأقل | — | E-353 «اختر دوراً واحداً على الأقل.» | فارغ، أو الدور المكتوب في BKG-09 | SET-04 «أدوار الفري لانسرز» | SA، AD، EM | مثل طبالة، عضو فرقة، رسامة حنة، منظمة، دبكة، سائق (BR-050) |
| 4 | الأجر المعتاد لكل دور · usual_fee | CMP-07 لكل دور مختار | لا | صفر فأكثر | E-004 | فارغ | — | SA، AD، EM | يملأ المبلغ في BKG-09 (BR-051). لا يظهر في الوضع المختصر |
| 5 | ملاحظات · notes | نص (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا يظهر في الوضع المختصر |
| 6 | الحالة · is_active | مفتاح: نشط، غير نشط | نعم | — | — | نشط | — | SA، AD، EM | لا يظهر في الوضع المختصر |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إضافة «{الدور}» كدور جديد» | داخل حقل الأدوار | SA، AD؛ EM في الوضع المختصر | النص المكتوب غير موجود في القائمة | يضيف الدور شريحة، ويُنشأ في القائمة المرجعية عند الحفظ | — | — | E-009 | — |
| 2 | «حفظ» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق ويحفظ | — | S-351 | E-001، E-002، E-004، E-009، E-352، E-353، E-905، E-900 | فري لانسر جديد أو معدّل، أدوار جديدة في SET-04، قيد سجل |
| 3 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-050، BR-051، BR-054، A-62. تغيير الأجر المعتاد لا يغيّر مبالغ التعيينات القائمة. إزالة دور من ملف الشخص لا تؤثر على تعييناته السابقة. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء، تعديل كل حقل، إضافة دور جديد.

**معايير القبول**

1. بافتراض موظفة (EM) في الوضع الكامل، عندما تكتب دوراً غير موجود، فإن خيار «إضافة كدور جديد» لا يظهر.

2. بافتراض الرقم مسجل لفري لانسر آخر، عند الحفظ، فإن E-352 يظهر باسمه.

3. بافتراض أجر معتاد 20 لدور «رسامة حنة»، عندما يُعدَّل إلى 25، فإن التعيينات السابقة تبقى بـ 20.

(Only actions #2, #4, #5 of FRL-03 belong to this story; the other action rows are omitted.)

#### FRL-03 · ملف الفري لانسر وكشفه

**التعريف**

- الوحدة: الفري لانسرز · المنصة: صفحة بتبويبات.

- الأدوار: SA وAD وEM: كل الإجراءات؛ تبويب «السجل» SA وAD فقط. WH: لا وصول.

- الغرض: كشف الحجوزات والمستحق والمدفوع (BR-053)، والتعيينات القادمة وتأكيدها (BR-055).

- الدخول من: FRL-01، اسم الشخص في BKG-07، FIN-02، GEN-01. الخروج إلى: FRL-02، BKG-07، نافذة الدفع في FIN-02.

**التخطيط:** بطاقة الرأس (الاسم، الرقم مع «اتصال» و«واتساب»، الأدوار بأجورها، الحالة، الملاحظات)؛ مؤشرات: عدد التعيينات، إجمالي المستحق، المدفوع، المتبقي؛ التبويبات: «الكشف»، «التعيينات القادمة»، «السجل».

**القائمة — تبويب «الكشف»**

- الأعمدة: مربع اختيار، تاريخ المناسبة، رقم الحجز، نوع المناسبة، الدور، المبلغ، حالة المستحق (مستحق، مدفوع، ملغى)، تاريخ الدفع وطريقته.

- الترتيب: تاريخ المناسبة تنازلياً. الفلاتر: الفترة (افتراضياً الشهر الحالي)، الحالة. لا بحث. الترقيم CMP-03.

- أسفل القائمة: مجاميع الفترة (المستحق، المدفوع، المتبقي).

- إجراء الصف: «تسجيل الدفع» للمستحق. إجراء جماعي: «دفع المحدد» للصفوف المستحقة المختارة. التصدير والطباعة متاحان.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 2 | «تعديل» | بطاقة الرأس | SA، AD، EM | دائماً | يفتح FRL-02 | — | — | — | — |
| 4 | «تعطيل» أو «تفعيل» | بطاقة الرأس | SA، AD، EM | حسب الحالة | مثل FRL-01 الزران 8 و9 | C-351 للتعطيل | S-352، S-353 | E-900 | قيد سجل |
| 5 | «حذف» | بطاقة الرأس | SA، AD، EM | لا تعيينات | مثل FRL-01 الزر 10 ثم ينتقل إلى FRL-01 | C-002 | S-002 | E-351، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغ: «لا توجد تعيينات في هذه الفترة.» و«لا توجد تعيينات قادمة.».

**قواعد العمل:** BR-053 (المستحق يظهر فور تعيينه في حجز مؤكد)، BR-055، A-25، A-29، A-52. الكشف المطبوع لا يحوي أسماء العملاء لأنه قد يُشارك مع الشخص \[ASSUMPTION A-63\].

**الإشعارات:** لا توجد. **سجل التدقيق:** تأشير مؤكد، تعطيل، حذف، طباعة، تصدير (والدفع يُسجَّل في FIN-02).

**معايير القبول**

1. بافتراض ثلاثة تعيينات بـ 25 واحد منها مدفوع، عند فتح الكشف، فإن المجاميع: مستحق 75، مدفوع 25، متبقٍ 50.

2. بافتراض تحديد مستحقين، عندما تنقر «دفع المحدد» وتُكمل الدفع، فإن الاثنين يصبحان «مدفوع» بالتاريخ نفسه.

3. بافتراض تعيين في حجز أُلغي قبل الدفع، عند فتح الكشف، فإن مستحقه «ملغى» ولا يدخل في المتبقي.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FRL-01 «الفري لانسرز»
  - Table columns: الاسم ▲ · رقم واتساب · الأدوار · الحالة · تعيينات هذا الشهر · المستحق غير المدفوع
  - Buttons: فري لانسر · تصدير · مسح · فلترة · × · إجراءات أبو علي · إجراءات إسراء الطويسي · إجراءات أم خالد · إجراءات آية البطاينة · إجراءات بيان القاسم · إجراءات دعاء محمد · إجراءات ريم السعدي · إجراءات سوار النعيمات · إجراءات عمر الجراح · إجراءات فرقة النشامى · إجراءات لمى الصمادي · إجراءات هيفاء عبد الله
- FRL-02 «فري لانسر جديد» (window)
  - Fields and filters: الاسم · رقم واتساب · الأدوار · ملاحظات · نشط
  - Buttons: إغلاق · طبالة · عضو فرقة · رسامة حنة · منظمة · دبكة · سائق · حفظ · إلغاء
- FRL-03 «أم خالد»
  - Tabs: الكشف · التعيينات القادمة · السجل
  - Table columns: تاريخ المناسبة ▼ · رقم الحجز · نوع المناسبة · الدور · المبلغ · الحالة · تاريخ الدفع وطريقته
  - Buttons: تعديل · تعطيل · حذف · اتصال · واتساب · الكشف · التعيينات القادمة · السجل · طباعة الكشف · تصدير · مسح · فلترة · × · تسجيل الدفع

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

## US-022 · View a freelancer's file and statement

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
US-022 · View a freelancer's file and statement  
Epic: EP04 Team and freelancers · Priority: Should · Execution order: 70 of 99  
As a staff member (EM), I want to open a freelancer's statement, mark assignments confirmed and pay what is due, so that every freelancer is paid exactly what he earned.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-021 Manage freelancers
- US-066 Track and pay payables

### SCOPE
Functional requirements (FSD screen and action numbers): FRL-03 actions #1, #3, #6, #7, #8, #9, #10, #11, #12, #13  
Out of scope: freelancer records (US-021)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given three assignments of 25 JOD, one of them paid, when the statement opens, then totals show due 75, paid 25 and remaining 50. (FRL-03, BR-053)  
AC-2. Given two due lines selected, when the user taps «دفع المحدد» and completes the payment, then both lines become «مدفوع» with the same date. (FRL-03 #9, BR-091)  
AC-3. Given an assignment on a booking cancelled before payment, when the statement opens, then its due line shows «ملغى» and is not in the remaining total. (FRL-03, A-29)  
AC-4. Given an unconfirmed assignment, when the user taps «تأشير كمؤكد», then it shows as confirmed with who and when. (FRL-03 #12, BR-055)  
AC-5. Given period and status filters applied, when the user prints or exports the statement, then the output holds only the filtered lines. (FRL-03 #10, #11, BR-140)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Also build FRL-03 actions #2, #4 and #5 (edit, deactivate/activate, delete from the header card), moved here from US-021. Reuse the US-021 actions; do not write them again.
- [تعديل مراجعة] Replace the placeholder links that earlier stories left for FRL-03: the FRL-01 row click, the person's name in BKG-07 (team tab), the payee in FIN-02 and the freelancer result in GEN-01.
- [تعديل مراجعة] «تسجيل الدفع» (#8) and «دفع المحدد» (#9) open the FIN-02 payment window built in US-066 (FIN-02 #5, #6, #8). Reuse it with the selected payables; do not build a second payment window. AC-2: one payment date for all selected lines, one outgoing transaction per payable.
- [تعديل مراجعة] Partial payments (A-64): a line stays «مستحق» until it is paid in full. The «مدفوع» total counts partial amounts, and «المتبقي» = due − paid over non-cancelled lines. Cancelled lines (A-29) show «ملغى» and are left out of all three totals. Add a test for a partly paid line.
- [تعديل مراجعة] «تأشير كمؤكد» (#12) runs the same server action as BKG-07 #30 (built in US-037-b). Do not copy it. It stores confirmed_by and confirmed_at, shows S-119, and writes the audit line on both the booking and the freelancer.
- [تعديل مراجعة] AC-5 and A-63: the printed statement (CMP-12) and the export (CMP-11, file name «كشف_{الاسم}») hold only the filtered lines and no customer name or phone. Add an assertion that the customer name is absent from the printed output. Print and export are disabled when there are no lines.
- [تعديل مراجعة] Period filter defaults to the current month in Asia/Amman. E-016 shows for an invalid range. The «السجل» tab is shown to SA and AD only, and EM is refused on the server. Empty texts: «لا توجد تعيينات في هذه الفترة.» and «لا توجد تعيينات قادمة.».
- [تعديل مراجعة] The prototype has a search box by booking number on the «الكشف» tab, but FSD FRL-03 says «لا بحث». Follow the prototype, as the project rule says, and record the difference in the PR.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-053** مستحقات كل فري لانسر تظهر في صفحة المدفوعات فور تعيينه، وله كشف بالحجوزات…
- **BR-055** حالة تأكيد لكل تعيين: أُرسلت الرسالة، مؤكد. تؤشر الموظفة «مؤكد» بعد ردّه أو…
- **BR-091** صفحة المدفوعات: كل مبلغ مستحق على حجز (فري لانسر، مدفوعات خارجية، مخزون…
- **BR-140** كل قائمة (حجوزات، عملاء، فري لانسرز، تقييمات، مخزون، إيرادات ومدفوعات)…

Workflow (Workflow Document v1.3): WF-26, WF-28, WF-75  
Data (ERD v0.1 tables): freelancers, booking_assignments, payables, transactions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FRL-03 #7 فلترا الفترة والحالة: E-016
- [ ] FRL-03 #11 «تصدير»: S-003, E-019
- [ ] FRL-03 #12 «تأشير كمؤكد»: S-119
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-29 | الإلغاء يلغي تلقائياً المستحقات غير المدفوعة. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-003 | تم تجهيز الملف. |
| S-119 | تم التأشير كمؤكد. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-12 | الطباعة وPDF والصورة | معاينة بحجم A4 (عمودي، أو أفقي للتقارير العريضة) بشعار دانيا بيبرس وبيانات الفرع في الأعلى، ورقم الصفحة وتاريخ ووقت الإصدار في الأسفل. الأزرار: «طباعة» (نافذة طباعة الجهاز)، «حفظ PDF» (تنزيل)، «حفظ صورة» (PNG، للتقارير فقط)، «مشاركة» على الهاتف (قائمة المشاركة في الجهاز مع ملف PDF أو الصورة)، «إغلاق» يعود للشاشة السابقة. خطأ التوليد E-900 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| freelancers | الفري لانسرز | name، whatsapp (فريد)، notes، is_active | freelancer_roles، booking_assignments |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #1, #3, #6, #7, #8, #9, #10, #11, #12, #13 of FRL-03 belong to this story; the other action rows are omitted.)

#### FRL-03 · ملف الفري لانسر وكشفه

**التعريف**

- الوحدة: الفري لانسرز · المنصة: صفحة بتبويبات.

- الأدوار: SA وAD وEM: كل الإجراءات؛ تبويب «السجل» SA وAD فقط. WH: لا وصول.

- الغرض: كشف الحجوزات والمستحق والمدفوع (BR-053)، والتعيينات القادمة وتأكيدها (BR-055).

- الدخول من: FRL-01، اسم الشخص في BKG-07، FIN-02، GEN-01. الخروج إلى: FRL-02، BKG-07، نافذة الدفع في FIN-02.

**التخطيط:** بطاقة الرأس (الاسم، الرقم مع «اتصال» و«واتساب»، الأدوار بأجورها، الحالة، الملاحظات)؛ مؤشرات: عدد التعيينات، إجمالي المستحق، المدفوع، المتبقي؛ التبويبات: «الكشف»، «التعيينات القادمة»، «السجل».

**القائمة — تبويب «الكشف»**

- الأعمدة: مربع اختيار، تاريخ المناسبة، رقم الحجز، نوع المناسبة، الدور، المبلغ، حالة المستحق (مستحق، مدفوع، ملغى)، تاريخ الدفع وطريقته.

- الترتيب: تاريخ المناسبة تنازلياً. الفلاتر: الفترة (افتراضياً الشهر الحالي)، الحالة. لا بحث. الترقيم CMP-03.

- أسفل القائمة: مجاميع الفترة (المستحق، المدفوع، المتبقي).

- إجراء الصف: «تسجيل الدفع» للمستحق. إجراء جماعي: «دفع المحدد» للصفوف المستحقة المختارة. التصدير والطباعة متاحان.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | — | — | — | تنقّل |
| 3 | «اتصال» و«واتساب» | بطاقة الرأس | SA، AD، EM | دائماً | CMP-08 | — | — | — | — |
| 6 | التبويبات (3) | أسفل المؤشرات | SA، AD، EM؛ «السجل» SA وAD | دائماً | يعرض التبويب | — | — | — | — |
| 7 | فلترا الفترة والحالة | «الكشف» | SA، AD، EM | دائماً | يعيد حساب الصفوف والمجاميع | — | — | E-016، E-900 | — |
| 8 | «تسجيل الدفع» على صف | «الكشف» | SA، AD، EM | الحالة «مستحق» | يفتح نافذة الدفع في FIN-02 (الزر «تسجيل الدفع») لهذا المستحق | — | — | — | — |
| 9 | «دفع المحدد» | فوق «الكشف» | SA، AD، EM | صف مستحق محدد أو أكثر | يفتح نافذة الدفع بمجموع المحدد | — | — | — | — |
| 10 | «طباعة الكشف» | فوق «الكشف» | SA، AD، EM | يوجد صف | CMP-12 باسم الشخص والفترة، دون أي بيانات عملاء | — | — | E-900 | قيد سجل |
| 11 | «تصدير» | فوق «الكشف» | SA، AD، EM | يوجد صف | CMP-11 باسم «كشف\_{الاسم}» | — | S-003 | E-019، E-900 | قيد سجل |
| 12 | «تأشير كمؤكد» | «التعيينات القادمة» | SA، AD، EM | التعيين «غير مؤكد» | مثل BKG-07 الزر 30 | — | S-119 | E-900 | قيد سجل |
| 13 | النقر على رقم حجز | التبويبات | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | — | تنقّل |

**الحالات:** CMP-04. فارغ: «لا توجد تعيينات في هذه الفترة.» و«لا توجد تعيينات قادمة.».

**قواعد العمل:** BR-053 (المستحق يظهر فور تعيينه في حجز مؤكد)، BR-055، A-25، A-29، A-52. الكشف المطبوع لا يحوي أسماء العملاء لأنه قد يُشارك مع الشخص \[ASSUMPTION A-63\].

**الإشعارات:** لا توجد. **سجل التدقيق:** تأشير مؤكد، تعطيل، حذف، طباعة، تصدير (والدفع يُسجَّل في FIN-02).

**معايير القبول**

1. بافتراض ثلاثة تعيينات بـ 25 واحد منها مدفوع، عند فتح الكشف، فإن المجاميع: مستحق 75، مدفوع 25، متبقٍ 50.

2. بافتراض تحديد مستحقين، عندما تنقر «دفع المحدد» وتُكمل الدفع، فإن الاثنين يصبحان «مدفوع» بالتاريخ نفسه.

3. بافتراض تعيين في حجز أُلغي قبل الدفع، عند فتح الكشف، فإن مستحقه «ملغى» ولا يدخل في المتبقي.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FRL-03 «أم خالد»
  - Tabs: الكشف · التعيينات القادمة · السجل
  - Table columns: تاريخ المناسبة ▼ · رقم الحجز · نوع المناسبة · الدور · المبلغ · الحالة · تاريخ الدفع وطريقته
  - Buttons: تعديل · تعطيل · حذف · اتصال · واتساب · الكشف · التعيينات القادمة · السجل · طباعة الكشف · تصدير · مسح · فلترة · × · تسجيل الدفع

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
