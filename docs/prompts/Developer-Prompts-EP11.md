# Developer prompts — EP11 · Dashboards, calendar and reports

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP11 - Dashboards calendar and reports" (29 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 52 | US-063 See my daily schedule and monthly figures | Must | US-049, US-037-a |
| 54 | US-062 See the management dashboard | Must | US-049, US-006, US-036, US-065, US-054, US-060 |
| 84 | US-064 Browse the monthly calendar and day view | Should | US-049 |
| 89 | US-077 Print the daily organisation report | Should | US-051 |
| 90 | US-078 Print the organisation report for a period | Should | US-051 |
| 91 | US-079 View the revenue and payments report | Should | US-065, US-066, US-068 |
| 92 | US-080 View the weekly and monthly summary | Should | US-079, US-081 |

---

## US-063 · See my daily schedule and monthly figures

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
US-063 · See my daily schedule and monthly figures  
Epic: EP11 Dashboards, calendar and reports · Priority: Must · Execution order: 52 of 99  
As a staff member (EM), I want to see my bookings for today and my monthly figures on one page, so that I start the day knowing what I must do.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-049 List bookings
- US-037-a Assign, edit and remove team members

### SCOPE
Functional requirements (FSD screen and action numbers): DSH-02 (all actions)  
Out of scope: morning summary (US-061)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a staff member assigned to today's booking as team but not its follower, when she opens «يومي» on «حجوزاتي», then the booking is listed. (DSH-02, BR-112)  
AC-2. Given a booking with 120 remaining, when she taps «تسجيل دفعة» on its card, then BKG-10 opens for that booking. (DSH-02)  
AC-3. Given the warehouse keeper confirmed the prep task of a booking she follows, when she opens «يومي», then the card shows the prep status «جاهزة». (DSH-02, BR-062)  
AC-4. Given the month view, when it loads, then it shows her own figures only (bookings, sales and commission). (DSH-02, BR-153, A-11)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] The commission figure on «إنجازي هذا الشهر» needs the commissions table from US-081 (build order 61, after this story). Build the card with booking count and sales now and leave the commission line out. Test the commission part of AC-4 in US-081, and add a line to the US-081 PR that turns it on.
- [تعديل مراجعة] Links to screens that are not built yet open the «قيد البناء» placeholder: «تقرير اليوم» → RPT-02 (US-077) and the achievement card → COM-01 (US-081).
- [تعديل مراجعة] «حجوزاتي» means bookings she follows, created, or is assigned to in the team (A-59). Read «مثبّتة» in DSH-02 as the creator, as A-59 says. Default: «حجوزاتي» for EM and «الكل» for SA and AD. EM may switch to «الكل» (BR-003). Drafts and cancelled bookings are never shown (A-24). WH gets E-903.
- [تعديل مراجعة] Do as the prototype does (gap log §3). «القادمة» covers tomorrow to today + 7 days and includes tomorrow. «المبيعات» on the achievement card = the final prices of confirmed bookings she created with a booking date in the current month (KPI-01). «عدد الحجوزات» counts the same set.
- [تعديل مراجعة] «تحتاج متابعة» counts her own bookings only: no freelancer; an unconfirmed assignment within SET-07 alert_hours (not a fixed 48); an amount remaining (KPI-14) on an event within 7 days; preparation readiness received. The card disappears when empty. The greeting switches from «صباح الخير» to «مساء الخير» at 12:00 Asia/Amman.
- [تعديل مراجعة] Pull-to-refresh is manual QA. AC-2 and AC-3 can be Livewire feature tests.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-062** قبل المناسبة يرفع موظف المستودع صورة أو أكثر للأغراض المجهزة ثم يؤكد…
- **BR-112** صفحة «يومي» للموظفة: حجوزات اليوم والقادمة مع أزرار الاتصال والخريطة وواتساب
- **BR-153** مؤشرات شهرية لكل موظفة: عدد الحجوزات، المبيعات، العمولة

Workflow (Workflow Document v1.3): WF-40, WF-03  
Data (ERD v0.1 tables): bookings, booking_assignments, warehouse_tasks, commissions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-11 | الموظفة لا ترى عمولات غيرها ولا كشوف رواتبهن. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-13 | يومياً في وقت الملخص (SET-07)، إذا كان للموظفة حجز اليوم أو ما يحتاج متابعة | كل موظفة نشطة وكل مديرة | واتساب + تطبيق | «صباح الخير {الاسم}، لديك اليوم {العدد} حجوزات و{عدد_المتابعة} تحتاج متابعة. التفاصيل: {رابط_يومي}» | DSH-02 لـ EM، DSH-01 لـ AD | BR-113 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### DSH-02 · «يومي»

**التعريف**

- الوحدة: اللوحات · المنصة: صفحة بطاقات كبيرة، الهاتف أولاً.

- الأدوار: EM صفحتها الرئيسية؛ SA وAD يفتحانها من القائمة. WH: لا وصول.

- الغرض: حجوزات اليوم والقادمة مع أزرار الاتصال والخريطة وواتساب (BR-112).

- الدخول من: بعد تسجيل دخول EM، زر «يومي» في الشريط السفلي، إشعار الملخص الصباحي N-13.

- الخروج إلى: BKG-07، BKG-10، BKG-02، COM-01.

**التخطيط**

1. التحية: «صباح الخير {الاسم}» قبل الظهر و«مساء الخير {الاسم}» بعده، وسطر «{ن} حجوزات اليوم · {م} تحتاج متابعة».

2. بطاقة «تحتاج متابعة» (تختفي إن كانت فارغة): لحجوزات المستخدمة فقط: بدون فري لانسر، غير مؤكد خلال 48 ساعة، مبلغ متبقٍ لمناسبة خلال 7 أيام، جاهزية تجهيز وصلت.

3. التبويبات: «اليوم» (الافتراضي)، «غداً»، «القادمة» (7 أيام)؛ ومفتاح «حجوزاتي / الكل».

4. بطاقات الحجوزات مرتبة حسب الوقت.

5. بطاقة «إنجازي هذا الشهر» لـ EM: عدد الحجوزات، المبيعات، العمولة حتى اليوم (BR-153).

**محتوى بطاقة الحجز:** الوقت، نوع الحجز والمناسبة، اسم العميل، المكان، ما يجب تجهيزه (الكوشة وخياراتها، حالة مهمة التجهيز، المخزون الخارجي المطلوب استلامه)، الفريق «{ن} معيّن، {م} غير مؤكد»، المتبقي المطلوب تحصيله، الوسوم.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التبويبات الثلاثة | أعلى القائمة | SA، AD، EM | دائماً | تعرض حجوزات الفترة | — | — | E-900 | — |
| 2 | «حجوزاتي / الكل» | أعلى القائمة | SA، AD، EM | دائماً | «حجوزاتي» = المستخدمة مسؤولة أو مثبّتة أو معيّنة في الفريق \[ASSUMPTION A-59\]؛ الافتراضي «حجوزاتي» لـ EM و«الكل» لـ SA وAD | — | — | — | — |
| 3 | «اتصال» و«واتساب» | بطاقة الحجز | SA، AD، EM | للعميل رقم | CMP-08 | — | — | — | — |
| 4 | «الخريطة» | بطاقة الحجز | SA، AD، EM | يوجد رابط خريطة | يفتح الرابط | — | — | — | — |
| 5 | «تسجيل دفعة» | بطاقة الحجز | SA، AD، EM | المتبقي أكبر من صفر | يفتح BKG-10 | — | — | — | — |
| 6 | النقر على البطاقة أو «فتح الحجز» | بطاقة الحجز | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | — | تنقّل |
| 7 | سطر في «تحتاج متابعة» | البطاقة 2 | SA، AD، EM | دائماً | يفتح BKG-07 على التبويب المناسب (الفريق أو الدفعات أو المستودع) | — | — | — | تنقّل |
| 8 | بطاقة «إنجازي هذا الشهر» | أسفل الصفحة | EM | دائماً | يفتح COM-01 | — | — | — | تنقّل |
| 9 | «+ حجز جديد» | الشريط السفلي | SA، AD، EM | دائماً | يفتح BKG-02 | — | — | — | — |
| 10 | السحب للأسفل | أعلى الصفحة | SA، AD، EM | دائماً | يعيد التحميل | — | — | E-900 | — |
| 11 | «تقرير اليوم» | بجانب التحية | SA، AD، EM | دائماً | يفتح RPT-02 بتاريخ اليوم | — | — | — | تنقّل |

**الحالات:** CMP-04. فارغ «اليوم»: «لا حجوزات اليوم.»؛ «غداً»: «لا حجوزات غداً.»؛ «القادمة»: «لا حجوزات خلال الأيام السبعة القادمة.»، وفي كلها زر «+ حجز جديد».

**قواعد العمل:** BR-112، BR-113 (الملخص الصباحي يفتح هذه الشاشة)، BR-153، BR-003 («الكل» متاح للموظفة). بطاقة الإنجاز تعرض أرقام المستخدمة فقط \[ASSUMPTION A-11\]. **الإشعارات:** لا ترسل. **سجل التدقيق:** لا يوجد.

**معايير القبول**

1. بافتراض موظفة معيّنة في فريق حجز اليوم وليست مسؤولته، عندما تفتح «يومي» على «حجوزاتي»، فإن الحجز يظهر.

2. بافتراض حجز متبقيه 120، عندما تنقر «تسجيل دفعة» على بطاقته، فإن BKG-10 يُفتح لهذا الحجز.

3. بافتراض أن موظف المستودع أكّد جاهزية تجهيز حجز هي مسؤولته، عندما تفتح «يومي»، فإن حالة التجهيز على البطاقة «جاهزة».

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- DSH-02 «يومي»
  - Tabs: اليوم · غداً · القادمة
  - Buttons: تقرير اليوم · اليوم · غداً · القادمة · حجوزاتي · الكل · فتح الحجز ← · اتصال · واتساب · الخريطة · تسجيل دفعة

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

## US-062 · See the management dashboard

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
US-062 · See the management dashboard  
Epic: EP11 Dashboards, calendar and reports · Priority: Must · Execution order: 54 of 99  
As a manager (AD), I want to see a daily dashboard with alerts per branch, so that I spot problems (no team, unpaid balances, pending entries, failed messages) before they hurt an event.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-049 List bookings
- US-006 View in-app notifications
- US-036 Confirm an event booking after the deposit
- US-065 Record and confirm revenue
- US-054 Manage the warehouse task board
- US-060 Review the message log

### SCOPE
Functional requirements (FSD screen and action numbers): DSH-01 (all actions)  
Out of scope: staff day page (US-063)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed event in 30 hours with no assignment, when AD opens the dashboard, then it shows in red in the card «بدون فري لانسر». (DSH-01, BR-045, BR-114)  
AC-2. Given «فرع المول» is chosen, when the cards refresh, then every figure counts Mall branch bookings and movements only. (DSH-01, BR-114)  
AC-3. Given a staff member (EM) opens the DSH-01 link, when the request is made, then the no-permission state shows. (DSH-01, §3)  
AC-4. Given a booking line on a card, when AD taps «تسجيل دفعة» on it, then BKG-10 opens for that booking. (DSH-01 #7)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Card 9 shows each box's status (open or closed) and links to FIN-04. Both come from US-068, which is build order 56, after this story (54). Move US-062 after US-068 in the build order. If that is not possible, leave out the box status, open the FIN-04 placeholder, and add them in US-068.
- [تعديل مراجعة] Cards 3 and 4 use SET-07 alert_hours (FSD SET-07 field 8 names these two cards), not a fixed 48 hours. Test AC-1 with alert_hours = 48 and once with 24.
- [تعديل مراجعة] The supplier parts of card 4 (supplier confirmations «غير مؤكد», BR-162) and card 6 (external stock past its return date) depend on US-028 (build order 71). Count them only if the fields exist. Otherwise add them in US-028 and report it. Do as the prototype does: «اتصال» on card 4 shows for freelancers and suppliers (gap log §3).
- [تعديل مراجعة] Use the FSD §9 formulas: card 5 = KPI-14 remaining; card 9 = KPI-05, KPI-06, KPI-07 and KPI-08 for today; card 10 = KPI-06 for all days. Card 8 = messages with status «فشلت» in the last 7 days; a successful resend changes the row's status, so it drops out.
- [تعديل مراجعة] Each card loads on its own and shows its own error without stopping the others (use a lazy Livewire component per card). The branch filter changes every card. Test AC-2 on cards 1, 5 and 9 at least.
- [تعديل مراجعة] The UC-11 note does not affect this screen: card 6 counts overdue return tasks only, not preparation tasks. Ignore it here.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-045** وسم «بدون فري لانسر» في قائمة الحجوزات عند الحجز الذي لم يُعيَّن له أحد بعد
- **BR-114** لوحة تحكم للمديرة: مناسبات اليوم والقادمة لكل فرع، الحجوزات بدون فري لانسر،…
- **BR-120** إشعارات داخل النظام: جاهزية التجهيز، تأكيد الإرجاع، استلام شحنة، حجوزات قريبة…
- **BR-162** حالة تأكيد المورد على كل حجز، وتنبيه للمناسبات خلال 48 ساعة غير المؤكدة

Workflow (Workflow Document v1.3): WF-40, WF-02  
Data (ERD v0.1 tables): bookings, booking_assignments, transactions, payables, warehouse_tasks, messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-11: A preparation task is due on the event day. Every unconfirmed preparation shows overdue on the morning of the event.

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### DSH-01 · لوحة التحكم

**التعريف**

- الوحدة: اللوحات · المنصة: صفحة بطاقات (عمود واحد على الهاتف، وشبكة على الحاسوب).

- الأدوار: SA وAD: عرض. EM وWH: لا وصول.

- الغرض: نظرة واحدة على اليوم والقادم وما يحتاج تدخلاً (BR-114).

- الدخول من: بعد تسجيل الدخول، والقائمة «لوحة التحكم»، والنقر على الشعار.

- الخروج إلى: BKG-07، BKG-01 بفلتر، BKG-02، FIN-01، FIN-04، INV-06، MSG-01، CAL-01.

**التخطيط:** الترويسة (CMP-01)؛ شريط: الفرع (الكل، فرع السوق، فرع المول) وزر «+ حجز جديد» و«تحديث»؛ ثم البطاقات بالترتيب أدناه. كل بطاقة: عنوان، رقم كبير، أول 5 سطور، وزر «عرض الكل».

**البطاقات** (المعادلات مفصلة أيضاً في القسم 9، وكلها حسب فلتر الفرع)

| \# | البطاقة | الرقم الكبير | السطور | «عرض الكل» يفتح | الفارغ |
|---|---|---|---|---|---|
| 1 | مناسبات اليوم | عدد الحجوزات غير المسودة وغير الملغاة التي تاريخها اليوم | الوقت، النوع، العميل، الفرع، الحالة والوسوم | BKG-01 بشريحة «اليوم» | «لا توجد مناسبات اليوم.» |
| 2 | القادمة خلال 7 أيام | عدد الحجوزات المؤكدة من الغد حتى 7 أيام | مجمّعة حسب اليوم | BKG-01 بشريحة «القادمة» | «لا توجد حجوزات قادمة خلال أسبوع.» |
| 3 | بدون فري لانسر | عدد حجوزات المناسبة المؤكدة القادمة بلا أي تعيين (BR-045)، والتي خلال 48 ساعة بالأحمر | الرقم، التاريخ، المسؤولة | BKG-01 بفلتر «بدون فري لانسر» | «كل الحجوزات القادمة فيها فريق.» |
| 4 | غير مؤكد خلال 48 ساعة | عدد التعيينات وتأكيدات الموردين «غير المؤكدة» لحجوزات تبدأ خلال 48 ساعة (BR-055، BR-162) | الاسم، الدور أو «مورد»، الحجز، الوقت، زر «اتصال» | BKG-01 بفلتر «غير مؤكد» | «كل التعيينات القريبة مؤكدة.» |
| 5 | مبالغ غير محصّلة | مجموع المتبقي للحجوزات غير المسودة وغير الملغاة التي تاريخها خلال 7 أيام أو ماضٍ، بالدينار | الرقم، العميل، التاريخ، المتبقي، زر «تسجيل دفعة» | BKG-01 بفلتر «عليه مبلغ متبقٍ» | «لا توجد مبالغ متأخرة.» |
| 6 | أغراض مستحقة للإرجاع | عدد: مهام الإرجاع غير المؤكدة التي مرّ موعدها + حجوزات تأجير «مُسلَّم» مرّ موعد إرجاعها + مخزون خارجي مرّ موعد إرجاعه للمورد وليس «مُرجَعاً» | النوع، الحجز، الموعد | INV-06 بفلتر «متأخرة» | «لا توجد أغراض متأخرة.» |
| 7 | منتجات حسب الطلب مستحقة | عدد المنتجات حسب الطلب غير المُسلَّمة وموعد تسليمها خلال يومين أو ماضٍ | المنتج، الحالة، الموعد، الحجز | BKG-01 بنوع «بيع منتجات» | «لا توجد منتجات مستحقة.» |
| 8 | رسائل فاشلة | عدد الرسائل بحالة «فشلت» آخر 7 أيام ولم تُعد بنجاح | المستلم، القالب، الوقت | MSG-01 بفلتر «فشلت» | «لا توجد رسائل فاشلة.» |
| 9 | اليوم مالياً | صافي الحركة النقدية لليوم = المقبوض المؤكد − المدفوع (BRD 6 رابعاً-3) | لكل فرع: المقبوض المؤكد، بانتظار التأكيد، المدفوع، حالة الصندوق (مفتوح، مسكّر) | FIN-04 | «لا حركات اليوم.» |
| 10 | حركات بانتظار التأكيد | عدد قيود الإيرادات بحالة «بانتظار التأكيد» (كل الأيام) | الأقدم أولاً | FIN-01 بفلتر «بانتظار التأكيد» | «لا توجد حركات معلّقة.» |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | قائمة الفرع | الشريط | SA، AD | دائماً | يعيد حساب كل البطاقات للفرع | — | — | E-900 | — |
| 2 | «+ حجز جديد» | الشريط | SA، AD | دائماً | يفتح BKG-02 | — | — | — | — |
| 3 | «تحديث» (والسحب للأسفل على الهاتف) | الشريط | SA، AD | دائماً | يعيد تحميل البطاقات | — | — | E-900 | — |
| 4 | «عرض الكل» (لكل بطاقة) | أسفل البطاقة | SA، AD | العدد أكبر من صفر | يفتح الشاشة المحددة في جدول البطاقات بفلترها وفلتر الفرع | — | — | — | تنقّل |
| 5 | النقر على سطر حجز | داخل البطاقات 1 إلى 7 | SA، AD | دائماً | يفتح BKG-07 | — | — | — | تنقّل |
| 6 | «اتصال» | سطر في البطاقة 4 | SA، AD | للشخص رقم | CMP-08 | — | — | — | — |
| 7 | «تسجيل دفعة» | سطر في البطاقة 5 | SA، AD | المتبقي أكبر من صفر | يفتح BKG-10 للحجز | — | — | — | يتحدث الرقم بعد التسجيل |
| 8 | النقر على سطر رسالة أو حركة أو مهمة | البطاقات 6 و 8 و 9 و 10 | SA، AD | دائماً | يفتح BKG-07 للحجز المرتبط، أو FIN-04 للبطاقة 9 | — | — | — | تنقّل |

**الحالات:** CMP-04، وكل بطاقة تحمّل مستقلة وتعرض خطأها داخلها دون إيقاف الباقي. الفارغ لكل بطاقة في الجدول أعلاه. البيانات تُحدَّث عند فتح الشاشة وعند «تحديث».

**قواعد العمل:** BR-114 \[FROM CHATS\]، BR-120، BR-045، BR-055، BR-162. **الإشعارات:** لا ترسل الشاشة إشعارات. **سجل التدقيق:** لا يوجد.

**معايير القبول**

1. بافتراض حجز مناسبة مؤكد بعد 30 ساعة بلا تعيين، عندما تفتح المديرة اللوحة، فإنه يظهر بالأحمر في بطاقة «بدون فري لانسر».

2. بافتراض اختيار «فرع المول»، عندما تتحدث البطاقات، فإن كل الأرقام لحجوزات وحركات فرع المول فقط.

3. بافتراض موظفة (EM) تفتح رابط DSH-01، عند الطلب، فإن حالة «بدون صلاحية» تظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- DSH-01 «لوحة التحكم»
  - Buttons: حجز جديد · تحديث · عرض الكل ← · اتصال · تسجيل دفعة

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

## US-064 · Browse the monthly calendar and day view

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
US-064 · Browse the monthly calendar and day view  
Epic: EP11 Dashboards, calendar and reports · Priority: Should · Execution order: 84 of 99  
As a staff member (EM), I want to browse a monthly calendar and open any day, so that I see the workload at a glance.  
Roles that use it: Staff member (EM), Manager (AD), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-049 List bookings

### SCOPE
Functional requirements (FSD screen and action numbers): CAL-01 (all actions); CAL-02 (all actions)  
Out of scope: day report (US-051)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 3 confirmed bookings and 1 draft on the 15th, when the calendar opens, then the 15th shows 3. (CAL-01, BR-110)  
AC-2. Given a warehouse keeper with one prep and one return task on the 15th, when he opens the calendar, then the 15th shows 2 and no bookings are shown. (CAL-01, BR-004)  
AC-3. Given a day with two event bookings, when staff tap «إصدار التنظيمات» in CAL-02, then ORG-02 opens for that date with both parties. (CAL-02, BR-043)  
AC-4. Given 3 confirmed bookings on the 15th, one of them at the Mall branch, when the branch filter «فرع المول» is applied, then the 15th shows 1. (BR-111)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] The week starts on Saturday. Filters: «حجوزاتي فقط / الكل» (default «الكل»), branch, event type, booking type (BR-111). Filters stay saved for the session (CMP-02). A day with a «بدون فري لانسر» booking shows a red dot, together with a text or icon (NFR-14: never colour alone).
- [تعديل مراجعة] Booking date per FSD §9: event date; rental = delivery date; sale = sale date; henna = its date. Exclude drafts, cancelled bookings and bookings postponed without a date. For WH, count tasks by due date, as the prototype does: preparation = event date (or rental hand-over), return = event end (or rental return).
- [تعديل مراجعة] WH (BR-004): build the WH calendar and day panel from warehouse_tasks only, on the server. The response holds no customer, price or booking-amount data, and no filters. Assert this on the HTTP response in the AC-2 test.
- [تعديل مراجعة] CAL-02 «إصدار التنظيمات» is enabled only when the day has a confirmed or completed event booking. Swipe between months is manual QA.
- [تعديل مراجعة] MySQL: group by DATE(starts_at) in Asia/Amman and index bookings(starts_at, branch_id, status).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-043** زر «إصدار التنظيمات» في صفحة الحجوزات ليوم واحد فقط. كل صف حفلة (لا وقت)،…
- **BR-110** تقويم شهري لكل الحجوزات، يظهر عند كل يوم عدد حجوزاته، وفتح اليوم يعرض حجوزاته…
- **BR-111** فلتر «حجوزاتي فقط / الكل»، إضافة إلى الفرع ونوع المناسبة

Workflow (Workflow Document v1.3): WF-40, WF-99  
Data (ERD v0.1 tables): bookings, warehouse_tasks  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### CAL-01 · التقويم الشهري

**التعريف**

- الوحدة: التقويم · المنصة: صفحة شبكة شهر.

- الأدوار: SA وAD وEM: كل الحجوزات. WH: مهام التجهيز والإرجاع فقط دون أي بيان عميل أو سعر \[ASSUMPTION A-09\].

- الغرض: رؤية عدد الحجوزات في كل يوم (BR-110).

- الدخول من: الشريط السفلي أو القائمة «التقويم». الخروج إلى: CAL-02.

**التخطيط:** الشهر والسنة مع سهمي «السابق» و«التالي» وزر «اليوم»؛ الفلاتر: «حجوزاتي فقط / الكل» (الافتراضي الكل)، الفرع، نوع المناسبة، نوع الحجز (BR-111)؛ شبكة الشهر (الأسبوع يبدأ السبت)، وفي كل يوم رقمه وعدد حجوزاته ونقاط ملونة حسب نوع الحجز، واليوم الحالي مميّز، واليوم الذي فيه وسم «بدون فري لانسر» عليه نقطة حمراء. لـ WH العدد = عدد مهامه في اليوم ولا تظهر الفلاتر.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «السابق» و«التالي» | رأس التقويم | الكل | دائماً | ينتقل شهراً | — | — | E-900 | — |
| 2 | «اليوم» | رأس التقويم | الكل | الشهر المعروض ليس الحالي | يعود للشهر الحالي | — | — | — | — |
| 3 | الفلاتر الأربعة | أسفل الرأس | SA، AD، EM | دائماً | يعيد حساب الأعداد، والفلاتر تبقى محفوظة (CMP-02) | — | — | E-900 | — |
| 4 | النقر على يوم | الشبكة | الكل | دائماً | يفتح CAL-02 لذلك اليوم | — | — | — | — |
| 5 | السحب يميناً ويساراً (هاتف) | الشبكة | الكل | دائماً | مثل الزر 1 | — | — | — | — |

**الحالات:** CMP-04. شهر بلا حجوزات: الشبكة تظهر بلا أعداد، مع سطر «لا توجد حجوزات في هذا الشهر.».

**قواعد العمل:** BR-110، BR-111، A-24، A-09. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد.

**معايير القبول**

1. بافتراض 3 حجوزات مؤكدة ومسودة واحدة يوم 15، عندما يُفتح التقويم، فإن يوم 15 يعرض 3.

2. بافتراض موظف المستودع له مهمة تجهيز ومهمة إرجاع يوم 15، عندما يفتح التقويم، فإن يوم 15 يعرض 2 ولا تظهر الحجوزات.

#### CAL-02 · لوحة اليوم

**التعريف**

- الوحدة: التقويم · المنصة: نافذة من الأسفل على الهاتف، ولوحة جانبية على الحاسوب.

- الأدوار: SA وAD وEM: حجوزات اليوم والمعنيون بها. WH: مهامه في اليوم.

- الغرض: عرض حجوزات يوم والمعنيين بها (BR-110).

- الدخول من: CAL-01. الخروج إلى: BKG-07، BKG-02، ORG-02، WH-02، WH-03.

**التخطيط:** العنوان «{اسم اليوم} {التاريخ}» و«×»؛ قائمة حسب الوقت، لكل حجز: الوقت، النوع، العميل، المكان، الفرع، الحالة والوسوم، المسؤولة، وأسماء الفريق بأدوارهم؛ ثم الأزرار. لـ WH: لكل مهمة نوعها وموعدها وعدد أغراضها وحالتها فقط.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | النقر على حجز | القائمة | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | — | تنقّل |
| 2 | النقر على مهمة | القائمة | WH | دائماً | يفتح WH-02 أو WH-03 حسب نوعها | — | — | — | تنقّل |
| 3 | «+ حجز في هذا اليوم» | أسفل اللوحة | SA، AD، EM | دائماً | يفتح BKG-02 ويمرّر التاريخ | — | — | — | — |
| 4 | «إصدار التنظيمات» | أسفل اللوحة | SA، AD، EM | يوجد حجز مناسبة مؤكد أو منتهٍ في اليوم | يفتح ORG-02 بالتاريخ | — | — | — | — |
| 5 | «×» | الرأس | الكل | دائماً | يغلق اللوحة | — | — | — | — |

**الحالات:** CMP-04. فارغ: «لا توجد حجوزات في هذا اليوم.» مع الزر 3؛ ولـ WH: «لا توجد مهام في هذا اليوم.».

**قواعد العمل:** BR-110، BR-004 (لا بيانات عملاء أو مبالغ لـ WH). **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد.

**معايير القبول:** بافتراض يوم فيه حجزا مناسبة، عندما تنقر الموظفة «إصدار التنظيمات»، فإن ORG-02 يُفتح بتاريخ ذلك اليوم وفيه الحفلتان.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- CAL-01 «التقويم»
  - Buttons: 16 · 1 15 · 14 · 13 · 12 · 11 · 10 · 9 · 8 · 7 · 6 · 1 5 · 3 4 · 3 · 1 2 · 1 · الشهر السابق · الشهر التالي · اليوم · حجوزاتي فقط · الكل 1 17 · 1 <!-- UNVERIFIED -->
- CAL-02 «20/12/2026 الأحد» (window)
  - Buttons: إغلاق · حجز في هذا اليوم · إصدار التنظيمات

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

## US-077 · Print the daily organisation report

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
US-077 · Print the daily organisation report  
Epic: EP11 Dashboards, calendar and reports · Priority: Should · Execution order: 89 of 99  
As a staff member (EM), I want to print the arrangements report of one day, so that the team has a printed plan for the day.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-051 Issue the daily organisation sheet

### SCOPE
Functional requirements (FSD screen and action numbers): RPT-01 (all actions); RPT-02 (all actions); BKG-01 actions #18  
Out of scope: the period report (US-078)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 3 confirmed bookings tomorrow and one draft, when tomorrow is chosen, then the report shows 3 cards ordered by time. (RPT-02, BR-143)  
AC-2. Given «إظهار المتبقي» is off, when the PDF is downloaded, then the file holds no amount. (RPT-02, BR-146)  
AC-3. Given the report shows a date, when the user taps «اليوم التالي» or «اليوم السابق», then the report moves one day. (RPT-02)  
AC-4. Given a staff member (EM), when she opens RPT-01, then the seven report cards show and the commission card opens her own commission only. (RPT-01, A-11)  
AC-5. Given a warehouse keeper (WH), when he opens the RPT-01 link, then the no-permission state shows. (BR-004, §3)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Remove the line «Open decision: build as FSD v1.5 states until the client answers (see the items above)». No items are listed. Nothing is open in this story.
- [تعديل مراجعة] RPT-01 shows seven cards. RPT-04 (US-079) and RPT-05 (US-080) are built after this story: their cards open the «قيد البناء» placeholder until then. ORG-02, FIN-04 and COM-01 already exist. For AC-4, test that the commission card opens COM-01; COM-01 itself already limits EM to her own row (US-081).
- [تعديل مراجعة] Apply the common report rules of FSD 6.13, which are not in the prompt. Drafts, cancelled bookings and bookings postponed without a date never count (A-24). The branch filter defaults to «الكل» for SA and AD and to the staff member's own branch for EM (BR-002).
- [تعديل مراجعة] RPT-02 shows no prices, costs or fees (BR-071, A-89). «المتبقي للتحصيل» shows only when «إظهار المتبقي» is on. For AC-2, generate the PDF with the EN-01d engine, extract its text in the test, and assert that it holds no amount and no «د.أ».
- [تعديل مراجعة] File name «تنظيم-{التاريخ}.pdf». On a phone, «تنزيل PDF» opens the share sheet (manual QA). «طباعة» uses the browser print window: send a small request to write the «طباعة» audit line. The previous and next buttons are icon buttons with aria-label «اليوم السابق» and «اليوم التالي», as in the prototype.
- [تعديل مراجعة] BKG-01 #18 «تقرير اليوم» opens RPT-02 with the date currently filtered in the bookings list, or today.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-143** تقرير التنظيم اليومي من صفحة الحجوزات، لليوم أو ليوم محدد: كل حجوزات اليوم…
- **BR-146** تقرير التنظيمات اليومي (BR-043) بشكل الجدول الحالي، تقرير مستقل عن تقارير…

Workflow (Workflow Document v1.3): WF-40  
Data (ERD v0.1 tables): bookings, booking_organizations  
Non-functional constraints (FSD §12):
- NFR-10 (Privacy): Contract and organisation report show no costs (BR-071); internal photos not public (§7.2)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] RPT-02 #3 تغيير أي فلتر: E-005
- [ ] RPT-02 #4 «طباعة»: E-701
- [ ] RPT-02 #5 «تنزيل PDF»: S-003, E-701
- [ ] RPT-02 field 1 التاريخ: E-005
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-11 | الموظفة لا ترى عمولات غيرها ولا كشوف رواتبهن. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-701 | تعذّر تجهيز المستند. حاول مرة أخرى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-903 | ليس لديك صلاحية لفتح هذه الصفحة. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-003 | تم تجهيز الملف. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_organizations | التنظيمات (صف لكل حفلة) | booking_id، party_label، party_no، time_text، transport_text، participants_text | booking_organization_values |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### RPT-01 · مركز التقارير

**التعريف:** صفحة لـ SA وAD وEM (WH لا وصول). بطاقات، لكل بطاقة اسم التقرير وسطر وصف وزر «فتح»: تقرير التنظيم اليومي (RPT-02)، تقرير التنظيم لفترة (RPT-03)، تقرير التنظيمات اليومي (ORG-02)، الإيرادات والمدفوعات (RPT-04)، الملخص الأسبوعي والشهري (RPT-05)، الصندوق اليومي (FIN-04)، العمولات والرواتب (COM-01). الدخول من القائمة «التقارير».

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «فتح» على كل بطاقة (أو النقر على البطاقة) | البطاقة | SA، AD، EM | دائماً | يفتح التقرير المحدد | — | — | E-903 | تنقّل |

**الحالات:** CMP-04. **قواعد العمل:** BR-142 إلى BR-146. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد. **معايير القبول:** بافتراض EM، عند فتح RPT-01، فإن البطاقات السبع تظهر وبطاقة العمولات تفتح عمولتها فقط.

#### RPT-02 · تقرير التنظيم اليومي

**التعريف**

- المنصة: صفحة مع معاينة طباعة A4، الهاتف والحاسوب.

- الأدوار: SA وAD وEM: عرض وطباعة وPDF.

- الغرض: كل حجوزات يوم واحد بتفاصيلها التشغيلية الواضحة، لتشاركه الموظفة بنفسها مع الفريق (BR-143).

- الدخول من: BKG-01 زر «تقرير اليوم» (بتاريخ اليوم أو التاريخ المحدد في الفلتر)، RPT-01، DSH-02.

- الخروج إلى: BKG-07.

**المحتوى:** ترويسة (شعار دانيا بيبرس، «تقرير التنظيم — {اسم اليوم} {التاريخ}»، الفرع، عدد الحجوزات)، ثم بطاقة لكل حجز مرتبة حسب الوقت: الوقت والبداية والنهاية؛ رقم الحجز ونوعه ونوع المناسبة؛ العميل ورقمه؛ المكان ورابط الخريطة نصاً؛ الفرع والموظفة المسؤولة؛ البنود (الكوشة وخياراتها، الخدمات، أغراض التأجير والكميات، المنتجات، المخزون الخارجي مع اسم المورد وحالة تأكيده)؛ الفريق (الدور، الاسم، الرقم، مؤكد أو غير مؤكد)؛ التنظيمات (BR-041) وعناصر الحفل المدخلة؛ حالة مهمة التجهيز؛ الملاحظات. لا تظهر أي أسعار أو تكاليف أو أجور؛ ويظهر «المتبقي للتحصيل» فقط إذا شُغّل مفتاح «إظهار المتبقي» \[ASSUMPTION A-89\].

**الحقول (الفلاتر)**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التاريخ · date | تاريخ | نعم | صالح | E-001، E-005 | اليوم | — | SA، AD، EM | سهما «السابق» و«التالي» بجانبه |
| 2 | الفرع · branch | اختيار: الكل والفروع | نعم | — | — | حسب القاعدة المشتركة | SET-03 | SA، AD، EM | — |
| 3 | نوع الحجز · type | اختيار متعدد | لا | — | — | الكل | — | SA، AD، EM | مناسبة، تأجير، رسم حنة، بيع منتجات |
| 4 | إظهار المتبقي · show_remaining | مفتاح | لا | — | — | مغلق | — | SA، AD، EM | A-89 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | — | — | — | تنقّل |
| 2 | «السابق» و«التالي» | بجانب التاريخ | SA، AD، EM | دائماً | ينقل التاريخ يوماً ويعيد البناء | — | — | E-900 | — |
| 3 | تغيير أي فلتر | شريط الفلاتر | SA، AD، EM | دائماً | يعيد بناء التقرير | — | — | E-005، E-900 | — |
| 4 | «طباعة» | شريط أعلى المعاينة | SA، AD، EM | يوجد حجز واحد على الأقل | نافذة طباعة المتصفح | — | — | E-701 | قيد سجل |
| 5 | «تنزيل PDF» | شريط أعلى المعاينة | SA، AD، EM | يوجد حجز واحد على الأقل | ملف تنظيم-{التاريخ}.pdf، وعلى الهاتف يفتح المشاركة (لإرساله بواتساب يدوياً) | — | S-003 | E-701، E-900 | قيد سجل |
| 6 | رقم الحجز في البطاقة | البطاقة | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | E-904 | تنقّل |

**الحالات:** CMP-04. فارغ: «لا توجد حجوزات في هذا اليوم.» وزرا الطباعة والتنزيل معطلان. **قواعد العمل:** BR-143، BR-041، BR-071 (لا أسعار)، A-24، A-89. **الإشعارات:** لا توجد. **سجل التدقيق:** طباعة، تنزيل.

**معايير القبول:** (1) بافتراض 3 حجوزات مؤكدة غداً ومسودة واحدة، عند اختيار الغد، فإن التقرير يعرض 3 بطاقات مرتبة حسب الوقت. (2) بافتراض «إظهار المتبقي» مغلق، عند تنزيل PDF، فإن الملف لا يحوي أي مبلغ.

(Only actions #18 of BKG-01 belong to this story; the other action rows are omitted.)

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
| 18 | «تقرير اليوم» | أعلى القائمة | SA، AD، EM | دائماً | يفتح RPT-02 بتاريخ اليوم، أو بالتاريخ المحدد في فلتر الفترة إن كان يوماً واحداً | — | — | — | تنقّل |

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
- RPT-01 «مركز التقارير»
  - Buttons: تقرير التنظيم لفترة حجوزات فترة مجمّعة حسب اليوم. فتح · تقرير التنظيمات اليومي جدول التنظيمات بشكله الحالي. فتح · الصندوق اليومي حركة كل صندوق ليوم والتسكير. فتح
- RPT-02 «تقرير التنظيم اليومي»
  - Fields and filters: التاريخ · الفرع · نوع الحجز · إظهار المتبقي
  - Table columns: الدور · الاسم · الرقم · التأكيد
  - Buttons: طباعة · تنزيل PDF · اليوم السابق · اختيار التاريخ · اليوم التالي · مناسبة · تأجير · رسم حنة · بيع منتجات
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

## US-078 · Print the organisation report for a period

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
US-078 · Print the organisation report for a period  
Epic: EP11 Dashboards, calendar and reports · Priority: Should · Execution order: 90 of 99  
As a staff member (EM), I want to print a summary of arrangements for a period, so that I can plan the coming week.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-051 Issue the daily organisation sheet

### SCOPE
Functional requirements (FSD screen and action numbers): RPT-03 (all actions); BKG-01 actions #19  
Out of scope: day report (US-077)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a 7-day period with bookings on two days only, when the report is built, then it shows two day headings only. (RPT-03, BR-144)  
AC-2. Given drafts in the period, when the report is built, then drafts are not included. (A-24)  
AC-3. Given a built report, when it shows a day, then the heading has the day name, date and number of bookings, followed by a table of time, booking number, type, customer, venue, branch, kosha or package, team count (assigned/unconfirmed) and status. (RPT-03, BR-144)  
AC-4. Given a built report, when the user taps «تصدير إكسل», then the Excel file holds the same rows. (RPT-03, BR-140)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Add E-701 (print or PDF failed) to the messages: RPT-03 buttons 4 and 5 are the same as RPT-02 and use it.
- [تعديل مراجعة] Apply the common report rules of FSD 6.13, which are not in the prompt. Drafts, cancelled bookings and bookings postponed without a date never count (A-24). The longest period is one year (E-760). The branch filter defaults to «الكل» for SA and AD and to the staff member's own branch for EM (BR-002). Money figures count confirmed entries only unless the report says otherwise. EM sees every report except other staff members' commissions.
- [تعديل مراجعة] Defaults: «من» = today, «إلى» = today + 6. Validate with E-001, E-005, E-016 and E-760. Shortcuts «هذا الأسبوع» (Saturday to Friday), «هذا الشهر» and «الشهر القادم». Extra optional filter: follower (staff member). Empty text: «لا توجد حجوزات في هذه الفترة.».
- [تعديل مراجعة] PDF file name «تنظيم-{من}-{إلى}.pdf». Excel export (CMP-11) has one row per booking. Write audit lines for print, download and export. The report shows no prices (BR-071).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-140** كل قائمة (حجوزات، عملاء، فري لانسرز، تقييمات، مخزون، إيرادات ومدفوعات)…
- **BR-144** تقرير التنظيم لفترة (من تاريخ إلى تاريخ) بشكل مختصر يجمع الحجوزات حسب اليوم

Workflow (Workflow Document v1.3): WF-40  
Data (ERD v0.1 tables): bookings  
Non-functional constraints (FSD §12):
- NFR-10 (Privacy): Contract and organisation report show no costs (BR-071); internal photos not public (§7.2)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] RPT-03 #7 «تصدير إكسل»: S-003, E-019, E-020
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-24 | المسودات لا تظهر في التقويم و«يومي» والتقارير وفحص التعارض. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-760 | الفترة أطول من سنة. اختر فترة أقصر. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-003 | تم تجهيز الملف. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### RPT-03 · تقرير التنظيم لفترة

**التعريف:** مثل RPT-02 في المنصة والأدوار والخروج؛ الغرض عرض مختصر للحجوزات من تاريخ إلى تاريخ مجمّعة حسب اليوم (BR-144). الدخول من RPT-01 وBKG-01 «تقرير لفترة».

**المحتوى:** لكل يوم عنوان (اسم اليوم والتاريخ وعدد الحجوزات)، ثم جدول: الوقت، رقم الحجز، النوع ونوع المناسبة، العميل، المكان، الفرع، الكوشة أو الباقة، عدد الفريق (معيّن/غير مؤكد)، الحالة. الأيام الخالية لا تظهر.

**الحقول (الفلاتر):** «من» و«إلى» (تاريخان، إلزاميان، E-001، E-005، E-016، E-760؛ الافتراضي اليوم إلى اليوم + 6)، الفرع والنوع كالحقلين 2 و3 في RPT-02، والموظفة المسؤولة (اختيار، اختياري).

**الأزرار والإجراءات:** الأزرار 1 و3 إلى 6 مطابقة لأزرار RPT-02 بالأرقام نفسها (اسم الملف تنظيم-{من}-{إلى}.pdf)، ويضاف:

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 7 | «تصدير إكسل» | شريط أعلى المعاينة | SA، AD، EM | يوجد حجز | CMP-11 بسطر لكل حجز | — | S-003 | E-019، E-020، E-900 | قيد سجل |
| 8 | اختصارات «هذا الأسبوع» و«هذا الشهر» و«الشهر القادم» | فوق الفلاتر | SA، AD، EM | دائماً | تملأ «من» و«إلى» | — | — | — | — |

**الحالات:** CMP-04. فارغ: «لا توجد حجوزات في هذه الفترة.». **قواعد العمل:** BR-144، A-24. **الإشعارات:** لا توجد. **سجل التدقيق:** طباعة، تنزيل، تصدير.

**معايير القبول:** بافتراض فترة 7 أيام فيها حجوزات في يومين فقط، عند البناء، فإن التقرير يعرض عنوانين ليومين فقط.

(Only actions #19 of BKG-01 belong to this story; the other action rows are omitted.)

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
| 19 | «تقرير لفترة» | أعلى القائمة | SA، AD، EM | دائماً | يفتح RPT-03 بفترة فلتر التاريخ، أو من اليوم إلى اليوم + 6 إن لم تُحدَّد فترة | — | — | — | تنقّل |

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
- RPT-03 «تقرير التنظيم لفترة»
  - Fields and filters: من · إلى · الفرع · الموظفة المسؤولة · نوع الحجز
  - Table columns: الوقت · رقم الحجز · النوع · العميل · المكان · الفرع · الكوشة أو الباقة · الفريق · الحالة
  - Buttons: طباعة · تنزيل PDF · تصدير إكسل · هذا الأسبوع · هذا الشهر · الشهر القادم · اختيار التاريخ · مناسبة · تأجير · رسم حنة · بيع منتجات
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

## US-079 · View the revenue and payments report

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
US-079 · View the revenue and payments report  
Epic: EP11 Dashboards, calendar and reports · Priority: Should · Execution order: 91 of 99  
As a manager (AD), I want to see revenue, payments and booking profit for a period, so that I know what came in, what went out and what each booking earned.  
Roles that use it: Manager (AD), Staff member (EM), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-065 Record and confirm revenue
- US-066 Track and pay payables
- US-068 Close the daily cash box

### SCOPE
Functional requirements (FSD screen and action numbers): RPT-04 (all actions)  
Out of scope: points in profit (US-086)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given confirmed receipts of 900, payments of 400 and a pending entry of 100, when the report is built with defaults, then the net is 500 and W-760 shows. (RPT-04, BR-142)  
AC-2. Given a cancelled payment of 50, when the report is built, then it shows in section 5 only. (RPT-04, BR-095)  
AC-3. Given the branch filter «فرع السوق», when the report is built, then every section counts Souq branch movements and bookings only. (RPT-04, BR-142)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Apply the common report rules of FSD 6.13, which are not in the prompt. Drafts, cancelled bookings and bookings postponed without a date never count (A-24). The longest period is one year (E-760). The branch filter defaults to «الكل» for SA and AD and to the staff member's own branch for EM (BR-002). Money figures count confirmed entries only unless the report says otherwise. EM sees every report except other staff members' commissions.
- [تعديل مراجعة] Use the FSD §9 formulas: KPI-05 confirmed received (out-of-box movements excluded: customer credit, «من التأمين», opening balance), KPI-06 pending, KPI-07 paid, KPI-08 net, KPI-09 booking profit (KPI-03), KPI-10 open payables. Security deposits stay out of profit (BR-084, UC-14).
- [تعديل مراجعة] Loyalty points («نقاط الولاء» in section 4 and the points discount in section 6) belong to US-086-b (build order 98). Leave them out now and add them in US-086-b.
- [تعديل مراجعة] Do as the prototype does (gap log §16): «تكملة» (top-up) is counted under «دفعة» in section 2, and the fee of an assigned internal user is counted under «فري لانسرز» in section 3.
- [تعديل مراجعة] Defaults: from the 1st of the current month to today; status «مؤكد فقط». W-760 shows the number of pending entries in the period. The Excel export has one sheet per section. Clicking a number in sections 2 to 5 opens FIN-01 or FIN-02 with that cell's filters and the period. Sections fold on a phone.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-095** الحركات المؤكدة لا تُحذف؛ الإلغاء يُبقيها ظاهرة بحالة «ملغاة» مع من ألغاها ومتى
- **BR-142** تقرير الإيرادات والمدفوعات لفترة: حسب الفرع والنوع والحالة، مع صافي الحركة…
- **BR-198** قيمة النقاط المستبدلة خصم يُنقص ربح الحجز، خارج الصناديق، بند مستقل في التقرير المالي

Workflow (Workflow Document v1.3): WF-40  
Data (ERD v0.1 tables): transactions, payables, bookings  
Non-functional constraints (FSD §12):
- NFR-02 (Performance): Search and filters return in 1 s; yearly reports in 5 s
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-14: OQ-01: is a non-refundable deposit profit? BR-084 says no. Until answered, it is outside profit.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] RPT-04 #2 تغيير أي فلتر واختصارات الفترة: E-005, E-016, E-760
- [ ] RPT-04 #3 «طباعة» و«تنزيل PDF»: S-003, E-701
- [ ] RPT-04 #4 «تصدير إكسل»: S-003, E-019, E-020
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-701 | تعذّر تجهيز المستند. حاول مرة أخرى. |
| E-760 | الفترة أطول من سنة. اختر فترة أقصر. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-003 | تم تجهيز الملف. |
| W-760 | توجد {العدد} حركات بانتظار التأكيد في هذه الفترة، وقد تتغير الأرقام بعد تأكيدها. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### RPT-04 · تقرير الإيرادات والمدفوعات

**التعريف**

- المنصة: صفحة تقرير على الحاسوب أولاً، وتعمل على الهاتف بأقسام قابلة للطي.

- الأدوار: SA وAD وEM: عرض وطباعة وتصدير.

- الغرض: حركة المال لفترة حسب الفرع والنوع والحالة، مع صافي الحركة النقدية والربح (BR-142، BR-093)، منفصلين.

- الدخول من: RPT-01، FIN-01 «تقرير الفترة». الخروج إلى: FIN-01 وFIN-02 مفلترتين، BKG-07.

**الحقول (الفلاتر):** «من» و«إلى» (الافتراضي أول الشهر الحالي إلى اليوم؛ E-001، E-005، E-016، E-760)، الفرع، حالة القيود (مؤكد فقط \[الافتراضي\] / يشمل بانتظار التأكيد)، طريقة الدفع (اختيار متعدد).

**الأقسام:**

1. بطاقات الملخص: المقبوض المؤكد، بانتظار التأكيد، المدفوع، صافي الحركة النقدية، ربح الحجوزات للفترة، المستحقات المفتوحة (القسم 9: KPI-05 إلى KPI-10).

2. المقبوض حسب النوع: عربون، دفعة، تأمين، غرامة، بيع منتجات، رسم حنة، إيراد مستقل (عمود لكل فرع وعمود إجمالي).

3. المدفوع حسب النوع: فري لانسرز، مدفوعات خارجية، مخزون خارجي، موردون (مشتريات)، مصروف مستقل، رد تأمين.

4. حسب طريقة الدفع: نقداً، كليك، تحويل بنكي، «من التأمين» و«رصيد العميل» و«نقاط الولاء» (لا تدخل الصندوق) — لكل فرع: المقبوض، المدفوع، الصافي.

5. الحركات الملغاة: العدد والمجموع (للعلم، لا تدخل الأرقام).

6. ربح الحجوزات: جدول بالحجوزات التي تاريخها ضمن الفترة: رقم الحجز، التاريخ، النوع، السعر النهائي، الغرامات، التكاليف (فري لانسرز، مدفوعات خارجية، مخزون خارجي، منتجات)، خصم نقاط الولاء (BR-198)، الربح (BR-084)؛ وسطر إجمالي.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | — | — | — | تنقّل |
| 2 | تغيير أي فلتر واختصارات الفترة | شريط الفلاتر | SA، AD، EM | دائماً | يعيد البناء | — | — | E-005، E-016، E-760، E-900 | — |
| 3 | «طباعة» و«تنزيل PDF» | أعلى التقرير | SA، AD، EM | دائماً | نسخة A4 بكل الأقسام | — | S-003 | E-701، E-900 | قيد سجل |
| 4 | «تصدير إكسل» | أعلى التقرير | SA، AD، EM | دائماً | ملف بورقة لكل قسم | — | S-003 | E-019، E-020، E-900 | قيد سجل |
| 5 | النقر على رقم في الأقسام 2 إلى 5 | الخلية | SA، AD، EM | الرقم أكبر من صفر | يفتح FIN-01 أو FIN-02 بفلاتر الخلية والفترة | — | — | — | تنقّل |
| 6 | النقر على صف حجز في القسم 6 | الصف | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | E-904 | تنقّل |
| 7 | طي القسم وفتحه | عنوان القسم | SA، AD، EM | دائماً | يطوي أو يفتح | — | — | — | — |

**الحالات:** CMP-04. فارغ: «لا توجد حركات في هذه الفترة.». W-760 عند وجود قيود معلّقة. **قواعد العمل:** BR-142، BR-084، BR-093، BR-094، BR-095، A-16، A-24. التأمين لا يدخل الربح \[OQ-01 للتأمين غير المسترد\]. **الإشعارات:** لا توجد. **سجل التدقيق:** طباعة، تنزيل، تصدير.

**معايير القبول:** (1) بافتراض مقبوض مؤكد 900 ومدفوع 400 وقيد معلّق 100، عند البناء بالافتراضي، فإن الصافي 500 ويظهر W-760. (2) بافتراض دفعة ملغاة 50، عند البناء، فإنها تظهر في القسم 5 فقط. (3) بافتراض حجز 100 دُفع منه 20 بـ«نقاط الولاء» و80 نقداً بلا تكاليف، عند البناء، فإن «نقاط الولاء» 20 في القسم 4 خارج الصندوق، والمقبوض المؤكد 80، وربح الحجز في القسم 6 = 80.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- RPT-04 «تقرير الإيرادات والمدفوعات»
  - Fields and filters: من · إلى · الفرع · حالة القيود · مؤكد فقط · يشمل بانتظار التأكيد · طريقة الدفع
  - Table columns: النوع · فرع السوق · فرع المول · الإجمالي · الطريقة · المقبوض · المدفوع · الصافي · رقم الحجز · التاريخ · السعر النهائي · الغرامات · فري لانسرز · مدفوعات خارجية · مخزون خارجي · منتجات · خصم النقاط · الربح · 3,542.600 د.أ
  - Buttons: طباعة · تنزيل PDF · － تصدير إكسل · اختيار التاريخ · نقداً · كليك · تحويل بنكي · المقبوض حسب النوع － · المدفوع حسب النوع حسب طريقة الدفع － · الحركات الملغاة － · ربح الحجوزات － <!-- UNVERIFIED -->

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

## US-080 · View the weekly and monthly summary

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
US-080 · View the weekly and monthly summary  
Epic: EP11 Dashboards, calendar and reports · Priority: Should · Execution order: 92 of 99  
As a manager (AD), I want to see a weekly and monthly summary compared with the previous period, so that the owner sees the business trend at a glance.  
Roles that use it: Manager (AD), Staff member (EM), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-079 View the revenue and payments report
- US-081 Review the monthly commission statement

### SCOPE
Functional requirements (FSD screen and action numbers): RPT-05 (all actions)  
Out of scope: detailed revenue report (US-079)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given sales of 10,000 this month and 8,000 last month, when RPT-05 opens, then the sales card shows 10,000 and «+25%». (RPT-05, BR-145)  
AC-2. Given the type «أسبوع», when chosen, then the period runs Saturday to Friday, and «السابق» and «التالي» move one week. (RPT-05)  
AC-3. Given a staff member (EM) opens RPT-05, when it loads, then the commissions column shows her own commission only. (RPT-05, A-11)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Fill the MESSAGES list, which says «None». RPT-05 buttons 1 to 4 are the same as RPT-04, so it uses S-003, E-701, E-019, E-020 and E-900. It also uses W-760 when pending entries fall in the period (common report rule).
- [تعديل مراجعة] Apply the common report rules of FSD 6.13, which are not in the prompt. Drafts, cancelled bookings and bookings postponed without a date never count (A-24). The longest period is one year (E-760). The branch filter defaults to «الكل» for SA and AD and to the staff member's own branch for EM (BR-002). Money figures count confirmed entries only unless the report says otherwise. EM sees every report except other staff members' commissions.
- [تعديل مراجعة] Use FSD §9. Sales = KPI-01 by booking date. Change % = KPI-18: rounded to a whole number, «—» when the previous period is zero. Profit = KPI-09. Open payables at the end of the period = KPI-10 (click opens FIN-02 filtered «مستحق»). Upcoming = KPI-19: count, plus the first 10 events in the 7 days after the period ends. Rating = KPI-12 and the count for the period.
- [تعديل مراجعة] Commissions in a week (gap log §16, as the prototype does): commission on bookings confirmed in that week, plus the henna share for its days. Adjustment lines show in the month view only. EM sees only her own row (A-11), enforced on the server.
- [تعديل مراجعة] Week = Saturday to Friday. Default type «شهر», current period. Write audit lines for print, download and export.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-145** ملخص أسبوعي وشهري للمديرة: المبيعات لكل فرع، الربح، المستحق للموردين والفري…

Workflow (Workflow Document v1.3): WF-40, WF-02  
Data (ERD v0.1 tables): transactions, commissions, payables, bookings  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-11 | الموظفة لا ترى عمولات غيرها ولا كشوف رواتبهن. |

### MESSAGES (FSD §13 — show these texts exactly)
- None.

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| commissions | سطور العمولات ونسب الحنة | user_id، month، kind (commission، henna، adjustment)، booking_id، source_date، base_fils، rate، amount_fils | users، bookings |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### RPT-05 · الملخص الأسبوعي والشهري

**التعريف:** صفحة لـ SA وAD وEM (عمود العمولات لـ EM يعرض عمولتها فقط). الغرض: نظرة المديرة على الأسبوع أو الشهر (BR-145). الدخول من RPT-01.

**الحقول (الفلاتر):** النوع «أسبوع» (السبت إلى الجمعة) أو «شهر» (الافتراضي)؛ الفترة مع سهمي «السابق» و«التالي» (الافتراضي الحالية)؛ الفرع.

**المحتوى:**

1. المبيعات لكل فرع وللإجمالي (KPI-01) مع نسبة التغير عن الفترة السابقة.

2. عدد الحجوزات حسب النوع.

3. ربح الفترة (KPI-09).

4. المستحق للموردين وللفري لانسرز (الرصيد المفتوح في نهاية الفترة، KPI-10).

5. العمولات ونسب الحنة لكل موظفة للفترة (BR-150، BR-151).

6. المناسبات القادمة: عدد ومجموعة أول 10 خلال 7 أيام بعد نهاية الفترة.

7. متوسط التقييم وعدد التقييمات للفترة.

**الأزرار والإجراءات:** مطابقة لأزرار RPT-04 من 1 إلى 4 بالأرقام نفسها، ويضاف: 5 «السابق» و«التالي» (ينقلان الفترة)، 6 النقر على مناسبة قادمة (يفتح BKG-07)، 7 النقر على رقم المستحقات (يفتح FIN-02 بفلتر «مستحق»).

**الحالات:** CMP-04. **قواعد العمل:** BR-145، BR-150، BR-151، A-11. **الإشعارات:** لا توجد. **سجل التدقيق:** طباعة، تنزيل، تصدير.

**معايير القبول:** بافتراض شهر مبيعاته 10,000 والشهر السابق 8,000، عند فتح RPT-05، فإن بطاقة المبيعات تعرض 10,000 و«+25%».

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- RPT-05 «الملخص الأسبوعي والشهري»
  - Fields and filters: أسبوع · شهر · الفرع
  - Table columns: الفرع · المبيعات · التغير عن الفترة السابقة · الموظفة · العمولات · نسبة الحنة
  - Buttons: طباعة · تنزيل PDF · تصدير إكسل · السابق · التالي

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
