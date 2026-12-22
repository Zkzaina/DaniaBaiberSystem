# Developer prompts — EP06 · Bookings

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP06 - Bookings" (186 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 24 | US-030 Create an event booking as a draft | Must | US-019, US-009, US-008 |
| 26 | US-034-a Add catalogue lines (package, service, kosha) with editable prices | Must | US-030, US-023, US-024, US-025 |
| 27 | US-034-b Add own stock items and products to a booking | Must | US-034-a, US-026, US-027 |
| 28 | US-034-c Add supplier items to a booking | Must | US-034-a, US-031 |
| 29 | US-034-d Add other requests and external payments to a booking | Must | US-034-a |
| 30 | US-035 Record a customer payment | Must | US-030 |
| 31 | US-036 Confirm an event booking after the deposit | Must | US-035, US-010, US-012, US-090 |
| 32 | US-037-a Assign, edit and remove team members | Must | US-030, US-021, US-004, US-009, US-090 |
| 33 | US-037-b Mark team confirmations and resend failed messages | Must | US-037-a |
| 34 | US-037-c Set costume colours per group and the transport | Must | US-037-a |
| 35 | US-040 Postpone a booking | Must | US-036, US-012, US-090 |
| 36 | US-041 Cancel a booking | Must | US-035, US-090 |
| 37 | US-042 Confirm booking completion and send the review link | Must | US-035, US-012, US-090 |
| 38 | US-045 Book a henna session | Must | US-030, US-019, US-009 |
| 39 | US-046 Book equipment rental | Must | US-030, US-026, US-035 |
| 40 | US-047 Record a product sale | Must | US-030, US-027, US-035 |
| 41 | US-048 View booking details and status | Must | US-030, US-035, US-037-a |
| 42 | US-043 Transfer follow-up of open bookings | Must | US-048 |
| 44 | US-049 List bookings | Must | US-030 |
| 62 | US-087 Edit a booking and notify only the people affected | Must | US-036, US-012, US-037-a, US-090 |
| 74 | US-038 Record a security deposit | Should | US-035 |
| 75 | US-039 Record a fine | Should | US-035 |
| 76 | US-044-a Copy a booking to a new date | Should | US-030, US-034-a, US-037-a |
| 77 | US-044-b Delete a draft booking | Should | US-030 |

---

## US-030 · Create an event booking as a draft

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
US-030 · Create an event booking as a draft  
Epic: EP06 Bookings · Priority: Must · Execution order: 24 of 99  
As a staff member (EM), I want to choose the booking type and start an event booking as a draft, so that I can hold the details while the customer decides, without sending anything.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-019 Create and edit customers
- US-009 Maintain reference lists
- US-008 Maintain branches and branch prices

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-02 (all actions); BKG-03 actions #1, #2, #3, #4, #5, #6, #19, #20, #28  
Out of scope: lines (US-034); team (US-037); confirmation with deposit (US-036); editing an existing booking (US-087)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given branch, event type and date are filled, when the user taps «حفظ كمسودة», then the booking is saved as Draft with a new number DB-YYYY-NNNN, and no message, warehouse task, payable or commission is created. (BR-032, A-15, A-24, A-25)  
AC-2. Given a security amount is entered, when the user taps «حفظ كمسودة», then E-120 shows and nothing is saved. (BKG-03, BR-081)  
AC-3. Given no customer is chosen, when the draft is saved, then it is saved, and later messages to the customer are logged as «not sent — no number». (BR-031, A-86)  
AC-4. Given unsaved changes, when the user closes the form, then C-001 asks before leaving. (BKG-03 #1, CMP-05)  
AC-5. Given the type window opened from 15/05 in the calendar, when the user taps «مناسبة», then BKG-03 opens with the date filled as 15/05. (BKG-02, BR-021)  
AC-6. Given the type window, when the user picks henna, rental or sale instead, then BKG-04, BKG-05 or BKG-06 opens, and «×» closes the window without creating anything. (BKG-02, BR-021)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] After «حفظ كمسودة» the user goes to BKG-07. If US-048 is not built yet, open the «قيد البناء» placeholder with the booking number as its title.
- [تعديل مراجعة] Also build draft edit mode: BKG-03 opened on an existing draft works like create mode (FSD BKG-03 screen modes «تعديل مسودة (كالإنشاء)»), reachable at the booking's edit URL. US-034-a to US-037-c add lines and team to saved drafts through it. Editing confirmed and postponed bookings stays in US-087.
- [تعديل مراجعة] AC-2 (E-120) tests the security section «+ تأمين» (BKG-03 #26, fields 26–28), which belongs to US-038. Move AC-2 to US-038 and do not build the security section here. E-120 reads «اختر نوع التأمين: مسترد أو غير مسترد.»: it fires when an amount is entered without a type. Whether a draft may keep a security amount at all is open decision UC-07.
- [تعديل مراجعة] AC-3: no message is sent in this story, so the «لم تُرسل — لا يوجد رقم» log line (A-86; FSD Arabic, not the English «not sent — no number») cannot be tested here. Move that part to US-036 (N-01 on confirmation of a booking with no customer). Keep: a draft with no customer saves, and W-109 shows under the customer field when the chosen customer has no number.
- [تعديل مراجعة] AC-1: messages, warehouse tasks, payables and commissions do not exist yet. Assert with the WhatsApp fake that nothing was sent, and that no rows exist in those tables if they already exist. Also show C-102 before saving and S-101 after saving.
- [تعديل مراجعة] AC-5: CAL-02 (calendar) is built later. Test that BKG-02 opened with a date parameter passes the date to BKG-03. The calendar entry is checked in the calendar story.
- [تعديل مراجعة] AC-6: BKG-04, BKG-05 and BKG-06 are built in US-045, US-046 and US-047. Until then, their cards open the «قيد البناء» placeholder; test only that each card goes to its route and that «×» creates nothing.
- [تعديل مراجعة] Booking number DB-YYYY-NNNN: one sequence for both branches that restarts each year (A-15). In MySQL, generate it from a counter table locked with SELECT … FOR UPDATE in the same transaction, not MAX()+1, and put a unique index on the number. Soft-deleted drafts keep their numbers. Use the creation year in Asia/Amman and say so in the PR (the FSD does not say whether it is the creation year or the event year).
- [تعديل مراجعة] Build only these BKG-03 parts: step 1 (fields 1–11), contract elements (field 16, #19, #20, E-014), the read-only fields 20 and 21 (creator and follower = current user), the step indicator with «التالي»/«السابق» (format checks only, not required fields), and «حفظ كمسودة» in step 4 and in the header «⋮» menu. «حفظ وتأكيد» and the deposit fields are added by US-036, lines by US-034-a to US-034-d, and team by US-037-a. Skip the checklist rows for fields 13, 15, 22–24 and 26: they belong to those stories.
- [تعديل مراجعة] Also build: C-109 for a past date; end time defaults to start + 3 hours; C-004 when the end is before the start (after midnight, A-22); venue suggestions from venues used before; up to 10 photos (CMP-06); on a phone, 4 steps with a red dot on a step with an error; on a computer, one page with a side index (FSD BKG-03 layout).
- [تعديل مراجعة] Store the event start and end as full DATETIME columns (the end can fall on the next day, A-22), plus the event date. The conflict checks in US-034-a and the list filters in US-049 need indexed start/end values.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-020** قائمة «أنواع المناسبات» (عرس، حنة، خطوبة، تخرج…) تعدلها المديرة، ولكل حجز نوع…
- **BR-021** أنواع الحجز: مناسبة، رسم حنة، تأجير أغراض، بيع منتجات. لكل نوع نموذج إدخال…
- **BR-030** بيانات الحجز وبنوده حسب نوعه، كما في جدول «حقول الحجز حسب النوع» أدناه
- **BR-031** اسم العميل ورقمه اختياريان في كل أنواع الحجز. إذا لم يُدخل الرقم لا تُرسل…
- **BR-032** حالات الحجز: مسودة (قبل العربون)، مؤكد (بعد العربون)، منتهٍ، مؤجل، ملغى، مع…
- **BR-042** «الوقت» و«المكان» يُعبَّآن تلقائياً من بيانات الحجز، وتستطيع الموظفة تفصيلهما…
- **BR-081** التأمين: حقل اختياري في صفحة الحجز، منفصل عن العربون وعن سعر الحجز. إذا عُبّئ…

Workflow (Workflow Document v1.3): WF-10, WF-11, WF-12, WF-13, WF-60  
Data (ERD v0.1 tables): bookings, booking_contract_elements, customers, media  
Non-functional constraints (FSD §12):
- NFR-01 (Performance): Any list (25 rows) or booking page opens in under 2 s on 4G for 95% of requests
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-13 (Usability): Touch targets 44 px minimum; a simple event booking under 3 minutes; a henna booking under 1 minute
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone )- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-07: A security deposit typed on a draft is accepted by BKG-03 acceptance 7, but §6.1.1 allows no security on a draft.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-03 #5 «لصق»: E-017
- [ ] BKG-03 #6 «+ إضافة صورة» و«×» على الصورة: C-003, E-010, E-013
- [ ] BKG-03 #19 «+ عنصر»: E-014
- [ ] BKG-03 #28 «حفظ كمسودة»: C-102, S-101, E-021, E-120
- [ ] BKG-03 field 3 العميل: W-109
- [ ] BKG-03 field 4 التاريخ: E-005
- [ ] BKG-03 field 5 وقت البداية: E-006
- [ ] BKG-03 field 6 وقت النهاية: E-006, E-007
- [ ] BKG-03 field 8 رابط الخريطة: E-017
- [ ] BKG-03 field 11 صور مرفقة: E-010, E-013
- [ ] BKG-03 field 13 البنود: W-101
- [ ] BKG-03 field 15 السعر النهائي: E-003
- [ ] BKG-03 field 16 عناصر الحفل: E-014
- [ ] BKG-03 field 22 العربون: E-101, E-003, E-102
- [ ] BKG-03 field 23 طريقة الدفع: E-103, E-127, E-128, E-129
- [ ] BKG-03 field 24 الصندوق: E-401
- [ ] BKG-03 field 26 مبلغ التأمين: E-003, E-120
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-15 | رقم الحجز DB-السنة-تسلسل، متسلسل سنوياً للفرعين. |
| A-24 | المسودات لا تظهر في التقويم و«يومي» والتقارير وفحص التعارض. |
| A-25 | الرسائل والمستحقات ومهام المستودع تُنشأ عند تأكيد الحجز لا عند حفظ المسودة. |
| A-86 | المستلم بلا رقم يُسجَّل له سطر «لم تُرسل — لا يوجد رقم». |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-003 | حذف هذه الصورة؟ \[حذف\]\[تراجع\] |
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-102 | حفظ الحجز كمسودة؟ لن تُرسل رسائل ولن تُنشأ مهام أو مستحقات حتى تأكيده بعربون. \[حفظ كمسودة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-021 | راجع الحقول المظللة بالأحمر. |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-101 | تم حفظ الحجز {الرقم} كمسودة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-05 | نافذة التأكيد | نافذة في وسط الشاشة: عنوان، نص التأكيد، زر التأكيد (أحمر للحذف والإلغاء، وبلون النظام لغيرهما)، زر «تراجع» يغلقها دون أي أثر. إذا تطلب التأكيد سبباً يظهر حقل نصي إلزامي، ويبقى زر التأكيد معطلاً حتى يُكتب. أثناء التنفيذ يتحول زر التأكيد إلى مؤشر تحميل ويمنع النقر المزدوج |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_contract_elements | عناصر الحفل | booking_id، element_id، value | contract_elements |
| customers | العملاء | name، phone (فريد إن وُجد)، whatsapp، area، source، notes | bookings، customer_credit_ledger، customer_points_ledger |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-02 · حجز جديد: اختيار النوع

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة (من الأسفل على الهاتف).

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: اختيار نوع الحجز ليُفتح النموذج المختصر المناسب (BR-021).

- الدخول من: «+ حجز جديد» في BKG-01 أو DSH-01 أو DSH-02 أو زر «+» في الشريط السفلي؛ و«+ حجز في هذا اليوم» في CAL-02 (ويمرّر التاريخ).

- الخروج إلى: BKG-03 أو BKG-04 أو BKG-05 أو BKG-06، أو الإغلاق.

**التخطيط:** عنوان «نوع الحجز»، ثم أربع بطاقات كبيرة بأيقونات بالترتيب: مناسبة، رسم حنة، تأجير أغراض، بيع منتجات، وتحت كل بطاقة سطر يشرحها.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «مناسبة» | البطاقة الأولى | SA، AD، EM | دائماً | يفتح BKG-03 بوضع الإنشاء، والتاريخ الممرَّر إن وُجد | — | — | — | تنقّل |
| 2 | «رسم حنة» | البطاقة الثانية | SA، AD، EM | دائماً | يفتح BKG-04 | — | — | — | تنقّل |
| 3 | «تأجير أغراض» | البطاقة الثالثة | SA، AD، EM | دائماً | يفتح BKG-05 | — | — | — | تنقّل |
| 4 | «بيع منتجات» | البطاقة الرابعة | SA، AD، EM | دائماً | يفتح BKG-06 | — | — | — | تنقّل |
| 5 | «×» والنقر خارج النافذة | أعلى النافذة | SA، AD، EM | دائماً | يغلق النافذة | — | — | — | لا تغيير |

**الحالات:** لا تحميل ولا بيانات. بدون إنترنت: CMP-04 (البطاقات تعمل لأنها تنقّل فقط).

**قواعد العمل:** BR-021. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد.

**معايير القبول**

1. بافتراض فتح النافذة من يوم 15/05 في التقويم، عندما تنقر الموظفة «مناسبة»، فإن BKG-03 يُفتح وحقل التاريخ معبأ بـ 15/05.

2. بافتراض النافذة مفتوحة، عندما تنقر «×»، فإن النافذة تُغلق دون إنشاء أي سجل.

(Only actions #1, #2, #3, #4, #5, #6, #19, #20, #28 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «×» | الترويسة | SA، AD، EM | دائماً | يغلق النموذج دون حفظ | C-001 إن وُجدت تغييرات | — | — | رجوع للشاشة السابقة |
| 2 | مؤشر الخطوات (1 إلى 4) | أعلى المحتوى | SA، AD، EM | دائماً | ينتقل إلى الخطوة المختارة دون فقد المُدخل | — | — | — | — |
| 3 | «التالي» | أسفل الخطوات 1 إلى 3 | SA، AD، EM | دائماً | يتحقق من صيغة حقول الخطوة (لا من الإلزامية) وينتقل للتالية | — | — | أخطاء الحقول | — |
| 4 | «السابق» | أسفل الخطوات 2 إلى 4 | SA، AD، EM | دائماً | يعود للخطوة السابقة | — | — | — | — |
| 5 | «لصق» | بجانب رابط الخريطة | SA، AD، EM | دائماً | يلصق نص الحافظة في الحقل ويتحقق منه | — | — | E-017 | — |
| 6 | «+ إضافة صورة» و«×» على الصورة | قسم الصور | SA، AD، EM | أقل من 10 صور | CMP-06 | C-003 للحذف | — | E-010 إلى E-013 | — |
| 19 | «+ عنصر» | قسم عناصر الحفل | SA، AD، EM | بقيت عناصر غير مضافة | يفتح قائمة العناصر غير المضافة، ثم يضيف سطراً بحقل التفاصيل | — | — | E-014 | — |
| 20 | «حذف» على عنصر حفل | السطر | SA، AD، EM | دائماً | يزيل العنصر فيعود «لا ينطبق» في العقد | — | — | — | — |
| 28 | «حفظ كمسودة» | أسفل الخطوة 4، وفي قائمة «⋮» بالترويسة في كل الخطوات | SA، AD، EM | إنشاء أو مسودة | يتحقق من الفرع ونوع المناسبة والتاريخ فقط \[ASSUMPTION A-35\] ثم يحفظ | C-102 | S-101 | E-021، E-120، E-900 | حجز «مسودة» دون رسائل أو مهام أو مستحقات؛ ثم BKG-07 |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-02 «نوع الحجز» (window)
  - Buttons: إغلاق · مناسبة عرس، حنة، خطوبة… مع البنود والفريق والتنظيمات · رسم حنة تسجيل سريع لرسم حنة في الفرع أو خارجه · بيع منتجات منتجات جاهزة أو حسب الطلب
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +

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

## US-034-a · Add catalogue lines (package, service, kosha) with editable prices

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
US-034-a · Add catalogue lines (package, service, kosha) with editable prices  
Epic: EP06 Bookings · Priority: Must · Execution order: 26 of 99  
As a staff member (EM), I want to add packages, services and koshas to a booking and adjust their prices for this booking only, so that the booking price matches what the customer agreed.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft
- US-023 Manage services
- US-024 Manage koshas and their option groups
- US-025 Manage packages

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-03 actions #7, #8, #9, #10, #16, #17, #18; BKG-08 (all actions)  
Out of scope: stock items and products (US-034-b); supplier items (US-034-c); other requests and external payments (US-034-d)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a kosha priced 10 at the Souq branch, when the user changes the unit price to 15 and adds it, then the line shows 15 with the tag «سعر معدّل» and the catalogue price stays 10. (BKG-08, BR-034)  
AC-2. Given the kosha «الذهبية» is in another confirmed booking from 7 to 11 pm, when it is added to a booking from 9 pm to midnight, then W-101 shows and the line can still be added. (BKG-03, BR-036)  
AC-3. Given lines already in the booking, when the user chooses a package, then C-101 asks before the package and its lines are added. (BKG-03 #7, BR-013)  
AC-4. Given a final price that differs from the suggested price, when the user taps «اعتماد السعر المقترح», then the final price equals the suggested price and follows it again. (BKG-03 #18, BR-034)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Build the BKG-08 window frame once (title by line type, warnings area, «إضافة», «حفظ», «حذف البند», «إلغاء»/«×» with C-001) and the fields for service and kosha only (fields 1–7). Fields 8–9 (product) come in US-034-b, fields 10–14 and «+ مورد جديد» in US-034-c, and fields 15–17 in US-034-d, even though the scope says «BKG-08 (all actions)».
- [تعديل مراجعة] Also build the «السعر النهائي» field (field 15): it equals the suggested price and follows it until edited by hand; under it show the difference text «أقل من المقترح بـ {س} د.أ» or «أعلى من المقترح بـ {س} د.أ»; E-003. Store a flag saying whether the final price was edited by hand. The suggested price excludes team amounts and external payments (A-36).
- [تعديل مراجعة] AC-3 (C-101): add the package lines without deleting existing lines, as the C-101 text and the prototype do («إضافة الباقة» / «تراجع»). BKG-03 #7 also mentions a «استبدال» choice; do not build it and report the difference.
- [تعديل مراجعة] Also build the package rules: the package is one line at its branch price, with its contents under it tagged «ضمن الباقة» at price 0 (editable) and their quantities (A-47); inactive package items are not added (W-651); the package note is copied to the booking; «إزالة الباقة» (#8) and line delete (#17) ask C-104.
- [تعديل مراجعة] Also build C-117 on BKG-03 field 1: changing the branch after lines exist asks C-117, then re-prices every catalogue line at the new branch price and removes the «سعر معدّل» tag; package lines keep their price (prototype behaviour, A-45).
- [تعديل مراجعة] Kosha options: build the option lists from the kosha's own option groups, in their order, and store the choice as text with the group name (as the corrected prototype does). Do not hard-code the three lists «الثيمة، الألوان، الورد». A kosha's quantity is always 1.
- [تعديل مراجعة] AC-2 (W-101): build the conflict check as one shared service, reused by US-034-b, US-040 and US-046. It counts only confirmed bookings and postponed bookings with a date, never drafts (A-24). It uses overlapping times (existing start < new end and existing end > new start), shows the conflicting booking number, and never blocks. No check on people (BR-035). Confirmed bookings cannot be made in the interface until US-036, so create them with a factory in the test.
- [تعديل مراجعة] Changes to item prices and to the final price are written to the audit log when the form is saved (BR-034; FSD BKG-03 audit).
- [تعديل مراجعة] Line prices are snapshotted on the booking line in fils. Later catalogue price changes must not change saved lines.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-011** سعر مستقل لكل عنصر في كل فرع
- **BR-012** الكوشة قطعة واحدة بخيارات (ثيمة، ألوان، ورد) تُختار عند الحجز
- **BR-013** الباقة تملأ الحجز بمحتواها، ويبقى كل شيء قابلاً للتعديل
- **BR-034** كل بند يُضاف للحجز (خدمة، كوشة، غرض من المخزون أو المخزون الخارجي، منتج، مبلغ…
- **BR-036** الغرض أو الكوشة المحجوزة في الوقت نفسه في حجز آخر: تحذير دون منع

Workflow (Workflow Document v1.3): WF-10  
Data (ERD v0.1 tables): booking_items, price_entries  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-03 #7 اختيار باقة: C-101
- [ ] BKG-03 #8 «إزالة الباقة»: C-104
- [ ] BKG-03 #17 «حذف» على سطر بند: C-104
- [ ] BKG-08 #1 «إضافة»: E-003, E-004, E-008, E-109, E-106
- [ ] BKG-08 #3 «حذف البند»: C-104
- [ ] BKG-08 #5 «+ مورد جديد»: S-001
- [ ] BKG-08 field 4 الكمية: E-008, E-109
- [ ] BKG-08 field 5 سعر الوحدة: E-004
- [ ] BKG-08 field 9 موعد التسليم: E-005
- [ ] BKG-08 field 12 تكلفة الوحدة: E-004
- [ ] BKG-08 field 13 موعد الاستلام من المورد: E-005, E-006
- [ ] BKG-08 field 14 موعد الإرجاع للمورد: E-106
- [ ] BKG-08 field 16 المبلغ: E-004, E-003
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-104 | حذف «{الاسم}» من الحجز؟ \[حذف\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-106 | موعد الإرجاع يجب أن يكون بعد موعد الاستلام. |
| E-109 | الكمية المطلوبة من «{المنتج}» أكبر من المتوفر ({المتوفر}). |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-001 | تم الحفظ. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #7, #8, #9, #10, #16, #17, #18 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 7 | اختيار باقة | الحقل 12 | SA، AD، EM | دائماً | يضيف الباقة وبنودها | C-101 إن وُجدت بنود: «إضافة» تُبقي الحالية، «استبدال» تحذفها | — | — | تحديث البنود والمقترح |
| 8 | «إزالة الباقة» | سطر الباقة | SA، AD، EM | توجد باقة | يحذف سطر الباقة وكل بنودها «ضمن الباقة» | C-104 | — | — | تحديث المقترح |
| 9 | «+ خدمة» | مجموعة الخدمات | SA، AD، EM | دائماً | يفتح BKG-08 بنوع «خدمة» | — | — | — | سطر جديد |
| 10 | «+ كوشة» | مجموعة الكوشة | SA، AD، EM | دائماً | يفتح BKG-08 بنوع «كوشة» | — | — | — | سطر جديد |
| 16 | «تعديل» على سطر بند | السطر | SA، AD، EM | دائماً | يفتح BKG-08 بوضع التعديل | — | — | — | تحديث السطر |
| 17 | «حذف» على سطر بند | السطر | SA، AD، EM | دائماً | يزيل السطر من النموذج، ويُطبَّق عند الحفظ | C-104 | — | — | تحديث المقترح |
| 18 | «اعتماد السعر المقترح» | تحت السعر النهائي | SA، AD، EM | النهائي يختلف عن المقترح | يجعل النهائي مساوياً للمقترح ويعود ليتبعه | — | — | — | — |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

#### BKG-08 · إضافة بند أو تعديله

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة (من الأسفل على الهاتف).

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: إضافة بند للحجز بسعر الفرع مع إمكانية تعديله لهذا الحجز فقط (BR-034).

- الدخول من: أزرار «+ …» و«تعديل» على البنود في BKG-03 وBKG-05 وBKG-06.

- الخروج إلى: النموذج نفسه، والبند يظهر في القائمة (ويُحفظ مع حفظ النموذج).

**التخطيط:** العنوان حسب النوع (مثل «إضافة كوشة»)، الحقول الخاصة بالنوع، منطقة التحذيرات، الأزرار.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع البند · line_type | للقراءة | — | — | — | حسب الزر | — | لا أحد | خدمة، كوشة، غرض، مخزون خارجي، منتج، طلب آخر، مدفوع خارجي |
| 2 | العنصر · item_id | قائمة بحث (صورة مصغرة، الاسم، السعر في الفرع، المتوفر للأغراض والمنتجات الجاهزة) | نعم (خدمة، كوشة، غرض، منتج) | عنصر نشط | E-001 | فارغ | الكتالوج (6.9) والمخزون (6.7) | SA، AD، EM | — |
| 3 | خيارات الكوشة: الثيمة، الألوان، الورد · kosha_options | ثلاث قوائم | لا | من خيارات الكوشة | — | فارغ | CAT-04 | SA، AD، EM | للكوشة فقط (BR-012) |
| 4 | الكمية · qty | عدد صحيح | نعم | 1 فأكثر؛ المنتج الجاهز لا يتجاوز المتوفر | E-008، E-109 | 1 | — | SA، AD، EM | الكوشة كميتها 1 دائماً. لا يظهر للطلب الآخر والمدفوع الخارجي |
| 5 | سعر الوحدة · unit_price | CMP-07 | نعم | صفر فأكثر | E-001، E-004 | سعر العنصر في فرع الحجز | أسعار الفروع | SA، AD، EM | تعديله يضع على البند وسم «سعر معدّل» ولا يغيّر الكتالوج (BR-034) |
| 6 | الإجمالي | محسوب للقراءة | — | — | — | الكمية × سعر الوحدة | — | — | — |
| 7 | ملاحظة البند · line_note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | مثل وقت الخدمة داخل الحفل |
| 8 | نوع المنتج | للقراءة | — | — | — | من بطاقة المنتج: جاهز أو حسب الطلب | INV-04 | — | للمنتج فقط |
| 9 | موعد التسليم · due_date | تاريخ | نعم للمنتج حسب الطلب | تاريخ صالح | E-001، E-005 | تاريخ الحجز | — | SA، AD، EM | BR-066 |
| 10 | المورد · supplier_id | بحث الموردين مع «+ مورد جديد» | نعم (مخزون خارجي) | مورد نشط | E-001 | فارغ | SUP | SA، AD، EM | «+ مورد جديد» يفتح SUP-02 بالاسم والرقم فقط ويعود بالمورد محدداً |
| 11 | اسم الغرض · external_item_name | نص (100) | نعم (مخزون خارجي) | — | E-001، E-009 | فارغ | اقتراحات من أسماء المخزون الخارجي السابقة للمورد | SA، AD، EM | BR-068 |
| 12 | تكلفة الوحدة · unit_cost | CMP-07 | نعم (مخزون خارجي) | صفر فأكثر | E-001، E-004 | فارغ | — | SA، AD، EM | تُنشئ مستحقاً للمورد عند التأكيد، ولا تظهر في العقد (BR-071) |
| 13 | موعد الاستلام من المورد · supplier_pickup_at | تاريخ ووقت | لا | صالح | E-005، E-006 | فارغ | — | SA، AD، EM | — |
| 14 | موعد الإرجاع للمورد · supplier_return_at | تاريخ ووقت | لا | بعد موعد الاستلام | E-106 | فارغ | — | SA، AD، EM | — |
| 15 | الاسم · name | نص (100) | نعم (طلب آخر، مدفوع خارجي) | — | E-001، E-009 | فارغ | — | SA، AD، EM | مثل «أجرة نقل» أو «رسوم تعديل» (BR-085) |
| 16 | المبلغ · amount | CMP-07 | نعم (طلب آخر، مدفوع خارجي) | الطلب الآخر صفر فأكثر؛ المدفوع الخارجي أكبر من صفر | E-001، E-004، E-003 | فارغ | — | SA، AD، EM | الطلب الآخر يدخل في المقترح؛ المدفوع الخارجي تكلفة تظهر في FIN-02 (BR-083) |
| 17 | الجهة المستفيدة · payee | نص (100) | لا | — | E-009 | فارغ | — | SA، AD، EM | للمدفوع الخارجي فقط |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إضافة» | أسفل النافذة | SA، AD، EM | وضع الإضافة | يتحقق من الحقول ثم يضيف البند للنموذج ويغلق | — | — | E-001، E-003، E-004، E-008، E-109، E-106 | سطر جديد، وتحديث المقترح |
| 2 | «حفظ» | أسفل النافذة | SA، AD، EM | وضع التعديل | يتحقق ويحدّث السطر ويغلق | — | — | مثل الزر 1 | تحديث السطر والمقترح |
| 3 | «حذف البند» | أسفل النافذة | SA، AD، EM | وضع التعديل | يزيل السطر من النموذج ويغلق | C-104 | — | — | تحديث المقترح |
| 4 | «إلغاء» و«×» | أسفل النافذة وأعلاها | SA، AD، EM | دائماً | يغلق دون تغيير | C-001 إن وُجدت تغييرات | — | — | لا تغيير |
| 5 | «+ مورد جديد» | داخل الحقل 10 | SA، AD، EM | مخزون خارجي | يفتح SUP-02 المختصرة | — | S-001 | أخطاء SUP-02 | المورد محدد في الحقل |

**التحذيرات داخل النافذة:** عند اختيار كوشة أو غرض من المخزون مع كميته يفحص النظام الحجوزات المؤكدة والمؤجلة ذات الموعد المتقاطع (للمناسبة من البداية إلى النهاية، وللتأجير من الاستلام إلى الإرجاع)، وإن تجاوزت الكمية المحجوزة مع هذه الكمية المتوفر يظهر W-101 باللون البرتقالي مع رقم الحجز المتعارض، ويبقى زر «إضافة» مفعّلاً (BR-036).

**الحالات:** التحميل والخطأ حسب CMP-04. لا عناصر في الكتالوج لهذا النوع: «لا توجد عناصر نشطة من هذا النوع.».

**قواعد العمل:** BR-034، BR-036، BR-012، BR-066، BR-068، BR-083، BR-085. المنتج الجاهز في حجز مناسبة ينقص من المخزون عند تأكيد الحجز \[ASSUMPTION A-51\]. **الإشعارات:** لا توجد. **سجل التدقيق:** يُسجَّل عند حفظ النموذج (BKG-03).

**معايير القبول**

1. بافتراض كوشة سعرها في فرع السوق 10، عندما تغيّر الموظفة سعر الوحدة إلى 15 وتضيفها، فإن البند يظهر بـ 15 ووسم «سعر معدّل»، وسعر الكتالوج يبقى 10.

2. بافتراض مدفوع خارجي «إضاءة» بـ 40، عندما يُضاف، فإن السعر المقترح لا يتغير وينقص الربح 40.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
- BKG-08 «إضافة خدمة» (window)
  - Fields and filters: نوع البند · العنصر · الكمية · سعر الوحدة · ملاحظة البند
  - Buttons: إغلاق · زفة نسائية 120 د.أ · طبالة 40 د.أ · رسم حنة للعروس 35 د.أ · تصوير 150 د.أ · دي جي 120 د.أ · فقرة دبكة 90 د.أ · تزيين المدخل 60 د.أ · إضافة · إلغاء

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

## US-034-b · Add own stock items and products to a booking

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
US-034-b · Add own stock items and products to a booking  
Epic: EP06 Bookings · Priority: Must · Execution order: 27 of 99  
As a staff member (EM), I want to add rental items and products from our stock to a booking, so that the warehouse prepares the right items and stock stays correct.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-034-a Add catalogue lines (package, service, kosha) with editable prices
- US-026 Manage items and their locations
- US-027 Manage ready products

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-03 actions #11, #13; BKG-08 (referenced, no actions)  
Out of scope: catalogue lines (US-034-a)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 10 chairs with 8 booked in an overlapping period, when the user adds 5, then W-101 shows and the user can continue. (BKG-05, BR-036)  
AC-2. Given a ready product with 3 in stock, when the user enters a quantity of 5, then E-109 shows. (BKG-06, BR-066)  
AC-3. Given a made-to-order product with no delivery date, when the user tries to add it, then E-001 shows under the delivery date in BKG-08. (BKG-06, A-43)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] The criteria cite BKG-05 and BKG-06 (rental and sale forms), which are built later in US-046 and US-047. Here, test all three criteria in the event form (BKG-03) through BKG-08. US-046 AC-3 and US-047 AC-1 repeat them for their own forms and must reuse the same code.
- [تعديل مراجعة] AC-1: reuse the conflict service from US-034-a for stock items (time overlap with confirmed and dated postponed bookings, available quantity of the item).
- [تعديل مراجعة] Build BKG-08 fields 8 (product type, read-only) and 9 (delivery date, required for made-to-order). The delivery date defaults to today + the product's lead days when set (A-72), else to the booking date.
- [تعديل مراجعة] A ready product in an event booking is taken out of stock only when the booking is confirmed (A-51), not when the line is added. Do not change stock here; US-036 does it. E-109 checks the available quantity at the time the line is added.
- [تعديل مراجعة] Inactive items and products are not offered.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-034** كل بند يُضاف للحجز (خدمة، كوشة، غرض من المخزون أو المخزون الخارجي، منتج، مبلغ…
- **BR-036** الغرض أو الكوشة المحجوزة في الوقت نفسه في حجز آخر: تحذير دون منع
- **BR-060** مستودع رئيسي واحد، ولكل غرض أو منتج موقع: فرع السوق، فرع المول، المستودع.…
- **BR-066** المنتجات الجاهزة تنقص كمياتها عند البيع، والمنتجات حسب الطلب تمر بحالات:…

Workflow (Workflow Document v1.3): WF-10, WF-12, WF-13  
Data (ERD v0.1 tables): booking_items, inventory_items, products  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-43 | كمية المنتج الجاهز لا تتجاوز المتوفر، والمنتج حسب الطلب له موعد تسليم إلزامي. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-104 | حذف «{الاسم}» من الحجز؟ \[حذف\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-106 | موعد الإرجاع يجب أن يكون بعد موعد الاستلام. |
| E-109 | الكمية المطلوبة من «{المنتج}» أكبر من المتوفر ({المتوفر}). |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-001 | تم الحفظ. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| inventory_items | أغراض التأجير | name_ar، name_en، location (فرع أو warehouse)، quantity، notes، is_active، إعدادات الموقع | branch_prices، inventory_movements |
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #11, #13 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 11 | «+ غرض من المخزون» | مجموعة الأغراض | SA، AD، EM | دائماً | يفتح BKG-08 بنوع «غرض» | — | — | — | سطر جديد |
| 13 | «+ منتج» | مجموعة المنتجات | SA، AD، EM | دائماً | يفتح BKG-08 بنوع «منتج» | — | — | — | سطر جديد |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

(Referenced: the actions of BKG-08 belong to other stories; the specification is given for context.)

#### BKG-08 · إضافة بند أو تعديله

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة (من الأسفل على الهاتف).

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: إضافة بند للحجز بسعر الفرع مع إمكانية تعديله لهذا الحجز فقط (BR-034).

- الدخول من: أزرار «+ …» و«تعديل» على البنود في BKG-03 وBKG-05 وBKG-06.

- الخروج إلى: النموذج نفسه، والبند يظهر في القائمة (ويُحفظ مع حفظ النموذج).

**التخطيط:** العنوان حسب النوع (مثل «إضافة كوشة»)، الحقول الخاصة بالنوع، منطقة التحذيرات، الأزرار.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع البند · line_type | للقراءة | — | — | — | حسب الزر | — | لا أحد | خدمة، كوشة، غرض، مخزون خارجي، منتج، طلب آخر، مدفوع خارجي |
| 2 | العنصر · item_id | قائمة بحث (صورة مصغرة، الاسم، السعر في الفرع، المتوفر للأغراض والمنتجات الجاهزة) | نعم (خدمة، كوشة، غرض، منتج) | عنصر نشط | E-001 | فارغ | الكتالوج (6.9) والمخزون (6.7) | SA، AD، EM | — |
| 3 | خيارات الكوشة: الثيمة، الألوان، الورد · kosha_options | ثلاث قوائم | لا | من خيارات الكوشة | — | فارغ | CAT-04 | SA، AD، EM | للكوشة فقط (BR-012) |
| 4 | الكمية · qty | عدد صحيح | نعم | 1 فأكثر؛ المنتج الجاهز لا يتجاوز المتوفر | E-008، E-109 | 1 | — | SA، AD، EM | الكوشة كميتها 1 دائماً. لا يظهر للطلب الآخر والمدفوع الخارجي |
| 5 | سعر الوحدة · unit_price | CMP-07 | نعم | صفر فأكثر | E-001، E-004 | سعر العنصر في فرع الحجز | أسعار الفروع | SA، AD، EM | تعديله يضع على البند وسم «سعر معدّل» ولا يغيّر الكتالوج (BR-034) |
| 6 | الإجمالي | محسوب للقراءة | — | — | — | الكمية × سعر الوحدة | — | — | — |
| 7 | ملاحظة البند · line_note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | مثل وقت الخدمة داخل الحفل |
| 8 | نوع المنتج | للقراءة | — | — | — | من بطاقة المنتج: جاهز أو حسب الطلب | INV-04 | — | للمنتج فقط |
| 9 | موعد التسليم · due_date | تاريخ | نعم للمنتج حسب الطلب | تاريخ صالح | E-001، E-005 | تاريخ الحجز | — | SA، AD، EM | BR-066 |
| 10 | المورد · supplier_id | بحث الموردين مع «+ مورد جديد» | نعم (مخزون خارجي) | مورد نشط | E-001 | فارغ | SUP | SA، AD، EM | «+ مورد جديد» يفتح SUP-02 بالاسم والرقم فقط ويعود بالمورد محدداً |
| 11 | اسم الغرض · external_item_name | نص (100) | نعم (مخزون خارجي) | — | E-001، E-009 | فارغ | اقتراحات من أسماء المخزون الخارجي السابقة للمورد | SA، AD، EM | BR-068 |
| 12 | تكلفة الوحدة · unit_cost | CMP-07 | نعم (مخزون خارجي) | صفر فأكثر | E-001، E-004 | فارغ | — | SA، AD، EM | تُنشئ مستحقاً للمورد عند التأكيد، ولا تظهر في العقد (BR-071) |
| 13 | موعد الاستلام من المورد · supplier_pickup_at | تاريخ ووقت | لا | صالح | E-005، E-006 | فارغ | — | SA، AD، EM | — |
| 14 | موعد الإرجاع للمورد · supplier_return_at | تاريخ ووقت | لا | بعد موعد الاستلام | E-106 | فارغ | — | SA، AD، EM | — |
| 15 | الاسم · name | نص (100) | نعم (طلب آخر، مدفوع خارجي) | — | E-001، E-009 | فارغ | — | SA، AD، EM | مثل «أجرة نقل» أو «رسوم تعديل» (BR-085) |
| 16 | المبلغ · amount | CMP-07 | نعم (طلب آخر، مدفوع خارجي) | الطلب الآخر صفر فأكثر؛ المدفوع الخارجي أكبر من صفر | E-001، E-004، E-003 | فارغ | — | SA، AD، EM | الطلب الآخر يدخل في المقترح؛ المدفوع الخارجي تكلفة تظهر في FIN-02 (BR-083) |
| 17 | الجهة المستفيدة · payee | نص (100) | لا | — | E-009 | فارغ | — | SA، AD، EM | للمدفوع الخارجي فقط |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إضافة» | أسفل النافذة | SA، AD، EM | وضع الإضافة | يتحقق من الحقول ثم يضيف البند للنموذج ويغلق | — | — | E-001، E-003، E-004، E-008، E-109، E-106 | سطر جديد، وتحديث المقترح |
| 2 | «حفظ» | أسفل النافذة | SA، AD، EM | وضع التعديل | يتحقق ويحدّث السطر ويغلق | — | — | مثل الزر 1 | تحديث السطر والمقترح |
| 3 | «حذف البند» | أسفل النافذة | SA، AD، EM | وضع التعديل | يزيل السطر من النموذج ويغلق | C-104 | — | — | تحديث المقترح |
| 4 | «إلغاء» و«×» | أسفل النافذة وأعلاها | SA، AD، EM | دائماً | يغلق دون تغيير | C-001 إن وُجدت تغييرات | — | — | لا تغيير |
| 5 | «+ مورد جديد» | داخل الحقل 10 | SA، AD، EM | مخزون خارجي | يفتح SUP-02 المختصرة | — | S-001 | أخطاء SUP-02 | المورد محدد في الحقل |

**التحذيرات داخل النافذة:** عند اختيار كوشة أو غرض من المخزون مع كميته يفحص النظام الحجوزات المؤكدة والمؤجلة ذات الموعد المتقاطع (للمناسبة من البداية إلى النهاية، وللتأجير من الاستلام إلى الإرجاع)، وإن تجاوزت الكمية المحجوزة مع هذه الكمية المتوفر يظهر W-101 باللون البرتقالي مع رقم الحجز المتعارض، ويبقى زر «إضافة» مفعّلاً (BR-036).

**الحالات:** التحميل والخطأ حسب CMP-04. لا عناصر في الكتالوج لهذا النوع: «لا توجد عناصر نشطة من هذا النوع.».

**قواعد العمل:** BR-034، BR-036، BR-012، BR-066، BR-068، BR-083، BR-085. المنتج الجاهز في حجز مناسبة ينقص من المخزون عند تأكيد الحجز \[ASSUMPTION A-51\]. **الإشعارات:** لا توجد. **سجل التدقيق:** يُسجَّل عند حفظ النموذج (BKG-03).

**معايير القبول**

1. بافتراض كوشة سعرها في فرع السوق 10، عندما تغيّر الموظفة سعر الوحدة إلى 15 وتضيفها، فإن البند يظهر بـ 15 ووسم «سعر معدّل»، وسعر الكتالوج يبقى 10.

2. بافتراض مدفوع خارجي «إضاءة» بـ 40، عندما يُضاف، فإن السعر المقترح لا يتغير وينقص الربح 40.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
- BKG-08 «إضافة خدمة» (window)
  - Fields and filters: نوع البند · العنصر · الكمية · سعر الوحدة · ملاحظة البند
  - Buttons: إغلاق · زفة نسائية 120 د.أ · طبالة 40 د.أ · رسم حنة للعروس 35 د.أ · تصوير 150 د.أ · دي جي 120 د.أ · فقرة دبكة 90 د.أ · تزيين المدخل 60 د.أ · إضافة · إلغاء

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

## US-034-c · Add supplier items to a booking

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
US-034-c · Add supplier items to a booking  
Epic: EP06 Bookings · Priority: Must · Execution order: 28 of 99  
As a staff member (EM), I want to add items rented from a supplier to a booking with their cost, customer price and dates, so that supplier stock is ordered for the event and its cost is owed to the supplier.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-034-a Add catalogue lines (package, service, kosha) with editable prices
- US-031 Manage suppliers

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-03 actions #12; BKG-08 (referenced, no actions)  
Out of scope: tracking received and returned (US-028)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a supplier item with supplier, cost, customer price and dates, when the booking is saved, then the line shows with status «مطلوب» and its cost is not in the customer's contract. (BR-068, BR-071)  
AC-2. Given a confirmed booking, when a supplier item is added, then the supplier receives N-10 and a cost payable is created. (WF-34, BR-127, BR-091)  
AC-3. Given an inactive supplier, when the user picks a supplier for the line, then he is not offered. (A-58)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-2 needs a confirmed booking, which comes in US-036, and adding a line to a confirmed booking is an edit (US-087). Move AC-2 out of this story: «N-10 and the supplier payable on confirmation» goes to US-036 (already in its AC-3), and «N-10 when a supplier item is added to a confirmed booking» goes to US-087. Here, test only that the line is saved with its cost, and that no message or payable is created for a draft (A-25).
- [تعديل مراجعة] AC-1: the contract (DOC-01) is built in US-052. Here, test that the unit cost is not in the suggested price or in any customer total; the contract check belongs to US-052.
- [تعديل مراجعة] Build BKG-08 fields 10–14 and «+ مورد جديد» (opens the short SUP-02 and returns with the supplier selected). The customer unit price starts empty and is required, because a supplier item has no catalogue price (prototype behaviour). Item-name suggestions come from earlier external items of the same supplier. E-106 when the return to the supplier is before the pickup.
- [تعديل مراجعة] New lines get status «مطلوب» and supplier confirmation «غير مؤكد». Marking them received or returned (BKG-07 #25) and marking the supplier confirmed (#26) are not part of this story.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-068** المخزون الخارجي: أغراض تُستأجر من مورد لحجز معين، لكل منها: المورد، الكمية،…
- **BR-071** العقد لا يُظهر التكاليف ولا مستحقات الفري لانسرز، لأن الزبون يحتفظ بنسخة منه
- **BR-091** صفحة المدفوعات: كل مبلغ مستحق على حجز (فري لانسر، مدفوعات خارجية، مخزون…
- **BR-127** رسالة تلقائية للمورد عند تأكيد حجز فيه أغراض من المخزون الخارجي (الصنف،…

Workflow (Workflow Document v1.3): WF-34, WF-74  
Data (ERD v0.1 tables): booking_items, suppliers, payables  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-58 | العنصر المعطّل في القوائم المرجعية لا يُختار مجدداً ويبقى في السجلات السابقة. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-104 | حذف «{الاسم}» من الحجز؟ \[حذف\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-106 | موعد الإرجاع يجب أن يكون بعد موعد الاستلام. |
| E-109 | الكمية المطلوبة من «{المنتج}» أكبر من المتوفر ({المتوفر}). |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-001 | تم الحفظ. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| suppliers | الموردون | name، supplies، phone، whatsapp، notes، is_active | purchases، payables |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #12 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 12 | «+ غرض من مورد» | مجموعة المخزون الخارجي | SA، AD، EM | دائماً | يفتح BKG-08 بنوع «مخزون خارجي» | — | — | — | سطر جديد |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

(Referenced: the actions of BKG-08 belong to other stories; the specification is given for context.)

#### BKG-08 · إضافة بند أو تعديله

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة (من الأسفل على الهاتف).

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: إضافة بند للحجز بسعر الفرع مع إمكانية تعديله لهذا الحجز فقط (BR-034).

- الدخول من: أزرار «+ …» و«تعديل» على البنود في BKG-03 وBKG-05 وBKG-06.

- الخروج إلى: النموذج نفسه، والبند يظهر في القائمة (ويُحفظ مع حفظ النموذج).

**التخطيط:** العنوان حسب النوع (مثل «إضافة كوشة»)، الحقول الخاصة بالنوع، منطقة التحذيرات، الأزرار.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع البند · line_type | للقراءة | — | — | — | حسب الزر | — | لا أحد | خدمة، كوشة، غرض، مخزون خارجي، منتج، طلب آخر، مدفوع خارجي |
| 2 | العنصر · item_id | قائمة بحث (صورة مصغرة، الاسم، السعر في الفرع، المتوفر للأغراض والمنتجات الجاهزة) | نعم (خدمة، كوشة، غرض، منتج) | عنصر نشط | E-001 | فارغ | الكتالوج (6.9) والمخزون (6.7) | SA، AD، EM | — |
| 3 | خيارات الكوشة: الثيمة، الألوان، الورد · kosha_options | ثلاث قوائم | لا | من خيارات الكوشة | — | فارغ | CAT-04 | SA، AD، EM | للكوشة فقط (BR-012) |
| 4 | الكمية · qty | عدد صحيح | نعم | 1 فأكثر؛ المنتج الجاهز لا يتجاوز المتوفر | E-008، E-109 | 1 | — | SA، AD، EM | الكوشة كميتها 1 دائماً. لا يظهر للطلب الآخر والمدفوع الخارجي |
| 5 | سعر الوحدة · unit_price | CMP-07 | نعم | صفر فأكثر | E-001، E-004 | سعر العنصر في فرع الحجز | أسعار الفروع | SA، AD، EM | تعديله يضع على البند وسم «سعر معدّل» ولا يغيّر الكتالوج (BR-034) |
| 6 | الإجمالي | محسوب للقراءة | — | — | — | الكمية × سعر الوحدة | — | — | — |
| 7 | ملاحظة البند · line_note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | مثل وقت الخدمة داخل الحفل |
| 8 | نوع المنتج | للقراءة | — | — | — | من بطاقة المنتج: جاهز أو حسب الطلب | INV-04 | — | للمنتج فقط |
| 9 | موعد التسليم · due_date | تاريخ | نعم للمنتج حسب الطلب | تاريخ صالح | E-001، E-005 | تاريخ الحجز | — | SA، AD، EM | BR-066 |
| 10 | المورد · supplier_id | بحث الموردين مع «+ مورد جديد» | نعم (مخزون خارجي) | مورد نشط | E-001 | فارغ | SUP | SA، AD، EM | «+ مورد جديد» يفتح SUP-02 بالاسم والرقم فقط ويعود بالمورد محدداً |
| 11 | اسم الغرض · external_item_name | نص (100) | نعم (مخزون خارجي) | — | E-001، E-009 | فارغ | اقتراحات من أسماء المخزون الخارجي السابقة للمورد | SA، AD، EM | BR-068 |
| 12 | تكلفة الوحدة · unit_cost | CMP-07 | نعم (مخزون خارجي) | صفر فأكثر | E-001، E-004 | فارغ | — | SA، AD، EM | تُنشئ مستحقاً للمورد عند التأكيد، ولا تظهر في العقد (BR-071) |
| 13 | موعد الاستلام من المورد · supplier_pickup_at | تاريخ ووقت | لا | صالح | E-005، E-006 | فارغ | — | SA، AD، EM | — |
| 14 | موعد الإرجاع للمورد · supplier_return_at | تاريخ ووقت | لا | بعد موعد الاستلام | E-106 | فارغ | — | SA، AD، EM | — |
| 15 | الاسم · name | نص (100) | نعم (طلب آخر، مدفوع خارجي) | — | E-001، E-009 | فارغ | — | SA، AD، EM | مثل «أجرة نقل» أو «رسوم تعديل» (BR-085) |
| 16 | المبلغ · amount | CMP-07 | نعم (طلب آخر، مدفوع خارجي) | الطلب الآخر صفر فأكثر؛ المدفوع الخارجي أكبر من صفر | E-001، E-004، E-003 | فارغ | — | SA، AD، EM | الطلب الآخر يدخل في المقترح؛ المدفوع الخارجي تكلفة تظهر في FIN-02 (BR-083) |
| 17 | الجهة المستفيدة · payee | نص (100) | لا | — | E-009 | فارغ | — | SA، AD، EM | للمدفوع الخارجي فقط |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إضافة» | أسفل النافذة | SA، AD، EM | وضع الإضافة | يتحقق من الحقول ثم يضيف البند للنموذج ويغلق | — | — | E-001، E-003، E-004، E-008، E-109، E-106 | سطر جديد، وتحديث المقترح |
| 2 | «حفظ» | أسفل النافذة | SA، AD، EM | وضع التعديل | يتحقق ويحدّث السطر ويغلق | — | — | مثل الزر 1 | تحديث السطر والمقترح |
| 3 | «حذف البند» | أسفل النافذة | SA، AD، EM | وضع التعديل | يزيل السطر من النموذج ويغلق | C-104 | — | — | تحديث المقترح |
| 4 | «إلغاء» و«×» | أسفل النافذة وأعلاها | SA، AD، EM | دائماً | يغلق دون تغيير | C-001 إن وُجدت تغييرات | — | — | لا تغيير |
| 5 | «+ مورد جديد» | داخل الحقل 10 | SA، AD، EM | مخزون خارجي | يفتح SUP-02 المختصرة | — | S-001 | أخطاء SUP-02 | المورد محدد في الحقل |

**التحذيرات داخل النافذة:** عند اختيار كوشة أو غرض من المخزون مع كميته يفحص النظام الحجوزات المؤكدة والمؤجلة ذات الموعد المتقاطع (للمناسبة من البداية إلى النهاية، وللتأجير من الاستلام إلى الإرجاع)، وإن تجاوزت الكمية المحجوزة مع هذه الكمية المتوفر يظهر W-101 باللون البرتقالي مع رقم الحجز المتعارض، ويبقى زر «إضافة» مفعّلاً (BR-036).

**الحالات:** التحميل والخطأ حسب CMP-04. لا عناصر في الكتالوج لهذا النوع: «لا توجد عناصر نشطة من هذا النوع.».

**قواعد العمل:** BR-034، BR-036، BR-012، BR-066، BR-068، BR-083، BR-085. المنتج الجاهز في حجز مناسبة ينقص من المخزون عند تأكيد الحجز \[ASSUMPTION A-51\]. **الإشعارات:** لا توجد. **سجل التدقيق:** يُسجَّل عند حفظ النموذج (BKG-03).

**معايير القبول**

1. بافتراض كوشة سعرها في فرع السوق 10، عندما تغيّر الموظفة سعر الوحدة إلى 15 وتضيفها، فإن البند يظهر بـ 15 ووسم «سعر معدّل»، وسعر الكتالوج يبقى 10.

2. بافتراض مدفوع خارجي «إضاءة» بـ 40، عندما يُضاف، فإن السعر المقترح لا يتغير وينقص الربح 40.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
- BKG-08 «إضافة خدمة» (window)
  - Fields and filters: نوع البند · العنصر · الكمية · سعر الوحدة · ملاحظة البند
  - Buttons: إغلاق · زفة نسائية 120 د.أ · طبالة 40 د.أ · رسم حنة للعروس 35 د.أ · تصوير 150 د.أ · دي جي 120 د.أ · فقرة دبكة 90 د.أ · تزيين المدخل 60 د.أ · إضافة · إلغاء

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

## US-034-d · Add other requests and external payments to a booking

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
US-034-d · Add other requests and external payments to a booking  
Epic: EP06 Bookings · Priority: Must · Execution order: 29 of 99  
As a staff member (EM), I want to add other customer requests and costs paid outside the business to a booking, so that the suggested price and the booking profit are right.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-034-a Add catalogue lines (package, service, kosha) with editable prices

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-03 actions #14, #15; BKG-08 (referenced, no actions)  
Out of scope: catalogue lines (US-034-a)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an external payment «إضاءة» of 40 JOD, when it is added, then the suggested price does not change and the booking profit drops by 40. (BKG-08, BR-083)  
AC-2. Given an other request with a price, when it is added, then the suggested price grows by that price. (BR-085)  
AC-3. Given an external payment, when it is saved, then a payable for its amount is created. (BR-083, BR-091)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3 is wrong for a draft: payables are created when the booking is confirmed, not when a draft is saved (FSD 6.1.1 confirmation effects; A-25). Move AC-3 to US-036 (payable for each external payment on confirmation). The sale case, where the payable is created on save, is in US-047. Here, test that no payable exists after a draft is saved.
- [تعديل مراجعة] AC-1: profit is shown on BKG-07 (US-048). Build profit as one service (final price + active fines − team payables − external payments − supplier cost − product cost, KPI-03) and test it directly; US-048 displays it.
- [تعديل مراجعة] Build BKG-08 fields 15–17: name (required); amount (an other request may be 0 or more, E-004; an external payment must be more than 0, E-003); payee for external payments only. Quantity is hidden for both types.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-083** المدفوعات الخارجية: قائمة مفتوحة داخل الحجز (اسم + مبلغ) تمثل تكاليف على…
- **BR-084** ربح الحجز = السعر النهائي + الغرامات − (مستحقات الفري لانسرز + المدفوعات… (+ قيمة نقاط الولاء المستبدلة منذ 4.4)
- **BR-085** طلبات أخرى: قائمة مفتوحة داخل الحجز (اسم + سعر) لبنود يدفعها الزبون وليست في…
- **BR-091** صفحة المدفوعات: كل مبلغ مستحق على حجز (فري لانسر، مدفوعات خارجية، مخزون…

Workflow (Workflow Document v1.3): WF-10  
Data (ERD v0.1 tables): booking_items, booking_external_costs, payables  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-104 | حذف «{الاسم}» من الحجز؟ \[حذف\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-106 | موعد الإرجاع يجب أن يكون بعد موعد الاستلام. |
| E-109 | الكمية المطلوبة من «{المنتج}» أكبر من المتوفر ({المتوفر}). |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-001 | تم الحفظ. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| booking_external_payments | المدفوعات الخارجية | booking_id، name، amount_fils، payable_id | bookings، payables |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #14, #15 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 14 | «+ طلب آخر» | مجموعة الطلبات الأخرى | SA، AD، EM | دائماً | يفتح BKG-08 بنوع «طلب آخر» | — | — | — | سطر جديد يدخل في المقترح |
| 15 | «+ مدفوع خارجي» | مجموعة المدفوعات الخارجية | SA، AD، EM | دائماً | يفتح BKG-08 بنوع «مدفوع خارجي» | — | — | — | سطر تكلفة لا يدخل في المقترح |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

(Referenced: the actions of BKG-08 belong to other stories; the specification is given for context.)

#### BKG-08 · إضافة بند أو تعديله

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة (من الأسفل على الهاتف).

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: إضافة بند للحجز بسعر الفرع مع إمكانية تعديله لهذا الحجز فقط (BR-034).

- الدخول من: أزرار «+ …» و«تعديل» على البنود في BKG-03 وBKG-05 وBKG-06.

- الخروج إلى: النموذج نفسه، والبند يظهر في القائمة (ويُحفظ مع حفظ النموذج).

**التخطيط:** العنوان حسب النوع (مثل «إضافة كوشة»)، الحقول الخاصة بالنوع، منطقة التحذيرات، الأزرار.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع البند · line_type | للقراءة | — | — | — | حسب الزر | — | لا أحد | خدمة، كوشة، غرض، مخزون خارجي، منتج، طلب آخر، مدفوع خارجي |
| 2 | العنصر · item_id | قائمة بحث (صورة مصغرة، الاسم، السعر في الفرع، المتوفر للأغراض والمنتجات الجاهزة) | نعم (خدمة، كوشة، غرض، منتج) | عنصر نشط | E-001 | فارغ | الكتالوج (6.9) والمخزون (6.7) | SA، AD، EM | — |
| 3 | خيارات الكوشة: الثيمة، الألوان، الورد · kosha_options | ثلاث قوائم | لا | من خيارات الكوشة | — | فارغ | CAT-04 | SA، AD، EM | للكوشة فقط (BR-012) |
| 4 | الكمية · qty | عدد صحيح | نعم | 1 فأكثر؛ المنتج الجاهز لا يتجاوز المتوفر | E-008، E-109 | 1 | — | SA، AD، EM | الكوشة كميتها 1 دائماً. لا يظهر للطلب الآخر والمدفوع الخارجي |
| 5 | سعر الوحدة · unit_price | CMP-07 | نعم | صفر فأكثر | E-001، E-004 | سعر العنصر في فرع الحجز | أسعار الفروع | SA، AD، EM | تعديله يضع على البند وسم «سعر معدّل» ولا يغيّر الكتالوج (BR-034) |
| 6 | الإجمالي | محسوب للقراءة | — | — | — | الكمية × سعر الوحدة | — | — | — |
| 7 | ملاحظة البند · line_note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | مثل وقت الخدمة داخل الحفل |
| 8 | نوع المنتج | للقراءة | — | — | — | من بطاقة المنتج: جاهز أو حسب الطلب | INV-04 | — | للمنتج فقط |
| 9 | موعد التسليم · due_date | تاريخ | نعم للمنتج حسب الطلب | تاريخ صالح | E-001، E-005 | تاريخ الحجز | — | SA، AD، EM | BR-066 |
| 10 | المورد · supplier_id | بحث الموردين مع «+ مورد جديد» | نعم (مخزون خارجي) | مورد نشط | E-001 | فارغ | SUP | SA، AD، EM | «+ مورد جديد» يفتح SUP-02 بالاسم والرقم فقط ويعود بالمورد محدداً |
| 11 | اسم الغرض · external_item_name | نص (100) | نعم (مخزون خارجي) | — | E-001، E-009 | فارغ | اقتراحات من أسماء المخزون الخارجي السابقة للمورد | SA، AD، EM | BR-068 |
| 12 | تكلفة الوحدة · unit_cost | CMP-07 | نعم (مخزون خارجي) | صفر فأكثر | E-001، E-004 | فارغ | — | SA، AD، EM | تُنشئ مستحقاً للمورد عند التأكيد، ولا تظهر في العقد (BR-071) |
| 13 | موعد الاستلام من المورد · supplier_pickup_at | تاريخ ووقت | لا | صالح | E-005، E-006 | فارغ | — | SA، AD، EM | — |
| 14 | موعد الإرجاع للمورد · supplier_return_at | تاريخ ووقت | لا | بعد موعد الاستلام | E-106 | فارغ | — | SA، AD، EM | — |
| 15 | الاسم · name | نص (100) | نعم (طلب آخر، مدفوع خارجي) | — | E-001، E-009 | فارغ | — | SA، AD، EM | مثل «أجرة نقل» أو «رسوم تعديل» (BR-085) |
| 16 | المبلغ · amount | CMP-07 | نعم (طلب آخر، مدفوع خارجي) | الطلب الآخر صفر فأكثر؛ المدفوع الخارجي أكبر من صفر | E-001، E-004، E-003 | فارغ | — | SA، AD، EM | الطلب الآخر يدخل في المقترح؛ المدفوع الخارجي تكلفة تظهر في FIN-02 (BR-083) |
| 17 | الجهة المستفيدة · payee | نص (100) | لا | — | E-009 | فارغ | — | SA، AD، EM | للمدفوع الخارجي فقط |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إضافة» | أسفل النافذة | SA، AD، EM | وضع الإضافة | يتحقق من الحقول ثم يضيف البند للنموذج ويغلق | — | — | E-001، E-003، E-004، E-008، E-109، E-106 | سطر جديد، وتحديث المقترح |
| 2 | «حفظ» | أسفل النافذة | SA، AD، EM | وضع التعديل | يتحقق ويحدّث السطر ويغلق | — | — | مثل الزر 1 | تحديث السطر والمقترح |
| 3 | «حذف البند» | أسفل النافذة | SA، AD، EM | وضع التعديل | يزيل السطر من النموذج ويغلق | C-104 | — | — | تحديث المقترح |
| 4 | «إلغاء» و«×» | أسفل النافذة وأعلاها | SA، AD، EM | دائماً | يغلق دون تغيير | C-001 إن وُجدت تغييرات | — | — | لا تغيير |
| 5 | «+ مورد جديد» | داخل الحقل 10 | SA، AD، EM | مخزون خارجي | يفتح SUP-02 المختصرة | — | S-001 | أخطاء SUP-02 | المورد محدد في الحقل |

**التحذيرات داخل النافذة:** عند اختيار كوشة أو غرض من المخزون مع كميته يفحص النظام الحجوزات المؤكدة والمؤجلة ذات الموعد المتقاطع (للمناسبة من البداية إلى النهاية، وللتأجير من الاستلام إلى الإرجاع)، وإن تجاوزت الكمية المحجوزة مع هذه الكمية المتوفر يظهر W-101 باللون البرتقالي مع رقم الحجز المتعارض، ويبقى زر «إضافة» مفعّلاً (BR-036).

**الحالات:** التحميل والخطأ حسب CMP-04. لا عناصر في الكتالوج لهذا النوع: «لا توجد عناصر نشطة من هذا النوع.».

**قواعد العمل:** BR-034، BR-036، BR-012، BR-066، BR-068، BR-083، BR-085. المنتج الجاهز في حجز مناسبة ينقص من المخزون عند تأكيد الحجز \[ASSUMPTION A-51\]. **الإشعارات:** لا توجد. **سجل التدقيق:** يُسجَّل عند حفظ النموذج (BKG-03).

**معايير القبول**

1. بافتراض كوشة سعرها في فرع السوق 10، عندما تغيّر الموظفة سعر الوحدة إلى 15 وتضيفها، فإن البند يظهر بـ 15 ووسم «سعر معدّل»، وسعر الكتالوج يبقى 10.

2. بافتراض مدفوع خارجي «إضاءة» بـ 40، عندما يُضاف، فإن السعر المقترح لا يتغير وينقص الربح 40.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
- BKG-08 «إضافة خدمة» (window)
  - Fields and filters: نوع البند · العنصر · الكمية · سعر الوحدة · ملاحظة البند
  - Buttons: إغلاق · زفة نسائية 120 د.أ · طبالة 40 د.أ · رسم حنة للعروس 35 د.أ · تصوير 150 د.أ · دي جي 120 د.أ · فقرة دبكة 90 د.أ · تزيين المدخل 60 د.أ · إضافة · إلغاء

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

## US-035 · Record a customer payment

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
US-035 · Record a customer payment  
Epic: EP06 Bookings · Priority: Must · Execution order: 30 of 99  
As a staff member (EM), I want to record a customer payment with its method and box, so that the booking balance and the branch box stay correct.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-10 (all actions); BKG-07 actions #7, #35, #36  
Out of scope: paying by points (US-084); confirming revenue (US-065)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a remaining balance of 300, when the user enters 350, then E-102 shows with the remaining 300. (BKG-10, BR-086)  
AC-2. Given a remaining balance of 300, when 300 is recorded in cash, then the payment kind is «تكملة», a revenue entry waits for confirmation and the remaining is 0. (BKG-10, BR-090)  
AC-3. Given a draft with no venue, when a payment is recorded, then E-124 shows the name of the missing field and no payment is saved. (BKG-10, BR-032)  
AC-4. Given the Souq box was closed for yesterday, when a payment dated yesterday is recorded to that box, then E-401 shows. (BKG-10, BR-096)  
AC-5. Given a customer credit of 50, when 40 is paid by «رصيد العميل», then her credit becomes 10 and no box total changes. (BKG-10, BR-080, BR-198)  
AC-6. Given a saved payment, when the user taps «طباعة الإيصال» or «إيصال» on its line, then DOC-02 opens for that payment. (BKG-10 #3, BKG-07 #36, BR-072)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-07 (booking page) is built by US-048 and BKG-01 (booking list) by US-049. This story's actions (BKG-07 #7, #35, #36) live on BKG-07. If US-048 is not built yet, open BKG-10 from a temporary route and test it as a Livewire component; wire the buttons when BKG-07 exists.
- [تعديل مراجعة] Confirmed bookings cannot be made in the interface until US-036. Make them with a factory in the tests.
- [تعديل مراجعة] A payment on a draft confirms the booking (BKG-10 #2: E-124 check of the confirmation fields, then C-103). Build the E-124 check, C-103 and the status change to «مؤكد» here, through one shared confirmation action. US-036 adds the confirmation effects to that action (US-036 AC-4).
- [تعديل مراجعة] AC-2: FIN-01 (revenue screen) is built in US-065. Create the revenue entry record with status «بانتظار التأكيد» in its ERD table and assert the record; the screen comes later.
- [تعديل مراجعة] AC-4 (E-401): closing the cash box is built in US-068. Check against the box-closing table from the ERD (create the migration if it does not exist) and insert a closed day in the test.
- [تعديل مراجعة] AC-5: customer credit is created by cancellation (US-041). Use the customer credit ledger table from the ERD and seed a credit of 50 JOD in the test. Whether a credit payment is created Pending (FSD A-104) or Confirmed (prototype) is open decision UC-02. Until the team decides, create it Pending as the FSD says, and say so in the PR.
- [تعديل مراجعة] AC-6: the receipt DOC-02 is built in US-053. «طباعة الإيصال» and «إيصال» open the «قيد البناء» placeholder for that payment's receipt route; test the route and the payment id.
- [تعديل مراجعة] The «نقاط الولاء» method and E-127, E-128 and E-129 belong to US-084 (paying by points). Do not show that method here, and skip those checklist rows.
- [تعديل مراجعة] Also build: payment kind named automatically: «عربون» for the first payment, «تكملة» for the payment that makes the remaining 0, «دفعة» otherwise (A-34); remaining = final price + active fines − payments not cancelled (A-49); «المتبقي كاملاً» button; E-116 for a future date; «المستلم» lists active AD and EM users and defaults to the current user, but for SA it starts empty and must be chosen (prototype behaviour); the window turns into a success state with «طباعة الإيصال» and «إغلاق».
- [تعديل مراجعة] Lock the booking row (SELECT … FOR UPDATE) while checking the remaining amount and saving, so that two payments at the same moment cannot exceed the remaining amount. Keep the 10-second duplicate block from US-089.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-032** حالات الحجز: مسودة (قبل العربون)، مؤكد (بعد العربون)، منتهٍ، مؤجل، ملغى، مع…
- **BR-072** الطباعة أو الحفظ PDF، وإيصال قبض لكل دفعة بالطريقة نفسها
- **BR-080** العربون: دفعة من سعر الحجز، لا تُرد عند الإلغاء وتتحول رصيداً للعميل يستخدمه…
- **BR-086** سجل الدفعات في صفحة الحجز: كل دفعة من الزبون (عربون، دفعة، تكملة) بمبلغها…
- **BR-090** صفحة الإيرادات: كل مبلغ يدخل على حجز (عربون، دفعة أو تكملة، تأمين، غرامة، بيع…
- **BR-094** طرق الدفع: نقداً، كليك، تحويل بنكي. لكل فرع صندوق، وكل حركة تُسجَّل على صندوق…
- **BR-096** تسكير يومي لصندوق كل فرع: ملخص المقبوض والمدفوع حسب طريقة الدفع والصافي،…
- **BR-198** قيمة النقاط المستبدلة خصم يُنقص ربح الحجز، خارج الصناديق، بند مستقل في التقرير المالي

Workflow (Workflow Document v1.3): WF-16, WF-95, WF-65  
Data (ERD v0.1 tables): booking_payments, transactions, customer_credit_ledger, branches  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-02: A payment made with customer credit is created as Confirmed in the prototype. FSD BKG-10 says every payment is created as Pending (A-104). The prototype was not corrected.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-10 #2 «تسجيل»: C-103, S-109, E-003, E-102, E-103, E-116, E-124, E-127, E-128, E-129, E-401
- [ ] BKG-10 field 1 المبلغ: E-003, E-102
- [ ] BKG-10 field 3 طريقة الدفع: E-103, E-127, E-128, E-129
- [ ] BKG-10 field 4 الصندوق: E-401
- [ ] BKG-10 field 5 تاريخ ووقت القبض: E-116, E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-116 | لا يمكن أن يكون التاريخ والوقت في المستقبل. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-124 | أكمل بيانات الحجز الإلزامية قبل تسجيل العربون: {الحقول}. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-109 | تم تسجيل الدفعة {المبلغ} د.أ. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| customer_credit_ledger | دفتر رصيد العميل | customer_id، booking_id، direction (in، out)، amount_fils، payment_id، note | customers، bookings |
| branches | الفروع وصناديقها | name_ar، name_en، address_ar، address_en، phone، whatsapp، map_url، hours_ar، hours_en، sort، is_active | الأسعار والحركات والحجوزات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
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

(Only actions #7, #35, #36 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 7 | «تسجيل دفعة» | شريط الإجراءات | SA، AD، EM | الحالة تسمح والمتبقي أكبر من صفر | يفتح BKG-10 | — | — | — | — |
| 35 | «+ تسجيل دفعة» | الدفعات | SA، AD، EM | كما في الزر 7 | يفتح BKG-10 | — | — | — | — |
| 36 | «إيصال» على دفعة | الدفعات | SA، AD، EM | الدفعة غير ملغاة | يفتح DOC-02 | — | — | — | — |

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
- BKG-10 «تسجيل دفعة — DB-2026-0101» (window)
  - Fields and filters: المبلغ · طريقة الدفع · نقداً · كليك · تحويل بنكي · نقاط الولاء (52 نقطة = 5.200 د.أ) · الصندوق · تاريخ ووقت القبض التاريخ · تاريخ ووقت القبض: الوقت · المستلم · ملاحظة
  - Buttons: إغلاق · المتبقي كاملاً · اختيار التاريخ · تسجيل · إلغاء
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

## US-036 · Confirm an event booking after the deposit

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
US-036 · Confirm an event booking after the deposit  
Epic: EP06 Bookings · Priority: Must · Execution order: 31 of 99  
As a staff member (EM), I want to confirm an event booking by taking a deposit, so that the date is secured and everyone involved is told automatically.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment
- US-010 Maintain general business settings
- US-012 Maintain WhatsApp message templates
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-03 actions #27  
Out of scope: payment window rules (US-035)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given step 1 filled, a final price of 500 and a 100 JOD cash deposit, when the user taps «حفظ وتأكيد» and confirms C-103, then the booking is saved Confirmed with a new number, a «عربون» of 100 shows as «بانتظار التأكيد» in FIN-01 and the remaining is 400. (BKG-03, BR-032, BR-080)  
AC-2. Given no deposit is entered, when the user taps «حفظ وتأكيد», then E-101 shows and nothing is saved. (BKG-03, BR-032)  
AC-3. Given a confirmed booking with a customer number, assigned freelancers, a supplier item and warehouse items, when it is confirmed, then N-01 goes to the customer, N-02 to each freelancer, N-10 to the supplier, N-17 to the warehouse keeper, a payable is due for each freelancer and the creator gets a commission line at the current rate. (WF-10, BR-052, BR-061, BR-127, BR-150)  
AC-4. Given a draft with all fields needed for confirmation, when its first payment is saved in BKG-10, then the booking becomes Confirmed with the same effects. (WF-60, BR-032)  
AC-5. Given a booking with no team yet, when it is confirmed, then confirmation succeeds. (BR-033)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Build this story as two PRs: US-036a «حفظ وتأكيد» with the deposit fields 22–25, C-103, S-102 and the deposit payment (AC-1, AC-2, AC-5); US-036b the confirmation effects in the shared confirmation action, used by «حفظ وتأكيد» and by a draft's first payment in BKG-10 (AC-3, AC-4).
- [تعديل مراجعة] AC-3 needs team assignments, which are built in US-037-a (the next story). Move «N-02 to each freelancer and a payable for each freelancer» to US-037-a (assignments on a draft are sent and their payables are created when the booking is confirmed). Keep in this story: N-01 to the customer, N-10 to suppliers, N-17 and warehouse tasks, supplier-cost and external-payment payables (moved here from US-034-c AC-2 and US-034-d AC-3), and the commission line.
- [تعديل مراجعة] Also covers, moved from US-030 AC-3: a confirmed booking whose customer has no number logs N-01 with status «لم تُرسل — لا يوجد رقم» (A-86); that line cannot be resent.
- [تعديل مراجعة] Commission: create a commission line only for event bookings, and only when the creator is a staff member (EM), at the rate in SET-07 on the confirmation day (FSD 6.1.1; BR-150; KPI-04). No commission for henna, rental or sale bookings, or for a creator who is AD or SA. The commission screens come in US-081; create only the record here.
- [تعديل مراجعة] Warehouse: on confirmation, create one prep task and one return task listing the lines whose items are located in «المستودع» (BR-061), and send N-17 (in-app) to every warehouse user. The task screens are US-054 and US-055; create the records here so that US-040, US-041, US-042 and US-046 can update them.
- [تعديل مراجعة] Also take ready products in an event booking out of stock on confirmation (A-51), with a stock movement in the audit log.
- [تعديل مراجعة] AC-1: FIN-01 is built in US-065. Assert the revenue entry record «عربون» with status «بانتظار التأكيد».
- [تعديل مراجعة] Hide the «نقاط الولاء» method (built in US-084). The security fields (26–28) are added by US-038.
- [تعديل مراجعة] «حفظ وتأكيد» validates every confirmation field (branch, event type, date, start, end, venue, final price, deposit; FSD BKG-03 rule 1). The deposit must not exceed the final price (E-102). Wrap the booking, payment, revenue entry, payables, tasks and commission in one database transaction, and queue the messages only after commit.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-032** حالات الحجز: مسودة (قبل العربون)، مؤكد (بعد العربون)، منتهٍ، مؤجل، ملغى، مع…
- **BR-033** تأكيد الحجز لا يشترط تعيين الفري لانسرز أو السائق أو الموظفات، ويمكن إضافتهم…
- **BR-052** عند إضافته على الحجز تُرسل له تلقائياً وفوراً رسالة واتساب بالتاريخ والوقت…
- **BR-061** عند تأكيد حجز فيه أغراض من «المستودع» تُنشأ مهمة تجهيز لموظف المستودع، فيها…
- **BR-080** العربون: دفعة من سعر الحجز، لا تُرد عند الإلغاء وتتحول رصيداً للعميل يستخدمه…
- **BR-127** رسالة تلقائية للمورد عند تأكيد حجز فيه أغراض من المخزون الخارجي (الصنف،…
- **BR-150** عمولة 2% (قابلة للتعديل من الإعدادات) من السعر النهائي لحجوزات «المناسبة»…

Workflow (Workflow Document v1.3): WF-10, WF-60, WF-79  
Data (ERD v0.1 tables): bookings, booking_payments, transactions, payables, warehouse_tasks, commissions, messages, notifications  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-03 #27 «حفظ وتأكيد»: C-103, S-102, E-021, E-101, E-102, E-103, E-401
- [ ] BKG-03 field 3 العميل: W-109
- [ ] BKG-03 field 4 التاريخ: E-005
- [ ] BKG-03 field 5 وقت البداية: E-006
- [ ] BKG-03 field 6 وقت النهاية: E-006, E-007
- [ ] BKG-03 field 8 رابط الخريطة: E-017
- [ ] BKG-03 field 11 صور مرفقة: E-010, E-013
- [ ] BKG-03 field 13 البنود: W-101
- [ ] BKG-03 field 15 السعر النهائي: E-003
- [ ] BKG-03 field 16 عناصر الحفل: E-014
- [ ] BKG-03 field 22 العربون: E-101, E-003, E-102
- [ ] BKG-03 field 23 طريقة الدفع: E-103, E-127, E-128, E-129
- [ ] BKG-03 field 24 الصندوق: E-401
- [ ] BKG-03 field 26 مبلغ التأمين: E-003, E-120
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-021 | راجع الحقول المظللة بالأحمر. |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-102 | تم تأكيد الحجز {الرقم}. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #27 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 27 | «حفظ وتأكيد» | أسفل الخطوة 4 | SA، AD، EM | إنشاء أو مسودة | يتحقق من كل حقول التأكيد، ثم يحفظ الحجز «مؤكداً» مع دفعة العربون والتأمين، وينفذ آثار التأكيد (6.1.1) | C-103 | S-102 | E-021، E-101، E-102، E-103، E-401، E-905، E-900 | حجز مؤكد، قيود إيراد «بانتظار التأكيد»، رسائل N-01 وN-02 وN-10، مهام مستودع، إشعار N-17، مستحقات، عمولة؛ ثم BKG-07 |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +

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

## US-037-a · Assign, edit and remove team members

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
US-037-a · Assign, edit and remove team members  
Epic: EP06 Bookings · Priority: Must · Execution order: 32 of 99  
As a staff member (EM), I want to assign freelancers and staff to a booking with role and fee, and change or remove them, so that the team knows its job and is paid the agreed fee.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft
- US-021 Manage freelancers
- US-004 Manage staff accounts and roles
- US-009 Maintain reference lists
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-09 (all actions); BKG-07 actions #27, #28, #29; BKG-03 actions #21, #22, #23, #25  
Out of scope: confirmations and resend (US-037-b); colours and transport (US-037-c)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a freelancer whose only role is «طبالة», when the user types «دبكة» and assigns him, then «دبكة» is added to the roles list and to his file. (BKG-09, BR-054)  
AC-2. Given a usual fee of 25 for «طبالة», when that role is chosen, then the amount fills with 25 and can be changed. (BKG-09, BR-051)  
AC-3. Given the person is already assigned with the same role on this booking, when assigned again, then E-113 shows. (BKG-09)  
AC-4. Given a confirmed booking, when a freelancer is assigned from the team tab, then N-02 is sent at once and shows «أُرسلت», and his due appears in FIN-02 as «مستحق». (BKG-07, BR-052, BR-053)  
AC-5. Given a freelancer assigned to a confirmed booking, when the assignment is removed with C-105, then he receives N-04 and his unpaid payable is cancelled. (BKG-07 #29, WF-15, A-29)  
AC-6. Given a staff member assigned as internal team on a confirmed booking, when the assignment is saved, then she receives N-27. (N-27, A-40)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-07 (booking page) is built by US-048 and BKG-01 (booking list) by US-049. BKG-07 #27–#29 (team tab) need it. If US-048 is not built yet, test BKG-09 and the team actions as Livewire components and wire the team tab when BKG-07 exists.
- [تعديل مراجعة] Also covers, moved from US-036 AC-3: when a draft that has assignments is confirmed (by «حفظ وتأكيد» or by its first payment), N-02 goes to each freelancer, N-27 to each internal user, and a payable with status «مستحق» is created for each assignment with an amount. Add this to the shared confirmation action from US-036.
- [تعديل مراجعة] Also covers US-037-b AC-3 (assigning from BKG-07 on a draft shows S-107 and sends nothing until the booking is confirmed): it is BKG-09 #1, built here. Remove it from US-037-b.
- [تعديل مراجعة] AC-4: FIN-02 is built in US-066. Assert the payable record with status «مستحق», due on the event date (A-18).
- [تعديل مراجعة] AC-6: N-27 goes in the app and by WhatsApp (FSD §8). Editing or removing an internal user's assignment sends her the N-03 and N-04 texts (A-40).
- [تعديل مراجعة] Editing an assignment's role, amount, colour or note saves without a message (BKG-09 #2, BKG-03 rule 4, as the prototype does), even though FSD §8 N-03 lists role, colour and fee changes (open decision UC-08). Report it in the PR.
- [تعديل مراجعة] Also build: E-123 «لا يمكن تعديل المبلغ بعد دفعه…» when the payable is already paid (A-52); a user's amount defaults to 0 and creates a payable only when above 0 (A-39); «+ فري لانسر جديد» opens the short FRL-02; the note is included in N-02; new assignments start «غير مؤكد» (BR-055); C-105 and S-108 for removal; N-04 only if the assignment message was already sent.
- [تعديل مراجعة] E-113 (same person, same role, same booking): enforce it with a unique index on (booking, person type, person, role) that also works with soft deletes, plus a server check. MySQL has no partial unique index; use a generated column that is NULL for deleted rows.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-033** تأكيد الحجز لا يشترط تعيين الفري لانسرز أو السائق أو الموظفات، ويمكن إضافتهم…
- **BR-046** يمكن تعيين المديرة والموظفات في فريق الحجز كما يُعيَّن الفري لانسرز
- **BR-051** عند التعيين أو إعادة التعيين تُدخل الموظفة المبلغ المستحق له في هذا الحجز…
- **BR-052** عند إضافته على الحجز تُرسل له تلقائياً وفوراً رسالة واتساب بالتاريخ والوقت…
- **BR-053** مستحقات كل فري لانسر تظهر في صفحة المدفوعات فور تعيينه، وله كشف بالحجوزات…
- **BR-054** عند التعيين تختار الموظفة دور الشخص في هذا الحجز من أدواره، أو تكتب دوراً…
- **BR-121** رسائل واتساب تلقائية وفورية للفري لانسرز عند التعيين والتعديل والإلغاء

Workflow (Workflow Document v1.3): WF-15, WF-75, WF-66  
Data (ERD v0.1 tables): booking_assignments, freelancer_roles, freelancer_role_fees, payables, messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone )- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-08: Role, colour or fee changes: §8 N-03 sends a message, but BKG-03, BKG-07 and BKG-09 say the change is saved without a message. The prototype follows the screens.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-09 #1 «تعيين»: S-106, S-107, E-004, E-113
- [ ] BKG-09 #2 «حفظ»: S-001, E-004, E-123
- [ ] BKG-09 #3 «إلغاء التعيين»: C-105, S-108
- [ ] BKG-09 #5 «+ فري لانسر جديد»: S-001
- [ ] BKG-09 field 4 المبلغ: E-004, E-123
- [ ] BKG-07 #29 «إلغاء التعيين»: C-105, S-108
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-29 | الإلغاء يلغي تلقائياً المستحقات غير المدفوعة. |
| A-40 | المستخدمة الداخلية المعيّنة في فريق تصلها N-27. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-105 | إلغاء تعيين {الاسم} ({الدور})؟ يُلغى مستحقه غير المدفوع وتصله رسالة إلغاء إن كان قد أُبلغ. \[إلغاء التعيين\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-113 | {الاسم} معيّن مسبقاً في هذا الحجز بالدور نفسه. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-123 | لا يمكن تعديل المبلغ بعد دفعه. سجّل الفرق كحركة مستقلة. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |
| S-106 | تم التعيين وأُرسلت الرسالة إلى {الاسم}. |
| S-107 | أُضيف التعيين، وتُرسل الرسالة عند تأكيد الحجز. |
| S-108 | تم إلغاء التعيين. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| freelancer_role | أدوار الشخص وأجوره | freelancer_id، role_id، usual_fee_fils | freelancers، freelancer_roles |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-09 · تعيين شخص في الفريق

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة.

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: تعيين فري لانسر أو مستخدم (المديرة أو موظفة) في فريق الحجز بدور ومبلغ ولون لباس (BR-046، BR-047، BR-051، BR-054).

- الدخول من: BKG-03 (الخطوة 3) وتبويب «الفريق» في BKG-07، واختيار سائق فري لانسر.

- الخروج إلى: الشاشة التي فتحتها. من BKG-03 يُضاف التعيين للنموذج، ومن BKG-07 يُحفظ فوراً.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع الشخص · person_type | شريحتان: فري لانسر، مستخدم | نعم | — | — | فري لانسر | — | SA، AD، EM | BR-046 |
| 2 | الشخص · person_id | بحث بالاسم أو الرقم، ويعرض أدوار كل شخص | نعم | فري لانسر أو مستخدم نشط | E-001 | فارغ | FRL أو المستخدمون (AD، EM) | SA، AD، EM | «+ فري لانسر جديد» يفتح FRL-02 المختصرة (الاسم، الرقم، الدور) ويعود به محدداً |
| 3 | الدور · role | قائمة مع كتابة حرة (50) | نعم | — | E-001، E-009 | أول دور في ملف الشخص | أدوار الشخص أولاً ثم كل الأدوار (SET-04) | SA، AD، EM | كتابة دور غير موجود تُظهر الخيار «إضافة «{الدور}» كدور جديد»؛ عند الحفظ يُضاف لقائمة الأدوار ولملف الفري لانسر (BR-054) |
| 4 | المبلغ · amount | CMP-07 | نعم للفري لانسر، لا للمستخدم | صفر فأكثر | E-001، E-004، E-123 | الأجر المعتاد للدور في ملف الفري لانسر، وللمستخدم صفر | FRL-02 | SA، AD، EM | BR-051. للمستخدم يُنشئ مستحقاً إذا كان أكبر من صفر \[ASSUMPTION A-39\] |
| 5 | لون اللباس · costume_color_id | قائمة بمربع اللون واسمه | لا | لون نشط | — | فارغ | SET-04 «ألوان اللباس» | SA، AD، EM | BR-047 |
| 6 | ملاحظة للشخص · note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | تُضمَّن في رسالة التعيين N-02 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «تعيين» | أسفل النافذة | SA، AD، EM | وضع الإضافة | من BKG-03: يضيف السطر للنموذج. من BKG-07: يحفظ التعيين؛ إن كان الحجز مؤكداً أو مؤجلاً يرسل N-02 للفري لانسر أو N-27 للمستخدم وينشئ المستحق | — | S-106 (مؤكد)، S-107 (مسودة) | E-001، E-004، E-113، E-900 | تعيين، ومستحق «مستحق» تاريخه تاريخ المناسبة \[ASSUMPTION A-18\]، وقيد سجل |
| 2 | «حفظ» | أسفل النافذة | SA، AD، EM | وضع التعديل | يحدّث الدور والمبلغ واللون والملاحظة، ويحدّث المستحق غير المدفوع؛ دون رسالة (BR-123) | — | S-001 | E-001، E-004، E-123، E-905، E-900 | قيد سجل لكل حقل تغيّر |
| 3 | «إلغاء التعيين» | أسفل النافذة | SA، AD، EM | وضع التعديل من BKG-07 | مثل BKG-07 الزر 29 | C-105 | S-108 | E-905، E-900 | مثل BKG-07 الزر 29 |
| 4 | «إلغاء» و«×» | أسفل النافذة وأعلاها | SA، AD، EM | دائماً | يغلق دون تغيير | C-001 إن وُجدت تغييرات | — | — | لا تغيير |
| 5 | «+ فري لانسر جديد» | داخل الحقل 2 | SA، AD، EM | نوع الشخص «فري لانسر» | يفتح FRL-02 المختصرة | — | S-001 | أخطاء FRL-02 | الشخص محدد في الحقل |

**الحالات:** CMP-04. لا يوجد فري لانسرز نشطون: «لا يوجد فري لانسرز بعد.» مع «+ فري لانسر جديد».

**قواعد العمل:** BR-033 (التعيين ممكن بعد التأكيد)، BR-035 (لا قيود على تعيين الشخص في حجزين متزامنين، فلا تحذير)، BR-051، BR-052، BR-053، BR-054، BR-055 (التعيين يبدأ «غير مؤكد»). المبلغ لا يُعدَّل بعد دفعه \[ASSUMPTION A-52\].

**الإشعارات:** N-02، N-27. **سجل التدقيق:** إنشاء تعيين، تعديله، إلغاؤه، إضافة دور جديد.

**معايير القبول**

1. بافتراض فري لانسر أدواره «طبالة» فقط، عندما تكتب الموظفة «دبكة» وتعيّنه، فإن «دبكة» تُضاف لقائمة الأدوار ولملفه.

2. بافتراض أجر معتاد 25 د.أ لدور «طبالة»، عندما يُختار الدور، فإن المبلغ يُملأ 25 ويمكن تعديله.

3. بافتراض الشخص معيّن بالدور نفسه في هذا الحجز، عندما يُعيَّن مرة أخرى، فإن E-113 يظهر.

4. بافتراض حجز مسودة، عندما يُعيَّن شخص من BKG-07، فإن لا رسالة تُرسل ويظهر S-107، وتُرسل الرسالة عند تأكيد الحجز.

(Only actions #27, #28, #29 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 27 | «+ تعيين شخص» | الفريق | SA، AD، EM | ليس منتهياً أو ملغى | يفتح BKG-09، والحفظ فوري | — | — | — | — |
| 28 | «تعديل» على تعيين | الفريق | SA، AD، EM | ليس منتهياً أو ملغى | يفتح BKG-09 بوضع التعديل | — | — | — | — |
| 29 | «إلغاء التعيين» | الفريق | SA، AD، EM | ليس منتهياً أو ملغى | يحذف التعيين، ويلغي مستحقه إن لم يُدفع، ويرسل N-04 إن كانت رسالة التعيين قد أُرسلت | C-105 | S-108 | E-905، E-900 | قيد سجل |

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

(Only actions #21, #22, #23, #25 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 21 | «+ تعيين شخص» | الخطوة 3 | SA، AD، EM | إنشاء أو مسودة | يفتح BKG-09 | — | — | — | سطر تعيين (الرسالة عند التأكيد) |
| 22 | «تعديل» على تعيين | السطر | SA، AD، EM | إنشاء أو مسودة | يفتح BKG-09 بوضع التعديل | — | — | — | — |
| 23 | «إزالة» على تعيين | السطر | SA، AD، EM | إنشاء أو مسودة | يزيل السطر دون رسالة لأن الحجز غير مؤكد | — | — | — | — |
| 25 | «إدارة الفريق من صفحة الحجز» | الخطوة 3 في تعديل حجز مؤكد | SA، AD، EM | الحجز مؤكد أو مؤجل | لا يحفظ شيئاً؛ إن وُجدت تغييرات غير محفوظة يسأل C-001، ثم يفتح تبويب «الفريق» في BKG-07 | C-001 | — | — | تغييرات الفريق للحجز المؤكد تتم من BKG-07 فقط لأن رسائلها فورية |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-09 «تعيين شخص في الفريق» (window)
  - Fields and filters: نوع الشخص · فري لانسر · مستخدم · الشخص · الدور · المبلغ · لون اللباس · بدون · عنابي · أخضر · وردي · ذهبي · أبيض · أزرق ملكي · ملاحظة للشخص
  - Buttons: إغلاق · أم خالد طبالة 25 د.أ 079 555 0201 · هيفاء عبد الله طبالة 25 د.أ، عضو فرقة 15 د.أ 078 555 0202 · ريم السعدي عضو فرقة 15 د.أ 077 555 0203 · دعاء محمد عضو فرقة 15 د.أ 079 555 0204 · آية البطاينة عضو فرقة 15 د.أ، دبكة 20 د.أ 078 555 0205 · بيان القاسم عضو فرقة 15 د.أ 077 555 0206 · لمى الصمادي رسامة حنة 30 د.أ 079 555 0207 · إسراء الطويسي منظمة 20 د.أ 078 555 0208 · أبو علي سائق 15 د.أ 077 555 0209 · عمر الجراح سائق 15 د.أ 079 555 0210 · فرقة النشامى دبكة 60 د.أ 078 555 0211 · سوار النعيمات رسامة حنة 25 د.أ 079 555 0213 · + فري لانسر جديد · تعيين · إلغاء
- BKG-07 «DB-2026-0101»
  - Tabs: الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل
  - Buttons: الخريطة · اتصال · واتساب · الإجمالي المستحق 650 د.أ المدفوع 350 د.أ المتبقي 300 د.أ · تعديل · تسجيل دفعة · التنظيمات · المزيد · الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل · فتح التنظيمات · التفاصيل
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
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

## US-037-b · Mark team confirmations and resend failed messages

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
US-037-b · Mark team confirmations and resend failed messages  
Epic: EP06 Bookings · Priority: Must · Execution order: 33 of 99  
As a staff member (EM), I want to mark who confirmed and resend a message that failed, so that I know who is coming and nobody misses their assignment message.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-037-a Assign, edit and remove team members

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-07 actions #30, #31, #32  
Out of scope: 48-hour alerts (US-091)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an unconfirmed assignment, when the user taps «تأشير كمؤكد», then it shows as confirmed with who marked it and when. (BKG-07 #30, BR-055)  
AC-2. Given an assignment whose message «فشلت», when the user taps «إعادة الإرسال» and it succeeds, then it shows «أُرسلت» and S-124 appears. (BKG-07, BR-124)  
AC-3. Given a draft booking, when a person is assigned from BKG-07, then no message is sent, S-107 shows, and the message goes out when the booking is confirmed. (BKG-09, A-25)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3 moved to US-037-a (BKG-09 #1 on a draft).
- [تعديل مراجعة] AC-2: simulate the failure with the WhatsApp fake. A successful resend adds a new line to the message log and keeps the failed one; a failed resend shows E-122. The same «إعادة الإرسال» also appears on the messages tab of BKG-07 (US-048).
- [تعديل مراجعة] AC-1: «تأشير كمؤكد» (#30) shows S-119 and stores who marked it and when. Removing the N-20 alert belongs to the 48-hour alerts story (US-091); do not build it here.
- [تعديل مراجعة] A message with status «لم تُرسل — لا يوجد رقم» cannot be resent; do not show the button for it.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-055** حالة تأكيد لكل تعيين: أُرسلت الرسالة، مؤكد. تؤشر الموظفة «مؤكد» بعد ردّه أو…
- **BR-124** سجل لكل رسالة: المستلم، الوقت، الحالة (أُرسلت، فشلت)

Workflow (Workflow Document v1.3): WF-75  
Data (ERD v0.1 tables): booking_assignments, messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-08: Role, colour or fee changes: §8 N-03 sends a message, but BKG-03, BKG-07 and BKG-09 say the change is saved without a message. The prototype follows the screens.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-07 #30 «تأشير كمؤكد» على تعيين: S-119
- [ ] BKG-07 #31 «إعادة الإرسال» على تعيين أو رسالة: S-124, E-122
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-25 | الرسائل والمستحقات ومهام المستودع تُنشأ عند تأكيد الحجز لا عند حفظ المسودة. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-122 | تعذّر إرسال الرسالة. حاول لاحقاً. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-107 | أُضيف التعيين، وتُرسل الرسالة عند تأكيد الحجز. |
| S-119 | تم التأشير كمؤكد. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-20 | تعيين «غير مؤكد» في حجز يبدأ خلال المهلة | الموظفة المسؤولة | تطبيق | «{الاسم} ({الدور}) لم يُؤكَّد حضوره في الحجز {رقم_الحجز} يوم {التاريخ}.» | BKG-07 تبويب «الفريق» | BR-055، BR-120 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #30, #31, #32 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 30 | «تأشير كمؤكد» على تعيين | الفريق | SA، AD، EM | الحالة «غير مؤكد» | يسجل التأكيد الآن | — | S-119 | E-900 | يختفي تنبيه N-20 لهذا التعيين، قيد سجل (BR-055) |
| 31 | «إعادة الإرسال» على تعيين أو رسالة | الفريق، الرسائل | SA، AD، EM | الرسالة «فشلت» | يعيد إرسال الرسالة نفسها | — | S-124 | E-122 «تعذّر إرسال الرسالة. حاول لاحقاً.» | سطر جديد في سجل الرسائل |
| 32 | «اتصال» و«واتساب» على تعيين | الفريق | SA، AD، EM | للشخص رقم | CMP-08 | — | — | — | — |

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

## US-037-c · Set costume colours per group and the transport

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
US-037-c · Set costume colours per group and the transport  
Epic: EP06 Bookings · Priority: Must · Execution order: 34 of 99  
As a staff member (EM), I want to set the costume colour of each group and how the team gets to the venue, so that the team arrives on time and dressed alike.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-037-a Assign, edit and remove team members

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-07 actions #33, #34; BKG-03 actions #24  
Out of scope: assignment rules (US-037-a)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a booking with two or more assignments that is not completed or cancelled, when the user sets «لون اللباس للمجموعة», then the colour saves at once with S-001 and no message is sent. (BKG-07 #33, BR-047)  
AC-2. Given transport «سائق» with no driver chosen, when the user saves, then E-001 shows under the driver field. (BKG-03 field 19, BR-048)  
AC-3. Given a freelancer chosen as driver, when he is picked, then BKG-09 opens with the role «سائق» to enter his amount, and saving creates his assignment and payable. (BKG-03 field 19, BR-048)  
AC-4. Given the same driver on two bookings at the same time, when he is assigned to the second, then the assignment is allowed. (BR-048)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1 is BKG-07 #33 (instant save on the team tab). If BKG-07 is not built yet, test the component directly. The same action in the form (BKG-03 #24) adds the colour to the unsaved form. E-001 when no colour is chosen.
- [تعديل مراجعة] AC-3: choosing a freelancer driver opens BKG-09 with role «سائق». On a confirmed booking, saving creates the assignment and payable and sends N-02; removing the driver sends N-04 (BKG-07 #34).
- [تعديل مراجعة] Also build: choosing AD or a staff member as driver creates an assignment with role «سائق» and amount 0, and sends N-27 if the booking is confirmed (prototype behaviour). Freelancers with the role «سائق» are listed first, then AD and staff.
- [تعديل مراجعة] AC-4: no conflict check on people (BR-035), and no warning either.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-035** تعدد الحجوزات في اليوم نفسه والوقت نفسه مسموح دون قيود على الأشخاص (الفري…
- **BR-047** لون اللباس: قائمة ألوان تعدلها المديرة، وفي الحجز يُعيَّن لون لكل مجموعة من…
- **BR-048** المواصلات في الحجز: سائق (فري لانسر بدور سائق، أو موظفة، أو المديرة) أو…

Workflow (Workflow Document v1.3): WF-15  
Data (ERD v0.1 tables): booking_assignments, costume_colors, bookings  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-08: Role, colour or fee changes: §8 N-03 sends a message, but BKG-03, BKG-07 and BKG-09 say the change is saved without a message. The prototype follows the screens.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-07 #33 «لون اللباس للمجموعة»: S-001
- [ ] BKG-07 #34 «تعديل المواصلات»: S-001
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-001 | تم الحفظ. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #33, #34 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 33 | «لون اللباس للمجموعة» | الفريق | SA، AD، EM | تعيينان أو أكثر، وليس منتهياً أو ملغى | مثل BKG-03 الزر 24، والحفظ فوري ودون رسائل | — | S-001 | E-001 | BR-047 |
| 34 | «تعديل المواصلات» | الفريق | SA، AD، EM | ليس منتهياً أو ملغى | يعرض الحقلين 18 و19 من BKG-03 مع «حفظ» و«تراجع». اختيار سائق فري لانسر ينشئ تعييناً بدور «سائق» ويرسل N-02 إن كان الحجز مؤكداً؛ إزالته ترسل N-04 | — | S-001 | E-001، E-900 | قيد سجل |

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

(Only actions #24 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 24 | «لون اللباس للمجموعة» | الخطوة 3 | SA، AD، EM | يوجد تعيينان أو أكثر | يفتح قائمة بالمعيّنين مع مربعات اختيار وقائمة الألوان، و«تطبيق» يضع اللون للمختارين | — | — | E-001 إن لم يُختر لون | BR-047 |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-07 «DB-2026-0101»
  - Tabs: الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل
  - Buttons: الخريطة · اتصال · واتساب · الإجمالي المستحق 650 د.أ المدفوع 350 د.أ المتبقي 300 د.أ · تعديل · تسجيل دفعة · التنظيمات · المزيد · الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل · فتح التنظيمات · التفاصيل
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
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

## US-040 · Postpone a booking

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
US-040 · Postpone a booking  
Epic: EP06 Bookings · Priority: Must · Execution order: 35 of 99  
As a staff member (EM), I want to postpone a confirmed booking to a new date, or with no date yet, so that the customer keeps her deposit and everyone affected is told.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-036 Confirm an event booking after the deposit
- US-012 Maintain WhatsApp message templates
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-13 (all actions); BKG-07 actions #11  
Out of scope: cancellation (US-041)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed booking with 3 freelancers, when it is postponed «بدون موعد», then its status becomes «مؤجل», the 3 receive N-06 and the prep task is held. (BKG-13, BR-037)  
AC-2. Given a postponed booking, when a new date is set, then the status returns to «مؤكد», the prep task shows the new date with the tag «معدّلة», and the deposit stays. (BKG-13, BR-037, BR-064)  
AC-3. Given a new date equal to the current one, when the user taps «تأجيل», then E-119 shows. (BKG-13)  
AC-4. Given a henna or sale booking, when its «المزيد» menu opens, then there is no postpone action; its date is changed by editing. (A-44)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-07 (booking page) is built by US-048 and BKG-01 (booking list) by US-049. «تأجيل» lives in its «المزيد» menu (#11). If BKG-07 is not built yet, test BKG-13 as a component.
- [تعديل مراجعة] AC-1 and AC-2 need warehouse tasks. If US-036 created the task records, assert their status (held, then active with the new date and the tag «معدّلة») and N-18 to warehouse users; the task screens come in US-054.
- [تعديل مراجعة] AC-4: henna and sale bookings are built later (US-045, US-047). Create them with a factory.
- [تعديل مراجعة] Rental postponement (BKG-13 field 4, pickup and return) needs rental bookings, which come in US-046. Build the fields here, but test them in US-046 (add it to US-046's tests).
- [تعديل مراجعة] Also build: N-06 to the customer (if she has a number), every assigned freelancer, and every supplier, with the previous and new dates; «بدون موعد» is not offered for a postponed booking; payable due dates move to the new date; W-101 warnings for the new date; C-106 and S-114; the audit keeps the previous and new dates and the reason; the reason is not sent in messages.
- [تعديل مراجعة] A booking postponed with no date must keep its previous date for N-06 and for the summary («أُجّل والموعد السابق»), while it shows under «القادمة» with no date. Store the previous date in its own column and make the event date nullable; validation still requires it for every other status.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-037** التأجيل يُبقي الحجز وعربونه، ويُبلغ المتأثرين بالموعد الجديد
- **BR-064** إذا عُدّلت أغراض الحجز أو موعده بعد إنشاء المهمة تُحدّث المهمة ويظهر عليها…
- **BR-123** رسائل التعديل تصل المتأثرين بالتعديل فقط

Workflow (Workflow Document v1.3): WF-18, WF-60, WF-62, WF-71  
Data (ERD v0.1 tables): bookings, payables, warehouse_tasks, messages, notifications  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-13 #1 «تأجيل» أو «تحديد الموعد»: C-106, S-114, E-106, E-119
- [ ] BKG-13 field 2 التاريخ الجديد: E-005, E-119
- [ ] BKG-13 field 3 وقت البداية ووقت النهاية (مناسبة): E-006, E-007
- [ ] BKG-13 field 4 موعدا الاستلام والإرجاع (تأجير): E-106, E-119
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-44 | التأجيل لحجوزات المناسبة والتأجير فقط. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-106 | تغيير موعد الحجز إلى {الموعد_الجديد}؟ ستصل رسائل للعميل والفريق والموردين. \[تأكيد\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-106 | موعد الإرجاع يجب أن يكون بعد موعد الاستلام. |
| E-119 | الموعد الجديد مطابق للموعد الحالي. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-114 | تم تحديث موعد الحجز وأُبلغ المعنيون. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-06 | تأجيل حجز (بموعد جديد أو بدونه) | العميل، الفري لانسرز، الموردون | واتساب | «تم تأجيل مناسبة يوم {التاريخ_السابق} إلى {التاريخ_الجديد} الساعة {الوقت}.» أو بدون موعد: «تم تأجيل مناسبة يوم {التاريخ_السابق}، وسنبلغكم بالموعد الجديد.» | — | BR-121، BR-122 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-13 · تأجيل الحجز أو تحديد موعده

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة. عنوانها «تأجيل الحجز» للمؤكد، و«تحديد الموعد» للمؤجل.

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: تغيير موعد حجز مناسبة أو تأجير مع إبقاء الحجز وعربونه (BR-037).

- الدخول من: «المزيد» في BKG-07. الخروج إلى: BKG-07.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الخيار · mode | اختيار: موعد جديد، بدون موعد حالياً | نعم | «بدون موعد» لا يظهر للحجز المؤجل | — | موعد جديد | — | SA، AD، EM | — |
| 2 | التاريخ الجديد · new_date (مناسبة) | تاريخ | نعم مع «موعد جديد» | صالح، والموعد كاملاً مختلف عن الحالي | E-001، E-005، E-119 | التاريخ الحالي | — | SA، AD، EM | — |
| 3 | وقت البداية ووقت النهاية (مناسبة) | وقتان | نعم مع «موعد جديد» | CMP-09 | E-001، E-006، E-007 | الوقتان الحاليان | — | SA، AD، EM | — |
| 4 | موعدا الاستلام والإرجاع (تأجير) | تاريخ ووقت × 2 | نعم مع «موعد جديد» | الإرجاع بعد الاستلام | E-001، E-106، E-119 | الموعدان الحاليان | — | SA، AD، EM | — |
| 5 | السبب · reason | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر في السجل والملخص، ولا يُرسل في الرسائل |

**منطقة المعلومات:** «ستصل رسائل إلى: {القائمة}»، وتحذيرات W-101 لأي غرض أو كوشة متعارضة في الموعد الجديد.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «تأجيل» أو «تحديد الموعد» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق ثم ينفذ الانتقال حسب 6.1.1 | C-106 | S-114 | E-001، E-106، E-119، E-905، E-900 | الحالة والموعد، رسائل N-06 للفريق والعميل (إن وُجد رقمه) والموردين، تحديث مهام المستودع أو تعليقها مع N-18، تحديث تواريخ استحقاق المستحقات، قيد سجل بالموعد السابق والجديد |
| 2 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون تغيير | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-037، BR-064، BR-123، BR-036، A-26، A-44. العربون والدفعات تبقى للحجز نفسه (BRD 6 ثانياً-1). **الإشعارات:** N-06، N-18. **سجل التدقيق:** «تأجيل» أو «تحديد موعد» بالقيم السابقة والجديدة والسبب.

**معايير القبول**

1. بافتراض حجز مؤكد فيه 3 فري لانسرز، عندما يُؤجَّل «بدون موعد»، فإن الحالة تصبح «مؤجل» وتصلهم N-06 وتُعلَّق مهمة التجهيز.

2. بافتراض حجز مؤجل، عندما يُحدَّد موعد جديد، فإن الحالة تعود «مؤكد» وتظهر مهمة التجهيز بالموعد الجديد ووسم «معدّلة»، والعربون باقٍ.

3. بافتراض الموعد الجديد مطابقاً للحالي، عندما تنقر «تأجيل»، فإن E-119 يظهر.

(Only actions #11 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 11 | «تأجيل» أو «تحديد الموعد» | «المزيد» | SA، AD، EM | مناسبة أو تأجير، مؤكد أو مؤجل | يفتح BKG-13 | — | — | — | — |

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
- BKG-13 «تأجيل الحجز» (window)
  - Fields and filters: الخيار · موعد جديد · بدون موعد حالياً · التاريخ الجديد · وقت البداية · وقت النهاية · السبب
  - Buttons: إغلاق · اختيار التاريخ · تأجيل · إلغاء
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

## US-041 · Cancel a booking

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
US-041 · Cancel a booking  
Epic: EP06 Bookings · Priority: Must · Execution order: 36 of 99  
As a staff member (EM), I want to cancel a booking with a reason, so that paid money becomes customer credit and open obligations stop.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-14 (all actions); BKG-07 actions #12  
Out of scope: points reversal (US-086); deleting drafts (US-044)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed booking whose customer paid a 100 JOD deposit, when it is cancelled with a reason, then her credit grows by 100 and shows in CUS-03. (BKG-14, BR-080)  
AC-2. Given a commission counted for the booking in an earlier month, when it is cancelled, then a negative line of the same amount appears in the current month's commissions. (BKG-14, BR-150)  
AC-3. Given an unpaid freelancer payable, when the booking is cancelled, then the payable becomes «ملغى» and the freelancer receives N-05. (BKG-14, A-29)  
AC-4. Given the reason is empty, when the user looks at the button, then «إلغاء الحجز» is disabled. (BKG-14, BR-032)  
AC-5. Given a sale with ready products, when it is cancelled, then the products return to stock. (A-33, BR-066)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-07 (booking page) is built by US-048 and BKG-01 (booking list) by US-049. «إلغاء الحجز» lives in its «المزيد» menu (#12). If BKG-07 is not built yet, test BKG-14 as a component.
- [تعديل مراجعة] AC-5: product sales are built in US-047 (later in the build order). Move AC-5 to US-047.
- [تعديل مراجعة] AC-2: the commission line is created by US-036. Use $this->travel() to confirm the booking in an earlier month, then cancel it in the current month and assert a negative line at the original rate.
- [تعديل مراجعة] Also build the cancellation effects that have no criterion: a booking with no customer keeps the payments as non-refundable revenue (A-13); unpaid external payments and supplier-cost payables are cancelled, and paid ones stay (A-29); warehouse tasks are cancelled, with N-18; N-05 to the customer, the freelancers and the suppliers, each with its own text; the information area texts; C-107 and S-115.
- [تعديل مراجعة] Points paid with «نقاط الولاء» go back as points (A-105). That is US-086; skip it here. W-103 (a refundable security deposit not yet returned) is added by US-038.
- [تعديل مراجعة] Credit the customer in the same database transaction as the status change. Add a ledger line per booking, and do not update the balance column alone.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-032** حالات الحجز: مسودة (قبل العربون)، مؤكد (بعد العربون)، منتهٍ، مؤجل، ملغى، مع…
- **BR-066** المنتجات الجاهزة تنقص كمياتها عند البيع، والمنتجات حسب الطلب تمر بحالات:…
- **BR-080** العربون: دفعة من سعر الحجز، لا تُرد عند الإلغاء وتتحول رصيداً للعميل يستخدمه…
- **BR-150** عمولة 2% (قابلة للتعديل من الإعدادات) من السعر النهائي لحجوزات «المناسبة»…

Workflow (Workflow Document v1.3): WF-19, WF-60, WF-61, WF-62, WF-63  
Data (ERD v0.1 tables): bookings, customer_credit_ledger, payables, warehouse_tasks, commissions, messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-29: The cancel window (BKG-14) does not say which loyalty points will return to the customer; the return happens and shows in «سجل النقاط» and the booking log. Gap recorded inside the prototype.
- Proposal pages 3 and 6 say a cancelled deposit stays with the business (ERD conflict C-24).
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-14 #2 «إلغاء الحجز» (أحمر): C-107, S-115
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-29 | الإلغاء يلغي تلقائياً المستحقات غير المدفوعة. |
| A-33 | إلغاء البيع يعيد المنتجات الجاهزة للمخزون. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-107 | إلغاء الحجز {الرقم}؟ لا يمكن التراجع عن الإلغاء. \[إلغاء الحجز\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-115 | تم إلغاء الحجز {الرقم}. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-103 | يوجد تأمين مسترد بقيمة {المبلغ} د.أ لم يُرد بعد. |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-05 | إلغاء حجز مؤكد أو مؤجل | العميل، الفري لانسرز المعيّنون، الموردون | واتساب | للعميل: «تم إلغاء حجزك رقم {رقم_الحجز} ليوم {التاريخ}. رصيدك لدينا {الرصيد} د.أ يُستخدم في حجز لاحق.»؛ للفري لانسر والمورد: «تم إلغاء مناسبة يوم {التاريخ} الساعة {الوقت}. نعتذر عن أي إزعاج.» | — | BR-121، BR-122، BR-127 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| customer_credit_ledger | دفتر رصيد العميل | customer_id، booking_id، direction (in، out)، amount_fils، payment_id، note | customers، bookings |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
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

(Only actions #12 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 12 | «إلغاء الحجز» | «المزيد» | SA، AD، EM | مؤكد أو مؤجل | يفتح BKG-14 | — | — | — | — |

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
- BKG-14 «إلغاء الحجز DB-2026-0101» (window)
  - Fields and filters: سبب الإلغاء
  - Buttons: إغلاق · طلب العميل · تغيير الخطة · عدم الدفع · أخرى · إلغاء الحجز · تراجع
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

## US-042 · Confirm booking completion and send the review link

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
US-042 · Confirm booking completion and send the review link  
Epic: EP06 Bookings · Priority: Must · Execution order: 37 of 99  
As a staff member (EM), I want to confirm that a booking is finished and send the review link, so that closed bookings are locked and customers can rate us.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment
- US-012 Maintain WhatsApp message templates
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-15 (all actions); BKG-07 actions #13  
Out of scope: the review page (US-069)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed event booking with 0 remaining dated today, when the user opens it, then «تأكيد الانتهاء» shows in the action bar. (BKG-07, BR-038)  
AC-2. Given a remaining balance of 50, when the window opens, then the balance check shows ✗ with E-107 and «إنهاء الحجز» is disabled. (BKG-15, BR-038)  
AC-3. Given 0 remaining and an unconfirmed return task, when the user taps «إنهاء الحجز», then W-102 shows and the booking can still be completed. (BKG-15, A-12)  
AC-4. Given a customer with no number, when the booking is completed, then no message is sent and no review link is created. (BKG-15, BR-130)  
AC-5. Given a completed booking with a customer number and «إرسال رابط التقييم تلقائياً» on, when it is completed, then N-12 is sent with a review link that stays valid until used. (BR-130, SET-07 field 9, A-88)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-07 (booking page) is built by US-048 and BKG-01 (booking list) by US-049. AC-1 checks its action bar. If BKG-07 is not built yet, move AC-1 to US-048 and test BKG-15 as a component here.
- [تعديل مراجعة] AC-3 (W-102) needs return tasks (records from US-036; the screens come in US-057). Seed an unconfirmed return task in the test. W-103 (security not returned) is added by US-038.
- [تعديل مراجعة] AC-5: the review page WEB-09 is US-069. Generate a unique random token (unique index) and the link; the link opens the «قيد البناء» placeholder until US-069. The link stays valid until it is used (A-88).
- [تعديل مراجعة] Also build: E-108 when today is before the event date (event and henna); C-108 and S-116; after completion the booking is read-only except fines, payments and security refund (A-27). For rental («مُرجَع») and sale bookings, «تأكيد الانتهاء» shows in the action bar when the remaining is 0, with no date check (prototype behaviour). The sale check E-126 is tested in US-047.
- [تعديل مراجعة] If «إرسال رابط التقييم تلقائياً» (SET-07 field 9) is off, no N-12 is sent. Add a test.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-038** زر «تأكيد انتهاء الحجز» بعد المناسبة: لا يعمل إلا بعد تسديد كامل المبلغ،…
- **BR-130** عند «تأكيد انتهاء الحجز» يُرسل للعميل تلقائياً رابط تقييم خاص بحجزه، إذا كان…

Workflow (Workflow Document v1.3): WF-20, WF-82  
Data (ERD v0.1 tables): bookings, reviews, messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-15 #1 «إنهاء الحجز»: C-108, S-116, E-107, E-108, E-126
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-12 | إنهاء الحجز يوم تاريخه أو بعده فقط وبمتبقٍ صفر (التأجير بعد الإرجاع، والبيع بعد تسليم كل المنتجات). |
| A-88 | رابط التقييم بلا انتهاء حتى يُستخدم. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-108 | إنهاء الحجز {الرقم}؟ سيُرسل رابط التقييم للعميل إن وُجد رقمه. \[إنهاء\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-107 | لا يمكن إنهاء الحجز وعليه مبلغ متبقٍ ({المتبقي} د.أ). |
| E-108 | لا يمكن إنهاء الحجز قبل تاريخه. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-126 | توجد منتجات حسب الطلب لم تُسلَّم بعد. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-116 | تم إنهاء الحجز {الرقم}. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-102 | توجد أغراض لم يُؤكَّد إرجاعها: {القائمة}. يمكنك الإنهاء مع ذلك. |
| W-103 | يوجد تأمين مسترد بقيمة {المبلغ} د.أ لم يُرد بعد. |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-12 | تأكيد انتهاء الحجز مع تشغيل SET-07 الحقل 9 | العميل (إن وُجد رقمه) | واتساب | «شكراً لاختيارك دانيا بيبرس. يسعدنا تقييمك لمناسبتك: {رابط_التقييم}» | WEB-09 | BR-130 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| reviews | التقييمات | booking_id (فريد)، stars، comment، name، phone، event_type_id، submitted_at | bookings |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-15 · تأكيد انتهاء الحجز

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة.

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: إغلاق الحجز بعد المناسبة وإرسال رابط التقييم (BR-038، BR-130).

- الدخول من: BKG-07. الخروج إلى: BKG-07.

**التخطيط:** قائمة فحوصات، لكل فحص علامة ✓ أو ✗:

| الفحص | النوع | الرسالة عند الفشل |
|---|---|---|
| المتبقي صفر | يمنع | E-107 |
| اليوم هو تاريخ المناسبة أو بعده (مناسبة، حنة) | يمنع | E-108 |
| كل المنتجات حسب الطلب «مُسلَّمة» (بيع) | يمنع | E-126 |
| مهام الإرجاع مؤكدة، والمخزون الخارجي «مُرجَع للمورد» | تحذير فقط (BR-038) | W-102 |
| التأمين المسترد مردود | تحذير فقط | W-103 |

ثم سطر: «سيُرسل رابط التقييم إلى {الرقم}.» أو «لا يوجد رقم للعميل، فلن يُرسل رابط تقييم.»

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إنهاء الحجز» | أسفل النافذة | SA، AD، EM | كل الفحوصات المانعة ناجحة | ينهي الحجز | C-108 | S-116 | E-107، E-108، E-126، E-905، E-900 | الحالة «منتهٍ»، N-12 للعميل إن وُجد رقمه (رابط خاص بالحجز)، قيد سجل |
| 2 | «تراجع» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون تغيير | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-038، BR-130، BR-031 (لا رابط دون رقم)، A-12، A-27. **الإشعارات:** N-12. **سجل التدقيق:** «إنهاء حجز» مع التحذيرات التي ظهرت.

**معايير القبول**

1. بافتراض متبقٍ 50، عندما تفتح النافذة، فإن فحص المتبقي ✗ مع E-107، وزر «إنهاء الحجز» معطل.

2. بافتراض متبقٍ صفر ومهمة إرجاع غير مؤكدة، عندما تنقر «إنهاء الحجز»، فإن W-102 يظهر ويمكن الإنهاء.

3. بافتراض عميل بلا رقم، عند الإنهاء، فإن لا رسالة تُرسل ولا يُنشأ رابط تقييم.

(Only actions #13 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 13 | «تأكيد الانتهاء» | «المزيد»، ويظهر في شريط الإجراءات بدل «تسجيل دفعة» حين يكون المتبقي صفراً وتاريخ المناسبة قد حلّ | SA، AD، EM | مؤكد (مناسبة، حنة، بيع) أو مُرجَع (تأجير) | يفتح BKG-15 | — | — | — | — |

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
- BKG-15 «تأكيد انتهاء الحجز DB-2026-0118» (window)
  - Buttons: إغلاق · إنهاء الحجز · تراجع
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

## US-045 · Book a henna session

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
US-045 · Book a henna session  
Epic: EP06 Bookings · Priority: Must · Execution order: 38 of 99  
As a staff member (EM), I want to book a henna drawing on a short form and take its payment, so that henna sessions are recorded fast and my henna share is right.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft
- US-019 Create and edit customers
- US-009 Maintain reference lists

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-04 (all actions)  
Out of scope: commission statement (US-081)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a staff member recorded two henna drawings today of 20 and 15 JOD, when the day ends, then her statement holds a henna share of 10.500 JOD (30% of 35). (BKG-04, BR-151)  
AC-2. Given her henna total today is 30 JOD, when the day ends, then her henna share is 0. (BKG-04, BR-151)  
AC-3. Given an amount of 20, 20 paid in cash and today's date, when the user taps «حفظ» with the «finish now» box ticked, then the booking is saved Completed and a 20 JOD revenue entry appears. (BKG-04, A-32)  
AC-4. Given one of the two drawings is cancelled later, when the share is recalculated, then the day total becomes 20 and the share 0. (BKG-04, A-31)  
AC-5. Given no customer is chosen, when the henna booking is saved, then it is saved. (BR-022)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1, AC-2 and AC-4 say «when the day ends», but the FSD recalculates the henna share at once on every save, edit and cancellation of a henna booking (FSD §1 timing table; COM rules A-31). Build it that way, with no scheduled job. The statement screen is US-081: assert the stored share per staff member per day.
- [تعديل مراجعة] Read the threshold (31) and the rate (30%) from SET-07 (henna_threshold, henna_rate), not from constants. Use the same value in the information line «مجموع رسم الحنة المسجّل باسمك اليوم: {المجموع} د.أ. النسبة تُستحق من {الحد} د.أ.».
- [تعديل مراجعة] AC-3: «finish now» is the box «إنهاء الحجز الآن»; it shows only when the paid amount equals the amount and the date is today or earlier. FIN-01 is built in US-065: assert the revenue record of type «رسم حنة» with status «بانتظار التأكيد».
- [تعديل مراجعة] Also build «حفظ التعديلات» (#4), which recalculates the share for the old and the new day. Its entry button on BKG-07 («تعديل», #6) is US-087, so test the edit route directly. Also build «حفظ وإضافة آخر», which opens a new form with the same branch and date.
- [تعديل مراجعة] Messages: N-12 when the booking is completed and the customer has a number. Whether N-01 is also sent on save is open decision UC-09 (FSD §8 and the prototype send it; BKG-04 says no). Until the team decides, follow the prototype (N-01 on save when there is a number) and report it.
- [تعديل مراجعة] Hide the «نقاط الولاء» method (US-084). No 2% commission on henna (BR-150). A henna booking has no draft and no postponement (A-44).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-022** «رسم حنة» نوع حجز بنموذج مختصر وشروط خاصة: العميل (اختياري، ويُنشأ عميل جديد…
- **BR-151** نسبة رسم الحنة: إذا بلغ مجموع حجوزات رسم الحنة التي سجّلتها الموظفة في اليوم…

Workflow (Workflow Document v1.3): WF-11, WF-61, WF-79  
Data (ERD v0.1 tables): bookings, booking_payments, transactions, commissions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-13 (Usability): Touch targets 44 px minimum; a simple event booking under 3 minutes; a henna booking under 1 minute
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-09: Henna and sale booking saved: BKG-04 says only N-12 on completion. §8 and WF-11 send N-01 on save. The prototype sends N-01.
- Which day sets the 31 JOD threshold is ERD conflict C-03; henna confirmed without a deposit is conflict C-06.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-04 #2 «حفظ»: S-125, E-021, E-102, E-103, E-401
- [ ] BKG-04 #3 «حفظ وإضافة آخر»: S-125
- [ ] BKG-04 #4 «حفظ التعديلات»: S-103, E-021, E-118
- [ ] BKG-04 field 3 التاريخ: E-005
- [ ] BKG-04 field 4 وقت البداية: E-006
- [ ] BKG-04 field 5 وقت النهاية: E-006, E-007
- [ ] BKG-04 field 7 المبلغ: E-003
- [ ] BKG-04 field 8 المدفوع الآن: E-003, E-102
- [ ] BKG-04 field 9 طريقة الدفع: E-103, E-127, E-128, E-129
- [ ] BKG-04 field 10 الصندوق: E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-31 | نسبة الحنة تُحسب لكل منشِئة ولكل يوم حسب تاريخ حجز رسم الحنة. |
| A-32 | مربع «إنهاء الآن» في نماذج الحنة والبيع للحجوزات المدفوعة بالكامل. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-021 | راجع الحقول المظللة بالأحمر. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-103 | تم حفظ التعديلات. |
| S-125 | تم حفظ حجز رسم الحنة {الرقم}. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-12 | تأكيد انتهاء الحجز مع تشغيل SET-07 الحقل 9 | العميل (إن وُجد رقمه) | واتساب | «شكراً لاختيارك دانيا بيبرس. يسعدنا تقييمك لمناسبتك: {رابط_التقييم}» | WEB-09 | BR-130 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-04 · نموذج حجز رسم حنة

**التعريف**

- الوحدة: الحجوزات · المنصة: صفحة واحدة قصيرة، مصممة للإدخال السريع على الهاتف.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: تسجيل رسم حنة بنموذج مختصر دون فريق أو مخزون أو تنظيمات أو عناصر حفل (BR-022).

- الدخول من: BKG-02، «تعديل» في BKG-07.

- الخروج إلى: BKG-07 بعد الحفظ، أو نموذج فارغ جديد بعد «حفظ وإضافة آخر».

**التخطيط:** الترويسة «رسم حنة» و«×»؛ الحقول بالترتيب أدناه؛ سطر معلومات للموظفة: «مجموع رسم الحنة المسجّل باسمك اليوم: {المجموع} د.أ. النسبة تُستحق من 31 د.أ.»؛ الأزرار أسفل الصفحة.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | — |
| 2 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | يمكن إنشاء عميل جديد من الحقل (BR-022)، وW-109 إن لم يوجد رقم |
| 3 | التاريخ · event_date | تاريخ | نعم | تاريخ صالح؛ الماضي يُظهر C-109 | E-001، E-005 | اليوم | — | SA، AD، EM | — |
| 4 | وقت البداية · start_time | وقت | نعم | وقت صالح | E-001، E-006 | الوقت الحالي مقرباً لأقرب 15 دقيقة | — | SA، AD، EM | — |
| 5 | وقت النهاية · end_time | وقت | نعم | بعد البداية | E-001، E-006، E-007 | البداية + ساعة | — | SA، AD، EM | — |
| 6 | المكان · venue | نص (100) | لا | — | E-009 | «في الفرع» | — | SA، AD، EM | — |
| 7 | المبلغ · final_price | CMP-07 | نعم | أكبر من صفر | E-001، E-003 | فارغ | — | SA، AD، EM | هو السعر النهائي، وكل تعديل مسجل |
| 8 | المدفوع الآن · paid_now | CMP-07 | لا | لا يتجاوز المبلغ | E-003، E-102 | يساوي المبلغ | — | SA، AD، EM | يظهر في الإنشاء فقط؛ الدفعات اللاحقة من BKG-10 |
| 9 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد مدفوع | «رصيد العميل» لا يتجاوز الرصيد؛ «نقاط الولاء» كما في BKG-03 الحقل 23 | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «نقاط الولاء» للعميل المسجَّل فقط (BR-190، BR-193) |
| 10 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد مدفوع بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | — |
| 11 | إنهاء الحجز الآن · complete_now | مربع اختيار | لا | يظهر فقط إذا كان المدفوع يساوي المبلغ والتاريخ اليوم أو قبله | — | محدد | — | SA، AD، EM | \[ASSUMPTION A-32\] |
| 12 | ملاحظات · notes | نص (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «×» | الترويسة | SA، AD، EM | دائماً | يغلق دون حفظ | C-001 إن وُجدت تغييرات | — | — | رجوع |
| 2 | «حفظ» | أسفل الصفحة | SA، AD، EM | دائماً | يتحقق ثم يحفظ الحجز «مؤكداً»، أو «منتهياً» إذا حُدد الحقل 11، ويسجل الدفعة | — | S-125 «تم حفظ حجز رسم الحنة {الرقم}.» | E-021، E-102، E-103، E-401، E-905، E-900 | حجز، قيد إيراد «بانتظار التأكيد» نوعه «رسم حنة»، إعادة حساب نسبة الحنة لليوم (BR-151)، وN-12 إذا أُنهي ووُجد رقم؛ ثم BKG-07 |
| 3 | «حفظ وإضافة آخر» | أسفل الصفحة | SA، AD، EM | في الإنشاء فقط | مثل الزر 2، ثم يفتح نموذجاً جديداً بالفرع والتاريخ نفسيهما | — | S-125 | مثل الزر 2 | نموذج جديد |
| 4 | «حفظ التعديلات» | أسفل الصفحة | SA، AD، EM | في التعديل | يتحقق ويحفظ | — | S-103 | E-021، E-118، E-905، E-900 | قيود سجل، وإعادة حساب نسبة الحنة لليوم القديم والجديد |

**الحالات:** CMP-04. فتح التعديل لحجز ملغى أو منتهٍ: E-118.

**قواعد العمل:** BR-022؛ BR-151 (النسبة للموظفة المسجِّلة: إذا بلغ مجموع رسم الحنة باسمها في التاريخ نفسه 31 د.أ فأكثر تستحق 30% من كامل المجموع، دون الحجوزات الملغاة) \[ASSUMPTION A-31\]؛ لا عمولة 2% على رسم الحنة (BR-150)؛ A-30.

**الإشعارات:** N-12 عند الإنهاء إن وُجد رقم العميل. لا رسائل غيرها.

**سجل التدقيق:** إنشاء حجز، تعديل كل حقل، إنشاء دفعة، تغيير حالة.

**معايير القبول**

1. بافتراض أن الموظفة سجّلت اليوم رسمَي حنة بـ 20 و15 د.أ، عندما ينتهي اليوم، فإن كشفها يحوي نسبة حنة 10.500 د.أ (30% من 35).

2. بافتراض أن مجموعها اليوم 30 د.أ، عندما ينتهي اليوم، فإن نسبتها صفر.

3. بافتراض مبلغ 20 ومدفوع 20 نقداً والتاريخ اليوم، عندما تنقر «حفظ» والمربع محدد، فإن الحجز يُحفظ «منتهياً» ويظهر قيد إيراد 20 د.أ.

4. بافتراض إلغاء أحد الرسمين لاحقاً، عندما يُعاد الحساب، فإن مجموع اليوم يصبح 20 د.أ والنسبة صفر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-04 «رسم حنة»
  - Fields and filters: الفرع · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · المبلغ · المدفوع الآن · طريقة الدفع · نقداً · كليك · تحويل بنكي · الصندوق · ملاحظات
  - Buttons: إغلاق دون حفظ · اختيار التاريخ · حفظ · حفظ وإضافة آخر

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

## US-046 · Book equipment rental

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
US-046 · Book equipment rental  
Epic: EP06 Bookings · Priority: Must · Execution order: 39 of 99  
As a staff member (EM), I want to book items for rental, deliver them and collect them back, so that rented items leave and return on record.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft
- US-026 Manage items and their locations
- US-035 Record a customer payment

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-05 (all actions); BKG-07 actions #14, #15  
Out of scope: warehouse task screens (US-055 to US-057)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given no item is added, when the user taps «حفظ وتأكيد», then E-104 shows. (BKG-05, BR-030)  
AC-2. Given a return time before the delivery time, when the user taps «حفظ وتأكيد», then E-106 shows under the field. (BKG-05)  
AC-3. Given 10 chairs with 8 booked in an overlapping period, when the user adds 5, then W-101 shows and the user can continue. (BKG-05, BR-036)  
AC-4. Given two items located in the warehouse, when the booking is confirmed, then the warehouse keeper sees a prep task with both items and quantities, without the customer name or any price. (BKG-05, BR-004, BR-061)  
AC-5. Given a delivered rental, when the user taps «استلام الأغراض من العميل» and confirms C-116, then the status becomes «مُرجَع» and «تأكيد الانتهاء» shows. (BKG-07, BR-032)  
AC-6. Given a confirmed rental, when the user taps «تسليم الأغراض» and confirms C-115, then S-120 shows, the status becomes «مُسلَّم» and the delivery is recorded with the user's name and time. (BKG-07 #14, WF-62)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-07 (booking page) is built by US-048 and BKG-01 (booking list) by US-049. AC-5 and AC-6 are BKG-07 #14 and #15 (C-115/S-120, C-116/S-121). If BKG-07 is not built yet, test the actions as components.
- [تعديل مراجعة] AC-4: the warehouse task screens come in US-054 and US-055. Assert the prep task record (due at pickup), the return task record (due at return), the items and quantities. Assert that the task data sent to a warehouse user has no customer name and no price. Test the warehouse view itself in US-055.
- [تعديل مراجعة] Also test the rental postponement fields built in US-040 (pickup and return move; E-106; E-119).
- [تعديل مراجعة] Also build: draft save checks only the branch and the pickup time (A-35); «حفظ وتأكيد» also checks E-104 and E-106; the address is required for delivery (A-38); non-rentable items are hidden from the item list (prototype); N-01, N-10 and N-17 on confirmation; no commission on rentals (BR-150).
- [تعديل مراجعة] The security section (fields 26–28) is added by US-038, and the «نقاط الولاء» method by US-084. Do not build them here.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-030** بيانات الحجز وبنوده حسب نوعه، كما في جدول «حقول الحجز حسب النوع» أدناه
- **BR-032** حالات الحجز: مسودة (قبل العربون)، مؤكد (بعد العربون)، منتهٍ، مؤجل، ملغى، مع…
- **BR-036** الغرض أو الكوشة المحجوزة في الوقت نفسه في حجز آخر: تحذير دون منع
- **BR-061** عند تأكيد حجز فيه أغراض من «المستودع» تُنشأ مهمة تجهيز لموظف المستودع، فيها…
- **BR-068** المخزون الخارجي: أغراض تُستأجر من مورد لحجز معين، لكل منها: المورد، الكمية،…

Workflow (Workflow Document v1.3): WF-12, WF-62  
Data (ERD v0.1 tables): bookings, booking_items, warehouse_tasks  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-05 field R2 موعد الاستلام: E-005, E-006
- [ ] BKG-05 field R3 موعد الإرجاع: E-106
- [ ] BKG-05 field R6 أغراض المخزون (ضمن الحقل 13): E-104
- [ ] BKG-07 #14 «تسليم الأغراض»: C-115, S-120
- [ ] BKG-07 #15 «استلام الأغراض من العميل»: C-116, S-121
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-115 | تسجيل تسليم أغراض الحجز {الرقم} للعميل الآن؟ \[تسليم\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-104 | أضف غرضاً واحداً على الأقل لحجز التأجير. |
| E-106 | موعد الإرجاع يجب أن يكون بعد موعد الاستلام. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-120 | تم تسجيل التسليم. |
| S-121 | تم تسجيل استلام الأغراض. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-05 · نموذج حجز تأجير أغراض

**التعريف**

- الوحدة: الحجوزات · المنصة: صفحة واحدة بأقسام قابلة للطي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: تأجير أغراض من المخزون أو من مورد دون مناسبة (BR-021، BR-030).

- الدخول من: BKG-02، «تعديل» في BKG-07.

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة.

**التخطيط:** الترويسة «تأجير أغراض» و«×»؛ الأقسام: الأساسيات، الأغراض، المواصلات، طلبات أخرى ومدفوعات خارجية، الأسعار، الدفع والتأمين، ملاحظات وصور؛ ثم الأزرار.

**الحقول:** الحقول التالية مطابقة لحقول BKG-03 بالأرقام نفسها: 1 الفرع، 3 العميل، 8 رابط الخريطة، 10 ملاحظات، 11 صور مرفقة، 13 البنود (بالمجموعات: أغراض المخزون، المخزون الخارجي، طلبات أخرى، مدفوعات خارجية فقط)، 14 السعر المقترح، 15 السعر النهائي، 18 المواصلات، 19 السائق، 22 إلى 28 الدفع والتأمين. الحقول المختلفة:

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| R1 | نوع المناسبة · event_type_id | قائمة | لا | قيمة نشطة | — | فارغ | SET-04 | SA، AD، EM | — |
| R2 | موعد الاستلام · pickup_at | تاريخ ووقت | نعم | صالح؛ الماضي يُظهر C-109 | E-001، E-005، E-006 | فارغ | — | SA، AD، EM | بداية حجز الأغراض لفحص التعارض |
| R3 | موعد الإرجاع · return_at | تاريخ ووقت | نعم للتأكيد | بعد موعد الاستلام | E-001، E-106 | الاستلام + يوم | — | SA، AD، EM | نهاية حجز الأغراض |
| R4 | طريقة التسليم · delivery_method | اختيار: استلام من الفرع، توصيل | لا | — | — | استلام من الفرع | — | SA، AD، EM | — |
| R5 | العنوان · address | نص (300) | نعم إذا «توصيل» | — | E-001، E-009 | فارغ | — | SA، AD، EM | \[ASSUMPTION A-38\] |
| R6 | أغراض المخزون (ضمن الحقل 13) | بنود | نعم، سطر واحد على الأقل للتأكيد | — | E-104 | — | BKG-08 | SA، AD، EM | — |

**الأزرار والإجراءات:** الأزرار التالية مطابقة لأزرار BKG-03 بالأرقام نفسها: 1 «×»، 5 «لصق»، 6 الصور، 11 «+ غرض من المخزون»، 12 «+ غرض من مورد»، 14 «+ طلب آخر»، 15 «+ مدفوع خارجي»، 16 «تعديل» على بند، 17 «حذف» على بند، 18 «اعتماد السعر المقترح»، 26 «+ تأمين»، 27 «حفظ وتأكيد»، 28 «حفظ كمسودة»، 29 «حفظ التعديلات». الفروق: لا مؤشر خطوات ولا «التالي» و«السابق»؛ الزر 28 يتحقق من الفرع وموعد الاستلام فقط \[ASSUMPTION A-35\]؛ الزر 27 يتحقق أيضاً من E-104 وE-106.

**الحالات:** CMP-04. فتح التعديل لحجز ملغى أو منتهٍ: E-118.

**قواعد العمل:** BR-030؛ BR-034؛ BR-036 (التعارض على الفترة من الاستلام إلى الإرجاع)؛ BR-068 للمخزون الخارجي؛ BR-081 للتأمين؛ لا عمولة على التأجير (BR-150). أغراض «المستودع» تنشئ عند التأكيد مهمة تجهيز موعدها الاستلام ومهمة إرجاع موعدها الإرجاع (BR-061).

**الإشعارات:** عند التأكيد N-01 للعميل، N-10 للموردين، N-17 لموظف المستودع. عند تعديل الموعد N-07 وN-11 وN-18.

**سجل التدقيق:** مطابق لـ BKG-03.

**معايير القبول**

1. بافتراض عدم إضافة أي غرض، عندما تنقر «حفظ وتأكيد»، فإن E-104 يظهر.

2. بافتراض موعد إرجاع قبل الاستلام، عندما تنقر «حفظ وتأكيد»، فإن E-106 يظهر تحت الحقل.

3. بافتراض 10 كراسٍ متوفرة و8 محجوزة في فترة متقاطعة، عندما تضيف 5، فإن W-101 يظهر ويمكن المتابعة.

4. بافتراض غرضين موقعهما «المستودع»، عندما يُؤكَّد الحجز، فإن موظف المستودع يرى مهمة تجهيز بالغرضين وكميتهما دون اسم العميل أو أي سعر.

(Only actions #14, #15 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 14 | «تسليم الأغراض» | «المزيد» | SA، AD، EM | تأجير مؤكد | يسجل التسليم الآن باسم المستخدم | C-115 | S-120 | E-905، E-900 | الحالة «مُسلَّم»، قيد سجل |
| 15 | «استلام الأغراض من العميل» | «المزيد» | SA، AD، EM | تأجير مُسلَّم | يسجل الاستلام الآن باسم المستخدم | C-116 | S-121 | E-905، E-900 | الحالة «مُرجَع»، قيد سجل |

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
- BKG-05 «تأجير أغراض»
  - Fields and filters: الفرع · العميل · نوع المناسبة · موعد الاستلام: التاريخ · موعد الاستلام: الوقت · موعد الإرجاع: التاريخ · موعد الإرجاع: الوقت طريقة التسليم · استلام من الفرع · توصيل · رابط الخريطة · العربون · طريقة الدفع · نقداً · كليك · تحويل بنكي · الصندوق
  - Buttons: إغلاق دون حفظ · اختيار التاريخ · لصق · + غرض من المخزون · + غرض من مورد · تأمين · حفظ وتأكيد · حفظ كمسودة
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

## US-047 · Record a product sale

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
US-047 · Record a product sale  
Epic: EP06 Bookings · Priority: Must · Execution order: 40 of 99  
As a staff member (EM), I want to record a sale of ready and made-to-order products and track made-to-order lines to delivery, so that stock falls with each sale and customers get what they ordered.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft
- US-027 Manage ready products
- US-035 Record a customer payment

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-06 (all actions); BKG-07 actions #24  
Out of scope: purchase of products (US-033)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a ready product with 3 in stock, when the user enters a quantity of 5, then E-109 shows. (BKG-06, BR-066)  
AC-2. Given a sale of 2 ready products paid in full, when the user taps «حفظ» with the box ticked, then the sale is Completed and the product quantity falls by 2. (BKG-06, A-32)  
AC-3. Given a made-to-order line «مطلوب», when the user taps «تغيير الحالة», then only the next status is offered (Ordered → In preparation → Ready → Delivered). (BKG-07 #24, WF-64)  
AC-4. Given a sale whose made-to-order lines are not all delivered, when the user opens completion, then completion is blocked. (WF-63, BR-038)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Also covers, moved from US-041 AC-5: cancelling a sale returns its ready products to stock (A-33).
- [تعديل مراجعة] AC-2: «the box» is «إنهاء البيع الآن»; it shows only when the paid amount equals the final price and there is no made-to-order line. Each stock change writes a «حركة مخزون» audit line.
- [تعديل مراجعة] AC-3 is BKG-07 #24 (S-122). If BKG-07 is not built yet, test it as a component. Statuses are «مطلوب ← قيد التجهيز ← جاهز ← مُسلَّم».
- [تعديل مراجعة] AC-4: test it through BKG-15 (US-042): the check «كل المنتجات حسب الطلب مُسلَّمة» shows ✗ with E-126.
- [تعديل مراجعة] Also build: E-105 when there is no product line; payables for external payments are created on save (a sale is confirmed at once); editing the quantity of a ready product changes stock by the difference; product cost uses the average cost at the time of sale (BR-161); no commission (BR-150).
- [تعديل مراجعة] Take stock out with a conditional update (quantity = quantity − n WHERE quantity ≥ n) inside the transaction, so that two sales at the same moment cannot take stock below zero.
- [تعديل مراجعة] Messages: N-12 on completion with a number. N-01 on save follows the same decision as US-045 (UC-09). Hide the «نقاط الولاء» method (US-084).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-030** بيانات الحجز وبنوده حسب نوعه، كما في جدول «حقول الحجز حسب النوع» أدناه
- **BR-038** زر «تأكيد انتهاء الحجز» بعد المناسبة: لا يعمل إلا بعد تسديد كامل المبلغ،…
- **BR-066** المنتجات الجاهزة تنقص كمياتها عند البيع، والمنتجات حسب الطلب تمر بحالات:…

Workflow (Workflow Document v1.3): WF-13, WF-63, WF-64  
Data (ERD v0.1 tables): bookings, booking_items, products, inventory_movements  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-09: Henna and sale booking saved: BKG-04 says only N-12 on completion. §8 and WF-11 send N-01 on save. The prototype sends N-01.
- A sale with no deposit saved as Confirmed is ERD conflict C-01.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-06 #1 «حفظ»: S-126, E-021, E-105, E-109, E-102, E-103, E-401
- [ ] BKG-06 field P2 التاريخ: E-005
- [ ] BKG-06 field P5 المنتجات (ضمن الحقل 13): E-105, E-109
- [ ] BKG-06 field P6 المدفوع الآن: E-003, E-102
- [ ] BKG-07 #24 «تغيير الحالة» على منتج حسب الطلب: S-122
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-32 | مربع «إنهاء الآن» في نماذج الحنة والبيع للحجوزات المدفوعة بالكامل. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-021 | راجع الحقول المظللة بالأحمر. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-105 | أضف منتجاً واحداً على الأقل. |
| E-109 | الكمية المطلوبة من «{المنتج}» أكبر من المتوفر ({المتوفر}). |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-122 | تم تحديث حالة المنتج إلى «{الحالة}». |
| S-124 | أُعيد إرسال الرسالة. |
| S-126 | تم حفظ البيع {الرقم}. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-12 | تأكيد انتهاء الحجز مع تشغيل SET-07 الحقل 9 | العميل (إن وُجد رقمه) | واتساب | «شكراً لاختيارك دانيا بيبرس. يسعدنا تقييمك لمناسبتك: {رابط_التقييم}» | WEB-09 | BR-130 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |
| inventory_movements | حركات الكميات | movable_type، movable_id، qty_change، reason (manual، sale، cancel، receipt، opening)، reference، user_id | inventory_items، products |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-06 · نموذج بيع منتجات

**التعريف**

- الوحدة: الحجوزات · المنصة: صفحة واحدة بأقسام قابلة للطي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: بيع منتجات جاهزة أو حسب الطلب (BR-066).

- الدخول من: BKG-02، «تعديل» في BKG-07.

- الخروج إلى: BKG-07 بعد الحفظ.

**التخطيط:** الترويسة «بيع منتجات» و«×»؛ الأقسام: الأساسيات، المنتجات، المواصلات، طلبات أخرى ومدفوعات خارجية، الأسعار، الدفع، ملاحظات وصور؛ ثم الأزرار.

**الحقول:** الحقول التالية مطابقة لحقول BKG-03 بالأرقام نفسها: 1 الفرع، 3 العميل، 8 رابط الخريطة، 10 ملاحظات، 11 صور مرفقة، 13 البنود (بالمجموعات: المنتجات، طلبات أخرى، مدفوعات خارجية فقط)، 14 السعر المقترح، 15 السعر النهائي، 18 المواصلات، 19 السائق، 23 طريقة الدفع، 24 الصندوق، 25 رقم المرجع. الحقول المختلفة:

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| P1 | نوع المناسبة · event_type_id | قائمة | لا | قيمة نشطة | — | فارغ | SET-04 | SA، AD، EM | — |
| P2 | التاريخ · event_date | تاريخ | نعم | صالح | E-001، E-005 | اليوم | — | SA، AD، EM | تاريخ البيع |
| P3 | طريقة التسليم · delivery_method | اختيار: استلام من الفرع، توصيل | لا | — | — | استلام من الفرع | — | SA، AD، EM | — |
| P4 | العنوان · address | نص (300) | نعم إذا «توصيل» | — | E-001، E-009 | فارغ | — | SA، AD، EM | \[ASSUMPTION A-38\] |
| P5 | المنتجات (ضمن الحقل 13) | بنود | نعم، سطر واحد على الأقل | المنتج الجاهز لا يتجاوز المتوفر | E-105، E-109 | — | BKG-08 | SA، AD، EM | المنتج حسب الطلب له موعد تسليم إلزامي (BKG-08) \[ASSUMPTION A-43\] |
| P6 | المدفوع الآن · paid_now | CMP-07 | لا | لا يتجاوز السعر النهائي | E-003، E-102 | فارغ | — | SA، AD، EM | في الإنشاء فقط |
| P7 | إنهاء البيع الآن · complete_now | مربع اختيار | لا | يظهر فقط إذا كان المدفوع يساوي السعر النهائي ولا توجد منتجات حسب الطلب | — | محدد | — | SA، AD، EM | \[ASSUMPTION A-32\] |

**الأزرار والإجراءات:** الأزرار التالية مطابقة لأزرار BKG-03 بالأرقام نفسها: 1 «×»، 5 «لصق»، 6 الصور، 13 «+ منتج»، 14 «+ طلب آخر»، 15 «+ مدفوع خارجي»، 16 «تعديل» على بند، 17 «حذف» على بند، 18 «اعتماد السعر المقترح»، 29 «حفظ التعديلات». الزر المختلف:

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل الصفحة | SA، AD، EM | في الإنشاء | يتحقق ويحفظ الحجز «مؤكداً» أو «منتهياً» إذا حُدد P7 \[ASSUMPTION A-14\] | — | S-126 «تم حفظ البيع {الرقم}.» | E-021، E-105، E-109، E-102، E-103، E-401، E-905، E-900 | إنقاص كميات المنتجات الجاهزة (BR-066)، منتجات حسب الطلب بحالة «مطلوب»، قيد إيراد «بيع منتج» إن وُجد مدفوع، مستحقات المدفوعات الخارجية، N-12 إذا أُنهي ووُجد رقم؛ ثم BKG-07 |

**الحالات:** CMP-04. فتح التعديل لحجز ملغى أو منتهٍ: E-118.

**قواعد العمل:** BR-066؛ BR-034؛ ربح البيع يحسب تكلفة المنتج بمتوسط التكلفة وقت البيع (BR-084، BR-161)؛ لا عمولة (BR-150)؛ تعديل كمية منتج جاهز في حجز محفوظ يعدّل المخزون بالفرق؛ الإلغاء يعيد الكميات \[ASSUMPTION A-33\].

**الإشعارات:** N-12 عند الإنهاء إن وُجد رقم العميل.

**سجل التدقيق:** مطابق لـ BKG-03، مع «حركة مخزون» لكل منتج جاهز.

**معايير القبول**

1. بافتراض منتج جاهز متوفر منه 3، عندما تُدخل الموظفة كمية 5، فإن E-109 يظهر.

2. بافتراض بيع منتج جاهز كمية 2 ومدفوع كامل، عندما تنقر «حفظ» والمربع محدد، فإن الحجز «منتهٍ» وكمية المنتج تنقص 2.

3. بافتراض منتج حسب الطلب دون موعد تسليم، عندما تحاول إضافته، فإن E-001 يظهر تحت موعد التسليم في BKG-08.

(Only actions #24 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 24 | «تغيير الحالة» على منتج حسب الطلب | البنود والأسعار | SA، AD، EM | حجز غير ملغى، والمنتج ليس «مُسلَّماً» | قائمة بالحالة التالية فقط، والاختيار يحفظ فوراً | — | S-122 | E-905، E-900 | حالة البند، قيد سجل |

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
- BKG-06 «بيع منتجات»
  - Fields and filters: الفرع · العميل · نوع المناسبة · التاريخ · طريقة التسليم · استلام من الفرع · توصيل · رابط الخريطة · المدفوع الآن · طريقة الدفع · نقداً · كليك · تحويل بنكي · الصندوق
  - Buttons: إغلاق دون حفظ · اختيار التاريخ · لصق · + منتج · حفظ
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

## US-048 · View booking details and status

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
US-048 · View booking details and status  
Epic: EP06 Bookings · Priority: Must · Execution order: 41 of 99  
As a staff member (EM), I want to open a booking and see its summary, lines, team, payments, security, warehouse status, messages and history, so that I can follow a booking from one page.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft
- US-035 Record a customer payment
- US-037-a Assign, edit and remove team members

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-07 actions #1, #2, #3, #4, #5, #10, #19, #21, #22  
Out of scope: each action from the page (their own stories)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given AD opens a confirmed event booking, when the page loads, then 8 tabs show: «الملخص»، «البنود والأسعار»، «الفريق»، «الدفعات»، «التأمين والغرامات»، «المستودع»، «الرسائل»، «السجل». (BKG-07 #19)  
AC-2. Given a henna or sale booking, when it opens, then the «الفريق» and «التأمين والغرامات» tabs are not shown (6 tabs); a rental shows 7 tabs, without «الفريق». (BKG-07 #19)  
AC-3. Given a staff member (EM) opens a booking, when she looks at the tabs, then «السجل» is not shown. (BKG-07, CMP-15)  
AC-4. Given any booking, when the financial strip shows, then it gives the final price, paid and remaining amounts; security deposits are not part of them. (BKG-07 #5, BR-081, BR-086)  
AC-5. Given a warehouse keeper (WH), when he opens a booking link, then the no-permission state shows. (BR-004)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Team decision: this page (and the list, US-049) is needed by every booking story from US-030 on. Build it right after US-030, before US-034-a, and drop its dependency on US-035 and US-037-a. Tabs whose data comes later show their FSD empty texts. If the team keeps the current order, the earlier stories test their actions as components, and this story wires all their buttons into the page.
- [تعديل مراجعة] Split into two PRs: US-048a header card, financial strip, action bar with «المزيد», tab bar with the rules for type and role (AC-1, AC-2, AC-3, AC-5), and the summary tab; US-048b lines, team, payments, security and fines, warehouse, messages and log tabs (AC-4 and the tab contents).
- [تعديل مراجعة] AC-4: the strip's first figure is the total due = final price + active fines, not the final price alone (FSD BKG-07 layout 3, rule 2; A-49). The security deposit is outside all three figures. Fix the test to match.
- [تعديل مراجعة] «المزيد» lists only the actions allowed for the booking's status (FSD 6.1.1 table). An action owned by a story not built yet opens the «قيد البناء» placeholder.
- [تعديل مراجعة] Henna bookings show the «البنود والأسعار» and «المستودع» tabs with their empty states (prototype behaviour); this matches AC-2's 6 tabs.
- [تعديل مراجعة] Also build: the cancelled-booking banner «ملغى في {التاريخ} بواسطة {الاسم}…»; W-105 when every payment on a confirmed booking is cancelled (A-41); profit «التفاصيل» (#22) using the profit service from US-034-d; E-904 for a deleted booking. The non-refundable security stays outside profit until open decision UC-14 (OQ-01) is answered.
- [تعديل مراجعة] NFR-01 (open in under 2 s): load the tabs lazily (Livewire lazy or on tab click) and eager-load relations to avoid N+1 queries.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-039** ثلاث مسؤوليات مستقلة في الحجز: مثبّتة الحجز (صاحبة العمولة، ثابتة)، الموظفة…
- **BR-081** التأمين: حقل اختياري في صفحة الحجز، منفصل عن العربون وعن سعر الحجز. إذا عُبّئ…
- **BR-084** ربح الحجز = السعر النهائي + الغرامات − (مستحقات الفري لانسرز + المدفوعات… (+ قيمة نقاط الولاء المستبدلة منذ 4.4)
- **BR-086** سجل الدفعات في صفحة الحجز: كل دفعة من الزبون (عربون، دفعة، تكملة) بمبلغها…

Workflow (Workflow Document v1.3): WF-14  
Data (ERD v0.1 tables): bookings, booking_items, booking_assignments, booking_payments, booking_security, booking_fines, warehouse_tasks, messages, audit_logs  
Non-functional constraints (FSD §12):
- NFR-01 (Performance): Any list (25 rows) or booking page opens in under 2 s on 4G for 95% of requests
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-08: Role, colour or fee changes: §8 N-03 sends a message, but BKG-03, BKG-07 and BKG-09 say the change is saved without a message. The prototype follows the screens.
- UC-14: OQ-01: is a non-refundable deposit profit? BR-084 says no. Until answered, it is outside profit.
- The tab counts per booking type were read from the running prototype.

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| booking_security | التأمين | booking_id (فريد)، amount_fils، refundable، status (held، refunded، non_refundable)، deducted_fils، refunded_at، refund_transaction_id، note | transactions |
| booking_fines | الغرامات | booking_id، violation_type_id، amount_fils، note، collection (now، from_security، later)، status (active، cancelled)، cancel_reason، payment_id | violation_types |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #1, #2, #3, #4, #5, #10, #19, #21, #22 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | — | — | — | تنقّل |
| 2 | «الخريطة» | بطاقة الرأس | SA، AD، EM | يوجد رابط خريطة | يفتح الرابط في تطبيق الخرائط | — | — | — | — |
| 3 | اسم العميل | بطاقة الرأس | SA، AD، EM | للحجز عميل | يفتح CUS-03 | — | — | — | تنقّل |
| 4 | «اتصال» و«واتساب» للعميل | بطاقة الرأس | SA، AD، EM | للعميل رقم | CMP-08 | — | — | — | — |
| 5 | الشريط المالي | أسفل بطاقة الرأس | SA، AD، EM | دائماً | يفتح تبويب «الدفعات» | — | — | — | — |
| 10 | «المزيد» | شريط الإجراءات | SA، AD، EM | دائماً | يفتح قائمة الإجراءات 11 إلى 18 المتاحة للحالة | — | — | — | — |
| 19 | التبويبات (8) | أسفل شريط الإجراءات | SA، AD، EM؛ «السجل» SA وAD | دائماً | يعرض التبويب | — | — | — | — |
| 21 | صورة مصغرة | الملخص | SA، AD، EM | توجد صور | يعرض الصورة كاملة مع «×» للإغلاق | — | — | — | — |
| 22 | «التفاصيل» بجانب الربح | الملخص | SA، AD، EM | دائماً | يعرض تفصيل المعادلة: السعر النهائي + الغرامات − (مستحقات الفريق + المدفوعات الخارجية + تكلفة المخزون الخارجي + تكلفة المنتجات) | — | — | — | — |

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

## US-043 · Transfer follow-up of open bookings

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
US-043 · Transfer follow-up of open bookings  
Epic: EP06 Bookings · Priority: Must · Execution order: 42 of 99  
As a staff member (EM), I want to hand the follow-up of a booking to another staff member, so that the booking keeps an active follower while the commission stays with its creator.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-048 View booking details and status

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-16 (all actions); BKG-07 actions #17  
Out of scope: bulk hand-over when disabling a user (US-005)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a booking created by Sara and followed by Sara, when follow-up is transferred to Lina, then Lina becomes the follower, receives N-23, and the commission stays with Sara. (BKG-16, BR-039)  
AC-2. Given the follower list, when it opens, then it lists active AD and EM users only. (BKG-16, BR-005)  
AC-3. Given a completed or cancelled booking, when its «المزيد» menu opens, then «نقل المتابعة» is not offered. (WF-21)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] BKG-07 (booking page) is built by US-048 and BKG-01 (booking list) by US-049. «نقل المتابعة» lives in its «المزيد» menu (#17).
- [تعديل مراجعة] AC-1: the commission line comes from US-036. Assert that the line's owner (the creator) is unchanged. N-23 is an in-app notice (NTF-01, US-006) with the text «أصبحتِ مسؤولة عن متابعة 1 حجوزات منها {رقم_الحجز}».
- [تعديل مراجعة] AC-2: the list also leaves out the current follower (FSD BKG-16 field 1). Also build C-112, S-117, the optional note shown in N-23, and the audit line «نقل متابعة من … إلى …».
- [تعديل مراجعة] Build the transfer as one service; US-005 reuses it for the bulk hand-over when a staff member is disabled.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-005** عند تعطيل موظفة تُنقل متابعة حجوزاتها المفتوحة لغيرها، وتبقى عمولاتها المستحقة
- **BR-039** ثلاث مسؤوليات مستقلة في الحجز: مثبّتة الحجز (صاحبة العمولة، ثابتة)، الموظفة…

Workflow (Workflow Document v1.3): WF-21  
Data (ERD v0.1 tables): bookings, notifications  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-16 #1 «نقل»: C-112, S-117
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-112 | نقل متابعة الحجز {الرقم} إلى {الاسم}؟ \[نقل\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-117 | نُقلت متابعة الحجز إلى {الاسم}. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-23 | نقل متابعة حجوزات إلى مستخدمة (تعطيل أخرى أو تغيير «المسؤولة» في حجز) | المسؤولة الجديدة | تطبيق | «أصبحتِ مسؤولة عن متابعة {العدد} حجوزات{ منها رقم_الحجز}.» | BKG-07 أو BKG-01 بفلتر «حجوزاتي» | BR-005 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-16 · نقل المتابعة

**التعريف:** نافذة منبثقة لـ SA وAD وEM (WH لا وصول) لنقل «المسؤولة عن المتابعة» دون تغيير مثبّتة الحجز صاحبة العمولة (BR-039). الدخول من BKG-07، والخروج إليها.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | المسؤولة الجديدة · new_responsible_id | قائمة المستخدمين النشطين (AD، EM) عدا الحالية | نعم | مستخدم نشط | E-001 | فارغ | SET-01 | SA، AD، EM | — |
| 2 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | تظهر في إشعار N-23 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «نقل» | أسفل النافذة | SA، AD، EM | اختيرت مسؤولة | يغيّر المسؤولة | C-112 | S-117 | E-001، E-905، E-900 | N-23 للمسؤولة الجديدة، قيد سجل، والعمولة بلا تغيير |
| 2 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون تغيير | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-039، BR-005 (النقل الجماعي عند تعطيل موظفة في SET-02). **الإشعارات:** N-23. **سجل التدقيق:** «نقل متابعة» من … إلى …

**معايير القبول:** بافتراض حجز مثبّتته سارة ومسؤولته سارة، عندما تُنقل المتابعة إلى لينا، فإن المسؤولة تصبح لينا ويصلها N-23، وتبقى العمولة لسارة.

(Only actions #17 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 17 | «نقل المتابعة» | «المزيد» | SA، AD، EM | ليس منتهياً أو ملغى | يفتح BKG-16 | — | — | — | — |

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
- BKG-16 «نقل المتابعة — DB-2026-0101» (window)
  - Fields and filters: المسؤولة الجديدة · ملاحظة
  - Buttons: إغلاق · نقل · إلغاء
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

## US-049 · List bookings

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
US-049 · List bookings  
Epic: EP06 Bookings · Priority: Must · Execution order: 44 of 99  
As a staff member (EM), I want to list, search and filter all bookings, so that I find any booking and see which ones need action.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-01 actions #1, #3, #4, #5, #6, #7, #8, #9, #10, #11, #16, #17  
Out of scope: reports from the list (US-077, US-078)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed event booking the day after tomorrow with no assignment, when staff open the list, then it shows under «القادمة» with the tag «بدون فري لانسر». (BKG-01, BR-045)  
AC-2. Given a draft dated today, when staff choose the chip «اليوم», then the draft is not listed; it is listed under «المسودات». (BKG-01, A-24)  
AC-3. Given the branch filter «فرع المول», when the user taps «تصدير», then the file holds only Mall branch bookings. (BKG-01, BR-140)  
AC-4. Given a warehouse keeper is signed in, when he opens the bookings list link directly, then the server refuses the request and the no-permission state shows. (BKG-01, BR-004)  
AC-5. Given a staff member (EM), when she opens the list, then she sees all bookings, not only those she follows. (BR-003)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Team decision: build this story right after US-030 (it depends only on US-030). Until it exists, saved bookings cannot be found from the bottom bar or the side menu «الحجوزات».
- [تعديل مراجعة] Row «⋮» items and buttons owned by later stories open the «قيد البناء» placeholder until those stories wire them: «إصدار التنظيمات» (ORG-02), «تعديل» (US-087), «التنظيمات» (US-050), «طباعة العقد» (US-052), «نسخ» (US-044-a), «تقرير اليوم» and «تقرير لفترة» (RPT-02, RPT-03).
- [تعديل مراجعة] AC-1: also build the «غير مؤكد» tag (an assignment or supplier not yet confirmed within 48 hours, BR-055). The red remaining amount shows when it is above 0 and the event is within 7 days or past.
- [تعديل مراجعة] Also build the chip rules exactly: «القادمة» = confirmed, postponed or delivered with today's date or later, plus postponed with no date; «اليوم» = today and not draft or cancelled; default sort ascending for «القادمة» and «اليوم», descending for the rest. Also the «حجوزاتي فقط» filter (follower, creator or team member is the current user).
- [تعديل مراجعة] AC-3: the export adds the FSD extra columns (type, status, creator, suggested price, paid, security, fines, profit, cancel reason, created date). Fines and security are 0 until US-038 and US-039.
- [تعديل مراجعة] NFR-04 (10,000 bookings a year for 5 years): add MySQL indexes on (status, event start), branch, follower and creator. Sorting by remaining needs a stored remaining (or paid) column updated by the payment, fine and cancellation services, because a computed subquery cannot use an index. Search on customer name uses the normalised search column from US-007 or CMP-02 (hamza, ة, ى).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-003** الموظفة ترى جميع الحجوزات، وليس المسندة إليها فقط
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-045** وسم «بدون فري لانسر» في قائمة الحجوزات عند الحجز الذي لم يُعيَّن له أحد بعد
- **BR-140** كل قائمة (حجوزات، عملاء، فري لانسرز، تقييمات، مخزون، إيرادات ومدفوعات)…

Workflow (Workflow Document v1.3): WF-10, WF-40  
Data (ERD v0.1 tables): bookings, booking_assignments  
Non-functional constraints (FSD §12):
- NFR-01 (Performance): Any list (25 rows) or booking page opens in under 2 s on 4G for 95% of requests
- NFR-04 (Volume): 2 branches, 30 concurrent users, 10,000 bookings a year; NFR-01 holds with 5 years of data
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-01 #3 «تصدير»: S-003, E-019, E-020
- [ ] BKG-01 #6 «فلترة»: E-016
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-24 | المسودات لا تظهر في التقويم و«يومي» والتقارير وفحص التعارض. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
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
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #1, #3, #4, #5, #6, #7, #8, #9, #10, #11, #16, #17 of BKG-01 belong to this story; the other action rows are omitted.)

#### BKG-01 · قائمة الحجوزات

**التعريف**

- الوحدة: الحجوزات · المنصة: هاتف (بطاقات) وحاسوب (جدول).

- الأدوار: SA وAD وEM يرون كل الحجوزات في الفرعين (BR-003) ويستخدمون كل الإجراءات. WH: لا وصول (CMP-04، بدون صلاحية).

- الغرض: إيجاد أي حجز بسرعة، ومتابعة القادمة، وبدء حجز جديد، وإصدار تقرير التنظيمات.

- الدخول من: الشريط السفلي أو القائمة الجانبية «الحجوزات»، ونتائج GEN-01، وبطاقات DSH-01.

- الخروج إلى: BKG-07 (فتح حجز)، BKG-02 (حجز جديد)، ORG-02 (إصدار التنظيمات)، BKG-03 إلى BKG-06 (تعديل)، DOC-01 (العقد)، BKG-17 (نسخ).

**التخطيط**

1. الترويسة (CMP-01) بعنوان «الحجوزات».

2. شريط أزرار: «+ حجز جديد»، «إصدار التنظيمات»، «تصدير».

3. شرائح سريعة: القادمة (الافتراضية)، اليوم، المسودات، المنتهية، الملغاة، الكل.

4. حقل البحث وزر «فلترة» (CMP-02) وشرائح الفلاتر المطبقة وعدد النتائج.

5. القائمة (CMP-03).

**القائمة**

- الأعمدة على الحاسوب، وبالترتيب نفسه في البطاقة على الهاتف: رقم الحجز؛ نوع الحجز (أيقونة ونص)؛ نوع المناسبة؛ التاريخ والوقت (للتأجير: الاستلام ← الإرجاع)؛ العميل (الاسم، أو «بدون عميل»)؛ الفرع؛ المكان؛ الحالة (CMP-13)؛ الوسوم: «بدون فري لانسر» لحجز مناسبة مؤكد لا تعيين عليه (BR-045)، و«غير مؤكد» إذا وُجد تعيين أو مورد غير مؤكد خلال 48 ساعة (BR-055)؛ المسؤولة؛ السعر النهائي؛ المتبقي (بالأحمر إن كان أكبر من صفر والمناسبة خلال 7 أيام أو ماضية).

- الترتيب الافتراضي: «القادمة» و«اليوم» حسب التاريخ والوقت تصاعدياً، وباقي الشرائح تنازلياً.

- الأعمدة القابلة للترتيب: رقم الحجز، التاريخ، السعر النهائي، المتبقي، تاريخ الإنشاء.

- الشرائح السريعة: «القادمة» = مؤكد أو مؤجل أو مُسلَّم وتاريخه اليوم أو بعده، والمؤجل بلا تاريخ؛ «اليوم» = تاريخه اليوم وليس مسودة أو ملغى؛ «المسودات» = مسودة؛ «المنتهية» = منتهٍ؛ «الملغاة» = ملغى؛ «الكل» = كل الحالات.

- الفلاتر: الحالة (متعدد)، نوع الحجز (متعدد)، نوع المناسبة (متعدد)، الفرع، الفترة (من، إلى؛ E-016)، المسؤولة، مثبّتة الحجز، «حجوزاتي فقط» (المسؤولة أو المثبّتة أو المعيّنة في الفريق هي المستخدم الحالي)، «بدون فري لانسر»، «غير مؤكد» (فيه تعيين حالته «أُرسلت الرسالة» ولم يُؤشَّر «مؤكد» بعد)، «عليه مبلغ متبقٍ»، «فيه أغراض من المستودع».

- البحث في: رقم الحجز، اسم العميل، رقم العميل، المكان.

- إجراء الصف: النقر يفتح BKG-07، وقائمة «⋮» فيها: «عرض»، «تعديل»، «التنظيمات» (مناسبة)، «طباعة العقد»، «نسخ»، «اتصال بالعميل» و«واتساب العميل» (إن وُجد رقمه). كل بند يظهر حسب جدول الحالات أعلاه.

- الإجراءات الجماعية: لا توجد.

- التصدير: CMP-11 باسم «الحجوزات»، ويضيف: نوع الحجز، الحالة، مثبّتة الحجز، السعر المقترح، المدفوع، التأمين، الغرامات، الربح، سبب الإلغاء، تاريخ الإنشاء.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ حجز جديد» | شريط الأزرار؛ وعلى الهاتف زر «+» في الشريط السفلي | SA، AD، EM | دائماً | يفتح BKG-02 | — | — | — | تنقّل |
| 3 | «تصدير» | شريط الأزرار | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف xlsx، وقيد «تصدير» في السجل |
| 4 | شريحة سريعة (×6) | أعلى القائمة | SA، AD، EM | دائماً | تطبق شرط الشريحة وتلغي الأخرى | — | — | — | تحديث القائمة |
| 5 | حقل البحث و«×» لمسحه | أعلى القائمة | SA، AD، EM | دائماً | CMP-02 | — | — | — | تحديث القائمة |
| 6 | «فلترة» | بجانب البحث | SA، AD، EM | دائماً | يفتح لوحة الفلاتر | — | — | E-016 للفترة | — |
| 7 | «تطبيق» و«مسح الكل» | لوحة الفلاتر | SA، AD، EM | دائماً | تطبيق الفلاتر أو تفريغها وإغلاق اللوحة | — | — | — | تحديث القائمة |
| 8 | «×» على شريحة فلتر | فوق القائمة | SA، AD، EM | عند وجود فلتر مطبق | يزيل ذلك الفلتر | — | — | — | تحديث القائمة |
| 9 | عنوان عمود (حاسوب) | رأس الجدول | SA، AD، EM | للأعمدة القابلة للترتيب | ترتيب تصاعدي ثم تنازلي | — | — | — | — |
| 10 | النقر على صف أو بطاقة | القائمة | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | E-904 | تنقّل |
| 11 | «⋮» ثم «عرض» | الصف | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | — | تنقّل |
| 16 | «⋮» ثم «اتصال بالعميل» و«واتساب العميل» | الصف | SA، AD، EM | للحجز عميل له رقم | CMP-08 | — | — | — | يفتح تطبيق الاتصال أو واتساب |
| 17 | «تحميل المزيد» (هاتف) وأرقام الصفحات (حاسوب) | أسفل القائمة | SA، AD، EM | توجد نتائج أخرى | CMP-03 | — | — | E-900 | — |

**الحالات:** التحميل والخطأ والصلاحية والإنترنت حسب CMP-04. فارغة: «لا توجد حجوزات بعد.» مع زر «+ حجز جديد». بدون نتائج: CMP-04.

**قواعد العمل:** BR-003 (الكل يرى كل الحجوزات)، BR-045 (وسم بدون فري لانسر)، BR-140 (التصدير)، A-24 (المسودة لا تظهر في «القادمة» و«اليوم»).

**الإشعارات:** لا ترسل الشاشة إشعارات.

**سجل التدقيق:** «تصدير» فقط.

**معايير القبول**

1. بافتراض وجود حجز مناسبة مؤكد بعد غد دون أي تعيين، عندما تفتح الموظفة القائمة، فإن الحجز يظهر في «القادمة» بوسم «بدون فري لانسر».

2. بافتراض مسودة تاريخها اليوم، عندما تختار الموظفة شريحة «اليوم»، فإن المسودة لا تظهر، وتظهر في شريحة «المسودات».

3. بافتراض فلتر الفرع «فرع المول» مطبق، عندما تنقر «تصدير»، فإن الملف لا يحوي إلا حجوزات فرع المول.

4. بافتراض موظف المستودع مسجل دخوله، عندما يفتح رابط قائمة الحجوزات مباشرة، فإن الخادم يرفض الطلب وتظهر حالة «بدون صلاحية».

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-01 «الحجوزات»
  - Table columns: رقم الحجز · النوع · نوع المناسبة · التاريخ والوقت ▲ · العميل · الفرع · المكان · الحالة · الوسوم · المسؤولة · السعر النهائي · المتبقي
  - Buttons: حجز جديد · إصدار التنظيمات · تصدير · القادمة · اليوم · المسودات · المنتهية · الملغاة · الكل · تقرير اليوم · تقرير لفترة · مسح · فلترة · إجراءات DB-2026-0102 · إجراءات DB-2026-0104 · إجراءات DB-2026-0101 · إجراءات DB-2026-0105 · إجراءات DB-2026-0116 · إجراءات DB-2026-0122 · إجراءات DB-2026-0107 · إجراءات DB-2026-0108 · إجراءات DB-2026-0125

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

## US-087 · Edit a booking and notify only the people affected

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
US-087 · Edit a booking and notify only the people affected  
Epic: EP06 Bookings · Priority: Must · Execution order: 62 of 99  
As a staff member (EM), I want to edit a booking and send change messages only to the people affected, so that changes reach the right people without spamming everyone.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-036 Confirm an event booking after the deposit
- US-012 Maintain WhatsApp message templates
- US-037-a Assign, edit and remove team members
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-07 actions #6, #23; BKG-03 actions #29; BKG-01 actions #12  
Out of scope: creating bookings (US-030); lines dialog rules (US-034)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed booking with two freelancers and a customer with a number, when the start time changes and the user saves, then C-113 lists the three, and after «حفظ وإرسال» N-03 reaches both freelancers and N-07 the customer. (BKG-03, BR-123)  
AC-2. Given a confirmed booking, when only a costume colour or only the final price changes, then it saves without C-113 and without messages. (BKG-03, BR-123)  
AC-3. Given a final price of 600, when the user changes it to 550 and saves, then the audit holds old 600 and new 550 with the user's name and the time. (BKG-03, BR-006)  
AC-4. Given a completed or cancelled booking, when the user tries to edit it, then E-118 shows and the booking opens read-only. (WF-14, BR-032)  
AC-5. Given a confirmed booking with a supplier item, when the item's dates change and the booking is saved, then the supplier receives N-11 with the change summary. (N-11, BR-123, BR-127)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Split into two PRs: US-087a edit mode for confirmed and postponed bookings (step 3 read-only with «إدارة الفريق من صفحة الحجز», step 4 change summary without payment fields), the «تعديل» entry from BKG-07 #6 and BKG-01 #12 for all four booking types (the henna, rental and sale edit modes already exist), E-118, the version check E-905, and an audit line for every changed field (AC-3, AC-4); US-087b change detection, C-113 recipients, messages, warehouse task updates and commission recalculation (AC-1, AC-2, AC-5).
- [تعديل مراجعة] Drafts are edited in create mode, built in US-030. This story covers the other statuses only.
- [تعديل مراجعة] Also covers, moved from US-034-c AC-2: adding a supplier item to a confirmed booking sends N-10 to the supplier and creates its cost payable. Removing a supplier item sends N-11 with the cancellation text and cancels its unpaid payable.
- [تعديل مراجعة] Also build: changing lines updates the warehouse tasks with the tag «معدّلة» and sends N-18 (no WhatsApp); changing the final price recalculates the commission line, and if that month's statement is marked paid the difference goes to the current month as an adjustment line (A-37, A-90); a change of event type also sends N-03, N-07 and N-11 (FSD BKG-03 rule 4).
- [تعديل مراجعة] AC-2: role, colour and fee changes send no message (UC-08 is decided by this criterion and the prototype).
- [تعديل مراجعة] Collect the changes by comparing the saved booking with the form before saving, inside the transaction. Queue the messages only after commit, so that a failed save sends nothing.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-006** لا حذف نهائي من الواجهة: سلة محذوفات تستعيد منها المديرة، وسجل لكل إنشاء…
- **BR-032** حالات الحجز: مسودة (قبل العربون)، مؤكد (بعد العربون)، منتهٍ، مؤجل، ملغى، مع…
- **BR-064** إذا عُدّلت أغراض الحجز أو موعده بعد إنشاء المهمة تُحدّث المهمة ويظهر عليها…
- **BR-123** رسائل التعديل تصل المتأثرين بالتعديل فقط
- **BR-127** رسالة تلقائية للمورد عند تأكيد حجز فيه أغراض من المخزون الخارجي (الصنف،…

Workflow (Workflow Document v1.3): WF-14, WF-71  
Data (ERD v0.1 tables): bookings, booking_items, booking_assignments, messages, warehouse_tasks, payables, commissions, audit_logs  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-27: The booking edit flow (WF-14: edit, recipients list C-113, change messages) had no story in v0.2. Added as US-087.
- New story in v1.0 (UC-27): the FSD edit flow (WF-14) had no story in v0.2.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-07 #6 «تعديل»: E-118
- [ ] BKG-03 #29 «حفظ التعديلات»: C-113, S-103, E-021, E-118
- [ ] BKG-03 field 3 العميل: W-109
- [ ] BKG-03 field 4 التاريخ: E-005
- [ ] BKG-03 field 5 وقت البداية: E-006
- [ ] BKG-03 field 6 وقت النهاية: E-006, E-007
- [ ] BKG-03 field 8 رابط الخريطة: E-017
- [ ] BKG-03 field 11 صور مرفقة: E-010, E-013
- [ ] BKG-03 field 13 البنود: W-101
- [ ] BKG-03 field 15 السعر النهائي: E-003
- [ ] BKG-03 field 16 عناصر الحفل: E-014
- [ ] BKG-03 field 22 العربون: E-101, E-003, E-102
- [ ] BKG-03 field 23 طريقة الدفع: E-103, E-127, E-128, E-129
- [ ] BKG-03 field 24 الصندوق: E-401
- [ ] BKG-03 field 26 مبلغ التأمين: E-003, E-120
- [ ] BKG-01 #12 «⋮» ثم «تعديل»: E-118
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-021 | راجع الحقول المظللة بالأحمر. |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-103 | تم حفظ التعديلات. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #6, #23 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 6 | «تعديل» | شريط الإجراءات | SA، AD، EM | الحالة تسمح (6.1.1) | يفتح نموذج نوعه (BKG-03 إلى BKG-06) بوضع التعديل | — | — | E-118 | تنقّل |
| 23 | «تعديل البنود» | البنود والأسعار | SA، AD، EM | الحالة تسمح بالتعديل | يفتح النموذج على قسم البنود | — | — | — | — |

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

(Only actions #29 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 29 | «حفظ التعديلات» | أسفل الخطوة 4 | SA، AD، EM | تعديل حجز غير مسودة | يتحقق من الحقول، ويحسب التغييرات، ويحفظ | C-113 إذا كانت التغييرات تُرسل رسائل، وإلا دون تأكيد | S-103 | E-021، E-905، E-118، E-900 | قيود سجل لكل حقل تغيّر؛ رسائل حسب التغيير (القواعد أدناه)؛ تحديث مهام المستودع بوسم «معدّلة»؛ إعادة حساب العمولة؛ ثم BKG-07 |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

#### BKG-07

(Only actions #12 of BKG-01 belong to this story; the other action rows are omitted.)

#### BKG-01 · قائمة الحجوزات

**التعريف**

- الوحدة: الحجوزات · المنصة: هاتف (بطاقات) وحاسوب (جدول).

- الأدوار: SA وAD وEM يرون كل الحجوزات في الفرعين (BR-003) ويستخدمون كل الإجراءات. WH: لا وصول (CMP-04، بدون صلاحية).

- الغرض: إيجاد أي حجز بسرعة، ومتابعة القادمة، وبدء حجز جديد، وإصدار تقرير التنظيمات.

- الدخول من: الشريط السفلي أو القائمة الجانبية «الحجوزات»، ونتائج GEN-01، وبطاقات DSH-01.

- الخروج إلى: BKG-07 (فتح حجز)، BKG-02 (حجز جديد)، ORG-02 (إصدار التنظيمات)، BKG-03 إلى BKG-06 (تعديل)، DOC-01 (العقد)، BKG-17 (نسخ).

**التخطيط**

1. الترويسة (CMP-01) بعنوان «الحجوزات».

2. شريط أزرار: «+ حجز جديد»، «إصدار التنظيمات»، «تصدير».

3. شرائح سريعة: القادمة (الافتراضية)، اليوم، المسودات، المنتهية، الملغاة، الكل.

4. حقل البحث وزر «فلترة» (CMP-02) وشرائح الفلاتر المطبقة وعدد النتائج.

5. القائمة (CMP-03).

**القائمة**

- الأعمدة على الحاسوب، وبالترتيب نفسه في البطاقة على الهاتف: رقم الحجز؛ نوع الحجز (أيقونة ونص)؛ نوع المناسبة؛ التاريخ والوقت (للتأجير: الاستلام ← الإرجاع)؛ العميل (الاسم، أو «بدون عميل»)؛ الفرع؛ المكان؛ الحالة (CMP-13)؛ الوسوم: «بدون فري لانسر» لحجز مناسبة مؤكد لا تعيين عليه (BR-045)، و«غير مؤكد» إذا وُجد تعيين أو مورد غير مؤكد خلال 48 ساعة (BR-055)؛ المسؤولة؛ السعر النهائي؛ المتبقي (بالأحمر إن كان أكبر من صفر والمناسبة خلال 7 أيام أو ماضية).

- الترتيب الافتراضي: «القادمة» و«اليوم» حسب التاريخ والوقت تصاعدياً، وباقي الشرائح تنازلياً.

- الأعمدة القابلة للترتيب: رقم الحجز، التاريخ، السعر النهائي، المتبقي، تاريخ الإنشاء.

- الشرائح السريعة: «القادمة» = مؤكد أو مؤجل أو مُسلَّم وتاريخه اليوم أو بعده، والمؤجل بلا تاريخ؛ «اليوم» = تاريخه اليوم وليس مسودة أو ملغى؛ «المسودات» = مسودة؛ «المنتهية» = منتهٍ؛ «الملغاة» = ملغى؛ «الكل» = كل الحالات.

- الفلاتر: الحالة (متعدد)، نوع الحجز (متعدد)، نوع المناسبة (متعدد)، الفرع، الفترة (من، إلى؛ E-016)، المسؤولة، مثبّتة الحجز، «حجوزاتي فقط» (المسؤولة أو المثبّتة أو المعيّنة في الفريق هي المستخدم الحالي)، «بدون فري لانسر»، «غير مؤكد» (فيه تعيين حالته «أُرسلت الرسالة» ولم يُؤشَّر «مؤكد» بعد)، «عليه مبلغ متبقٍ»، «فيه أغراض من المستودع».

- البحث في: رقم الحجز، اسم العميل، رقم العميل، المكان.

- إجراء الصف: النقر يفتح BKG-07، وقائمة «⋮» فيها: «عرض»، «تعديل»، «التنظيمات» (مناسبة)، «طباعة العقد»، «نسخ»، «اتصال بالعميل» و«واتساب العميل» (إن وُجد رقمه). كل بند يظهر حسب جدول الحالات أعلاه.

- الإجراءات الجماعية: لا توجد.

- التصدير: CMP-11 باسم «الحجوزات»، ويضيف: نوع الحجز، الحالة، مثبّتة الحجز، السعر المقترح، المدفوع، التأمين، الغرامات، الربح، سبب الإلغاء، تاريخ الإنشاء.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 12 | «⋮» ثم «تعديل» | الصف | SA، AD، EM | الحالة تسمح (6.1.1) | يفتح نموذج نوعه في وضع التعديل | — | — | E-118 | تنقّل |

**الحالات:** التحميل والخطأ والصلاحية والإنترنت حسب CMP-04. فارغة: «لا توجد حجوزات بعد.» مع زر «+ حجز جديد». بدون نتائج: CMP-04.

**قواعد العمل:** BR-003 (الكل يرى كل الحجوزات)، BR-045 (وسم بدون فري لانسر)، BR-140 (التصدير)، A-24 (المسودة لا تظهر في «القادمة» و«اليوم»).

**الإشعارات:** لا ترسل الشاشة إشعارات.

**سجل التدقيق:** «تصدير» فقط.

**معايير القبول**

1. بافتراض وجود حجز مناسبة مؤكد بعد غد دون أي تعيين، عندما تفتح الموظفة القائمة، فإن الحجز يظهر في «القادمة» بوسم «بدون فري لانسر».

2. بافتراض مسودة تاريخها اليوم، عندما تختار الموظفة شريحة «اليوم»، فإن المسودة لا تظهر، وتظهر في شريحة «المسودات».

3. بافتراض فلتر الفرع «فرع المول» مطبق، عندما تنقر «تصدير»، فإن الملف لا يحوي إلا حجوزات فرع المول.

4. بافتراض موظف المستودع مسجل دخوله، عندما يفتح رابط قائمة الحجوزات مباشرة، فإن الخادم يرفض الطلب وتظهر حالة «بدون صلاحية».

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-07 «DB-2026-0101»
  - Tabs: الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل
  - Buttons: الخريطة · اتصال · واتساب · الإجمالي المستحق 650 د.أ المدفوع 350 د.أ المتبقي 300 د.أ · تعديل · تسجيل دفعة · التنظيمات · المزيد · الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل · فتح التنظيمات · التفاصيل
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
- BKG-01 «الحجوزات»
  - Table columns: رقم الحجز · النوع · نوع المناسبة · التاريخ والوقت ▲ · العميل · الفرع · المكان · الحالة · الوسوم · المسؤولة · السعر النهائي · المتبقي
  - Buttons: حجز جديد · إصدار التنظيمات · تصدير · القادمة · اليوم · المسودات · المنتهية · الملغاة · الكل · تقرير اليوم · تقرير لفترة · مسح · فلترة · إجراءات DB-2026-0102 · إجراءات DB-2026-0104 · إجراءات DB-2026-0101 · إجراءات DB-2026-0105 · إجراءات DB-2026-0116 · إجراءات DB-2026-0122 · إجراءات DB-2026-0107 · إجراءات DB-2026-0108 · إجراءات DB-2026-0125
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

## US-038 · Record a security deposit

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
US-038 · Record a security deposit  
Epic: EP06 Bookings · Priority: Should · Execution order: 74 of 99  
As a staff member (EM), I want to record, edit and refund a security deposit, so that the deposit is tracked apart from the booking price.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-11 (all actions); BKG-07 actions #37, #38, #39; BKG-03 actions #26  
Out of scope: fines (US-039)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an amount without a type, when the user taps «تسجيل التأمين», then E-001 shows under «النوع». (BKG-11, BR-081)  
AC-2. Given a refundable security of 100 with a 30 JOD fine deducted from it, when refund mode opens, then the amount to refund is 70, and after confirming, a «رد تأمين» of 70 shows as paid in FIN-02. (BKG-11, A-54)  
AC-3. Given a non-refundable security, when the user opens the tab, then «رد التأمين» is not shown. (BKG-11, BR-081)  
AC-4. Given a security deposit, when the booking price, remaining and profit are shown, then the security is not part of them. (BR-081, A-56)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Also covers US-030 AC-2 (moved): «+ تأمين» on the create and draft form (BKG-03 #26, fields 26–28), with E-120 «اختر نوع التأمين: مسترد أو غير مسترد.» when an amount has no type. A security amount typed on a draft is open decision UC-07: the prototype keeps it on the draft unrecorded and records it only on «حفظ وتأكيد» from the form (not when the draft is confirmed from BKG-10). Follow the prototype until the team decides.
- [تعديل مراجعة] AC-2 needs a fine taken from the security deposit, which comes in US-039 (the next story). Create the fine with a factory in this test.
- [تعديل مراجعة] One security deposit per booking (A-56). The amount cannot be changed after it is recorded (A-53); to correct it, the entry is cancelled in FIN-01 and the deposit recorded again. MySQL has no partial unique index: enforce «one active deposit per booking» with a generated column that is NULL for cancelled rows plus a unique index, or a locked check in the service.
- [تعديل مراجعة] Also add W-103 «a refundable deposit has not been returned» to the cancel window (BKG-14, US-041) and to the completion window (BKG-15, US-042). Both were built before this story.
- [تعديل مراجعة] Also build: revenue entry of type «تأمين» with status «بانتظار التأكيد», outside profit (A-16, BR-084); refund creates a FIN-02 movement «رد تأمين» with status «مدفوع» on the chosen box; C-110, S-110, S-111; refund is allowed even on completed and cancelled bookings (FSD 6.1.1 table); recording and editing are not allowed on drafts.
- [تعديل مراجعة] AC-4 overlaps US-048 AC-4: test it once, through the profit and remaining services.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-081** التأمين: حقل اختياري في صفحة الحجز، منفصل عن العربون وعن سعر الحجز. إذا عُبّئ…

Workflow (Workflow Document v1.3): WF-17, WF-68  
Data (ERD v0.1 tables): booking_security, transactions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-07: A security deposit typed on a draft is accepted by BKG-03 acceptance 7, but §6.1.1 allows no security on a draft.
- Refund accounting is conflict C-02 in the ERD (cancel revenue or record an outflow).
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-11 #1 «تسجيل التأمين»: S-110, E-003, E-116, E-401
- [ ] BKG-11 #2 «حفظ»: S-001
- [ ] BKG-11 #3 «رد التأمين»: C-110, S-111, E-116, E-401
- [ ] BKG-11 field 1 المبلغ: E-003
- [ ] BKG-11 field 4 الصندوق: E-401
- [ ] BKG-11 field 5 التاريخ والوقت: E-116, E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-54 | رد التأمين يكون بكامل المتاح بعد خصم الغرامات. |
| A-56 | تأمين واحد لكل حجز. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-004 | هل تنتهي المناسبة بعد منتصف الليل؟ \[نعم، في اليوم التالي\]\[تعديل الوقت\] |
| C-101 | توجد بنود في الحجز، وستُضاف بنود الباقة إليها دون حذف الموجود. متابعة؟ \[إضافة الباقة\]\[تراجع\] |
| C-103 | تأكيد الحجز بعربون {المبلغ} د.أ؟ ستُرسل رسائل التأكيد للعميل والفريق والموردين وتُنشأ مهام المستودع. \[تأكيد\]\[تراجع\] |
| C-109 | التاريخ المختار في الماضي ({التاريخ}). هل تريد المتابعة؟ \[متابعة\]\[تعديل التاريخ\] |
| C-110 | رد تأمين {المبلغ} د.أ من صندوق {الفرع}؟ \[رد التأمين\]\[تراجع\] |
| C-113 | حفظ التعديلات؟ ستُرسل رسائل التحديث إلى: {القائمة}. \[حفظ وإرسال\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| C-117 | تغيير الفرع يعيد تسعير البنود بأسعار {الفرع}. متابعة؟ \[تغيير الفرع\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-101 | أدخل مبلغ العربون لتأكيد الحجز. |
| E-102 | المبلغ أكبر من المتبقي على الحجز ({المتبقي} د.أ). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-116 | لا يمكن أن يكون التاريخ والوقت في المستقبل. |
| E-118 | لا يمكن تعديل حجز ملغى أو منتهٍ. |
| E-120 | اختر نوع التأمين: مسترد أو غير مسترد. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |
| S-110 | تم تسجيل التأمين. |
| S-111 | تم رد التأمين. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |
| W-109 | بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-03 | تغيير التاريخ أو الوقت أو المكان أو دور الشخص أو لون لباسه أو أجره في حجز مؤكد | الفري لانسرز المتأثرون | واتساب | «تحديث على مناسبة يوم {التاريخ}: {ملخص_التغيير}. الموعد الآن: {التاريخ} الساعة {الوقت} في {المكان}. دورك: {الدور}.» | — | BR-121، BR-123 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-07 | تغيير التاريخ أو الوقت أو المكان في حجز مؤكد | العميل | واتساب | «تم تحديث حجزك رقم {رقم_الحجز}: {ملخص_التغيير}.» | — | BR-122، BR-123 |
| N-10 | تأكيد حجز فيه مخزون خارجي، أو إضافة مخزون خارجي لحجز مؤكد | المورد | واتساب | «مرحباً {اسم_المورد}، نطلب منكم لمناسبة يوم {التاريخ}: {الأصناف_والكميات}. الاستلام: {موعد_الاستلام}، والإرجاع: {موعد_الإرجاع}. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-127 |
| N-11 | تعديل المخزون الخارجي أو مواعيده أو حذفه من حجز مؤكد | المورد | واتساب | «تحديث على طلب مناسبة يوم {التاريخ}: {ملخص_التغيير}.» أو للحذف: «تم إلغاء طلب {الأصناف} لمناسبة يوم {التاريخ}.» | — | BR-127، BR-123 |
| N-17 | إنشاء مهمة تجهيز (عند تأكيد حجز فيه أغراض من المستودع) | كل موظفي المستودع | تطبيق | «مهمة تجهيز جديدة ليوم {التاريخ} الساعة {الوقت} ({العدد} أغراض).» | WH-02 | BR-061 |
| N-18 | تعديل مهمة أو تعليقها أو إلغاؤها، أو إلغاء شحنة منتظرة أو تعديلها | كل موظفي المستودع | تطبيق | «تم تعديل مهمة {رقم_المهمة}: {ملخص_التغيير}.» أو «أُلغيت مهمة {رقم_المهمة}.» أو «عُلّقت مهمة {رقم_المهمة} حتى يتحدد موعد جديد.» أو «أُلغيت الشحنة {رقم_الأمر}.» | WH-02 أو WH-03 أو WH-04 | BR-064 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-10 | اختيار العميل | حقل بحث بالاسم أو الرقم يبدأ بعد حرفين ويعرض حتى 10 نتائج (الاسم، الرقم، عدد الحجوزات، الرصيد الدائن إن وُجد، ورصيد نقاط الولاء إن وُجد «{ن} نقطة»). بعد اختيار العميل يظهر تحت الحقل سطر «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ» لما وُجد منهما (BR-195). أسفل النتائج: «+ عميل جديد» يفتح CUS-02 بالاسم والرقم فقط ويعود بالعميل محدداً، و«بدون عميل» يترك الحقل فارغاً. إذا كُتب رقم مسجل لعميل آخر تظهر C-301 «هذا الرقم مسجل للعميل {الاسم}. هل تريد اختياره؟» \[اختيار العميل\] \[تراجع\] |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_security | التأمين | booking_id (فريد)، amount_fils، refundable، status (held، refunded، non_refundable)، deducted_fils، refunded_at، refund_transaction_id، note | transactions |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-11 · التأمين: تسجيل، تعديل، رد

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة بثلاثة أوضاع.

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: تسجيل مبلغ الضمان المنفصل عن سعر الحجز ونوعه، وردّه إن كان مسترداً (BR-081).

- الدخول من: تبويب «التأمين والغرامات» في BKG-07.

- الخروج إلى: BKG-07.

**الحقول — وضع التسجيل (وفي وضع التعديل تُعدَّل الحقول 2 و6 فقط)**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | المبلغ · amount | CMP-07 | نعم | أكبر من صفر | E-001، E-003 | فارغ | — | SA، AD، EM (في التسجيل فقط) | لا يُعدَّل بعد التسجيل؛ لتصحيحه يُلغى قيده من FIN-01 ثم يُسجَّل من جديد \[ASSUMPTION A-53\] |
| 2 | النوع · security_type | اختيار: مسترد، غير مسترد | نعم | — | E-001 | لا شيء محدد | — | SA، AD، EM | إلزامي بمجرد وجود مبلغ (BR-081) |
| 3 | طريقة الدفع · method | اختيار: نقداً، كليك، تحويل بنكي | نعم | — | E-001 | نقداً | — | SA، AD، EM | — |
| 4 | الصندوق · cash_branch_id | قائمة الفروع | نعم | اليوم غير مسكّر | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | — |
| 5 | التاريخ والوقت · received_at | تاريخ ووقت | نعم | ليس في المستقبل | E-001، E-116، E-401 | الآن | — | SA، AD، EM | — |
| 6 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |

**وضع الرد:** يعرض للقراءة: المبلغ المحتفظ به، المخصوم للغرامات، و«المبلغ الذي سيُرد» = المحتفظ به − المخصوم (لا يُعدَّل؛ الخصم يتم بغرامة فقط) \[ASSUMPTION A-54\]؛ وحقول تُدخل: طريقة الرد (نقداً، كليك، تحويل بنكي؛ إلزامي؛ E-001)، الصندوق (إلزامي؛ E-001، E-401؛ افتراضياً صندوق التأمين)، التاريخ والوقت (الآن؛ E-116)، ملاحظة (255).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «تسجيل التأمين» | أسفل النافذة | SA، AD، EM | وضع التسجيل | يتحقق ويسجل التأمين «محتفظ به» أو «غير مسترد» | — | S-110 | E-001، E-003، E-116، E-401، E-900 | قيد إيراد نوعه «تأمين» بانتظار التأكيد، لا يدخل في الربح (BR-084) \[ASSUMPTION A-16\]، وقيد سجل |
| 2 | «حفظ» | أسفل النافذة | SA، AD، EM | وضع التعديل | يحفظ النوع والملاحظة | — | S-001 | E-001، E-905، E-900 | قيد سجل بالقيمة السابقة والجديدة |
| 3 | «رد التأمين» | أسفل النافذة | SA، AD، EM | وضع الرد والمبلغ الذي سيُرد أكبر من صفر | يسجل الرد | C-110 | S-111 | E-001، E-116، E-401، E-905، E-900 | حركة في FIN-02 نوعها «رد تأمين» بحالة «مدفوع» على الصندوق المختار، والتأمين «مُسترد» (BR-081)، وقيد سجل |
| 4 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون تغيير | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-081، BR-084 (التأمين خارج الربح — انظر OQ-01 في 14 للتأمين غير المسترد)، BRD 6 ثانياً. تأمين واحد لكل حجز \[ASSUMPTION A-56\]. **الإشعارات:** لا توجد. **سجل التدقيق:** تسجيل التأمين، تعديل نوعه، ردّه.

**معايير القبول**

1. بافتراض إدخال مبلغ دون اختيار النوع، عندما تنقر «تسجيل التأمين»، فإن E-001 يظهر تحت «النوع».

2. بافتراض تأمين مسترد 100 وغرامة 30 مخصومة منه، عندما تفتح وضع الرد، فإن المبلغ الذي سيُرد 70، وبعد التأكيد تظهر حركة «رد تأمين» 70 مدفوعة في FIN-02.

3. بافتراض تأمين «غير مسترد»، عندما تفتح الموظفة التبويب، فإن زر «رد التأمين» لا يظهر.

(Only actions #37, #38, #39 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 37 | «+ تسجيل تأمين» | التأمين والغرامات | SA، AD، EM | مناسبة أو تأجير غير مسودة وغير منتهٍ أو ملغى، ولا يوجد تأمين | يفتح BKG-11 بوضع التسجيل | — | — | — | — |
| 38 | «تعديل التأمين» | التأمين والغرامات | SA، AD، EM | تأمين «محتفظ به» لم يُرد | يفتح BKG-11 بوضع التعديل | — | — | — | — |
| 39 | «رد التأمين» | التأمين والغرامات | SA، AD، EM | تأمين مسترد لم يُرد | يفتح BKG-11 بوضع الرد | — | — | — | — |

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

(Only actions #26 of BKG-03 belong to this story; the other action rows are omitted.)

#### BKG-03 · نموذج حجز مناسبة (إنشاء وتعديل)

**التعريف**

- الوحدة: الحجوزات · المنصة: على الهاتف أربع خطوات، خطوة في كل شاشة مع مؤشر خطوات أعلاها وأزرار أسفلها؛ على الحاسوب الخطوات أقسام في صفحة واحدة مع فهرس جانبي.

- الأدوار: SA وAD وEM: كل الحقول والإجراءات. WH: لا وصول.

- الغرض: إنشاء حجز مناسبة أو تعديله بأقل كتابة ممكنة (BR-030).

- الدخول من: BKG-02، زر «تعديل» في BKG-07، «⋮ تعديل» في BKG-01، BKG-17 (الحجز المنسوخ).

- الخروج إلى: BKG-07 بعد الحفظ، أو الشاشة السابقة عند الإغلاق.

- أوضاع الشاشة: إنشاء؛ تعديل مسودة (كالإنشاء)؛ تعديل حجز مؤكد أو مؤجل (الخطوة 3 للعرض فقط، والخطوة 4 مراجعة التغييرات دون حقول دفع).

**التخطيط**

1. الترويسة: «حجز مناسبة جديد» أو «تعديل الحجز {الرقم}»، وزر «×».

2. مؤشر الخطوات: 1 الأساسيات · 2 البنود والأسعار · 3 الفريق · 4 الدفع والمراجعة. الخطوة التي فيها خطأ تظهر عليها نقطة حمراء.

3. محتوى الخطوة.

4. شريط سفلي ثابت: «السعر النهائي» و«المتبقي»، ثم أزرار الخطوة.

**الحقول — الخطوة 1: الأساسيات**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch_id | قائمة | نعم | فرع نشط | E-001 | فرع المستخدم | SET-03 | SA، AD، EM | يحدد أسعار البنود وصندوق العربون. تغييره بعد إضافة بنود يُظهر C-117 \[ASSUMPTION A-45\] |
| 2 | نوع المناسبة · event_type_id | قائمة | نعم | قيمة نشطة | E-001 | فارغ | SET-04 «أنواع المناسبات» | SA، AD، EM | BR-020 |
| 3 | العميل · customer_id | CMP-10 | لا | — | — | بدون عميل | CUS | SA، AD، EM | إذا لم يكن للعميل رقم يظهر تحت الحقل W-109 «بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.» (BR-031) |
| 4 | التاريخ · event_date | تاريخ (CMP-09) | نعم | تاريخ صالح. التاريخ الماضي يُظهر C-109 | E-001، E-005 | التاريخ الممرَّر من التقويم، وإلا فارغ | — | SA، AD، EM | — |
| 5 | وقت البداية · start_time | وقت (CMP-09) | نعم للتأكيد | وقت صالح | E-001، E-006 | فارغ | — | SA، AD، EM | — |
| 6 | وقت النهاية · end_time | وقت (CMP-09) | نعم للتأكيد | بعد البداية، وإلا C-004 | E-001، E-006، E-007 | البداية + 3 ساعات عند اختيار البداية | — | SA، AD، EM | \[ASSUMPTION A-22\] لما بعد منتصف الليل |
| 7 | المكان · venue | نص (100) | نعم للتأكيد | — | E-001، E-009 | فارغ | اقتراحات من الأماكن المستخدمة سابقاً أثناء الكتابة | SA، AD، EM | يظهر في رسائل الفريق وفي التنظيمات (BR-042) |
| 8 | رابط الخريطة · map_url | رابط | لا | يبدأ بـ https:// | E-017 «أدخل رابطاً صحيحاً يبدأ بـ https://.» | فارغ | — | SA، AD، EM | يُرسل في رسائل الفريق |
| 9 | العنوان التفصيلي · address | نص (300) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 10 | ملاحظات · notes | نص متعدد الأسطر (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | لا تظهر في العقد |
| 11 | صور مرفقة · attachments | CMP-06 (حتى 10) | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | — |

**الحقول — الخطوة 2: البنود والأسعار**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 12 | الباقة · package_id | قائمة بحث | لا | باقة نشطة في الفرع | — | فارغ | CAT-05 | SA، AD، EM | تُضاف سطراً واحداً بسعر الباقة في الفرع، وتحته بنودها بوسم «ضمن الباقة» وسعر صفر قابل للتعديل (BR-013) \[ASSUMPTION A-47\]. إذا وُجدت بنود يظهر C-101 |
| 13 | البنود · booking_items | قائمة مجمّعة | لا | — | — | فارغة | BKG-08 | SA، AD، EM | المجموعات: الباقة، الخدمات، الكوشة، أغراض المخزون، المخزون الخارجي، المنتجات، طلبات أخرى (BR-085)، مدفوعات خارجية (BR-083). كل سطر: الاسم والخيارات، الكمية، سعر الوحدة، الإجمالي، تحذير W-101 إن وُجد تعارض (BR-036) |
| 14 | السعر المقترح · suggested_price | محسوب للقراءة | — | — | — | مجموع البنود على الزبون | — | لا أحد | لا يشمل مبالغ الفريق ولا المدفوعات الخارجية لأنها تكاليف \[ASSUMPTION A-36\] |
| 15 | السعر النهائي · final_price | CMP-07 | نعم للتأكيد | أكبر من صفر | E-001، E-003 | يساوي المقترح ويتبعه حتى يُعدَّل يدوياً | — | SA، AD، EM | يظهر تحته الفرق: «أقل من المقترح بـ {س} د.أ» أو «أعلى من المقترح بـ {س} د.أ». لا حد ولا موافقة، وكل تعديل مسجل (BR-034) |
| 16 | عناصر الحفل · contract_elements | قائمة (عنصر + تفاصيل نص 300) | لا | العنصر لا يتكرر | E-014 | فارغة | SET-04 «عناصر الحفل» | SA، AD، EM | تُدخل الموظفة المطلوب فقط، والباقي يظهر في العقد «لا ينطبق» (BR-044) |

**الحقول — الخطوة 3: الفريق**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 17 | التعيينات · booking_assignments | قائمة | لا | — | — | فارغة | BKG-09 | SA، AD، EM (في الإنشاء والمسودة) | كل سطر: الاسم، الدور، المبلغ، لون اللباس. التأكيد لا يشترط الفريق (BR-033) |
| 18 | المواصلات · transport_type | اختيار: بدون، سائق، تطبيق نقل | لا | — | — | بدون | — | SA، AD، EM | BR-048 |
| 19 | السائق · driver | بحث أشخاص | نعم إذا «سائق» | — | E-001 | فارغ | الفري لانسرز بدور «سائق» أولاً، ثم المديرة والموظفات | SA، AD، EM | اختيار فري لانسر يفتح BKG-09 بدور «سائق» لإدخال المبلغ. السائق نفسه قد يخدم عدة حجوزات (BR-048) |
| 20 | مثبّتة الحجز · created_by | للقراءة | — | — | — | المستخدم الحالي | — | لا أحد | BR-039 |
| 21 | المسؤولة عن المتابعة · responsible_user_id | للقراءة | — | — | — | المستخدم الحالي | — | يُنقل من BKG-16 | BR-039 |

**الحقول — الخطوة 4: الدفع والمراجعة** (الحقول 22 إلى 28 في الإنشاء وتعديل المسودة فقط)

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 22 | العربون · deposit_amount | CMP-07 | نعم للتأكيد | أكبر من صفر ولا يتجاوز السعر النهائي | E-101، E-003، E-102 | فارغ | — | SA، AD، EM | يُسجَّل دفعةً من نوع «عربون» (BR-086) |
| 23 | طريقة الدفع · payment_method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا وُجد عربون | «رصيد العميل» لا يتجاوز الرصيد المتاح؛ «نقاط الولاء»: النقاط = المبلغ × عدد النقاط للدينار، عدد صحيح لا يقل عن أقل استبدال ولا يتجاوز رصيد النقاط | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | «رصيد العميل» يظهر فقط إن كان للعميل رصيد، ولا يؤثر على الصندوق (BR-080). «نقاط الولاء» تظهر فقط إن كان للحجز عميل رصيده يبلغ أقل استبدال، بجانبها «{ن} نقطة = {ق} د.أ»؛ لا تؤثر على الصندوق ولا تكسب نقاطاً (BR-190، BR-193، BR-194) \[ASSUMPTION A-106\] |
| 24 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا وُجد عربون بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر لهذا الصندوق | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | BR-094 |
| 25 | رقم المرجع · reference_no | نص (50) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر لكليك والتحويل |
| 26 | مبلغ التأمين · security_amount | CMP-07، داخل قسم «+ تأمين» المطوي | لا | أكبر من صفر | E-003، E-120 | فارغ | — | SA، AD، EM | BR-081 |
| 27 | نوع التأمين · security_type | اختيار: مسترد، غير مسترد | نعم إذا وُجد مبلغ تأمين | — | E-001 | لا شيء محدد | — | SA، AD، EM | BR-081 |
| 28 | طريقة دفع التأمين · security_method | اختيار: نقداً، كليك، تحويل بنكي | نعم إذا وُجد مبلغ تأمين | — | E-001 | نقداً | — | SA، AD، EM | الصندوق نفسه في الحقل 24 |
| 29 | الملخص | للقراءة | — | — | — | — | — | — | النوع، التاريخ والوقت، العميل، عدد البنود، عدد المعيّنين، السعر النهائي، المتبقي. في تعديل حجز مؤكد يُضاف «ملخص التغييرات» (الحقل، القديم، الجديد) و«ستصلهم رسائل» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 26 | «+ تأمين» و«إزالة التأمين» | الخطوة 4 | SA، AD، EM | إنشاء أو مسودة | يفتح قسم التأمين أو يغلقه ويفرّغ حقوله | — | — | — | — |

**الحالات:** التحميل في وضع التعديل والخطأ والصلاحية حسب CMP-04. بدون إنترنت: الشريط W-901 وأزرار الحفظ معطلة، والمُدخل يبقى. فتح التعديل لحجز ملغى أو منتهٍ يعرض E-118 «لا يمكن تعديل حجز ملغى أو منتهٍ.» ثم يفتح BKG-07. حجز محذوف: E-904.

**قواعد العمل**

1. حقول التأكيد الإلزامية: الفرع، نوع المناسبة، التاريخ، وقت البداية، وقت النهاية، المكان، السعر النهائي، العربون (BR-030، BR-032).

2. سعر كل بند يُعبَّأ من سعر الفرع ويُعدَّل لهذا الحجز فقط دون تغيير الكتالوج (BR-034، BR-011).

3. التعارض: إذا كان غرض أو كوشة في حجز آخر مؤكد أو مؤجل بموعد يتقاطع وقته مع هذا الحجز، وكانت الكمية المحجوزة مع هذه الكمية تتجاوز المتوفر، يظهر W-101 دون منع (BR-036). لا فحص على الأشخاص (BR-035).

4. رسائل التعديل للمتأثرين فقط (BR-123): تغيير التاريخ أو الوقت أو المكان أو رابط الخريطة أو نوع المناسبة يرسل N-03 لكل الفريق من الفري لانسرز، وN-07 للعميل إن وُجد رقمه، وN-11 لموردي المخزون الخارجي. تغيير البنود يحدّث مهام المستودع فقط. تغيير السعر أو عناصر الحفل أو الملاحظات أو الألوان لا يرسل رسائل.

5. تعديل السعر النهائي لحجز مؤكد يعيد حساب العمولة؛ وإن كان كشف ذلك الشهر مصروفاً يُسجَّل الفرق في الشهر الحالي \[ASSUMPTION A-37\].

6. المناسبة على عدة أيام تُسجَّل حجوزات منفصلة بمساعدة BKG-17 (BR-03A).

**الإشعارات:** عند التأكيد N-01، N-02، N-10، N-17. عند حفظ التعديلات حسب القاعدة 4: N-03، N-07، N-11، N-18.

**سجل التدقيق:** «إنشاء حجز» بكل القيم؛ «تعديل» لكل حقل تغيّر (القيمة السابقة والجديدة)، ومنها كل تغيير على سعر بند أو السعر النهائي؛ «تغيير حالة» عند التأكيد؛ «إنشاء دفعة» و«إنشاء تأمين».

**معايير القبول**

1. بافتراض تعبئة الخطوة 1 وسعر نهائي 500 د.أ وعربون 100 د.أ نقداً، عندما تنقر الموظفة «حفظ وتأكيد» وتؤكد C-103، فإن الحجز يُحفظ «مؤكداً» برقم جديد، وتظهر دفعة «عربون» 100 د.أ بحالة «بانتظار التأكيد» في FIN-01، والمتبقي 400 د.أ.

2. بافتراض عدم إدخال عربون، عندما تنقر «حفظ وتأكيد»، فإن E-101 يظهر ولا يُحفظ شيء.

3. بافتراض الكوشة «الذهبية» محجوزة في حجز مؤكد آخر من 7 إلى 11 مساءً، عندما تضيفها لحجز من 9 إلى 12، فإن W-101 يظهر ويمكن إضافتها.

4. بافتراض حجز مؤكد فيه فري لانسرين وعميل له رقم، عندما يتغير وقت البداية وتُحفظ التعديلات، فإن C-113 يسرد الثلاثة، وبعد «حفظ وإرسال» تصل N-03 للاثنين وN-07 للعميل.

5. بافتراض حجز مؤكد، عندما يتغير لون لباس فقط أو السعر النهائي فقط، فإن الحفظ يتم دون C-113 ودون رسائل.

6. بافتراض سعر نهائي 600 د.أ، عندما تعدّله الموظفة إلى 550 وتحفظ، فإن سجل التدقيق يحوي القيمة السابقة 600 والجديدة 550 مع اسمها والوقت.

7. بافتراض إدخال مبلغ تأمين، عندما تنقر «حفظ كمسودة»، فإن E-120 يظهر ولا يُحفظ شيء.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-11 «تسجيل تأمين» (window)
  - Fields and filters: المبلغ · النوع · مسترد · غير مسترد · طريقة الدفع · نقداً · كليك · تحويل بنكي · الصندوق · التاريخ والوقت: التاريخ · التاريخ والوقت: الوقت · ملاحظة
  - Buttons: إغلاق · اختيار التاريخ · تسجيل التأمين · إلغاء
- BKG-07 «DB-2026-0101»
  - Tabs: الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل
  - Buttons: الخريطة · اتصال · واتساب · الإجمالي المستحق 650 د.أ المدفوع 350 د.أ المتبقي 300 د.أ · تعديل · تسجيل دفعة · التنظيمات · المزيد · الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل · فتح التنظيمات · التفاصيل
- BKG-03 «حجز مناسبة جديد»
  - Fields and filters: الفرع · نوع المناسبة · العميل · التاريخ · وقت البداية · وقت النهاية · المكان · رابط الخريطة · العنوان التفصيلي · ملاحظات · صور مرفقة (حتى 10) · الكاميرا · المعرض · اختيار باقة · السعر النهائي · المواصلات · بدون · سائق · تطبيق نقل · العربون · طريقة الدفع · نقداً
  - Buttons: إغلاق دون حفظ · المزيد · اختيار التاريخ · لصق · + خدمة · + كوشة · + غرض من المخزون · + غرض من مورد · + منتج · + طلب آخر مدفوع خارجي · عنصر · تعيين شخص · تأمين · حفظ وتأكيد · حفظ كمسودة · +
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

## US-039 · Record a fine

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
US-039 · Record a fine  
Epic: EP06 Bookings · Priority: Should · Execution order: 75 of 99  
As a staff member (EM), I want to add fines for violations or lost items and collect them now, later or from the security, so that damages are charged to the customer and tracked.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-12 (all actions); BKG-07 actions #40, #41  
Out of scope: security refund (US-038)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a completed booking with 0 remaining, when a 25 JOD fine is added as «تُقبض لاحقاً», then the remaining becomes 25, «تسجيل دفعة» shows, and the later payment is named «غرامة». (BKG-12, BR-082)  
AC-2. Given a refundable security with 20 JOD available, when a 30 JOD fine is deducted from it, then E-114 shows. (BKG-12, A-49)  
AC-3. Given a violation type with a default amount, when it is chosen, then the amount fills with that default and can be changed. (BR-082, A-42)  
AC-4. Given a fine that was collected and whose entry is confirmed, when staff try to cancel it, then E-121 shows and it is not cancelled. (BKG-07, A-50)  
AC-5. Given an active fine whose entry is not confirmed, when staff cancel it with a reason and confirm C-111, then it shows as Cancelled and no longer counts in the remaining. (WF-69, A-50)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-4 and AC-5: a fine «خصم من التأمين» is recorded with a confirmed entry, so E-121 blocks cancelling it forever (open decision UC-10). Follow the FSD and the prototype (E-121 shows) until the team decides, and report it in the PR.
- [تعديل مراجعة] AC-1: the next payment's kind is «غرامة». Extend the payment naming from US-035 (A-34) and add a test. «تسجيل دفعة» shows on a completed booking when the remaining is above 0 (FSD 6.1.1 table).
- [تعديل مراجعة] Also build: fines are allowed after completion (A-27) but not on a cancelled booking; a fine cannot be edited after saving, only cancelled and added again (A-55); «خصم من التأمين» is offered only with a refundable deposit that is still held; cancelling a fine with a pending entry also cancels that revenue entry (A-50); C-111 with a required reason; S-112, S-113; fines count in the total due and in profit (BR-084).
- [تعديل مراجعة] Hide the «نقاط الولاء» collection method if US-084 is not built yet.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-082** الغرامات: حقل اختياري في صفحة الحجز بسطور متعددة (نوع المخالفة أو المفقود،…

Workflow (Workflow Document v1.3): WF-17, WF-69  
Data (ERD v0.1 tables): booking_fines, violation_types, booking_payments, transactions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-10: A fine taken from the security deposit is recorded as confirmed, and E-121 then blocks cancelling it (A-50). The fine can never be cancelled.
- Whether a fine taken from the security can be cancelled is ERD conflict C-07.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-12 #1 «حفظ»: S-112, E-003, E-103, E-114, E-401
- [ ] BKG-12 field 2 المبلغ: E-003, E-114
- [ ] BKG-12 field 4 طريقة التحصيل: E-114
- [ ] BKG-12 field 5 طريقة الدفع: E-103, E-127, E-128, E-129
- [ ] BKG-12 field 6 الصندوق: E-401
- [ ] BKG-07 #41 «إلغاء الغرامة»: C-111, S-113, E-121
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-42 | لكل نوع مخالفة مبلغ افتراضي اختياري قابل للتعديل في الغرامة. |
| A-49 | المستحق الكلي = السعر النهائي + الغرامات الفعّالة؛ والغرامة تُحصَّل الآن أو بالخصم من التأمين أو لاحقاً. |
| A-50 | إلغاء الغرامة مسموح ما لم تُقبض أو كان قيدها بانتظار التأكيد. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-111 | إلغاء غرامة «{النوع}» بقيمة {المبلغ} د.أ؟ اكتب السبب. \[إلغاء الغرامة\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-103 | رصيد العميل المتاح ({الرصيد} د.أ) أقل من المبلغ. |
| E-114 | المبلغ أكبر من التأمين المتاح للخصم ({المتاح} د.أ). |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-127 | أقل استبدال {الحد} نقطة، ورصيد العميل {الرصيد} نقطة. |
| E-128 | رصيد نقاط الولاء ({الرصيد} نقطة = {القيمة} د.أ) أقل من المبلغ. |
| E-129 | المبلغ بالنقاط يجب أن يقابل عدداً صحيحاً من النقاط (مضاعفات {قيمة_النقطة} د.أ). |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-112 | تمت إضافة الغرامة. |
| S-113 | تم إلغاء الغرامة. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_fines | الغرامات | booking_id، violation_type_id، amount_fils، note، collection (now، from_security، later)، status (active، cancelled)، cancel_reason، payment_id | violation_types |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-12 · إضافة غرامة

**التعريف**

- الوحدة: الحجوزات · المنصة: نافذة منبثقة.

- الأدوار: SA وAD وEM. WH: لا وصول.

- الغرض: تسجيل غرامة على مخالفة أو مفقودات أثناء الحجز أو بعده (BR-082).

- الدخول من: «+ غرامة» في BKG-07.

- الخروج إلى: BKG-07.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع المخالفة · violation_type_id | قائمة | نعم | نوع نشط | E-001 | فارغ | SET-04 «أنواع المخالفات» | SA، AD، EM | — |
| 2 | المبلغ · amount | CMP-07 | نعم | أكبر من صفر | E-001، E-003، E-114 | المبلغ الافتراضي للنوع إن وُجد | SET-04 | SA، AD، EM | القيمة تختلف حسب النوع (BR-082) \[ASSUMPTION A-42\] |
| 3 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | مثل اسم الغرض المفقود |
| 4 | طريقة التحصيل · collection | اختيار: قُبضت الآن، خصم من التأمين، تُقبض لاحقاً | نعم | «خصم من التأمين» يظهر فقط مع تأمين مسترد محتفظ به، والمبلغ لا يتجاوز المتاح | E-001، E-114 | قُبضت الآن | — | SA، AD، EM | \[ASSUMPTION A-49\] |
| 5 | طريقة الدفع · method | اختيار: نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء | نعم إذا «قُبضت الآن» | الرصيد المتاح؛ «نقاط الولاء» كما في BKG-03 الحقل 23 | E-001، E-103، E-127، E-128، E-129 | نقداً | — | SA، AD، EM | \[ASSUMPTION A-106\] |
| 6 | الصندوق · cash_branch_id | قائمة الفروع | نعم إذا «قُبضت الآن» بغير رصيد العميل أو نقاط الولاء | اليوم غير مسكّر | E-001، E-401 | فرع الحجز | SET-03 | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق ثم يسجل الغرامة «فعّالة» | — | S-112 | E-001، E-003، E-103، E-114، E-401، E-900 | يزيد الإجمالي المستحق. «قُبضت الآن»: دفعة نوعها «غرامة» وقيد إيراد بانتظار التأكيد. «خصم من التأمين»: دفعة «غرامة» طريقتها «من التأمين» وقيدها مؤكد تلقائياً دون أثر على الصندوق، ويقل المتاح للرد. «تُقبض لاحقاً»: يزيد المتبقي. قيد سجل في كل الحالات |
| 2 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون تغيير | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-082؛ BRD 6 ثانياً-3 (الخصم من التأمين المسترد)؛ BR-084 (الغرامات تدخل الربح)؛ الغرامة لا تُعدَّل بعد حفظها، وتُلغى وتُضاف من جديد \[ASSUMPTION A-55\]؛ الغرامة مسموحة بعد انتهاء الحجز \[ASSUMPTION A-27\]. **الإشعارات:** لا توجد. **سجل التدقيق:** «إنشاء غرامة» بكل القيم.

**معايير القبول**

1. بافتراض حجز منتهٍ متبقيه صفر، عندما تُضاف غرامة 25 «تُقبض لاحقاً»، فإن المتبقي يصبح 25 ويظهر زر «تسجيل دفعة»، والدفعة اللاحقة تُسمّى «غرامة».

2. بافتراض تأمين مسترد متاح منه 20، عندما تُخصم غرامة 30 منه، فإن E-114 يظهر.

(Only actions #40, #41 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 40 | «+ غرامة» | التأمين والغرامات | SA، AD، EM | الحالة تسمح (6.1.1) | يفتح BKG-12 | — | — | — | — |
| 41 | «إلغاء الغرامة» | سطر الغرامة | SA، AD، EM | الغرامة فعّالة | يطلب السبب ثم يلغي الغرامة وقيدها في الإيرادات إن كان بانتظار التأكيد \[ASSUMPTION A-50\] | C-111 مع حقل سبب إلزامي | S-113 | E-001، E-121، E-900 | يقل الإجمالي المستحق، قيد سجل |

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
- BKG-12 «إضافة غرامة» (window)
  - Fields and filters: نوع المخالفة · المبلغ · ملاحظة · طريقة التحصيل · قُبضت الآن · خصم من التأمين (المتاح 50 د.أ) · تُقبض لاحقاً · طريقة الدفع · نقداً · كليك · تحويل بنكي · نقاط الولاء (52 نقطة = 5.200 د.أ) · الصندوق
  - Buttons: إغلاق · حفظ · إلغاء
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

## US-044-a · Copy a booking to a new date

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
US-044-a · Copy a booking to a new date  
Epic: EP06 Bookings · Priority: Should · Execution order: 76 of 99  
As a staff member (EM), I want to copy a booking to a new date, so that multi-day events are fast to set up.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft
- US-034-a Add catalogue lines (package, service, kosha) with editable prices
- US-037-a Assign, edit and remove team members

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-17 (all actions); BKG-07 actions #16; BKG-01 actions #15  
Out of scope: deleting drafts (US-044-b)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a henna booking on Thursday with a deposit, when it is copied to Friday as «عرس», then a new Draft is created with the same customer, venue and team, without any payment, and no message is sent before it is confirmed. (BKG-17, BR-03A)  
AC-2. Given a copy, when it is saved, then it has a new number and opens in its form. (WF-22)  
AC-3. Given a cancelled or completed booking, when its «المزيد» menu opens, then «نسخ الحجز» is offered. (WF-22)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1: the source is an event booking (مناسبة) whose event type is «حنة», copied as event type «عرس», not a henna-drawing booking (BKG-04), which has no team. Write the test that way.
- [تعديل مراجعة] Copying a henna-drawing or sale booking (which have no draft status) opens their create form pre-filled and saves nothing until «حفظ». Event and rental copies are saved as a new draft and open in their form at step 4 (prototype behaviour). For rentals, pickup and return move by the same number of days.
- [تعديل مراجعة] Field 6 «نسخ عناصر الحفل والتنظيمات»: organisations (ORG-01) come in US-050, later in the build order. Copy the contract elements here; US-050 adds copying of the organisations.
- [تعديل مراجعة] Also build: the copy's creator and follower are the current user (this affects commission); payments, security, fines, status, messages, warehouse tasks, review and audit are never copied; S-118; the audit line «نُسخ من {الرقم}»; the «نسخ» entry on BKG-01 (#15) and on BKG-07 (#16).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-03A** زر «نسخ الحجز» لإنشاء حجز جديد بنفس البيانات، للمناسبات على أكثر من يوم

Workflow (Workflow Document v1.3): WF-22  
Data (ERD v0.1 tables): bookings, booking_items, booking_assignments  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-17 #1 «نسخ»: S-118, E-005
- [ ] BKG-17 field 1 التاريخ الجديد: E-005
- [ ] BKG-17 field 2 وقت البداية والنهاية: E-006, E-007
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-006 | الوقت غير صحيح. |
| E-007 | وقت النهاية يجب أن يكون بعد وقت البداية. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-118 | تم إنشاء نسخة مسودة برقم {الرقم}. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### BKG-17 · نسخ الحجز

**التعريف:** نافذة منبثقة لـ SA وAD وEM (WH لا وصول) لإنشاء حجز جديد بنفس بيانات حجز قائم، للمناسبات على أكثر من يوم (BR-03A). الدخول من BKG-07 وBKG-01، والخروج إلى نموذج الحجز الجديد بوضع تعديل مسودة (الخطوة 4).

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التاريخ الجديد · new_date | تاريخ | نعم | صالح | E-001، E-005 | تاريخ الحجز الأصلي + يوم | — | SA، AD، EM | للتأجير تُزاح مواعيد الاستلام والإرجاع بالفرق نفسه |
| 2 | وقت البداية والنهاية | وقتان | لا | CMP-09 | E-006، E-007 | وقتا الأصل | — | SA، AD، EM | للمناسبة والحنة |
| 3 | نوع المناسبة | قائمة | نعم للمناسبة | قيمة نشطة | E-001 | نوع الأصل | SET-04 | SA، AD، EM | مثل حنة ثم عرس |
| 4 | نسخ البنود | مربع اختيار | — | — | — | محدد | — | SA، AD، EM | البنود والطلبات الأخرى والمدفوعات الخارجية بأسعارها في الأصل، والسعر النهائي |
| 5 | نسخ الفريق والمواصلات | مربع اختيار | — | — | — | محدد | — | SA، AD، EM | للمناسبة |
| 6 | نسخ عناصر الحفل والتنظيمات | مربع اختيار | — | — | — | محدد | — | SA، AD، EM | للمناسبة |

لا يُنسخ أبداً: الدفعات، التأمين، الغرامات، الحالة، الرسائل، مهام المستودع، التقييم، السجل. يُنسخ دائماً: الفرع، العميل، المكان والعنوان ورابط الخريطة، الملاحظات.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «نسخ» | أسفل النافذة | SA، AD، EM | دائماً | ينشئ حجزاً مسودة جديداً برقم جديد، مثبّتته ومسؤولته المستخدم الحالي، ويفتحه في نموذجه | — | S-118 | E-001، E-005، E-900 | حجز مسودة دون رسائل حتى تأكيده بعربون، وقيد سجل «نُسخ من {الرقم}» |
| 2 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون إنشاء | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-03A؛ الحجز المنسوخ مستقل ويحتاج عربوناً خاصاً به ليُؤكَّد (BRD 6 أولاً-1). **الإشعارات:** لا توجد. **سجل التدقيق:** «إنشاء حجز بالنسخ».

**معايير القبول:** بافتراض حجز حنة يوم الخميس بعربون، عندما يُنسخ ليوم الجمعة بنوع «عرس»، فإن حجزاً مسودة جديداً يُنشأ بالعميل والمكان والفريق أنفسهم دون أي دفعة، ولا تُرسل أي رسالة قبل تأكيده.

(Only actions #16 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 16 | «نسخ الحجز» | «المزيد» | SA، AD، EM | دائماً | يفتح BKG-17 | — | — | — | — |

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

(Only actions #15 of BKG-01 belong to this story; the other action rows are omitted.)

#### BKG-01 · قائمة الحجوزات

**التعريف**

- الوحدة: الحجوزات · المنصة: هاتف (بطاقات) وحاسوب (جدول).

- الأدوار: SA وAD وEM يرون كل الحجوزات في الفرعين (BR-003) ويستخدمون كل الإجراءات. WH: لا وصول (CMP-04، بدون صلاحية).

- الغرض: إيجاد أي حجز بسرعة، ومتابعة القادمة، وبدء حجز جديد، وإصدار تقرير التنظيمات.

- الدخول من: الشريط السفلي أو القائمة الجانبية «الحجوزات»، ونتائج GEN-01، وبطاقات DSH-01.

- الخروج إلى: BKG-07 (فتح حجز)، BKG-02 (حجز جديد)، ORG-02 (إصدار التنظيمات)، BKG-03 إلى BKG-06 (تعديل)، DOC-01 (العقد)، BKG-17 (نسخ).

**التخطيط**

1. الترويسة (CMP-01) بعنوان «الحجوزات».

2. شريط أزرار: «+ حجز جديد»، «إصدار التنظيمات»، «تصدير».

3. شرائح سريعة: القادمة (الافتراضية)، اليوم، المسودات، المنتهية، الملغاة، الكل.

4. حقل البحث وزر «فلترة» (CMP-02) وشرائح الفلاتر المطبقة وعدد النتائج.

5. القائمة (CMP-03).

**القائمة**

- الأعمدة على الحاسوب، وبالترتيب نفسه في البطاقة على الهاتف: رقم الحجز؛ نوع الحجز (أيقونة ونص)؛ نوع المناسبة؛ التاريخ والوقت (للتأجير: الاستلام ← الإرجاع)؛ العميل (الاسم، أو «بدون عميل»)؛ الفرع؛ المكان؛ الحالة (CMP-13)؛ الوسوم: «بدون فري لانسر» لحجز مناسبة مؤكد لا تعيين عليه (BR-045)، و«غير مؤكد» إذا وُجد تعيين أو مورد غير مؤكد خلال 48 ساعة (BR-055)؛ المسؤولة؛ السعر النهائي؛ المتبقي (بالأحمر إن كان أكبر من صفر والمناسبة خلال 7 أيام أو ماضية).

- الترتيب الافتراضي: «القادمة» و«اليوم» حسب التاريخ والوقت تصاعدياً، وباقي الشرائح تنازلياً.

- الأعمدة القابلة للترتيب: رقم الحجز، التاريخ، السعر النهائي، المتبقي، تاريخ الإنشاء.

- الشرائح السريعة: «القادمة» = مؤكد أو مؤجل أو مُسلَّم وتاريخه اليوم أو بعده، والمؤجل بلا تاريخ؛ «اليوم» = تاريخه اليوم وليس مسودة أو ملغى؛ «المسودات» = مسودة؛ «المنتهية» = منتهٍ؛ «الملغاة» = ملغى؛ «الكل» = كل الحالات.

- الفلاتر: الحالة (متعدد)، نوع الحجز (متعدد)، نوع المناسبة (متعدد)، الفرع، الفترة (من، إلى؛ E-016)، المسؤولة، مثبّتة الحجز، «حجوزاتي فقط» (المسؤولة أو المثبّتة أو المعيّنة في الفريق هي المستخدم الحالي)، «بدون فري لانسر»، «غير مؤكد» (فيه تعيين حالته «أُرسلت الرسالة» ولم يُؤشَّر «مؤكد» بعد)، «عليه مبلغ متبقٍ»، «فيه أغراض من المستودع».

- البحث في: رقم الحجز، اسم العميل، رقم العميل، المكان.

- إجراء الصف: النقر يفتح BKG-07، وقائمة «⋮» فيها: «عرض»، «تعديل»، «التنظيمات» (مناسبة)، «طباعة العقد»، «نسخ»، «اتصال بالعميل» و«واتساب العميل» (إن وُجد رقمه). كل بند يظهر حسب جدول الحالات أعلاه.

- الإجراءات الجماعية: لا توجد.

- التصدير: CMP-11 باسم «الحجوزات»، ويضيف: نوع الحجز، الحالة، مثبّتة الحجز، السعر المقترح، المدفوع، التأمين، الغرامات، الربح، سبب الإلغاء، تاريخ الإنشاء.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 15 | «⋮» ثم «نسخ» | الصف | SA، AD، EM | دائماً | يفتح BKG-17 | — | — | — | — |

**الحالات:** التحميل والخطأ والصلاحية والإنترنت حسب CMP-04. فارغة: «لا توجد حجوزات بعد.» مع زر «+ حجز جديد». بدون نتائج: CMP-04.

**قواعد العمل:** BR-003 (الكل يرى كل الحجوزات)، BR-045 (وسم بدون فري لانسر)، BR-140 (التصدير)، A-24 (المسودة لا تظهر في «القادمة» و«اليوم»).

**الإشعارات:** لا ترسل الشاشة إشعارات.

**سجل التدقيق:** «تصدير» فقط.

**معايير القبول**

1. بافتراض وجود حجز مناسبة مؤكد بعد غد دون أي تعيين، عندما تفتح الموظفة القائمة، فإن الحجز يظهر في «القادمة» بوسم «بدون فري لانسر».

2. بافتراض مسودة تاريخها اليوم، عندما تختار الموظفة شريحة «اليوم»، فإن المسودة لا تظهر، وتظهر في شريحة «المسودات».

3. بافتراض فلتر الفرع «فرع المول» مطبق، عندما تنقر «تصدير»، فإن الملف لا يحوي إلا حجوزات فرع المول.

4. بافتراض موظف المستودع مسجل دخوله، عندما يفتح رابط قائمة الحجوزات مباشرة، فإن الخادم يرفض الطلب وتظهر حالة «بدون صلاحية».

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- BKG-17 «نسخ الحجز DB-2026-0101» (window)
  - Fields and filters: التاريخ الجديد · وقت البداية · وقت النهاية · نوع المناسبة · نسخ الفريق والمواصلات · نسخ عناصر الحفل والتنظيمات
  - Buttons: إغلاق · اختيار التاريخ · نسخ · إلغاء
- BKG-07 «DB-2026-0101»
  - Tabs: الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل
  - Buttons: الخريطة · اتصال · واتساب · الإجمالي المستحق 650 د.أ المدفوع 350 د.أ المتبقي 300 د.أ · تعديل · تسجيل دفعة · التنظيمات · المزيد · الملخص · البنود والأسعار · الفريق · الدفعات · التأمين والغرامات · المستودع · الرسائل · السجل · فتح التنظيمات · التفاصيل
- BKG-01 «الحجوزات»
  - Table columns: رقم الحجز · النوع · نوع المناسبة · التاريخ والوقت ▲ · العميل · الفرع · المكان · الحالة · الوسوم · المسؤولة · السعر النهائي · المتبقي
  - Buttons: حجز جديد · إصدار التنظيمات · تصدير · القادمة · اليوم · المسودات · المنتهية · الملغاة · الكل · تقرير اليوم · تقرير لفترة · مسح · فلترة · إجراءات DB-2026-0102 · إجراءات DB-2026-0104 · إجراءات DB-2026-0101 · إجراءات DB-2026-0105 · إجراءات DB-2026-0116 · إجراءات DB-2026-0122 · إجراءات DB-2026-0107 · إجراءات DB-2026-0108 · إجراءات DB-2026-0125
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

## US-044-b · Delete a draft booking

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
US-044-b · Delete a draft booking  
Epic: EP06 Bookings · Priority: Should · Execution order: 77 of 99  
As a staff member (EM), I want to delete a draft I no longer need, so that the drafts list shows only real work.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft

### SCOPE
Functional requirements (FSD screen and action numbers): BKG-07 actions #18  
Out of scope: restore screen (US-016)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a Draft with no payments, when the user taps «حذف المسودة» and confirms C-002, then S-002 shows and the booking moves to the recycle bin, where AD can restore it. (BKG-07 #18, BR-006)  
AC-2. Given a Draft with a payment, when its «المزيد» menu opens, then «حذف المسودة» is not offered. (WF-22)  
AC-3. Given a deleted draft, when staff open the chip «المسودات» in BKG-01, then it is not listed. (BR-006)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-2: a draft cannot normally have a payment (a draft's first payment confirms it). Make it with a factory, and say in the PR that the interface cannot produce this case.
- [تعديل مراجعة] AC-1: after S-002 the user goes to BKG-01 (FSD BKG-07 #18). The deleted draft keeps its booking number; the unique index on the number must include soft-deleted rows, so the number is never reused.
- [تعديل مراجعة] A deleted draft is also left out of conflict checks, the calendar and search (deleted_at). Add one test that it is gone from global search.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-006** لا حذف نهائي من الواجهة: سلة محذوفات تستعيد منها المديرة، وسجل لكل إنشاء…

Workflow (Workflow Document v1.3): WF-22, WF-81  
Data (ERD v0.1 tables): bookings  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] BKG-07 #18 «حذف المسودة»: C-002, S-002
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-002 | سيُنقل «{الاسم}» إلى سلة المحذوفات، وتستطيع المديرة استعادته. هل تريد المتابعة؟ \[حذف\]\[تراجع\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-002 | تم الحذف ونُقل إلى سلة المحذوفات. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #18 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 18 | «حذف المسودة» | «المزيد» | SA، AD، EM | مسودة | ينقل الحجز إلى سلة المحذوفات | C-002 | S-002 | E-905، E-900 | تنقّل إلى BKG-01، قيد سجل |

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
