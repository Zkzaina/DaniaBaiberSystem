# Developer prompts — EP08 · Warehouse and suppliers

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP08 - Warehouse and suppliers" (41 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 25 | US-031 Manage suppliers | Must | US-001 |
| 47 | US-054 Manage the warehouse task board | Must | US-036, US-034-b |
| 48 | US-055 See my warehouse tasks | Must | US-054 |
| 49 | US-056 Prepare items with photos | Must | US-055 |
| 50 | US-057 Return items with photos | Must | US-055 |
| 71 | US-028 Track supplier-owned stock per booking | Should | US-031, US-034-c |
| 72 | US-032 View a supplier's statement | Should | US-031, US-066 |
| 73 | US-033 Record purchase orders | Should | US-027, US-031 |
| 80 | US-058 View the warehouse items list | Should | US-026 |
| 81 | US-059 Receive supplier shipments | Should | US-033 |

---

## US-031 · Manage suppliers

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
US-031 · Manage suppliers  
Epic: EP08 Warehouse and suppliers · Priority: Must · Execution order: 25 of 99  
As a staff member (EM), I want to add and maintain suppliers, so that purchases and supplier stock are linked to the right supplier.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): SUP-01 (all actions); SUP-02 (all actions); SUP-03 actions #2  
Out of scope: statement (US-032)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a supplier with external stock in a booking, when the user tries to delete him, then E-601 shows. (SUP-01, A-81)  
AC-2. Given a supplier saved without a number, when the form is saved, then it is saved with W-601 still shown, and N-10 and N-11 are not sent to him. (SUP-02, BR-127)  
AC-3. Given an inactive supplier, when staff add a supplier item to a booking, then he is not offered. (A-58)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1 cannot be tested yet: supplier items on bookings arrive in US-034-c (order 28). Build the delete guard as one method (for example Supplier::hasMovements()) that is true when the supplier has any supplier item on a booking, any purchase order or any payable, checking only the tables that already exist. US-034-c, US-033 and US-066 extend it. Write the AC-1 test in US-034-c and mark AC-1 in this PR as «tested in US-034-c».
- [تعديل مراجعة] AC-3 duplicates US-034-c AC-3 (the booking screen BKG-08 is built there). Here, build an active() scope on the supplier model and test that an inactive supplier is excluded by it; US-034-c and US-033 (SUP-05) must use that scope.
- [تعديل مراجعة] AC-2: test here only that a supplier without a phone number saves and W-601 stays visible under the field. Not sending N-10 and N-11 is tested where those messages are sent (US-036 / US-034-c for N-10, US-087 for N-11); there, a recipient with no number gets a message-log line with the status «لم تُرسل — لا يوجد رقم», not silence.
- [تعديل مراجعة] Build SUP-02 in both modes: full (from SUP-01 and SUP-03) and short with name and phone only (used later from BKG-08 and SUP-05), returning the new supplier selected. The WhatsApp number defaults to the phone number.
- [تعديل مراجعة] The «المتبقي المستحق له» column, the «له متبقٍ» filter and the export totals (due and paid) read one balance method on the supplier: non-cancelled payables of type external stock and supplier purchase, minus their paid amounts. Payables do not exist yet, so it returns 0 for now; US-032 tests the real values.
- [تعديل مراجعة] Row click on SUP-01 opens SUP-03, built in US-032: open the «قيد البناء» placeholder until then. SUP-03 action #2 (Edit from the header) is wired in US-032 to the SUP-02 window built here.
- [تعديل مراجعة] E-014 (duplicate name): MySQL has no partial unique index, so check uniqueness in validation among non-deleted suppliers (trimmed name), not with a plain unique index that would also block names of deleted suppliers.
- [تعديل مراجعة] Deactivating (C-603) keeps the supplier's balance and history and his existing booking lines and orders; it only hides him from new selections.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-127** رسالة تلقائية للمورد عند تأكيد حجز فيه أغراض من المخزون الخارجي (الصنف،…
- **BR-160** الموردون وأرصدتهم: المستحق من الحجوزات والمشتريات، المدفوع، المتبقي

Workflow (Workflow Document v1.3): WF-37, WF-81  
Data (ERD v0.1 tables): suppliers  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SUP-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] SUP-01 #7 «⋮» ثم «تعطيل» أو «تفعيل»: C-603, S-352, S-353
- [ ] SUP-01 #8 «⋮» ثم «حذف»: C-002, S-002, E-601
- [ ] SUP-02 #1 «حفظ»: S-601, E-002, E-014
- [ ] SUP-02 field 1 الاسم: E-014
- [ ] SUP-02 field 3 رقم الهاتف: E-002, W-601
- [ ] SUP-02 field 4 رقم واتساب: E-002
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-58 | العنصر المعطّل في القوائم المرجعية لا يُختار مجدداً ويبقى في السجلات السابقة. |
| A-81 | عنصر الكتالوج المستخدم يُعطَّل ولا يُحذف. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-002 | سيُنقل «{الاسم}» إلى سلة المحذوفات، وتستطيع المديرة استعادته. هل تريد المتابعة؟ \[حذف\]\[تراجع\] |
| C-603 | تعطيل المورد «{الاسم}»؟ لن يظهر عند إضافة مخزون خارجي أو أوامر شراء جديدة، ويبقى رصيده وحركاته. \[تعطيل\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-403 | المبلغ أكبر من المتبقي ({المتبقي} د.أ). |
| E-601 | لا يمكن حذف مورد له حركات. يمكنك تعطيله بدلاً من ذلك. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-002 | تم الحذف ونُقل إلى سلة المحذوفات. |
| S-003 | تم تجهيز الملف. |
| S-352 | تم تعطيل {الاسم}. |
| S-353 | تم تفعيل {الاسم}. |
| S-601 | تم حفظ المورد. |
| W-601 | بدون رقم هاتف لن تصل المورد رسائل الحجوزات. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |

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
| suppliers | الموردون | name، supplies، phone، whatsapp، notes، is_active | purchases، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SUP-01 · الموردون

**التعريف:** هاتف وحاسوب، SA وAD وEM: عرض وإضافة وتعديل وتعطيل وحذف وتصدير \[ASSUMPTION A-04\]؛ WH: لا وصول. الغرض إدارة الموردين ومتابعة أرصدتهم (BR-160). الدخول من القائمة، والخروج إلى SUP-02 وSUP-03.

**القائمة**

- الأعمدة: الاسم، ما يورّده، الرقم، المتبقي المستحق له، الحالة.

- الترتيب الافتراضي: الاسم؛ القابلة للترتيب: الاسم، المتبقي. الفلاتر: «له متبقٍ»، الحالة. البحث في: الاسم، الرقم، ما يورّده.

- إجراءات الصف: النقر يفتح SUP-03؛ «⋮»: «تعديل»، «اتصال»، «واتساب»، «تعطيل» أو «تفعيل»، «حذف». لا إجراءات جماعية. التصدير: CMP-11 باسم «الموردون» ويضيف إجمالي المستحق والمدفوع.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ مورد» | أعلى القائمة | SA، AD، EM | دائماً | يفتح SUP-02 | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | البحث والفلاتر والترتيب والترقيم | القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03 | — | — | E-900 | — |
| 4 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح SUP-03 | — | — | E-904 | تنقّل |
| 5 | «⋮» ثم «تعديل» | الصف | SA، AD، EM | دائماً | يفتح SUP-02 | — | — | — | — |
| 6 | «⋮» ثم «اتصال» و«واتساب» | الصف | SA، AD، EM | يوجد رقم | CMP-08 | — | — | — | — |
| 7 | «⋮» ثم «تعطيل» أو «تفعيل» | الصف | SA، AD، EM | حسب الحالة | المعطّل لا يظهر في BKG-08 وSUP-05 | C-603 للتعطيل | S-352 أو S-353 | E-900 | قيد سجل |
| 8 | «⋮» ثم «حذف» | الصف | SA، AD، EM | لا حركات للمورد | ينقله إلى السلة | C-002 | S-002 | E-601، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغ: «لا يوجد موردون بعد.». **قواعد العمل:** BR-160، A-04. **الإشعارات:** لا توجد. **سجل التدقيق:** تعطيل، تفعيل، حذف، تصدير.

**معايير القبول:** بافتراض مورد له مخزون خارجي في حجز، عند محاولة حذفه، فإن E-601 يظهر.

#### SUP-02 · نموذج مورد

**التعريف:** نافذة لـ SA وAD وEM بوضعين: كامل (من SUP-01 وSUP-03)، ومختصر بالاسم والرقم (من BKG-08 وSUP-05)، ويعود بالمورد محدداً.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاسم · name | نص (100) | نعم | غير مكرر | E-001، E-009، E-014 | فارغ | — | SA، AD، EM | — |
| 2 | ما يورّده · supplies | نص (100) | لا | — | E-009 | فارغ | — | SA، AD، EM | مثل «إضاءة، كراسٍ». لا يظهر في الوضع المختصر |
| 3 | رقم الهاتف · phone | CMP-08 | لا | صيغة CMP-08 | E-002 | فارغ | — | SA، AD، EM | إن تُرك فارغاً يظهر تحته W-601 «بدون رقم هاتف لن تصل المورد رسائل الحجوزات.» (BR-127) |
| 4 | رقم واتساب · whatsapp | CMP-08 | لا | صيغة CMP-08 | E-002 | نفس رقم الهاتف | — | SA، AD، EM | لا يظهر في الوضع المختصر |
| 5 | ملاحظات · notes | نص (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا يظهر في الوضع المختصر |
| 6 | الحالة · is_active | مفتاح | نعم | — | — | نشط | — | SA، AD، EM | لا يظهر في الوضع المختصر |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق ويحفظ | — | S-601 | E-001، E-002، E-009، E-014، E-905، E-900 | مورد جديد أو معدّل، قيد سجل |
| 2 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-127، BR-160. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء، تعديل.

**معايير القبول:** بافتراض مورد بلا رقم، عند الحفظ، فإنه يُحفظ مع بقاء W-601 ظاهراً، ولا تُرسل له رسائل N-10 وN-11.

(Only actions #2 of SUP-03 belong to this story; the other action rows are omitted.)

#### SUP-03 · كشف المورد

**التعريف:** صفحة بتبويبات لـ SA وAD وEM (تبويب «السجل» SA وAD فقط)، WH لا وصول. الغرض رصيد المورد وحركاته وتأكيداته (BR-160، BR-162). الدخول من SUP-01، FIN-02، INV-05، والخروج إلى SUP-02، SUP-05، BKG-07.

**التخطيط:** بطاقة الرأس (الاسم، ما يورّده، الرقم مع «اتصال» و«واتساب»)؛ مؤشرات BR-160: إجمالي المستحق، المدفوع، المتبقي؛ التبويبات: «الكشف» (التاريخ، البيان: «مخزون خارجي — حجز {الرقم}» أو «مشتريات {الرقم}» أو «دفعة»، المستحق، المدفوع، الرصيد بعد الحركة؛ فلتر الفترة)، «حجوزات قادمة» (الأغراض الخارجية منه مع التاريخ وحالة التأكيد)، «المشتريات»، «السجل».

**حقول نافذة «تسجيل دفعة للمورد»:** المبلغ (CMP-07، إلزامي، أكبر من صفر ولا يتجاوز المتبقي؛ E-001، E-003، E-403؛ افتراضياً المتبقي)، الطريقة، الصندوق، التاريخ والوقت، الدافع، ملاحظة — بالتحقق والرسائل والافتراضيات نفسها في نافذة FIN-02 (الحقول 2 إلى 6).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 2 | «تعديل» | بطاقة الرأس | SA، AD، EM | دائماً | يفتح SUP-02 | — | — | — | — |

**الحالات:** CMP-04. فارغ: «لا توجد حركات لهذا المورد.». **قواعد العمل:** BR-160، BR-162، A-64، A-79. **الإشعارات:** لا توجد. **سجل التدقيق:** دفعة، تأشير مؤكد، طباعة، تصدير.

**معايير القبول:** بافتراض مستحقين للمورد 40 (أقدم) و60، عند تسجيل دفعة 70، فإن الأول يصبح «مدفوعاً» والثاني يبقى منه 30 بوسم «مدفوع جزئياً».

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SUP-01 «الموردون»
  - Table columns: الاسم ▲ · ما يورّده · الرقم · المتبقي المستحق له · الحالة
  - Buttons: مورد · تصدير · مسح · فلترة · إجراءات خيّاطة الأثواب التراثية · إجراءات زهور الشمال · إجراءات مؤسسة الفخامة للتأجير · إجراءات مطبعة الأمل
- SUP-02 «مورد جديد» (window)
  - Fields and filters: الاسم · ما يورّده · رقم الهاتف · رقم واتساب · ملاحظات · نشط
  - Buttons: إغلاق · حفظ · إلغاء
- SUP-03 «مؤسسة الفخامة للتأجير»
  - Tabs: الكشف · حجوزات قادمة · المشتريات · السجل
  - Table columns: التاريخ · البيان · المستحق · المدفوع · الرصيد بعد الحركة
  - Buttons: تعديل · تسجيل دفعة للمورد · اتصال · واتساب · الكشف · حجوزات قادمة · المشتريات · السجل · طباعة الكشف · تصدير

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

## US-054 · Manage the warehouse task board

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
US-054 · Manage the warehouse task board  
Epic: EP08 Warehouse and suppliers · Priority: Must · Execution order: 47 of 99  
As a staff member (EM), I want to see all warehouse prep and return tasks with their status and photos, so that I know whether my booking's items are ready or back.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-036 Confirm an event booking after the deposit
- US-034-b Add own stock items and products to a booking

### SCOPE
Functional requirements (FSD screen and action numbers): INV-06 (all actions)  
Out of scope: warehouse keeper actions (US-055 to US-057)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a return task due yesterday and not confirmed, when the filter «متأخرة» is applied, then it shows with the tag «متأخرة». (INV-06, BR-063)  
AC-2. Given a staff member (EM), when she opens a task in INV-06, then no confirm button is shown. (INV-06, BR-061)  
AC-3. Given a prep task confirmed ready with photos, when staff open the booking's «المستودع» tab, then the status «جاهزة» and the photos show. (WH-02, BR-062)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Put the overdue («متأخرة») rule in one place and use it in INV-06, WH-01, and later DSH-01 and CAL-01. Follow the prototype: a prep task is overdue when its status is «جديدة» and its due date is today or earlier; a return task is overdue when its status is «بانتظار الإرجاع» and its due date is before today (Asia/Amman dates).
- [تعديل مراجعة] UC-11 is still open for the team: the prep due date is the event date (or the rental hand-over date), so every unconfirmed prep task shows «متأخرة» on the morning of the event. Build it this way, as the prototype does, but compute the prep due date in one method so that the team's decision (for example the day before) changes one line. Mention this in the PR.
- [تعديل مراجعة] AC-3 needs a task confirmed with photos, which is built in US-056: seed a «جاهزة» prep task with two media rows, the confirmer and the time.
- [تعديل مراجعة] If US-048 built only an empty «المستودع» tab in BKG-07, build its content here as the prototype shows: each task with type, status, tags, due date, confirmer and time, photo strip with zoom, change summary and the warehouse note.
- [تعديل مراجعة] INV-06 is for SA, AD and EM only; a WH request to INV-06 or its export is refused on the server. The detail panel is read-only and has no confirm button for any role (AC-2).
- [تعديل مراجعة] The DSH-01 card #6 entry is built in US-062; do not build it here.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-061** عند تأكيد حجز فيه أغراض من «المستودع» تُنشأ مهمة تجهيز لموظف المستودع، فيها…
- **BR-062** قبل المناسبة يرفع موظف المستودع صورة أو أكثر للأغراض المجهزة ثم يؤكد…
- **BR-063** بعد المناسبة يصوّر موظف المستودع الأغراض عند عودتها ويؤكد الإرجاع. الصور هي…
- **BR-064** إذا عُدّلت أغراض الحجز أو موعده بعد إنشاء المهمة تُحدّث المهمة ويظهر عليها…

Workflow (Workflow Document v1.3): WF-31, WF-32  
Data (ERD v0.1 tables): warehouse_tasks, warehouse_task_items, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-11: A preparation task is due on the event day. Every unconfirmed preparation shows overdue on the morning of the event.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] INV-06 #1 البحث والفلاتر والترقيم: E-016
- [ ] INV-06 #2 «تصدير»: S-003, E-019, E-020
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-003 | تم تجهيز الملف. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### INV-06 · مهام المستودع (عرض الإدارة)

**التعريف:** صفحة عرض لـ SA وAD وEM (BRD 5: المديرة والموظفة «عرض»)؛ التنفيذ من شاشات WH. الغرض متابعة تجهيز أغراض المستودع وإرجاعها. الدخول من القائمة ومن بطاقة DSH-01 رقم 6، والخروج إلى BKG-07.

**القائمة**

- الأعمدة: رقم المهمة، النوع (تجهيز، إرجاع)، الحجز (الرقم ونوع المناسبة والعميل)، الموعد، عدد الأغراض، الحالة، الوسم («معدّلة»، «متأخرة»)، المؤكِّد والوقت، عدد الصور.

- الترتيب الافتراضي: الموعد تصاعدياً. الفلاتر: النوع، الحالة، الفترة، «متأخرة» (موعدها مضى ولم تُؤكَّد). البحث في: رقم المهمة، رقم الحجز.

- النقر على صف يفتح لوحة تفاصيل للقراءة: الأغراض والكميات، ملخص التعديلات، الصور، الملاحظة، وزر «فتح الحجز». لا إجراءات جماعية. التصدير: CMP-11 باسم «مهام المستودع».

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | البحث والفلاتر والترقيم | القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03 | — | — | E-016 | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح لوحة التفاصيل | — | — | — | — |
| 4 | الصورة المصغرة | لوحة التفاصيل | SA، AD، EM | توجد صور | يكبّر الصورة | — | — | — | — |
| 5 | «فتح الحجز» | لوحة التفاصيل | SA، AD، EM | دائماً | يفتح BKG-07 على تبويب «المستودع» | — | — | — | تنقّل |
| 6 | «×» | لوحة التفاصيل | SA، AD، EM | دائماً | يغلق اللوحة | — | — | — | — |

**الحالات:** CMP-04. فارغ: «لا توجد مهام مستودع.». **قواعد العمل:** BR-061 إلى BR-064، BRD 5. **الإشعارات:** لا توجد. **سجل التدقيق:** تصدير.

**معايير القبول:** بافتراض مهمة إرجاع موعدها أمس ولم تُؤكَّد، عند فلتر «متأخرة»، فإنها تظهر بوسم «متأخرة»، ولا يظهر لـ EM أي زر تأكيد.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- INV-06 «مهام المستودع»
  - Table columns: رقم المهمة · النوع · الحجز · الموعد ▲ · عدد الأغراض · الحالة · الوسم · المؤكد والوقت · عدد الصور
  - Buttons: 2 · 1 · تصدير · مسح · فلترة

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

## US-055 · See my warehouse tasks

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
US-055 · See my warehouse tasks  
Epic: EP08 Warehouse and suppliers · Priority: Must · Execution order: 48 of 99  
As a warehouse keeper (WH), I want to see my prep and return tasks without any customer or money data, so that I know what to prepare and collect each day.  
Roles that use it: Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-054 Manage the warehouse task board

### SCOPE
Functional requirements (FSD screen and action numbers): WH-01 (all actions)  
Out of scope: performing tasks (US-056, US-057)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed booking tomorrow with 3 warehouse items and 1 item from the Souq branch, when WH opens the «القادمة» tab, then the prep task shows 3 items only. (WH-01, BR-061)  
AC-2. Given any response the server sends to WH, when it is inspected, then it holds no customer name, number or price. (WH-01, BR-004)  
AC-3. Given WH signs in, when the home screen opens, then it is WH-01. (WF-04)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] UC-03 was settled in US-088 (follow the prototype): SA has the «المستودع» menu with WH-01 and WH-04. Ignore the line «build as FSD v1.5 states» for UC-03.
- [تعديل مراجعة] Use the shared overdue rule from US-054 (prep: «جديدة» and due today or earlier; return: «بانتظار الإرجاع» and due before today). Tab «اليوم» shows tasks due today plus overdue ones; «القادمة» shows later tasks; «المنجزة» shows the last 30 days, newest first. UC-11 (prep overdue on the event morning) is a known team decision; do not change it here.
- [تعديل مراجعة] As the prototype does: a suspended («معلّقة») task with no date shows at the end of «القادمة» with its status; a cancelled task shows in no tab but still opens from its N-18 notice with the bar «أُلغيت هذه المهمة.».
- [تعديل مراجعة] A-75: the WH card shows only task number, type, date and time, number of items, status and tags. Besides customer name, phone and price (AC-2), also hide the booking number and the venue.
- [تعديل مراجعة] AC-2 test: request WH-01, WH-02 and WH-03 as WH and assert that the whole HTML, including the Livewire snapshot and every Livewire update response, contains no customer name, phone, booking number, venue or price of the seeded booking. Load only the needed columns into Livewire public properties; never pass a booking or price model to the component.
- [تعديل مراجعة] AC-3: replace the WH home placeholder from US-001/US-088 with WH-01.
- [تعديل مراجعة] Pull-to-refresh is manual QA; also give a reload that works on a computer.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-061** عند تأكيد حجز فيه أغراض من «المستودع» تُنشأ مهمة تجهيز لموظف المستودع، فيها…

Workflow (Workflow Document v1.3): WF-04, WF-31, WF-32  
Data (ERD v0.1 tables): warehouse_tasks, warehouse_task_items  
Non-functional constraints (FSD §12):
- NFR-08 (Security): Every request checked on the server (3.3). Warehouse devices receive no customer or price data (BR-004)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-13 (Usability): Touch targets 44 px minimum; a simple event booking under 3 minutes; a henna booking under 1 minute
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-16 (Installable app): App installs on the phone home screen and opens without the browser bar [A-05]

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-03: SA gets a «Warehouse» menu (WH-01, WH-04) to match WF-101. FSD §4.4 gives SA no warehouse entry.
- UC-11: A preparation task is due on the event day. Every unconfirmed preparation shows overdue on the morning of the event.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WH-01 · مهامي (موظف المستودع)

**التعريف**

- الوحدة: المستودع · المنصة: الهاتف أولاً، بطاقات كبيرة.

- الأدوار: WH صفحته الرئيسية؛ SA للدعم. AD وEM يستخدمان INV-06.

- الغرض: مهام التجهيز والإرجاع بالتاريخ والأغراض والكميات فقط (BR-061).

- الدخول من: بعد تسجيل دخول WH، الشريط السفلي «مهامي»، الإشعارات N-17 وN-18 وN-26.

- الخروج إلى: WH-02، WH-03.

**التخطيط:** الترويسة مع الإشعارات فقط؛ التبويبات: «اليوم» (ما موعده اليوم والمتأخر، الافتراضي)، «القادمة»، «المنجزة» (آخر 30 يوماً)؛ بطاقة لكل مهمة: النوع (تجهيز بلون، إرجاع بلون)، رقم المهمة، التاريخ والوقت، عدد الأغراض، الحالة، والوسوم «معدّلة» و«متأخرة». لا اسم عميل ولا رقم حجز ولا مكان ولا أي سعر \[ASSUMPTION A-75\].

**القائمة:** الترتيب حسب الموعد تصاعدياً (المنجزة تنازلياً)؛ لا فلاتر ولا بحث غير التبويبات؛ الترقيم CMP-03؛ لا إجراءات جماعية ولا تصدير. «متأخرة»: تجهيز لم يُؤكَّد وجاء موعد المناسبة، أو إرجاع لم يُؤكَّد بعد يوم من موعده.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التبويبات (3) | أعلى القائمة | WH، SA | دائماً | يعرض المهام المطابقة | — | — | E-900 | — |
| 2 | النقر على بطاقة تجهيز | القائمة | WH، SA | دائماً | يفتح WH-02 | — | — | E-904 | تنقّل |
| 3 | النقر على بطاقة إرجاع | القائمة | WH، SA | دائماً | يفتح WH-03 | — | — | E-904 | تنقّل |
| 4 | السحب للأسفل | أعلى الصفحة | WH، SA | دائماً | يعيد التحميل | — | — | E-900 | — |

**الحالات:** CMP-04. فارغ «اليوم»: «لا توجد مهام اليوم.»؛ «القادمة»: «لا توجد مهام قادمة.»؛ «المنجزة»: «لا توجد مهام منجزة في آخر 30 يوماً.».

**قواعد العمل:** BR-004، BR-060، BR-061، BR-064، A-75. الحجب يتم في الخادم (BRD 5 ملاحظة 5). **الإشعارات:** لا ترسل. **سجل التدقيق:** لا يوجد.

**معايير القبول**

1. بافتراض حجز مؤكد غداً فيه 3 أغراض من المستودع وغرض من فرع السوق، عندما يفتح WH التبويب «القادمة»، فإن مهمة التجهيز تظهر بـ 3 أغراض فقط.

2. بافتراض استجابة الخادم لطلب WH، عند فحصها، فإنها لا تحوي اسم عميل أو رقماً أو سعراً.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WH-01 «مهامي»
  - Tabs: اليوم (5) · القادمة (19) · المنجزة (6)
  - Buttons: اليوم (5) · القادمة (19) · المنجزة (6)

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

## US-056 · Prepare items with photos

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
US-056 · Prepare items with photos  
Epic: EP08 Warehouse and suppliers · Priority: Must · Execution order: 49 of 99  
As a warehouse keeper (WH), I want to prepare a booking's items, photograph them and confirm they are ready, so that staff see proof that the items are ready.  
Roles that use it: Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-055 See my warehouse tasks

### SCOPE
Functional requirements (FSD screen and action numbers): WH-02 (all actions)  
Out of scope: return (US-057)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a task with no photos, when WH looks at the button, then «تأكيد الجاهزية» is disabled. (WH-02, BR-062)  
AC-2. Given two photos uploaded, when WH confirms, then the follower and the manager receive N-14 and both photos show in the «المستودع» tab of BKG-07. (WH-02, BR-062)  
AC-3. Given a «جاهزة» task, when a warehouse item is added to the booking and saved, then the task returns to «جديدة» with the tag «معدّلة» and WH receives N-18. (WH-02, BR-064)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3 needs the booking edit flow (US-087, order 62), which is built after this story. Prep-task changes already exist from US-040 (postpone: «معدّلة» tag): reuse that same service and extend it for added, removed or changed warehouse items (A-74: back to «جديدة», «معدّلة» tag, change summary such as «أُضيف: كرسي ×10 · تغيّر: ستاند من 2 إلى 3», N-18 to every WH user). Test AC-3 by changing the booking's warehouse items and calling that service; US-087 must call it on save.
- [تعديل مراجعة] AC-2: N-14 goes to the booking's follower and to all managers (AD), not to one manager. As the prototype does, append the warehouse note to the N-14 text as « ملاحظة: …» when there is one (gaps log).
- [تعديل مراجعة] Each photo is saved to the task as soon as it is uploaded (back button keeps it); up to 10 photos; delete asks C-003. The «جُهّز» check per item is saved with the task.
- [تعديل مراجعة] On «تأكيد الجاهزية», lock the task row (SELECT … FOR UPDATE), re-check on the server that it is still «جديدة» and has at least one photo, then confirm: E-504 if it was cancelled or suspended meanwhile, E-502 with no photo, E-905 on version conflict. Confirming removes the «معدّلة» tag and records the confirmer and time.
- [تعديل مراجعة] States: «ملغاة» shows the bar «أُلغيت هذه المهمة.» read-only; «معلّقة» shows «المهمة معلّقة حتى يتحدد موعد جديد.» with confirm disabled; «جاهزة» is read-only with confirmer and time.
- [تعديل مراجعة] Build the photo section and confirm flow as one reusable component: US-057 (return) and US-059 (shipment receipt) use the same one.
- [تعديل مراجعة] WH-02 is also opened from CAL-02 (US-064, later); nothing to build for that here.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-062** قبل المناسبة يرفع موظف المستودع صورة أو أكثر للأغراض المجهزة ثم يؤكد…
- **BR-064** إذا عُدّلت أغراض الحجز أو موعده بعد إنشاء المهمة تُحدّث المهمة ويظهر عليها…

Workflow (Workflow Document v1.3): WF-31, WF-71  
Data (ERD v0.1 tables): warehouse_tasks, warehouse_task_items, media, notifications  
Non-functional constraints (FSD §12):
- NFR-08 (Security): Every request checked on the server (3.3). Warehouse devices receive no customer or price data (BR-004)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-13 (Usability): Touch targets 44 px minimum; a simple event booking under 3 minutes; a henna booking under 1 minute
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] WH-02 #2 «الكاميرا» و«المعرض» و«×» على صورة: C-003, E-010, E-013
- [ ] WH-02 #4 «تأكيد الجاهزية»: C-501, S-501, E-502, E-504
- [ ] WH-02 field 2 صور التجهيز: E-502, E-010, E-013
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-003 | حذف هذه الصورة؟ \[حذف\]\[تراجع\] |
| C-501 | تأكيد جاهزية التجهيز؟ ستصل الموظفة المسؤولة والمديرة إشعاراً. \[تأكيد\]\[تراجع\] |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-502 | ارفع صورة واحدة على الأقل قبل التأكيد. |
| E-504 | هذه المهمة لم تعد متاحة لأنها أُلغيت أو عُلّقت. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-501 | تم تأكيد الجاهزية وإبلاغ الموظفة المسؤولة. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-14 | تأكيد جاهزية التجهيز (WH-02) | الموظفة المسؤولة وكل المديرات | تطبيق | «جاهزية تجهيز الحجز {رقم_الحجز} ليوم {التاريخ} — {عدد_الصور} صور.» | BKG-07 تبويب «المستودع» | BR-062، BR-120 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WH-02 · تنفيذ التجهيز

**التعريف**

- الوحدة: المستودع · المنصة: صفحة هاتف.

- الأدوار: WH: رفع الصور والتأكيد؛ SA للدعم. AD وEM: لا وصول (يريان المهمة في INV-06).

- الغرض: تجهيز الأغراض وتصويرها ثم تأكيد الجاهزية (BR-062).

- الدخول من: WH-01، CAL-02، الإشعارات N-17 وN-18. الخروج إلى: WH-01.

**التخطيط:** العنوان «تجهيز — {اسم اليوم} {التاريخ} {الوقت}»؛ شريط الحالة؛ إن كانت «معدّلة» يظهر مربع بملخص التغيير (مثل «أُضيف: كرسي ×10 · تغيّر: ستاند من 2 إلى 3 · تغيّر الموعد») \[ASSUMPTION A-74\]؛ قائمة الأغراض: الصورة، الاسم، الكمية، مربع «جُهّز» مساعد؛ قسم «صور التجهيز» (CMP-06)؛ ملاحظة؛ زر «تأكيد الجاهزية».

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | جُهّز (لكل غرض) · item_checked | مربع اختيار | لا | — | — | غير محدد | — | WH، SA | مساعدة شخصية للمراجعة، وتُحفظ مع المهمة |
| 2 | صور التجهيز · photos | CMP-06 (حتى 10) | نعم، صورة واحدة على الأقل | CMP-06 | E-502، E-010 إلى E-013 | — | الكاميرا أولاً | WH، SA | BR-062 |
| 3 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | WH، SA | تظهر للموظفة في BKG-07 وفي إشعار N-14 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | WH، SA | دائماً | يعود إلى WH-01، والصور المرفوعة تبقى محفوظة مع المهمة | — | — | — | تنقّل |
| 2 | «الكاميرا» و«المعرض» و«×» على صورة | قسم الصور | WH، SA | الحالة «جديدة» | CMP-06، والرفع يُحفظ فوراً مع المهمة | C-003 للحذف | — | E-010 إلى E-013 | — |
| 3 | مربع «جُهّز» | سطر الغرض | WH، SA | الحالة «جديدة» | يحفظ العلامة | — | — | E-900 | — |
| 4 | «تأكيد الجاهزية» | أسفل الصفحة | WH، SA | الحالة «جديدة» ويوجد صورة واحدة على الأقل | يؤكد الجاهزية | C-501 | S-501 | E-502، E-504، E-905، E-900 | الحالة «جاهزة» ويزول وسم «معدّلة»، N-14 للموظفة المسؤولة ولكل المديرات، قيد سجل، ثم WH-01 |

**الحالات:** CMP-04. مهمة «ملغاة»: شريط «أُلغيت هذه المهمة.» والصفحة للقراءة؛ «معلّقة»: شريط «المهمة معلّقة حتى يتحدد موعد جديد.» والتأكيد معطل؛ «جاهزة»: للقراءة مع المؤكِّد والوقت. بدون إنترنت: W-901 والرفع والتأكيد معطلان.

**قواعد العمل:** BR-062، BR-064، BR-004، A-74، A-75. **الإشعارات:** N-14. **سجل التدقيق:** رفع صورة، حذف صورة، تأكيد الجاهزية.

**معايير القبول**

1. بافتراض مهمة بلا صور، عندما ينظر WH للزر، فإن «تأكيد الجاهزية» معطل.

2. بافتراض رفع صورتين، عند التأكيد، فإن الموظفة المسؤولة والمديرة يصلهما N-14، وتظهر الصورتان في تبويب «المستودع» في BKG-07.

3. بافتراض مهمة «جاهزة» ثم أُضيف غرض من المستودع للحجز، عند الحفظ، فإن المهمة تعود «جديدة» بوسم «معدّلة» ويصل WH إشعار N-18.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WH-02 «تجهيز — الأحد 20/12/2026 3:00 م»
  - Fields and filters: جُهّز
  - Buttons: رجوع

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

## US-057 · Return items with photos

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
US-057 · Return items with photos  
Epic: EP08 Warehouse and suppliers · Priority: Must · Execution order: 50 of 99  
As a warehouse keeper (WH), I want to photograph returned items and confirm the return, so that the photos are the reference for any damage or loss.  
Roles that use it: Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-055 See my warehouse tasks

### SCOPE
Functional requirements (FSD screen and action numbers): WH-03 (all actions)  
Out of scope: fines for damage (US-039)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an event tomorrow, when WH opens its return task today, then confirming is disabled and the start date shows. (WH-03, A-76)  
AC-2. Given a confirmed return, when staff open BKG-15 for the booking, then the return check passes and W-102 does not show. (WH-03, BR-038)  
AC-3. Given a return task still awaiting the morning after the event, when the morning job runs, then WH receives N-26. (WF-97, BR-063)  
AC-4. Given WH confirms a return, when it is saved, then the follower and all managers receive N-15. (N-15, BR-063)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-4: N-15 goes to the booking's follower and all managers (AD).
- [تعديل مراجعة] Return can be confirmed from the booking's own day: the event day, or the hand-over day for a rental (gaps log). Before that, show «يبدأ الإرجاع من {التاريخ}.», disable the button and also refuse on the server with E-503.
- [تعديل مراجعة] AC-3 (N-26): run the job at the morning summary time from SET-07 (morning_summary_time, default 08:00), not at a fixed hour. Send one N-26 to each WH user, with the count of return tasks still «بانتظار الإرجاع» whose due date is before today; send nothing when the count is 0; never send twice on the same day. The FSD does not say whether the reminder repeats on later mornings: report it in the PR and send it every morning while such tasks remain.
- [تعديل مراجعة] Lock the task row on confirm and re-check status, day and photo on the server (E-502, E-503, E-504, E-905), as in US-056. Reuse the photo component from US-056; WH-03 has no «جُهّز» check and records no damage or quantities (BR-063).
- [تعديل مراجعة] Schedule the job with Laravel's scheduler; on the Windows laptops run php artisan schedule:work during development. Test with $this->travel().

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-038** زر «تأكيد انتهاء الحجز» بعد المناسبة: لا يعمل إلا بعد تسديد كامل المبلغ،…
- **BR-063** بعد المناسبة يصوّر موظف المستودع الأغراض عند عودتها ويؤكد الإرجاع. الصور هي…

Workflow (Workflow Document v1.3): WF-32, WF-72  
Data (ERD v0.1 tables): warehouse_tasks, media, notifications  
Non-functional constraints (FSD §12):
- NFR-08 (Security): Every request checked on the server (3.3). Warehouse devices receive no customer or price data (BR-004)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-13 (Usability): Touch targets 44 px minimum; a simple event booking under 3 minutes; a henna booking under 1 minute
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] WH-03 #3 «تأكيد الإرجاع»: C-503, S-502, E-502, E-503, E-504
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-76 | تأكيد الإرجاع متاح من يوم المناسبة. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-503 | تأكيد إرجاع الأغراض؟ \[تأكيد\]\[تراجع\] |
| E-502 | ارفع صورة واحدة على الأقل قبل التأكيد. |
| E-503 | لا يمكن تأكيد الإرجاع قبل موعد المناسبة. |
| E-504 | هذه المهمة لم تعد متاحة لأنها أُلغيت أو عُلّقت. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-502 | تم تأكيد الإرجاع. |
| W-102 | توجد أغراض لم يُؤكَّد إرجاعها: {القائمة}. يمكنك الإنهاء مع ذلك. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-15 | تأكيد الإرجاع (WH-03) | الموظفة المسؤولة وكل المديرات | تطبيق | «تم تأكيد إرجاع أغراض الحجز {رقم_الحجز}.» | BKG-07 تبويب «المستودع» | BR-063، BR-120 |
| N-26 | صباح اليوم التالي للمناسبة في وقت الملخص، لمهام إرجاع غير مؤكدة | كل موظفي المستودع | تطبيق | «لديك {العدد} مهام إرجاع مستحقة اليوم.» | WH-01 | BR-063 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WH-03 · تنفيذ الإرجاع

**التعريف:** مثل WH-02 في المنصة والأدوار والدخول والخروج؛ الغرض تصوير الأغراض عند عودتها ثم تأكيد الإرجاع، دون تسجيل تلف أو نقص (BR-063).

**التخطيط:** العنوان «إرجاع — {التاريخ} {الوقت}»؛ قائمة الأغراض المتوقع عودتها (الصورة، الاسم، الكمية)؛ قسم «صور الإرجاع»؛ ملاحظة؛ زر «تأكيد الإرجاع».

**الحقول:** الحقلان 2 («صور الإرجاع») و3 («ملاحظة») مطابقان لحقلي WH-02 بالرقمين نفسيهما، ولا يوجد مربع «جُهّز». الملاحظة نص حر يمكن أن يذكر فيه ما يراه، ولا تُسجَّل كميات أو تلف كبيانات (BR-063).

**الأزرار والإجراءات:** الأزرار 1 و2 مطابقان لـ WH-02، والزر المختلف:

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 3 | «تأكيد الإرجاع» | أسفل الصفحة | WH، SA | الحالة «بانتظار الإرجاع»، ويوم المناسبة قد حلّ، وصورة واحدة على الأقل | يؤكد الإرجاع | C-503 | S-502 | E-502، E-503، E-504، E-905، E-900 | الحالة «تم الإرجاع»، N-15 للموظفة المسؤولة والمديرات، قيد سجل، ثم WH-01 |

**الحالات:** مثل WH-02، وقبل يوم المناسبة يظهر سطر «يبدأ الإرجاع من {التاريخ}.» والتأكيد معطل \[ASSUMPTION A-76\].

**قواعد العمل:** BR-063، BR-038 (الإرجاع غير المؤكد ينبّه عند إنهاء الحجز دون منع). **الإشعارات:** N-15. **سجل التدقيق:** رفع وحذف صورة، تأكيد الإرجاع.

**معايير القبول:** (1) بافتراض مناسبة غداً، عند فتح مهمة إرجاعها اليوم، فإن التأكيد معطل ويظهر تاريخ البدء. (2) بافتراض تأكيد الإرجاع، عند فتح BKG-15 للحجز، فإن فحص الإرجاع ناجح ولا يظهر W-102.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WH-03 «إرجاع — 20/12/2026 11:00 م»
  - Fields and filters: الكاميرا · المعرض
  - Buttons: رجوع · تأكيد الإرجاع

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

## US-028 · Track supplier-owned stock per booking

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
US-028 · Track supplier-owned stock per booking  
Epic: EP08 Warehouse and suppliers · Priority: Should · Execution order: 71 of 99  
As a staff member (EM), I want to track items rented from suppliers for a booking from order to return, with the supplier's confirmation, so that supplier stock arrives on time and goes back on time.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-031 Manage suppliers
- US-034-c Add supplier items to a booking

### SCOPE
Functional requirements (FSD screen and action numbers): INV-05 (all actions); BKG-07 actions #25, #26  
Out of scope: supplier records (US-031)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a supplier item with status «مطلوب», when staff tap «مستلم من المورد», then its status becomes «مستلم» in INV-05 and in BKG-07. (INV-05, BR-068)  
AC-2. Given a received item, when staff tap «مُرجَع للمورد», then it shows as returned to the supplier with S-505. (INV-05 #4, BR-068)  
AC-3. Given an unconfirmed supplier on a booking, when staff tap «تأشير المورد مؤكداً», then S-119 shows and the confirmation time is saved. (INV-05 #5, BR-162)  
AC-4. Given a confirmed booking with a supplier item, when it is confirmed, then N-10 goes to the supplier and a cost payable is created. (WF-34, BR-127, BR-091)  
AC-5. Given a supplier still unconfirmed within 48 hours of the event, when the hourly check runs, then staff receive N-21 once. (WF-97, BR-162)  
AC-6. Given a supplier item on a confirmed booking, when it is removed from the booking, then the supplier receives N-11 with the cancelled items and its cost payable is cancelled. (N-11, A-29)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-4 is already built in US-036 (N-10 on confirmation) and US-034-c AC-2 (N-10 and the cost payable when a supplier item is added). AC-6 is the booking edit flow of US-087. Write AC-4 and AC-6 here as regression tests only; if one fails, report it instead of rebuilding the behaviour in this story.
- [تعديل مراجعة] AC-5: the window is SET-07 «مهلة تنبيهات الحجوزات القريبة» (alert_hours, default 48), not a fixed 48. N-21 goes to the booking's follower. Store a sent marker per booking and supplier (unique index) so it is sent once.
- [تعديل مراجعة] Supplier confirmation is per booking and supplier. «تأشير المورد مؤكداً» in INV-05 and BKG-07 #26 does the same: saves the time and user, and marks the open N-21 notices of that booking as read (BKG-07 #26).
- [تعديل مراجعة] INV-05 lists supplier items of non-draft, non-cancelled bookings only (gaps log). «مستلم من المورد» is enabled only while the booking is not cancelled.
- [تعديل مراجعة] The FSD does not define the «متأخر» filter. Follow the prototype: status «مطلوب» and pick-up date before today, or status «مستلم» and return date before today.
- [تعديل مراجعة] INV-05 #3/#4 and BKG-07 #25 change the same status: write one action used by both screens. Default filter: every status except «مُرجَع للمورد».
- [تعديل مراجعة] WH has no access to INV-05 (server-side refusal test).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-068** المخزون الخارجي: أغراض تُستأجر من مورد لحجز معين، لكل منها: المورد، الكمية،…
- **BR-091** صفحة المدفوعات: كل مبلغ مستحق على حجز (فري لانسر، مدفوعات خارجية، مخزون…
- **BR-127** رسالة تلقائية للمورد عند تأكيد حجز فيه أغراض من المخزون الخارجي (الصنف،…
- **BR-162** حالة تأكيد المورد على كل حجز، وتنبيه للمناسبات خلال 48 ساعة غير المؤكدة

Workflow (Workflow Document v1.3): WF-34, WF-74  
Data (ERD v0.1 tables): booking_items, suppliers, payables, messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] INV-05 #1 «تصدير»: S-003, E-019, E-020
- [ ] INV-05 #2 البحث والفلاتر والترقيم: E-016
- [ ] INV-05 #3 «مستلم من المورد»: S-505
- [ ] INV-05 #4 «مُرجَع للمورد»: S-505
- [ ] INV-05 #5 «تأشير المورد مؤكداً»: S-119
- [ ] BKG-07 #25 «تحديث الحالة» على غرض من مورد: S-001
- [ ] BKG-07 #26 «تأشير كمؤكد» على مورد: S-119
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-29 | الإلغاء يلغي تلقائياً المستحقات غير المدفوعة. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |
| S-003 | تم تجهيز الملف. |
| S-119 | تم التأشير كمؤكد. |
| S-124 | أُعيد إرسال الرسالة. |
| S-505 | تم تحديث حالة الغرض. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-21 | مخزون خارجي «غير مؤكد» من المورد في حجز يبدأ خلال المهلة | الموظفة المسؤولة | تطبيق | «المورد {الاسم} لم يُؤشَّر تأكيده للحجز {رقم_الحجز} يوم {التاريخ}.» | BKG-07 | BR-162، BR-120 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| suppliers | الموردون | name، supplies، phone، whatsapp، notes، is_active | purchases، payables |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### INV-05 · المخزون الخارجي

**التعريف:** صفحة لـ SA وAD وEM (WH لا وصول) تجمع أغراض المخزون الخارجي من كل الحجوزات لمتابعة استلامها وإرجاعها وتأكيد الموردين (BR-068، BR-162). تُنشأ الأغراض من BKG-08 فقط. الدخول من القائمة، والخروج إلى BKG-07 وSUP-03.

**القائمة**

- الأعمدة: المورد، الغرض، الكمية، الحجز (الرقم والتاريخ)، التكلفة، السعر على الزبون، موعد الاستلام من المورد، موعد الإرجاع له، الحالة، تأكيد المورد.

- الترتيب الافتراضي: موعد الاستلام تصاعدياً. الفلاتر: الحالة (افتراضياً كل ما ليس «مُرجَعاً»)، المورد، الفترة، تأكيد المورد، «متأخر». البحث في: الغرض، المورد، رقم الحجز.

- إجراءات الصف: «مستلم من المورد»، «مُرجَع للمورد»، «تأشير المورد مؤكداً»، «فتح الحجز». لا إجراءات جماعية. التصدير: CMP-11 باسم «المخزون الخارجي».

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 2 | البحث والفلاتر والترقيم | القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03 | — | — | E-016 | — |
| 3 | «مستلم من المورد» | الصف | SA، AD، EM | الحالة «مطلوب» والحجز غير ملغى | يغيّر الحالة | — | S-505 | E-905، E-900 | «مستلم» مع الوقت، قيد سجل |
| 4 | «مُرجَع للمورد» | الصف | SA، AD، EM | الحالة «مستلم» | يغيّر الحالة | — | S-505 | E-905، E-900 | «مُرجَع للمورد»، قيد سجل |
| 5 | «تأشير المورد مؤكداً» | الصف | SA، AD، EM | التأكيد «غير مؤكد» | مثل BKG-07 الزر 26 | — | S-119 | E-900 | قيد سجل |
| 6 | «فتح الحجز» | الصف | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | — | تنقّل |

**الحالات:** CMP-04. فارغ: «لا توجد أغراض من موردين.». **قواعد العمل:** BR-068، BR-162، BR-127 (رسائل الموردين تصدر من الحجز). **الإشعارات:** لا ترسل الشاشة إشعارات؛ تنبيه N-21 يصدر من SYS. **سجل التدقيق:** تغيير حالة، تأكيد مورد، تصدير.

**معايير القبول:** بافتراض غرض من مورد بحالة «مطلوب»، عند «مستلم من المورد»، فإن حالته في INV-05 وفي BKG-07 تصبح «مستلم».

(Only actions #25, #26 of BKG-07 belong to this story; the other action rows are omitted.)

#### BKG-07 · تفاصيل الحجز

**التعريف**

- الوحدة: الحجوزات · المنصة: صفحة ببطاقة رأس وشريط إجراءات وتبويبات؛ على الهاتف تُمرَّر التبويبات أفقياً.

- الأدوار: SA وAD وEM: كل الإجراءات حسب جدول الحالات في 6.1.1، وتبويب «السجل» لـ SA وAD فقط. WH: لا وصول.

- الغرض: متابعة الحجز كاملاً من صفحة واحدة.

- الدخول من: BKG-01، DSH-01، DSH-02، CAL-02، CUS-03، FRL-03، FIN-01، FIN-02، GEN-01، NTF-01، MSG-01، REV-02، INV-06، وبعد الحفظ في BKG-03 إلى BKG-06.

- الخروج إلى: نماذج التعديل، النوافذ BKG-08 إلى BKG-17، ORG-01، DOC-01، DOC-02، CUS-03، FRL-03.

**التخطيط**

1. الترويسة: زر الرجوع، ورقم الحجز عنواناً.

2. بطاقة الرأس: نوع الحجز ونوع المناسبة؛ الحالة والوسوم (CMP-13)؛ التاريخ والوقت (للتأجير: الاستلام والإرجاع)؛ الفرع؛ المكان مع زر «الخريطة» إن وُجد رابط؛ العميل (الاسم يفتح CUS-03) مع «اتصال» و«واتساب»؛ المسؤولة؛ مثبّتة الحجز.

3. الشريط المالي: الإجمالي المستحق (السعر النهائي + الغرامات الفعّالة)، المدفوع، المتبقي.

4. شريط الإجراءات: «تعديل»، «تسجيل دفعة»، «التنظيمات» (للمناسبة) أو «طباعة العقد» (لغيرها)، ثم «المزيد» بباقي الإجراءات حسب الحالة.

5. التبويبات: الملخص، البنود والأسعار، الفريق (للمناسبة)، الدفعات، التأمين والغرامات (للمناسبة والتأجير)، المستودع، الرسائل، السجل.

**محتوى التبويبات**

- **الملخص:** نوع المناسبة، التاريخ والوقت، المكان والعنوان ورابط الخريطة، طريقة التسليم والعنوان (التأجير والبيع)، المواصلات، الملاحظات، الصور؛ عناصر الحفل بتفاصيلها (المناسبة)؛ ملخص التنظيمات المعبأة مع زر «فتح التنظيمات» (المناسبة)؛ المبالغ: السعر المقترح، السعر النهائي، الغرامات، المدفوع، المتبقي، التأمين بنوعه وحالته، والربح مع زر «التفاصيل» (BR-084)؛ التواريخ: أُنشئ (متى ومن)، أُكّد، أُجّل (والموعد السابق)، أُنهي، أُلغي (والسبب). الحجز الملغى يعرض شريطاً: «ملغى في {التاريخ} بواسطة {الاسم}. السبب: {السبب}. تحوّل {المبلغ} د.أ رصيداً للعميل.». الحجز المؤكد الذي أُلغيت كل دفعاته يعرض W-105 «لا توجد دفعات فعّالة على هذا الحجز.» \[ASSUMPTION A-41\].

- **البنود والأسعار:** البنود بمجموعاتها كما في BKG-03 الحقل 13، ولكل بند: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، وسم «ضمن الباقة»، تحذير W-101. للمخزون الخارجي: المورد، التكلفة، السعر على الزبون، موعدا الاستلام والإرجاع، الحالة (مطلوب، مستلم، مُرجَع للمورد) وتأكيد المورد (غير مؤكد، مؤكد) (BR-068، BR-162). للمنتج حسب الطلب: موعد التسليم والحالة (BR-066). المدفوعات الخارجية: الاسم، المبلغ، حالتها في FIN-02. ثم المجاميع: المقترح، النهائي، الربح.

- **الفريق:** لكل تعيين: الاسم (يفتح FRL-03)، الدور، المبلغ، لون اللباس، حالة الرسالة (لم تُرسل بعد، أُرسلت، فشلت)، حالة التأكيد (غير مؤكد، مؤكد) (BR-055)؛ عداد «{ن} معيّن، {م} غير مؤكد»؛ قسم المواصلات؛ قسم «الموردون» لكل مورد في المخزون الخارجي مع حالة تأكيده.

- **الدفعات:** سجل الدفعات (BR-086) بالأعمدة: النوع (عربون، دفعة، تكملة، غرامة)، المبلغ، التاريخ والوقت، الطريقة، الصندوق، المستلم، المتبقي بعدها، حالة القيد في الإيرادات (بانتظار التأكيد، مؤكد، ملغى)، زر «إيصال». الملغاة تظهر بخط عليها. أسفله: إجمالي المدفوع والمتبقي، واستخدامات رصيد العميل ونقاط الولاء (المبلغ والطريقة فقط؛ رصيد النقاط يظهر في CUS-03 فقط، BR-195).

- **التأمين والغرامات:** بطاقة التأمين: المبلغ، النوع، الطريقة، التاريخ، الحالة (محتفظ به، مُسترد في {التاريخ}، غير مسترد)، المخصوم منه للغرامات، المتبقي للرد. قائمة الغرامات: نوع المخالفة، المبلغ، طريقة التحصيل، التاريخ، من سجّلها، الملاحظة، الحالة (فعّالة، ملغاة).

- **المستودع:** مهام التجهيز والإرجاع لهذا الحجز (6.7): النوع، الموعد، الحالة، وسم «معدّلة»، الأغراض والكميات، الصور، من أكّد ومتى. للقراءة فقط. للتأجير أيضاً: موعد التسليم الفعلي والاستلام الفعلي ومن سجّلهما.

- **الرسائل:** رسائل هذا الحجز من سجل الرسائل (6.11): المستلم ونوعه، القالب، الوقت، الحالة، سبب الفشل.

- **السجل:** CMP-15.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 25 | «تحديث الحالة» على غرض من مورد | البنود والأسعار | SA، AD، EM | حجز غير ملغى | قائمة: «مستلم من المورد»، «مُرجَع للمورد» حسب الترتيب، ويحفظ فوراً | — | S-001 | E-905، E-900 | حالة البند، قيد سجل |
| 26 | «تأشير كمؤكد» على مورد | الفريق، أو البنود والأسعار | SA، AD، EM | تأكيد المورد «غير مؤكد» | يسجل تأكيد المورد الآن | — | S-119 | E-900 | يختفي تنبيه N-21 للحجز، قيد سجل (BR-162) |

**الحالات:** التحميل والخطأ والصلاحية والإنترنت حسب CMP-04 (بدون إنترنت تتعطل كل الأزرار عدا التنقل). حجز غير موجود: E-904. الفارغ لكل تبويب: البنود «لا توجد بنود.»؛ الفريق «لم يُعيَّن أحد بعد.» مع «+ تعيين شخص»؛ الدفعات «لا توجد دفعات بعد.»؛ التأمين «لا يوجد تأمين.» والغرامات «لا توجد غرامات.»؛ المستودع «لا توجد مهام مستودع لهذا الحجز.»؛ الرسائل «لم تُرسل رسائل لهذا الحجز بعد.».

**قواعد العمل**

1. الإجراءات حسب جدول الحالات (6.1.1).

2. الإجمالي المستحق = السعر النهائي + الغرامات الفعّالة. المدفوع = مجموع الدفعات غير الملغاة (بانتظار التأكيد أو مؤكدة). المتبقي = الإجمالي المستحق − المدفوع \[ASSUMPTION A-49\].

3. الربح (BR-084) يُعرض لـ SA وAD وEM (BRD 5)، وتفاصيله تضم «خصم نقاط الولاء» = مجموع دفعات «نقاط الولاء» غير الملغاة على الحجز (BR-198، KPI-03).

4. تغييرات الفريق في حجز مؤكد فورية: التعيين يرسل N-02 وينشئ المستحق، والإلغاء يرسل N-04 ويلغي المستحق غير المدفوع (BR-052، BR-053). في المسودة تُحفظ دون رسائل أو مستحقات حتى التأكيد \[ASSUMPTION A-25\].

5. المسؤوليات الثلاث مستقلة (BR-039).

**الإشعارات:** N-02، N-04، N-27 (تعيين مستخدم داخلي)، وإعادة إرسال أي رسالة فاشلة.

**سجل التدقيق:** كل إجراء في الجدول أعلاه عدا التنقل والعرض: تغيير حالة، تسليم واستلام، تعيين وتعديله وإلغاؤه، تأكيد تعيين أو مورد، تغيير حالة بند، تغيير المواصلات أو الألوان، إلغاء غرامة، حذف مسودة.

**معايير القبول**

1. بافتراض حجز مناسبة مؤكد متبقيه صفر وتاريخه اليوم، عندما تفتحه الموظفة، فإن زر «تأكيد الانتهاء» يظهر في شريط الإجراءات.

2. بافتراض حجز مؤكد، عندما تعيّن الموظفة فري لانسر من تبويب الفريق، فإن الرسالة N-02 تُرسل فوراً وتظهر «أُرسلت»، ويظهر مستحقه في FIN-02 بحالة «مستحق».

3. بافتراض تعيين رسالته «فشلت»، عندما تنقر «إعادة الإرسال» وتنجح، فإن الحالة تصبح «أُرسلت» ويظهر S-124.

4. بافتراض موظفة (EM) تفتح الحجز، عندما تنظر إلى التبويبات، فإن تبويب «السجل» لا يظهر.

5. بافتراض حجز تأجير «مُسلَّم»، عندما تنقر «استلام الأغراض من العميل» وتؤكد C-116، فإن الحالة تصبح «مُرجَع» ويظهر «تأكيد الانتهاء».

6. بافتراض غرامة مقبوضة وقيدها مؤكد، عندما تحاول الموظفة إلغاءها، فإن E-121 يظهر ولا تُلغى.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- INV-05 «المخزون الخارجي»
  - Table columns: المورد · الغرض · الكمية · الحجز · التكلفة · السعر على الزبون · موعد الاستلام ▲ · موعد الإرجاع · الحالة · تأكيد المورد
  - Buttons: تصدير · مسح · فلترة · × · مُرجَع للمورد · فتح الحجز · مستلم من المورد · تأشير المورد مؤكداً
- BKG-07 «DB-2026-0101»
  - Tabs: الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل
  - Buttons: الخريطة · اتصال · واتساب · الإجمالي المستحق 650 د.أ المدفوع 350 د.أ المتبقي 300 د.أ · تعديل · تسجيل دفعة · التنظيمات · المزيد · الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل · فتح التنظيمات · التفاصيل
- BKG-07 tabs by booking type (run in the prototype): event 8 tabs (الملخص، البنود والأسعار، الفريق، الدفعات، التأمين والغرامات، المستودع، الرسائل، السجل); rental 7 (no الفريق); henna and sale 6 (no الفريق, no التأمين والغرامات).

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

## US-032 · View a supplier's statement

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
US-032 · View a supplier's statement  
Epic: EP08 Warehouse and suppliers · Priority: Should · Execution order: 72 of 99  
As a staff member (EM), I want to see what we owe each supplier and pay him, so that supplier balances are always clear.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-031 Manage suppliers
- US-066 Track and pay payables

### SCOPE
Functional requirements (FSD screen and action numbers): SUP-03 actions #1, #3, #4, #5, #6, #7, #8, #9  
Out of scope: purchase orders (US-033)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given two supplier dues of 40 (older) and 60, when a payment of 70 is recorded, then the first becomes «مدفوع» and the second keeps 30 with the tag «مدفوع جزئياً». (SUP-03, BR-160)  
AC-2. Given the statement, when it opens, then it shows dues from bookings and purchases, paid and remaining. (BR-160)  
AC-3. Given a payment from a branch box, when it is saved, then that box's paid total for the day grows by the amount. (BR-094)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Build US-033 before this story (swap orders 72 and 73; US-033 does not depend on US-032). AC-2 needs purchase payables, and the «المشتريات» tab and «+ أمر شراء» (opens SUP-05) need US-033.
- [تعديل مراجعة] AC-1 (A-79): «oldest» means earliest due date, then creation. As the prototype does, the due date of an external-stock payable is the booking date and of a purchase payable the expected date (A-78). Create one outgoing transaction per payable settled, all with the same box, method, date and payer.
- [تعديل مراجعة] In one database transaction, lock the supplier's open payables (SELECT … FOR UPDATE) before distributing, so that two users paying at once cannot pay more than the remaining (E-403). E-401 if the chosen box day is closed.
- [تعديل مراجعة] Reuse the FIN-02 payment window fields and rules from US-066 (amount, method, box, date and time, payer, note); the amount defaults to the supplier's total remaining.
- [تعديل مراجعة] AC-3: use the box summary of FIN-04 (US-068, already built) in the test.
- [تعديل مراجعة] «تأشير مؤكد» in «حجوزات قادمة» reuses the confirmation action of US-028. The «السجل» tab shows for SA and AD only (CMP-15).
- [تعديل مراجعة] The «المتبقي» column and filter on SUP-01 (built in US-031) now show real values: add a test for them here.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-094** طرق الدفع: نقداً، كليك، تحويل بنكي. لكل فرع صندوق، وكل حركة تُسجَّل على صندوق…
- **BR-160** الموردون وأرصدتهم: المستحق من الحجوزات والمشتريات، المدفوع، المتبقي

Workflow (Workflow Document v1.3): WF-37, WF-28  
Data (ERD v0.1 tables): payables, transactions, purchases, booking_items  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SUP-03 #4 «تسجيل دفعة للمورد»: C-602, S-604, E-003, E-116, E-401, E-403
- [ ] SUP-03 #6 «تأشير مؤكد»: S-119
- [ ] SUP-03 #7 «طباعة الكشف» و«تصدير»: S-003, E-019
- [ ] SUP-03 #8 التبويبات وفلتر الفترة: E-016
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-602 | تسجيل دفعة {المبلغ} د.أ للمورد {الاسم}؟ ستُوزَّع على أقدم المستحقات. \[تسجيل\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-116 | لا يمكن أن يكون التاريخ والوقت في المستقبل. |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-403 | المبلغ أكبر من المتبقي ({المتبقي} د.أ). |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-003 | تم تجهيز الملف. |
| S-119 | تم التأشير كمؤكد. |
| S-604 | تم تسجيل الدفعة للمورد وتوزيعها على المستحقات. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-12 | الطباعة وPDF والصورة | معاينة بحجم A4 (عمودي، أو أفقي للتقارير العريضة) بشعار دانيا بيبرس وبيانات الفرع في الأعلى، ورقم الصفحة وتاريخ ووقت الإصدار في الأسفل. الأزرار: «طباعة» (نافذة طباعة الجهاز)، «حفظ PDF» (تنزيل)، «حفظ صورة» (PNG، للتقارير فقط)، «مشاركة» على الهاتف (قائمة المشاركة في الجهاز مع ملف PDF أو الصورة)، «إغلاق» يعود للشاشة السابقة. خطأ التوليد E-900 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #1, #3, #4, #5, #6, #7, #8, #9 of SUP-03 belong to this story; the other action rows are omitted.)

#### SUP-03 · كشف المورد

**التعريف:** صفحة بتبويبات لـ SA وAD وEM (تبويب «السجل» SA وAD فقط)، WH لا وصول. الغرض رصيد المورد وحركاته وتأكيداته (BR-160، BR-162). الدخول من SUP-01، FIN-02، INV-05، والخروج إلى SUP-02، SUP-05، BKG-07.

**التخطيط:** بطاقة الرأس (الاسم، ما يورّده، الرقم مع «اتصال» و«واتساب»)؛ مؤشرات BR-160: إجمالي المستحق، المدفوع، المتبقي؛ التبويبات: «الكشف» (التاريخ، البيان: «مخزون خارجي — حجز {الرقم}» أو «مشتريات {الرقم}» أو «دفعة»، المستحق، المدفوع، الرصيد بعد الحركة؛ فلتر الفترة)، «حجوزات قادمة» (الأغراض الخارجية منه مع التاريخ وحالة التأكيد)، «المشتريات»، «السجل».

**حقول نافذة «تسجيل دفعة للمورد»:** المبلغ (CMP-07، إلزامي، أكبر من صفر ولا يتجاوز المتبقي؛ E-001، E-003، E-403؛ افتراضياً المتبقي)، الطريقة، الصندوق، التاريخ والوقت، الدافع، ملاحظة — بالتحقق والرسائل والافتراضيات نفسها في نافذة FIN-02 (الحقول 2 إلى 6).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | — | — | — | تنقّل |
| 3 | «اتصال» و«واتساب» | بطاقة الرأس | SA، AD، EM | يوجد رقم | CMP-08 | — | — | — | — |
| 4 | «تسجيل دفعة للمورد» | بطاقة الرأس | SA، AD، EM | المتبقي أكبر من صفر | يفتح النافذة، وعند «تسجيل» يوزّع المبلغ على أقدم المستحقات \[ASSUMPTION A-79\] | C-602 | S-604 | E-001، E-003، E-116، E-401، E-403، E-900 | حركة خارجة لكل مستحق مسدّد، وتحديث حالاتها، وقيد سجل |
| 5 | «+ أمر شراء» | تبويب «المشتريات» | SA، AD، EM | المورد نشط | يفتح SUP-05 والمورد محدد | — | — | — | — |
| 6 | «تأشير مؤكد» | تبويب «حجوزات قادمة» | SA، AD، EM | «غير مؤكد» | مثل BKG-07 الزر 26 | — | S-119 | E-900 | قيد سجل |
| 7 | «طباعة الكشف» و«تصدير» | تبويب «الكشف» | SA، AD، EM | يوجد صف | CMP-12، CMP-11 | — | S-003 | E-019، E-900 | قيد سجل |
| 8 | التبويبات وفلتر الفترة | أسفل المؤشرات | SA، AD، EM؛ «السجل» SA وAD | دائماً | يعرض ويرشّح | — | — | E-016 | — |
| 9 | النقر على حجز أو أمر شراء | التبويبات | SA، AD، EM | دائماً | يفتح BKG-07 أو SUP-05 | — | — | — | تنقّل |

**الحالات:** CMP-04. فارغ: «لا توجد حركات لهذا المورد.». **قواعد العمل:** BR-160، BR-162، A-64، A-79. **الإشعارات:** لا توجد. **سجل التدقيق:** دفعة، تأشير مؤكد، طباعة، تصدير.

**معايير القبول:** بافتراض مستحقين للمورد 40 (أقدم) و60، عند تسجيل دفعة 70، فإن الأول يصبح «مدفوعاً» والثاني يبقى منه 30 بوسم «مدفوع جزئياً».

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SUP-03 «مؤسسة الفخامة للتأجير»
  - Tabs: الكشف · حجوزات قادمة · المشتريات · السجل
  - Table columns: التاريخ · البيان · المستحق · المدفوع · الرصيد بعد الحركة
  - Buttons: تعديل · تسجيل دفعة للمورد · اتصال · واتساب · الكشف · حجوزات قادمة · المشتريات · السجل · طباعة الكشف · تصدير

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

## US-033 · Record purchase orders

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
US-033 · Record purchase orders  
Epic: EP08 Warehouse and suppliers · Priority: Should · Execution order: 73 of 99  
As a staff member (EM), I want to create, edit and cancel purchase orders for products, so that stock is reordered and the supplier payable is created automatically.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-027 Manage ready products
- US-031 Manage suppliers

### SCOPE
Functional requirements (FSD screen and action numbers): SUP-04 (all actions); SUP-05 (all actions)  
Out of scope: receiving the shipment (US-059)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a purchase order of two products with a total of 120, when saved, then a payable of 120 appears in FIN-02 and an awaiting shipment with both products and no prices appears in WH-04. (SUP-05, BR-161)  
AC-2. Given an order with 100 already paid, when its total is edited to 80, then E-603 shows. (SUP-05)  
AC-3. Given a received order, when its «⋮» menu opens, then «إلغاء الأمر» is not shown. (SUP-04, WF-73)  
AC-4. Given an awaiting order with payments, when staff try to cancel it, then E-602 shows. (WF-73)  
AC-5. Given a new purchase order, when it is saved, then every warehouse keeper receives N-25. (N-25, BR-065)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1: WH-04 is built in US-059. Here, test that saving creates the payable of 120 in FIN-02 (due on the expected date, A-78) and a shipment with status «منتظرة» and both lines; the WH-04 view without prices is tested in US-059 AC-1.
- [تعديل مراجعة] PO number PO-YYYY-NNNN (A-80), the shipment uses the same number. Generate it inside the save transaction with a locked per-year counter row (SELECT … FOR UPDATE), not with MAX()+1, so two users cannot get the same number.
- [تعديل مراجعة] Editing an awaiting order updates its shipment and payable amount (E-603 if the new total is less than paid, E-605 once received). As the prototype does, send N-18 to every WH user only when the supplier, date or lines changed, with the temporary text «تم تعديل الشحنة {رقم_الأمر}: {ما تغيّر} تغيّر.» (gaps log; not in FSD §13): add it to lang under N-18 and list it in the PR.
- [تعديل مراجعة] Cancel (C-601) cancels the order, its shipment and its unpaid payable and sends N-18 «أُلغيت الشحنة {رقم_الأمر}.» to every WH user. Show «إلغاء الأمر» only for awaiting orders; E-602 when payments exist.
- [تعديل مراجعة] Unit price defaults to the product's last purchase price; only active products and active suppliers (US-031 scope) are offered; «+ مورد جديد» opens the short SUP-02 from US-031. Line totals and the grand total are integer fils.
- [تعديل مراجعة] N-25 goes to every WH user and opens WH-05 (placeholder until US-059). Notes on the order are shown to WH in WH-05.
- [تعديل مراجعة] WH has no access to SUP-04 and SUP-05 (server-side refusal test).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-065** استلام البضائع من الموردين: تظهر لموظف المستودع الشحنات المنتظرة (الصنف…
- **BR-161** تسجيل مشتريات المنتجات (المورد، الكمية، سعر الوحدة)، وتظهر لموظف المستودع…

Workflow (Workflow Document v1.3): WF-33, WF-73  
Data (ERD v0.1 tables): purchases, purchase_lines, payables, products  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SUP-04 #2 «تصدير»: S-003, E-019, E-020
- [ ] SUP-04 #3 البحث والفلاتر والترتيب والترقيم: E-016
- [ ] SUP-04 #5 «⋮» ثم «إلغاء الأمر»: C-601, S-603, E-602
- [ ] SUP-05 #3 «+ مورد جديد»: S-601
- [ ] SUP-05 #4 «حفظ»: S-602, E-004, E-005, E-008, E-016, E-603, E-604, E-605
- [ ] SUP-05 field 2 تاريخ الأمر: E-005
- [ ] SUP-05 field 3 التاريخ المتوقع للاستلام: E-005, E-016
- [ ] SUP-05 field 4 الأصناف: E-604, E-008, E-004
- [ ] SUP-05 field 5 الإجمالي العام: E-603
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-601 | إلغاء أمر الشراء {الرقم}؟ ستُلغى الشحنة المنتظرة والمستحق غير المدفوع. \[إلغاء الأمر\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-602 | لا يمكن إلغاء أمر شراء عليه دفعات. ألغِ الدفعات أولاً من صفحة المدفوعات. |
| E-603 | الإجمالي الجديد أقل من المدفوع لهذا الأمر ({المدفوع} د.أ). |
| E-604 | أضف صنفاً واحداً على الأقل. |
| E-605 | لا يمكن تعديل أمر شراء بعد استلام شحنته. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-003 | تم تجهيز الملف. |
| S-601 | تم حفظ المورد. |
| S-602 | تم حفظ أمر الشراء وأُرسلت الشحنة لموظف المستودع. |
| S-603 | تم إلغاء أمر الشراء. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |
| N-25 | حفظ أمر شراء جديد (SUP-05) | كل موظفي المستودع | تطبيق | «شحنة منتظرة من {المورد} بتاريخ {التاريخ} ({العدد} أصناف).» | WH-05 | BR-065 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SUP-04 · المشتريات

**التعريف:** هاتف وحاسوب، SA وAD وEM: عرض وإنشاء وإلغاء وتصدير؛ WH: لا وصول (يستخدم WH-04). الغرض متابعة أوامر شراء المنتجات (BR-161). الدخول من القائمة، والخروج إلى SUP-05.

**القائمة**

- الأعمدة: الرقم، التاريخ، المورد، عدد الأصناف، الإجمالي، التاريخ المتوقع، حالة الاستلام، حالة الدفع.

- الترتيب الافتراضي: التاريخ تنازلياً. الفلاتر: المورد، حالة الاستلام، حالة الدفع، الفترة. البحث في: الرقم، المورد، اسم المنتج.

- إجراءات الصف: النقر يفتح SUP-05؛ «⋮»: «إلغاء الأمر». لا إجراءات جماعية. التصدير: CMP-11 باسم «المشتريات» مع سطر لكل صنف.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ أمر شراء» | أعلى القائمة | SA، AD، EM | دائماً | يفتح SUP-05 | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | البحث والفلاتر والترتيب والترقيم | القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03 | — | — | E-016 | — |
| 4 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح SUP-05 (للقراءة إن كان مستلماً أو ملغى) | — | — | E-904 | تنقّل |
| 5 | «⋮» ثم «إلغاء الأمر» | الصف | SA، AD، EM | منتظر الاستلام ولا دفعات عليه | يلغي الأمر وشحنته ومستحقه | C-601 | S-603 | E-602، E-900 | N-18 لـ WH بإلغاء الشحنة، قيد سجل |

**الحالات:** CMP-04. فارغ: «لا توجد أوامر شراء بعد.». **قواعد العمل:** BR-161، BR-065. **الإشعارات:** N-18 عند الإلغاء. **سجل التدقيق:** إلغاء، تصدير.

**معايير القبول:** بافتراض أمر شراء مستلم، عند فتح قائمة «⋮»، فإن «إلغاء الأمر» لا يظهر.

#### SUP-05 · نموذج أمر شراء

**التعريف:** صفحة لـ SA وAD وEM (WH لا وصول) لإنشاء أمر شراء أو تعديله قبل استلام شحنته (BR-161). الدخول من SUP-04، SUP-03، INV-03، والخروج إلى SUP-04.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | المورد · supplier_id | بحث مع «+ مورد جديد» | نعم | مورد نشط | E-001 | المورد الممرَّر إن وُجد | SUP | SA، AD، EM | — |
| 2 | تاريخ الأمر · order_date | تاريخ | نعم | صالح | E-001، E-005 | اليوم | — | SA، AD، EM | — |
| 3 | التاريخ المتوقع للاستلام · expected_date | تاريخ | نعم | في تاريخ الأمر أو بعده | E-001، E-005، E-016 | اليوم | — | SA، AD، EM | تاريخ استحقاق مستحق المورد \[ASSUMPTION A-78\] |
| 4 | الأصناف · lines: المنتج (بحث)، الكمية، سعر الوحدة، الإجمالي | جدول سطور | نعم، صنف واحد على الأقل | المنتج نشط؛ الكمية 1 فأكثر؛ السعر صفر فأكثر | E-604، E-001، E-008، E-004 | سطر فارغ، وسعر الوحدة افتراضياً آخر سعر شراء للمنتج | INV-03 | SA، AD، EM | السعر لا يظهر لـ WH (BR-161) |
| 5 | الإجمالي العام | محسوب للقراءة | — | — | E-603 في التعديل | مجموع السطور | — | لا أحد | مبلغ مستحق المورد |
| 6 | ملاحظات · notes | نص (500) | لا | — | E-009 | فارغ | — | SA، AD، EM | تظهر لـ WH في WH-05 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ صنف» | أسفل السطور | SA، AD، EM | الأمر غير مستلم | يضيف سطراً فارغاً | — | — | — | — |
| 2 | «×» على سطر | السطر | SA، AD، EM | الأمر غير مستلم | يحذف السطر من النموذج | — | — | — | — |
| 3 | «+ مورد جديد» | داخل الحقل 1 | SA، AD، EM | إنشاء | يفتح SUP-02 المختصرة | — | S-601 | أخطاء SUP-02 | المورد محدد |
| 4 | «حفظ» | أسفل الصفحة | SA، AD، EM | الأمر غير مستلم وغير ملغى | يتحقق ويحفظ | — | S-602 | E-001، E-004، E-005، E-008، E-016، E-603، E-604، E-605، E-905، E-900 | أمر شراء، شحنة «منتظرة» في WH-04 مع N-25 (أو تحديثها مع N-18)، مستحق للمورد أو تحديثه، قيد سجل |
| 5 | «إلغاء» | أسفل الصفحة | SA، AD، EM | دائماً | يعود دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. الأمر المستلم أو الملغى يُفتح للقراءة مع صور الاستلام وملاحظة WH.

**قواعد العمل:** BR-161، BR-065، BR-091، A-78، A-80. متوسط التكلفة يُحدَّث عند الاستلام لا عند الحفظ (6.7). **الإشعارات:** N-25، N-18. **سجل التدقيق:** إنشاء، تعديل كل حقل وسطر.

**معايير القبول**

1. بافتراض أمر شراء بصنفين إجماليه 120، عند الحفظ، فإن مستحقاً بـ 120 يظهر في FIN-02 وشحنة منتظرة بالصنفين دون أسعار في WH-04.

2. بافتراض أمر مدفوع منه 100، عند تعديل الإجمالي إلى 80، فإن E-603 يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SUP-04 «المشتريات»
  - Table columns: الرقم · التاريخ ▼ · المورد · عدد الأصناف · الإجمالي · التاريخ المتوقع · حالة الاستلام · حالة الدفع
  - Buttons: أمر شراء · تصدير · مسح · فلترة · إجراءات PO-2026-0015 · إجراءات PO-2026-0016
- SUP-05 «أمر الشراء PO-2026-0014»
  - Table columns: المنتج · الكمية · سعر الوحدة · الإجمالي · الإجمالي العام · 40 د.أ
  - Buttons: رجوع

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

## US-058 · View the warehouse items list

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
US-058 · View the warehouse items list  
Epic: EP08 Warehouse and suppliers · Priority: Should · Execution order: 80 of 99  
As a warehouse keeper (WH), I want to see the warehouse items and their quantities, so that I know what is stored in the warehouse.  
Roles that use it: Warehouse keeper (WH), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-026 Manage items and their locations

### SCOPE
Functional requirements (FSD screen and action numbers): WH-06 (all actions)  
Out of scope: editing items (US-026)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an item located at «فرع المول», when WH-06 opens, then it is not listed, and no prices show for the other items. (WH-06, BR-004, BR-060)  
AC-2. Given WH-06, when it opens, then it lists the items, products and koshas located in the warehouse with the columns الصورة، الاسم، النوع، الكمية, sorted by name. (WH-06, BR-060)  
AC-3. Given WH-06, when the user looks for row actions, then only photo zoom exists; there is no bulk action and no export. (WH-06)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] UC-04 was settled in US-088 (follow the prototype): AD and SA see «أغراض المستودع» in the stock menu. Ignore the open-decision line for it.
- [تعديل مراجعة] As the prototype does: list only active, non-deleted items, products and koshas whose location is «المستودع»; a made-to-order product shows «—» as quantity; a kosha without a quantity shows 1.
- [تعديل مراجعة] AC-1: send no price or cost to the browser for any role on this screen, including the Livewire snapshot (select only photo, name, type and quantity).
- [تعديل مراجعة] Search uses the CMP-02 Arabic folding; filter by type; paging with «تحميل المزيد».

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-060** مستودع رئيسي واحد، ولكل غرض أو منتج موقع: فرع السوق، فرع المول، المستودع.…

Workflow (Workflow Document v1.3): WF-35  
Data (ERD v0.1 tables): inventory_items, products, stock_locations  
Non-functional constraints (FSD §12):
- NFR-08 (Security): Every request checked on the server (3.3). Warehouse devices receive no customer or price data (BR-004)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-04: AD and SA get WH-06 in the Stock menu to match WF-101. FSD §4.4 does not list it for AD.

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| inventory_items | أغراض التأجير | name_ar، name_en، location (فرع أو warehouse)، quantity، notes، is_active، إعدادات الموقع | branch_prices، inventory_movements |
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WH-06 · أغراض المستودع

**التعريف:** صفحة للقراءة لـ WH وSA وAD (EM تستخدم INV-01 وINV-03) بالأغراض والمنتجات والكوشات التي موقعها «المستودع» وكمياتها، دون أي سعر أو تكلفة (BRD 5، BR-060). الدخول من الشريط السفلي «أغراض المستودع».

**القائمة:** الأعمدة: الصورة، الاسم، النوع (غرض، منتج، كوشة)، الكمية. الترتيب: الاسم. الفلتر: النوع. البحث: الاسم. الترقيم CMP-03. لا إجراءات صف غير تكبير الصورة، ولا إجراءات جماعية ولا تصدير.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | البحث وفلتر النوع | أعلى القائمة | WH، SA، AD | دائماً | CMP-02 | — | — | — | — |
| 2 | الصورة المصغرة | الصف | WH، SA، AD | توجد صورة | يكبّرها مع «×» | — | — | — | — |
| 3 | «تحميل المزيد» | أسفل القائمة | WH، SA، AD | توجد نتائج أخرى | CMP-03 | — | — | E-900 | — |

**الحالات:** CMP-04. فارغ: «لا توجد أغراض في المستودع.». **قواعد العمل:** BR-004، BR-060. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد.

**معايير القبول:** بافتراض غرض موقعه «فرع المول»، عند فتح WH-06، فإنه لا يظهر، ولا تظهر أي أسعار لباقي الأغراض.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WH-06 «أغراض المستودع»
  - Table columns: الصورة · الاسم ▲ · النوع · الكمية
  - Buttons: مسح · فلترة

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

## US-059 · Receive supplier shipments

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
US-059 · Receive supplier shipments  
Epic: EP08 Warehouse and suppliers · Priority: Should · Execution order: 81 of 99  
As a warehouse keeper (WH), I want to receive supplier shipments with a photo, so that product stock and average cost update the moment goods arrive.  
Roles that use it: Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-033 Record purchase orders

### SCOPE
Functional requirements (FSD screen and action numbers): WH-04 (all actions); WH-05 (all actions)  
Out of scope: purchase orders (US-033)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a new purchase order, when WH-04 opens, then the shipment shows «منتظرة» with products and quantities and no price. (WH-04, BR-004)  
AC-2. Given a shipment without photos, when it opens, then «تأكيد الاستلام» is not shown. (WH-05, BR-065)  
AC-3. Given a shipment of 20 pieces of a product that has 5, when receipt is confirmed, then its quantity becomes 25, and the follower receives N-16. (WH-05, BR-065, BR-161)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3: N-16 goes to all managers (AD) and to the person who recorded the purchase order, once each, not to «the follower». Append the warehouse note as in the FSD text («— ملاحظة: …»).
- [تعديل مراجعة] UC-03 was settled in US-088: SA has WH-04 in the «المستودع» menu.
- [تعديل مراجعة] Confirm receipt in one database transaction: lock the purchase and each product row (SELECT … FOR UPDATE), re-check that the shipment is still «منتظرة» (E-504 as written if cancelled; gaps log), add the quantities, write one inventory movement per line and the audit lines for quantity and average cost, and save the product's last purchase price.
- [تعديل مراجعة] Average cost (BR-161) is integer fils: compute (q × avg + r × unit) ÷ (q + r) with integer arithmetic, rounded half up, never with floats. As the prototype does, treat a current quantity below 0 as 0.
- [تعديل مراجعة] WH-04 and WH-05 show the supplier name (A-77) but never unit prices, line totals or the order total: select only the needed columns and assert in the test that the Livewire snapshot has no price.
- [تعديل مراجعة] WH-04 shows the tag «متأخرة» when the expected date is before today. Reuse the photo component from US-056; «تأكيد الاستلام» appears only after the first photo.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-065** استلام البضائع من الموردين: تظهر لموظف المستودع الشحنات المنتظرة (الصنف…
- **BR-161** تسجيل مشتريات المنتجات (المورد، الكمية، سعر الوحدة)، وتظهر لموظف المستودع…

Workflow (Workflow Document v1.3): WF-33, WF-73  
Data (ERD v0.1 tables): purchases, purchase_lines, products, inventory_movements, media, notifications  
Non-functional constraints (FSD §12):
- NFR-08 (Security): Every request checked on the server (3.3). Warehouse devices receive no customer or price data (BR-004)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-03: SA gets a «Warehouse» menu (WH-01, WH-04) to match WF-101. FSD §4.4 gives SA no warehouse entry.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] WH-05 #2 «الكاميرا» و«المعرض» و«×» على صورة: C-003, E-010, E-013
- [ ] WH-05 #3 «تأكيد الاستلام»: C-502, S-503, E-502, E-504
- [ ] WH-05 field 1 صور الاستلام: E-502, E-010, E-013
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-003 | حذف هذه الصورة؟ \[حذف\]\[تراجع\] |
| C-502 | تأكيد استلام الشحنة؟ ستُضاف الكميات إلى المخزون. \[تأكيد الاستلام\]\[تراجع\] |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-502 | ارفع صورة واحدة على الأقل قبل التأكيد. |
| E-504 | هذه المهمة لم تعد متاحة لأنها أُلغيت أو عُلّقت. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-503 | تم تأكيد استلام الشحنة وتحديث المخزون. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-16 | تأكيد استلام شحنة (WH-05) | كل المديرات ومن سجّل أمر الشراء | تطبيق | «تم استلام الشحنة {رقم_الأمر} من {المورد}{ — ملاحظة: الملاحظة}.» | SUP-05 | BR-065، BR-120 |
| N-25 | حفظ أمر شراء جديد (SUP-05) | كل موظفي المستودع | تطبيق | «شحنة منتظرة من {المورد} بتاريخ {التاريخ} ({العدد} أصناف).» | WH-05 | BR-065 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |
| inventory_movements | حركات الكميات | movable_type، movable_id، qty_change، reason (manual، sale، cancel، receipt، opening)، reference، user_id | inventory_items، products |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WH-04 · الشحنات الواردة

**التعريف**

- الوحدة: المستودع · المنصة: هاتف.

- الأدوار: WH وSA. AD وEM يتابعان الشحنات من SUP-04.

- الغرض: الشحنات المنتظرة من الموردين بالأصناف والكميات دون أسعار (BR-065، BR-161).

- الدخول من: الشريط السفلي «الشحنات»، إشعار N-25. الخروج إلى: WH-05.

**القائمة:** تبويبان «منتظرة» (الافتراضي) و«مستلمة» (آخر 30 يوماً)؛ لكل شحنة: رقمها، اسم المورد \[ASSUMPTION A-77\]، عدد الأصناف، التاريخ المتوقع، الحالة، وسم «متأخرة» إن مرّ التاريخ؛ الترتيب حسب التاريخ المتوقع؛ لا فلاتر ولا بحث ولا تصدير ولا إجراءات جماعية؛ الترقيم CMP-03.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التبويبان | أعلى القائمة | WH، SA | دائماً | يعرض الشحنات | — | — | E-900 | — |
| 2 | النقر على شحنة | القائمة | WH، SA | دائماً | يفتح WH-05 | — | — | E-904 | تنقّل |
| 3 | السحب للأسفل | أعلى الصفحة | WH، SA | دائماً | يعيد التحميل | — | — | E-900 | — |

**الحالات:** CMP-04. فارغ: «لا توجد شحنات منتظرة.» و«لا توجد شحنات مستلمة في آخر 30 يوماً.». **قواعد العمل:** BR-065، BR-004. **الإشعارات:** لا ترسل. **سجل التدقيق:** لا يوجد.

**معايير القبول:** بافتراض أمر شراء جديد، عند فتح WH-04، فإن الشحنة تظهر «منتظرة» بالأصناف والكميات دون أي سعر.

#### WH-05 · استلام شحنة

**التعريف:** صفحة هاتف لـ WH وSA. الغرض: بعد فحص الشحنة خارج النظام، رفع صورة ثم تأكيد الاستلام (BR-065). الدخول من WH-04، والخروج إليها.

**التخطيط:** العنوان «شحنة {الرقم} — {المورد}»؛ الأصناف (الصورة، الاسم، الكمية المطلوبة)؛ «صور الاستلام»؛ ملاحظة؛ زر «تأكيد الاستلام» لا يظهر إلا بعد رفع صورة (BR-065).

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | صور الاستلام · photos | CMP-06 (حتى 10) | نعم، صورة واحدة على الأقل | CMP-06 | E-502، E-010 إلى E-013 | — | الكاميرا أولاً | WH، SA | — |
| 2 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | WH، SA | مثل اختلاف في الكمية، وتصل في N-16 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | WH، SA | دائماً | يعود إلى WH-04 | — | — | — | تنقّل |
| 2 | «الكاميرا» و«المعرض» و«×» على صورة | قسم الصور | WH، SA | الشحنة «منتظرة» | CMP-06 | C-003 للحذف | — | E-010 إلى E-013 | — |
| 3 | «تأكيد الاستلام» | أسفل الصفحة، يظهر بعد أول صورة | WH، SA | الشحنة «منتظرة» وصورة واحدة على الأقل | يؤكد الاستلام | C-502 | S-503 | E-502، E-504، E-905، E-900 | الشحنة «مستلمة»، زيادة كميات المنتجات وتحديث متوسط التكلفة (BR-161)، N-16 للمديرات ولمن سجّل أمر الشراء، قيد سجل |

**الحالات:** CMP-04. شحنة ملغاة: شريط «أُلغيت هذه الشحنة.» والصفحة للقراءة؛ مستلمة: للقراءة مع المستلم والوقت.

**قواعد العمل:** BR-065، BR-161، BR-004. لا يعدّل WH الكميات؛ أي اختلاف يكتبه في الملاحظة وتعالجه الموظفة من INV-04 أو SUP-05. **الإشعارات:** N-16. **سجل التدقيق:** تأكيد الاستلام وحركات الكميات.

**معايير القبول:** (1) بافتراض شحنة بلا صور، عند فتحها، فإن زر «تأكيد الاستلام» لا يظهر. (2) بافتراض شحنة فيها 20 قطعة من منتج كميته 5، عند تأكيد الاستلام، فإن كميته تصبح 25.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WH-04 «الشحنات الواردة»
  - Tabs: منتظرة (2) · مستلمة (1)
  - Buttons: منتظرة (2) · مستلمة (1)
- WH-05 «شحنة PO-2026-0015 — مطبعة الأمل»
  - Fields and filters: الكاميرا · المعرض
  - Buttons: رجوع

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
