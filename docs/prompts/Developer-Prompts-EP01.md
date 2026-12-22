# Developer prompts — EP01 · Platform, sign-in and accounts

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP01 - Platform sign-in and accounts" (35 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 1 | EN-01 Build the shared interface components | Must | — |
| 2 | US-001 Sign in with phone number and password | Must | — |
| 3 | US-088 Navigate the system through a role-based shell | Must | US-001 |
| 4 | US-089 Keep my input when the connection drops, and block conflicting saves | Must | US-001 |
| 5 | US-004 Manage staff accounts and roles | Must | US-001 |
| 6 | US-006 View in-app notifications | Must | US-001 |
| 13 | US-002 Reset a forgotten password | Must | US-001, US-090 |
| 43 | US-005 Deactivate a staff member with a hand-over | Must | US-004, US-043 |
| 63 | US-003 Manage my account | Should | US-001 |
| 64 | US-007 Search customers, bookings and freelancers | Should | US-019, US-049 |

---

## EN-01 · Build the shared interface components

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
EN-01 · Build the shared interface components  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 1 of 99  
Technical enabler: Build the shared components once (search and filters, pagination, screen states, confirm window, photo upload, amount, phone and date fields, export, print, status badges, messages, «السجل» tab), so that every screen behaves the same way and each story reuses them instead of building its own.  
Roles that use it: Staff member (EM), Manager (AD), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- None. This story can start first.

### SCOPE
Functional requirements (FSD screen and action numbers): none of its own; cross-cutting rules from the FSD sections named in the criteria  
Out of scope: screen-specific behaviour (each story)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a list on a computer, when it loads, then it shows 25 rows per page with page numbers and a choice of 25, 50 or 100; on a phone it shows 25 cards and then a load-more button. (CMP-03)  
AC-2. Given the amount field, when 1500.5 is typed, then it shows 1,500.500 د.أ with up to three decimals. (CMP-07)  
AC-3. Given the phone field, when 0791234567, 791234567 or +962791234567 is typed, then each is accepted as the same Jordanian mobile number. (CMP-08)  
AC-4. Given a list with filters applied, when the user taps «تصدير», then an xlsx file downloads with every matching row from all pages. (CMP-11, BR-140)  
AC-5. Given a delete or cancel action, when it asks for confirmation, then the confirm window shows its text with a red confirm button. (CMP-05)  
AC-6. Given a success message, when it shows, then it disappears after 4 seconds; field errors show under their field. (CMP-14)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Build this enabler as six PRs, in this order, each with its own branch and tests: EN-01a RTL layout base, CMP-14 toasts and field errors, CMP-04 screen states, CMP-05 confirm window, CMP-13 badges, and dirty-form tracking for C-001 (AC-5, AC-6). EN-01b CMP-07 amount (fils cast), CMP-08 phone, CMP-09 date and time (AC-2, AC-3). EN-01c CMP-06 photo upload and the media table. EN-01d CMP-12 print, PDF and PNG, with an Arabic-capable PDF engine (not dompdf). EN-01e after US-001: CMP-02 search and filters, CMP-03 paging, CMP-11 export (AC-1, AC-4). EN-01f after US-001: audit_logs and CMP-15 «السجل» tab.
- [تعديل مراجعة] Also build CMP-02 (search, filters, hamza / ة / ى folding) and CMP-04 (screen states with E-903, E-904, W-901): the story lists them, the verbatim rows below left them out. Take their rows from FSD §6.0.
- [تعديل مراجعة] Messages used by these components (E-002 to E-021, S-003, C-003, C-004) come from FSD §13, even though the MESSAGES section says «None».
- [تعديل مراجعة] CMP-08 also accepts 00962… and international numbers with + (8 to 15 digits); store 962…, display «079 123 4567». Add these to the AC-3 test.
- [تعديل مراجعة] CMP-06 accepts WEBP as well as JPG, PNG and HEIC (FSD §7.2 and E-010; prototype does the same).
- [تعديل مراجعة] AC-1, AC-5 and AC-6 are browser tests (Pest browser plugin).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-006** لا حذف نهائي من الواجهة: سلة محذوفات تستعيد منها المديرة، وسجل لكل إنشاء…
- **BR-140** كل قائمة (حجوزات، عملاء، فري لانسرز، تقييمات، مخزون، إيرادات ومدفوعات)…

Workflow (Workflow Document v1.3): WF-98  
Data (ERD v0.1 tables): media, audit_logs  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Technical enabler, not a user story. Photo upload, date fields, print and PDF, badges and the «السجل» tab follow CMP-06, CMP-09, CMP-12, CMP-13 and CMP-15 in the FSD text of the prompt.

### MESSAGES (FSD §13 — show these texts exactly)
- None.

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-05 | نافذة التأكيد | نافذة في وسط الشاشة: عنوان، نص التأكيد، زر التأكيد (أحمر للحذف والإلغاء، وبلون النظام لغيرهما)، زر «تراجع» يغلقها دون أي أثر. إذا تطلب التأكيد سبباً يظهر حقل نصي إلزامي، ويبقى زر التأكيد معطلاً حتى يُكتب. أثناء التنفيذ يتحول زر التأكيد إلى مؤشر تحميل ويمنع النقر المزدوج |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-12 | الطباعة وPDF والصورة | معاينة بحجم A4 (عمودي، أو أفقي للتقارير العريضة) بشعار دانيا بيبرس وبيانات الفرع في الأعلى، ورقم الصفحة وتاريخ ووقت الإصدار في الأسفل. الأزرار: «طباعة» (نافذة طباعة الجهاز)، «حفظ PDF» (تنزيل)، «حفظ صورة» (PNG، للتقارير فقط)، «مشاركة» على الهاتف (قائمة المشاركة في الجهاز مع ملف PDF أو الصورة)، «إغلاق» يعود للشاشة السابقة. خطأ التوليد E-900 |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-14 | الرسائل المنبثقة وأخطاء الحقول | رسالة أعلى الشاشة تختفي بعد 4 ثوانٍ: أخضر للنجاح، برتقالي للتحذير، أحمر للخطأ (خطأ النظام يبقى حتى يُغلق بـ «×»). خطأ الحقل يظهر تحته بالأحمر ويُظلَّل الحقل، وعند الحفظ ينتقل النظام إلى أول حقل خاطئ مع E-021 «راجع الحقول المظللة بالأحمر.» |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(No screen of its own. The rules are in the criteria, the shared components and the sections above.)

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- No screen of its own in the prototype.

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

## US-001 · Sign in with phone number and password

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
US-001 · Sign in with phone number and password  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 2 of 99  
As a manager (AD), I want to sign in with my phone number and password, so that I reach only the screens my role allows.  
Roles that use it: Manager (AD), Staff member (EM), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- None. This story can start first.

### SCOPE
Functional requirements (FSD screen and action numbers): AUTH-01 (all actions)  
Out of scope: menus, header and sign-out (US-088); password reset (US-002); account administration (US-004); account page (US-003)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given active AD, EM and WH accounts, when each user signs in with a valid phone number and password, then DSH-01, DSH-02 and WH-01 open respectively. (§4.2, BR-001)  
AC-2. Given 5 consecutive wrong passwords, when the sixth attempt uses the correct password, then E-952 shows the time left and sign-in is refused for 15 minutes. (§7.1, NFR-09)  
AC-3. Given a deactivated account with correct credentials, when the user signs in, then E-954 shows and no session is created. (BR-002)  
AC-4. Given a phone number that is not registered, when the user signs in, then E-951 shows the same text as for a wrong password, so the screen never reveals whether the number exists. (§7.1)  
AC-5. Given no activity for 12 hours, when the user opens any screen, then E-902 shows, AUTH-01 opens, and after sign-in the user returns to the same screen with the unsaved form restored (W-950). (§7.1)  
AC-6. Given «remember me» is ticked on sign-in, when the user comes back within 30 days, then the session is still open and no password is requested. (§7.1, A-96)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1 also covers SA: SA lands on DSH-01.
- [تعديل مراجعة] Home screens DSH-01, DSH-02 and WH-01 are not built yet: open the «قيد البناء» placeholder for each, with the right page title.
- [تعديل مراجعة] AC-5: build only the server part here (E-902, AUTH-01, return to the same screen). Restoring the unsaved form (W-950) moves to US-089.
- [تعديل مراجعة] Lock-out counts attempts per phone number, including unregistered numbers, so E-952 never reveals whether a number exists.
- [تعديل مراجعة] Also build: «تذكرني» ticked by default on a phone and unticked on a computer; the last phone number is kept on the device only when «تذكرني» is ticked; offline, W-901 shows and sign-in is disabled; sign-in, failed attempts and lock-outs are written to the audit log (audit_logs table only; the viewer comes later).
- [تعديل مراجعة] Laravel settings: SESSION_LIFETIME=720, remember-me cookie 30 days (not the default ~400), session driver database.
- [تعديل مراجعة] The «نسيت كلمة المرور؟» link opens the placeholder until US-002. A user with a temporary password goes to AUTH-03, built in US-004.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…
- **BR-002** تضيف المديرة الموظفين وتعدلهم وتعطلهم. لكل موظف فرع كحقل تعريفي فقط؛ تستطيع…

Workflow (Workflow Document v1.3): WF-91, WF-80, WF-99  
Data (ERD v0.1 tables): users, user_sessions, audit_logs  
Non-functional constraints (FSD §12):
- NFR-05 (Availability): System and website available 99.5% monthly; scheduled maintenance 02:00 to 05:00
- NFR-07 (Security): HTTPS only; passwords hashed (bcrypt or Argon2); keys encrypted; CSRF, XSS and SQL injection protection
- NFR-09 (Security): Sign-in, verification codes and the review page have the rate limits in §7.1 and WEB-09
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-16 (Installable app): App installs on the phone home screen and opens without the browser bar [A-05]

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] AUTH-01 #1 «دخول»: E-951, E-952, E-954
- [ ] AUTH-01 field 1 رقم الهاتف: E-002
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-96 | الجلسة 12 ساعة من عدم النشاط، و«تذكرني» 30 يوماً. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-001 | هذا الحقل مطلوب. |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-902 | انتهت الجلسة. سجّل الدخول مرة أخرى. |
| E-951 | رقم الهاتف أو كلمة المرور غير صحيحة. |
| E-952 | تم إيقاف الدخول مؤقتاً بعد محاولات خاطئة. حاول بعد {الدقائق} دقيقة. |
| E-953 | كلمة المرور يجب أن تكون 8 خانات على الأقل وفيها حرف ورقم. |
| E-954 | هذا الحساب معطّل. تواصل مع المديرة. |
| E-955 | رمز التحقق غير صحيح. |
| E-956 | طلبت الرمز مرات كثيرة. حاول بعد ساعة. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |
| W-950 | لديك بيانات غير محفوظة من جلستك السابقة. هل تريد استرجاعها؟ \[استرجاع\]\[تجاهل\] |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-30 | إنشاء مستخدم أو «إعادة إرسال بيانات الدخول» | المستخدم | واتساب | «أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.» | AUTH-01 | BR-002 |
| N-31 | طلب رمز تحقق في AUTH-02 | المستخدم | واتساب | «رمز التحقق لنظام دانيا بيبرس: {الرمز}. صالح 10 دقائق. لا تشاركه مع أحد.» | — | 7.1 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| users | المستخدمون الداخليون | name، phone (فريد)، password_hash، role (sa، admin، employee، warehouse)، branch_id، base_salary_fils، is_active، must_change_password، failed_attempts، locked_until، last_login_at | branches؛ bookings |
| user_sessions | جلسات الأجهزة | user_id، device، remember، last_seen_at، push_subscription | users |
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### AUTH-01 · تسجيل الدخول

**التعريف:** صفحة لكل الأدوار الداخلية، الهاتف أولاً، بشعار دانيا بيبرس. الخروج: الصفحة الرئيسية للدور (4.2) أو AUTH-03 أو AUTH-02.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | رقم الهاتف · phone | CMP-08 | نعم | صيغة CMP-08 | E-001، E-002 | آخر رقم دخل به هذا الجهاز | — | المستخدم | لوحة مفاتيح أرقام على الهاتف |
| 2 | كلمة المرور · password | كلمة مرور مع زر إظهار | نعم | — | E-001 | فارغ | — | المستخدم | — |
| 3 | تذكرني على هذا الجهاز · remember | مربع | لا | — | — | محدد على الهاتف، غير محدد على الحاسوب | — | المستخدم | A-96 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «دخول» | أسفل الحقول | الكل | الحقلان 1 و2 معبأان | يتحقق من الحساب والحالة | — | — | E-951، E-952، E-954، E-900 | الصفحة الرئيسية للدور، أو AUTH-03 إن كانت كلمة المرور مؤقتة، وقيد سجل «دخول» أو «محاولة فاشلة» |
| 2 | «نسيت كلمة المرور؟» | تحت الحقل 2 | الكل | دائماً | يفتح AUTH-02 بالرقم المدخل | — | — | — | تنقّل |
| 3 | إظهار كلمة المرور | داخل الحقل 2 | الكل | دائماً | يبدّل الإظهار | — | — | — | — |

**الحالات:** بدون إنترنت: W-901 والدخول معطل. الحساب المقفل: E-952 بالوقت المتبقي. **قواعد العمل:** BR-001، 7.1. رسالة الخطأ لا تكشف إن كان الرقم مسجلاً (E-951). **الإشعارات:** لا توجد. **سجل التدقيق:** الدخول والمحاولات الفاشلة والإقفال.

**معايير القبول:** (1) بافتراض موظف مستودع ببيانات صحيحة، عند الدخول، فإن WH-01 يفتح. (2) بافتراض 5 محاولات خاطئة، عند السادسة ولو صحيحة، فإن E-952 يظهر حتى تمر 15 دقيقة. (3) بافتراض حساب معطّل، عند الدخول، فإن E-954 يظهر.

#### 7.1 قواعد الدخول والجلسة

- اسم الدخول رقم هاتف المستخدم (SET-02)، وكلمة المرور 8 خانات على الأقل فيها حرف ورقم (E-953).

- أول دخول بكلمة مرور مؤقتة (N-30) يفرض AUTH-03 قبل أي شاشة.

- 5 محاولات خاطئة متتالية تقفل الحساب 15 دقيقة (E-952).

- الجلسة تنتهي بعد 12 ساعة من عدم النشاط، أو 30 يوماً إذا اختير «تذكرني على هذا الجهاز» \[ASSUMPTION A-96\]. عند انتهائها يظهر E-902 وينتقل المستخدم لـ AUTH-01، وبعد الدخول يعود للشاشة التي كان فيها؛ النموذج غير المحفوظ يُبقى في الجهاز ويُعرض استرجاعه (W-950).

- تعطيل الحساب أو تغيير دوره أو كلمة مروره ينهي كل جلساته فوراً (القسم 3.3).

- «تسجيل الخروج» من قائمة صورة المستخدم (CMP-01) بلا تأكيد، ينهي جلسة الجهاز الحالي ويفتح AUTH-01، ويُسجَّل في SET-10.

- رمز التحقق لاستعادة كلمة المرور: 6 أرقام يُرسل بواتساب (N-31)، صالح 10 دقائق، 3 إرسالات بحد أقصى في الساعة (E-956)، و5 محاولات خاطئة تُلغيه (E-955).

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- AUTH-01 «دانيا بيبرس»
  - Fields and filters: رقم الهاتف · كلمة المرور · تذكرني على هذا الجهاز
  - Buttons: إظهار كلمة المرور · دخول · لوحة المراجعة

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

## US-088 · Navigate the system through a role-based shell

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
US-088 · Navigate the system through a role-based shell  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 3 of 99  
As a staff member (EM), I want to move around the system from a header and a menu that show only what my role may use, so that I reach my work in one or two taps and never see screens I am not allowed to open.  
Roles that use it: Staff member (EM), Manager (AD), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): none of its own; cross-cutting rules from the FSD sections named in the criteria  
Out of scope: each screen's content (its own story); sign-in rules (US-001)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a manager (AD) on a phone, when the shell loads, then the bottom bar shows «لوحة التحكم»، «الحجوزات»، «حجز جديد»، «التقويم»، «المزيد», and a staff member (EM) sees «يومي» in place of «لوحة التحكم». (CMP-01, WF-101, WF-102)  
AC-2. Given a warehouse keeper (WH), when the shell loads, then the bottom bar shows «مهامي»، «الشحنات»، «أغراض المستودع»، «التقويم»، «حسابي», and the header has the bell but no search icon. (CMP-01, WF-103, BR-004)  
AC-3. Given a sub-screen with unsaved changes, when the user taps the back button «→», then C-001 asks before leaving; with no previous screen, the role's home screen opens. (CMP-01, §4.2)  
AC-4. Given more than 99 unread notifications, when the header shows the bell, then the counter reads «99+» and tapping it opens NTF-01. (CMP-01)  
AC-5. Given the avatar menu, when the user taps «تسجيل الخروج», then the session ends and AUTH-01 opens. (CMP-01, WF-91)  
AC-6. Given the settings group of the menu, when AD opens it, then SET-11 is not listed; it is listed for SA only. (WF-101, A-02)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Menu entries for screens not built yet open the «قيد البناء» placeholder; they are not hidden.
- [تعديل مراجعة] Also apply UC-04 as the prototype does: AD and SA see «أغراض المستودع» (WH-06) in the stock menu. SA also gets the «المستودع» group (UC-03).
- [تعديل مراجعة] Desktop (1024 px and wider): collapsible side menu on the right; the logo opens the role's home page.
- [تعديل مراجعة] C-001 uses the dirty-form tracking from EN-01a.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…

Workflow (Workflow Document v1.3): WF-91, WF-101, WF-102, WF-103  
Data (ERD v0.1 tables): users, user_sessions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Menu entries per role follow FSD §4.4 and were read from the running prototype. The prototype also gives SA the warehouse menu (UC-03).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-02 | الإعدادات التقنية (مزوّد واتساب، النسخ الاحتياطي، سجل الأخطاء) لـ SA فقط. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| users | المستخدمون الداخليون | name، phone (فريد)، password_hash، role (sa، admin، employee، warehouse)، branch_id، base_salary_fils، is_active، must_change_password، failed_attempts، locked_until، last_login_at | branches؛ bookings |
| user_sessions | جلسات الأجهزة | user_id، device، remember، last_seen_at، push_subscription | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(No screen of its own. The rules are in the criteria, the shared components and the sections above.)

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- Bottom bar per role (prototype NAV): AD and SA «لوحة التحكم، الحجوزات، حجز جديد، التقويم، المزيد»; EM «يومي، الحجوزات، حجز جديد، التقويم، المزيد»; WH «مهامي، الشحنات، أغراض المستودع، التقويم، حسابي». Side menu groups for AD: الحجوزات، المالية، المخزون، الموردون والمشتريات، الكتالوج، الإعدادات (SET-11 added for SA only).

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

## US-089 · Keep my input when the connection drops, and block conflicting saves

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
US-089 · Keep my input when the connection drops, and block conflicting saves  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 4 of 99  
As a staff member (EM), I want to keep what I typed when the connection drops and be stopped from overwriting someone else's newer change, so that no data is lost or silently overwritten, and no payment is recorded twice.  
Roles that use it: Staff member (EM), Manager (AD), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): none of its own; cross-cutting rules from the FSD sections named in the criteria  
Out of scope: each form's own rules (their stories)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given the connection drops while a form is open, when the user keeps typing, then the bar W-901 shows, every save button is disabled and the inputs stay on the device. (§7.4)  
AC-2. Given the connection comes back, when the form is still open, then S-901 shows and saving is enabled again with the inputs intact. (§7.4)  
AC-3. Given a record changed by another user after it was opened, when the user saves, then E-905 shows, nothing is saved and the user's inputs stay. (§7.4, A-23)  
AC-4. Given a payment or a confirmation button, when it is tapped, then it is disabled until the server answers, and the same request sent again within 10 seconds is refused. (§7.4)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Build this story right after US-004 so that a real form (SET-02) exists to test on.
- [تعديل مراجعة] Also build W-950 here: after the session expires and the user signs in again, the unsaved form is offered back (moved from US-001 AC-5).
- [تعديل مراجعة] Every editable table gets an integer `version` column through one shared trait; the form sends the version back with each save.
- [تعديل مراجعة] AC-1 and AC-2 are browser tests (offline simulation). AC-4: use $this->travel() for the 10-second window.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-006** لا حذف نهائي من الواجهة: سلة محذوفات تستعيد منها المديرة، وسجل لكل إنشاء…
- **BR-096** تسكير يومي لصندوق كل فرع: ملخص المقبوض والمدفوع حسب طريقة الدفع والصافي،…

Workflow (Workflow Document v1.3): WF-94  
Data (ERD v0.1 tables): all tables with a version column  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-23 | التعديل المتزامن: يُرفض الحفظ إذا عدّل مستخدم آخر السجل بعد فتحه (E-905). |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-901 | عاد الاتصال بالإنترنت. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### 7.4 العمل بدون إنترنت والتعديل المتزامن

- عند انقطاع الإنترنت يظهر شريط W-901، وتبقى آخر شاشات مفتوحة قابلة للقراءة، وكل أزرار الحفظ معطلة؛ النماذج المفتوحة تحتفظ بمدخلاتها في الجهاز حتى عودة الاتصال (S-901).

- كل سجل قابل للتعديل يحمل نسخة؛ إذا حفظت مستخدمة سجلاً تغيّر بعد فتحه يرفض الحفظ بـ E-905 دون فقد مدخلاتها \[ASSUMPTION A-23\].

- الأزرار التي تنشئ حركات (الدفعات، التأكيدات) تُعطَّل بعد أول نقرة حتى الرد، والخادم يرفض الطلب المكرر نفسه خلال 10 ثوانٍ.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- No screen of its own in the prototype.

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

## US-004 · Manage staff accounts and roles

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
US-004 · Manage staff accounts and roles  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 5 of 99  
As a manager (AD), I want to add, edit and re-send login details for staff accounts and set their roles, so that only the right people can sign in and be assigned to bookings.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): SET-01 actions #1, #2, #3, #4, #6; SET-02 (all actions)  
Out of scope: deactivation with hand-over (US-005); audit view (US-017)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given AD fills name, a unique phone number, role «موظفة» and a branch in SET-02, When AD taps «حفظ», Then S-801 shows, the account is created with the status «must change password», and N-30 is sent to the phone number. (BR-001, BR-002)  
AC-2. Given a phone number already used by another user, When AD saves, Then E-801 shows under the phone field and nothing is saved. (BR-002)  
AC-3. Given a user whose role is changed from staff to warehouse, When AD saves, Then the user's active sessions end at once and the warehouse menu applies at the next sign-in. (BR-001, §7.1)  
AC-4. Given only one active manager account, When SA tries to disable it, Then E-804 shows and the account stays active. (BR-001)  
AC-5. Given the user is signed in as the account being disabled, When that user tries to disable their own account, Then E-803 shows. (SET-01)  
AC-6. Given a staff member (EM) signs in, When they look for the settings menu, Then SET-01 and SET-02 are not offered and a direct link is refused. (BR-001, NFR-08)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-4 (E-804) and AC-5 (E-803) test disabling, which is out of scope here: move them to US-005. Do not build the disable window in this story.
- [تعديل مراجعة] Also build AUTH-03 «تعيين كلمة مرور جديدة» for a user with a temporary password: forced before any other screen, cannot be skipped (moved from US-002 AC-6).
- [تعديل مراجعة] N-30 goes through the WhatsApp interface with the «log» driver until US-090. In the message log, the password is masked (••••••••) (UC-12).
- [تعديل مراجعة] Also build: SA accounts are hidden from the list (A-01); the list has no paging and no export; branch is required for EM and WH only; base salary shows for EM only.
- [تعديل مراجعة] The two branches come from the seeder; US-008 adds branch management later.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…
- **BR-002** تضيف المديرة الموظفين وتعدلهم وتعطلهم. لكل موظف فرع كحقل تعريفي فقط؛ تستطيع…

Workflow (Workflow Document v1.3): WF-42, WF-90, WF-80  
Data (ERD v0.1 tables): users, branches, messages, user_sessions, audit_logs  
Non-functional constraints (FSD §12):
- NFR-08 (Security): Every request checked on the server (3.3). Warehouse devices receive no customer or price data (BR-004)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-12: The password appears in the N-30 text, but SET-02 says it is never shown in the interface. The message log shows each message's text.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-01 #4 «⋮» ثم «إعادة إرسال بيانات الدخول»: C-801, S-802, E-722
- [ ] SET-01 #6 «⋮» ثم «تفعيل»: C-802, S-804
- [ ] SET-02 #1 «حفظ» (إنشاء): S-801, E-002, E-801
- [ ] SET-02 #2 «حفظ» (تعديل): S-001, E-002, E-004, E-801
- [ ] SET-02 field 2 رقم الهاتف: E-002, E-801
- [ ] SET-02 field 5 الراتب الأساسي: E-004
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-801 | إرسال كلمة مرور مؤقتة جديدة إلى {الاسم}؟ ستُنهى جلساته المفتوحة. \[إرسال\]\[تراجع\] |
| C-802 | تفعيل حساب {الاسم}؟ \[تفعيل\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-722 | لا يوجد رقم واتساب لهذا المستلم. |
| E-801 | هذا الرقم مستخدم لحساب آخر. |
| E-803 | لا يمكنك تعطيل حسابك. |
| E-804 | لا يمكن تعطيل آخر حساب مديرة نشط. |
| E-805 | اختر من ستنتقل إليها متابعة الحجوزات المفتوحة. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |
| S-801 | تم إنشاء الحساب وأُرسلت بيانات الدخول بواتساب. |
| S-802 | أُرسلت بيانات دخول جديدة بواتساب. |
| S-804 | تم تفعيل الحساب. |
| W-801 | {الاسم} معيّنة في {العدد} حجوزات قادمة. عدّل الفريق فيها من صفحة الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-13 | يومياً في وقت الملخص (SET-07)، إذا كان للموظفة حجز اليوم أو ما يحتاج متابعة | كل موظفة نشطة وكل مديرة | واتساب + تطبيق | «صباح الخير {الاسم}، لديك اليوم {العدد} حجوزات و{عدد_المتابعة} تحتاج متابعة. التفاصيل: {رابط_يومي}» | DSH-02 لـ EM، DSH-01 لـ AD | BR-113 |
| N-27 | تعيين مستخدمة داخلية ضمن فريق حجز مؤكد، أو تعديل تعيينها أو إلغاؤه | المستخدمة المعيّنة \[ASSUMPTION A-40\] | تطبيق + واتساب | «تم تعيينك ({الدور}) في الحجز {رقم_الحجز} يوم {التاريخ} الساعة {الوقت} في {المكان}.»، وللتعديل والإلغاء نصا N-03 وN-04 | BKG-07 | BR-121 |
| N-30 | إنشاء مستخدم أو «إعادة إرسال بيانات الدخول» | المستخدم | واتساب | «أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.» | AUTH-01 | BR-002 |
| N-31 | طلب رمز تحقق في AUTH-02 | المستخدم | واتساب | «رمز التحقق لنظام دانيا بيبرس: {الرمز}. صالح 10 دقائق. لا تشاركه مع أحد.» | — | 7.1 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| users | المستخدمون الداخليون | name، phone (فريد)، password_hash، role (sa، admin، employee، warehouse)، branch_id، base_salary_fils، is_active، must_change_password، failed_attempts، locked_until، last_login_at | branches؛ bookings |
| branches | الفروع وصناديقها | name_ar، name_en، address_ar، address_en، phone، whatsapp، map_url، hours_ar، hours_en، sort، is_active | الأسعار والحركات والحجوزات |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| user_sessions | جلسات الأجهزة | user_id، device، remember، last_seen_at، push_subscription | users |
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #1, #2, #3, #4, #6 of SET-01 belong to this story; the other action rows are omitted.)

#### SET-01 · المستخدمون

**التعريف:** صفحة لـ SA وAD: عرض وإضافة وتعديل وتعطيل وتفعيل وإعادة إرسال بيانات الدخول. حساب SA لا يظهر في القائمة \[ASSUMPTION A-01\]. الدخول من «الإعدادات ← المستخدمون»، والخروج إلى SET-02.

**القائمة**

- الأعمدة: الاسم، رقم الهاتف، الدور (مديرة، موظفة، موظف مستودع)، الفرع التعريفي، آخر دخول، الحالة.

- الترتيب الافتراضي: الاسم؛ القابلة للترتيب: الاسم، آخر دخول. الفلاتر: الدور، الفرع، الحالة (الافتراضي «نشط»). البحث: الاسم، الرقم.

- إجراءات الصف: النقر يفتح SET-02؛ «⋮»: «تعديل»، «إعادة إرسال بيانات الدخول»، «تعطيل» أو «تفعيل». لا حذف للمستخدمين (تعطيل فقط، لحفظ السجل والعمولات). لا إجراءات جماعية ولا تصدير ولا ترقيم.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ مستخدم» | أعلى القائمة | SA، AD | دائماً | يفتح SET-02 فارغاً | — | — | — | — |
| 2 | البحث والفلاتر والترتيب | أعلى القائمة | SA، AD | دائماً | CMP-02 | — | — | E-900 | — |
| 3 | النقر على صف أو «⋮» ثم «تعديل» | الصف | SA، AD | دائماً | يفتح SET-02 | — | — | E-904 | — |
| 4 | «⋮» ثم «إعادة إرسال بيانات الدخول» | الصف | SA، AD | المستخدم نشط | يولّد كلمة مرور مؤقتة جديدة ويرسلها N-30، وتُنهى جلساته | C-801 | S-802 | E-722، E-900 | يُطلب منه تغييرها عند الدخول (AUTH-03)، قيد سجل |
| 6 | «⋮» ثم «تفعيل» | الصف | SA، AD | المستخدم معطّل | يعيد تفعيله دون تغيير كلمة المرور | C-802 | S-804 | E-900 | قيد سجل |

**نافذة التعطيل (BR-005):** نص «تعطيل {الاسم}؟ لن يستطيع تسجيل الدخول.» ثم: إن كان للمستخدمة حجوزات مفتوحة هي مسؤولتها (مسودة، مؤكد، مؤجل، مُسلَّم، مُرجَع) يظهر «لديها {العدد} حجوزات مفتوحة» وحقل إلزامي «نقل المتابعة إلى» (المستخدمات النشطات من AD وEM، E-805 إن تُرك فارغاً)؛ وإن كانت معيّنة كفريق داخلي في حجوزات قادمة يظهر W-801. الزران: «تعطيل ونقل المتابعة» و«تراجع». عمولاتها وكشوفها تبقى كما هي (BR-005).

**الحالات:** CMP-04. **قواعد العمل:** BR-001، BR-002، BR-005، A-01. لا يمكن تعطيل آخر حساب مديرة نشط (E-804) ولا الحساب الحالي (E-803). إذا تعذّر وصول N-30 (لا رقم واتساب أو فشل الإرسال) تبلغ المديرة المستخدم بكلمة المرور المؤقتة هاتفياً، ويُطلب تغييرها عند أول دخول \[ASSUMPTION A-100\]. **الإشعارات:** N-30 عند إعادة الإرسال. **سجل التدقيق:** إعادة إرسال، تعطيل مع اسم المستلمة ونقل الحجوزات، تفعيل.

**معايير القبول:** (1) بافتراض موظفة مسؤولة عن 5 حجوزات مفتوحة، عند تعطيلها مع نقل المتابعة إلى «ريم»، فإن الحجوزات الخمس تصبح مسؤوليتها ريم وتبقى عمولات الأولى في COM-01. (2) بافتراض مديرة واحدة نشطة، عند محاولة تعطيلها من SA، فإن E-804 يظهر.

#### SET-02 · نموذج مستخدم

**التعريف:** نافذة لـ SA وAD لإنشاء مستخدم أو تعديله. الدخول من SET-01.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاسم · name | نص (100) | نعم | — | E-001، E-009 | فارغ | — | SA، AD | يظهر في الحجوزات والإيصالات |
| 2 | رقم الهاتف · phone | CMP-08 | نعم | فريد بين المستخدمين | E-001، E-002، E-801 | فارغ | — | SA، AD | اسم الدخول ورقم واتساب الإشعارات (N-13، N-27، N-30، N-31) |
| 3 | الدور · role | اختيار: مديرة، موظفة، موظف مستودع | نعم | — | E-001 | موظفة | — | SA، AD | BR-001. تغيير الدور ينهي جلساته فوراً |
| 4 | الفرع التعريفي · branch_id | اختيار الفروع النشطة | نعم للموظفة وموظف المستودع | — | E-001 | فرع المستخدمة الحالية | SET-03 | SA، AD | تعريفي فقط وقيمة افتراضية في النماذج (BR-002) |
| 5 | الراتب الأساسي · base_salary | CMP-07 | لا، ويظهر للموظفة فقط | صفر أو أكثر | E-004 | صفر | — | SA، AD | القيمة الافتراضية في COM-02 |
| 6 | الحالة · is_active | مفتاح | نعم | — | — | نشط | — | SA، AD | الإيقاف من النافذة يفتح نافذة التعطيل في SET-01 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» (إنشاء) | أسفل النافذة | SA، AD | دائماً | ينشئ المستخدم ويولّد كلمة مرور مؤقتة (8 أحرف وأرقام) ويرسلها N-30 | — | S-801 | E-001، E-002، E-009، E-801، E-900 | مستخدم جديد بحالة «يجب تغيير كلمة المرور»، قيد سجل |
| 2 | «حفظ» (تعديل) | أسفل النافذة | SA، AD | يوجد تغيير | يحفظ | — | S-001 | E-001، E-002، E-004، E-009، E-801، E-905، E-900 | قيد سجل |
| 3 | «إلغاء» و«×» | النافذة | SA، AD | دائماً | يغلق دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-001، BR-002. كلمة المرور لا تظهر لأحد في الواجهة، وتصل للمستخدم فقط عبر N-30. **الإشعارات:** N-30. **سجل التدقيق:** إنشاء، تعديل كل حقل.

**معايير القبول:** بافتراض رقم مستخدم لمستخدمة أخرى، عند الحفظ، فإن E-801 يظهر تحت الحقل 2.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-01 «المستخدمون»
  - Table columns: الاسم ▲ · رقم الهاتف · الدور · الفرع التعريفي · آخر دخول · الحالة
  - Buttons: مستخدم · مسح · فلترة · × · إجراءات دانيا بيبرس · إجراءات رنا الخطيب · إجراءات سارة المومني · إجراءات سجى عبيدات · إجراءات محمود الزعبي · إجراءات هبة العمري
- SET-02 «مستخدم جديد» (window)
  - Fields and filters: الاسم · رقم الهاتف · الدور · الفرع التعريفي · الراتب الأساسي · نشط
  - Buttons: إغلاق · حفظ · إلغاء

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

## US-006 · View in-app notifications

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
US-006 · View in-app notifications  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 6 of 99  
As a staff member (EM), I want to see my in-app notifications and open the record each one is about, so that I act on warehouse, payment and message events without searching.  
Roles that use it: Staff member (EM), Manager (AD), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): NTF-01 (all actions)  
Out of scope: WhatsApp messages (US-060); notification templates (US-012)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an unread N-14 notice for a manager, When the manager taps it in the bell list, Then the notice is marked read, the counter drops by 1, and BKG-07 opens on its «Warehouse» tab. (BR-120)  
AC-2. Given unread notices, When the user taps «تعليم الكل كمقروء», Then the counter shows 0 and the notices stay in the list. (BR-120)  
AC-3. Given a warehouse user, When any notice is listed, Then it contains no customer name, amount or price. (BR-004, NFR-08)  
AC-4. Given a notice created 91 days ago, When the full list is opened, Then it is not shown. (A-98)  
AC-5. Given a user with no notices, When they open the bell, Then the list shows «No notifications.» and the counter shows 0. (§7 NTF-01)  
AC-6. Given the app is open, When a new notice reaches the user, Then the counter updates within 60 seconds. (§7 NTF-01)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-5: the empty-list text is the FSD Arabic «لا توجد إشعارات.», not the English text written in the criterion.
- [تعديل مراجعة] AC-4 and AC-6 follow the FSD (hide notices older than 90 days; refresh the counter every 60 s by polling), as the criteria say, even though the prototype does not.
- [تعديل مراجعة] Also build: the bell list shows the last 10; the full page has «الكل / غير المقروء» filter and load-more; E-904 when the linked record is gone.
- [تعديل مراجعة] N-14 and the BKG-07 warehouse tab come from later stories: test AC-1 with a seeded notice and check only that it marks read and navigates (to the placeholder if BKG-07 is not built).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-120** إشعارات داخل النظام: جاهزية التجهيز، تأكيد الإرجاع، استلام شحنة، حجوزات قريبة…

Workflow (Workflow Document v1.3): WF-50, WF-84  
Data (ERD v0.1 tables): notifications  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-22: NTF-01 lists every notice with no age limit. The FSD keeps notices 90 days [A-98]. A notice dated 91 days ago still shows.
- UC-23: The bell counter refreshes only when the screen redraws. The FSD says every 60 seconds while the app is open (no timer in the prototype).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-98 | إشعارات التطبيق تُحفظ 90 يوماً. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-14 | تأكيد جاهزية التجهيز (WH-02) | الموظفة المسؤولة وكل المديرات | تطبيق | «جاهزية تجهيز الحجز {رقم_الحجز} ليوم {التاريخ} — {عدد_الصور} صور.» | BKG-07 تبويب «المستودع» | BR-062، BR-120 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### NTF-01 · الإشعارات

**التعريف:** قائمة منسدلة من جرس الترويسة (آخر 10) وصفحة كاملة «كل الإشعارات»، لكل الأدوار الداخلية. تعرض إشعارات التطبيق (القناة «تطبيق» في القسم 8) الموجهة للمستخدم فقط. تُحفظ 90 يوماً \[ASSUMPTION A-98\].

**القائمة:** لكل إشعار: أيقونة النوع، النص، منذ متى («منذ 5 دقائق»)، نقطة غير المقروء. الترتيب: الأحدث أولاً. الفلتر في الصفحة: «الكل» أو «غير المقروء». الترقيم CMP-03. لا تصدير.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الجرس مع العداد | الترويسة | الكل | دائماً | يفتح القائمة المنسدلة | — | — | E-900 | — |
| 2 | النقر على إشعار | القائمة والصفحة | الكل | دائماً | يعلّمه مقروءاً ويفتح الشاشة المرتبطة (القسم 8) | — | — | E-904 | تنقّل |
| 3 | «تعليم الكل كمقروء» | أعلى القائمة والصفحة | الكل | يوجد غير مقروء | يصفّر العداد | — | — | E-900 | — |
| 4 | «كل الإشعارات» | أسفل القائمة | الكل | دائماً | يفتح الصفحة | — | — | — | تنقّل |
| 5 | فلتر «الكل / غير المقروء» و«تحميل المزيد» | الصفحة | الكل | دائماً | CMP-02، CMP-03 | — | — | E-900 | — |

**الحالات:** فارغة: «لا توجد إشعارات.». العداد يتحدث كل دقيقة أثناء فتح النظام، وفوراً مع إشعارات المتصفح. **قواعد العمل:** BR-120، A-97، A-98، BR-004 (إشعارات WH بلا بيانات عملاء). **سجل التدقيق:** لا يوجد.

**معايير القبول:** بافتراض إشعار N-14 غير مقروء، عند النقر عليه، فإن BKG-07 للحجز يفتح على تبويب «المستودع» وينقص العداد واحداً.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- NTF-01 «الإشعارات»
  - Buttons: الكل · غير المقروء · تعليم الكل كمقروء · تم استلام الشحنة PO-2026-0014 من زهور الشمال. منذ 6 ساعات · تقييم جديد: 5 من 5 للحجز DB-2026-0124. منذ 20 ساعة · تم تأكيد إرجاع أغراض الحجز DB-2026-0124. منذ 22 ساعة · تم استلام الشحنة PO-2026-0014 من زهور الشمال. منذ 5 أيام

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

## US-002 · Reset a forgotten password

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
US-002 · Reset a forgotten password  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 13 of 99  
As a staff member (EM), I want to reset my password with a code sent to my WhatsApp, so that I regain access without asking anyone.  
Roles that use it: Staff member (EM), Manager (AD), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): AUTH-02 (all actions); AUTH-03 (all actions)  
Out of scope: sending login details (US-004); WhatsApp provider settings (US-013)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an active user enters their phone number, When they tap «إرسال الرمز», Then N-31 is sent and step 2 opens, and the screen shows the same result for a registered and an unregistered number. (§7.1, AUTH-02)  
AC-2. Given a code requested 11 minutes earlier, When the user taps «تحقق», Then E-957 shows and the password is not changed. (§7.1)  
AC-3. Given 3 codes already sent in the current hour, When the user taps «إعادة الإرسال» a fourth time, Then E-956 shows and no message is sent. (§7.1)  
AC-4. Given a deactivated account, When its phone number is entered and a code is requested, Then no N-31 is sent. (§7.1, SET-01)  
AC-5. Given a valid code and a new password that has no digit (for example «abcdefgh»), When the user taps «حفظ كلمة المرور», Then E-953 shows and AUTH-03 stays open. (BR-001, §7.1)  
AC-6. Given a temporary password from N-30, When the user signs in with it, Then AUTH-03 opens and no other screen can be reached until a new password is saved. (§7.1)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-6 moved to US-004 (AUTH-03 for a temporary password is already built there). Here, AUTH-03 is reached after a valid code.
- [تعديل مراجعة] Also build: E-955 (5 wrong codes cancel the code); «إعادة الإرسال» enabled 60 s after the last send, with a visible countdown, and it cancels the old code; the line «لم يصلك الرمز؟…» under the verify button (A-101); S-951 and S-952.
- [تعديل مراجعة] AUTH-03 also: E-959 when the confirmation does not match; the new password must differ from the temporary one; saving ends the user's other sessions.
- [تعديل مراجعة] OTP codes are stored hashed; the rate limiter is per phone number. Tests use the WhatsApp fake.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…

Workflow (Workflow Document v1.3): WF-92, WF-90, WF-80  
Data (ERD v0.1 tables): users, otp_codes, messages  
Non-functional constraints (FSD §12):
- NFR-07 (Security): HTTPS only; passwords hashed (bcrypt or Argon2); keys encrypted; CSRF, XSS and SQL injection protection
- NFR-09 (Security): Sign-in, verification codes and the review page have the rate limits in §7.1 and WEB-09
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] AUTH-02 #1 «إرسال الرمز»: S-951, E-956
- [ ] AUTH-02 #2 «تحقق»: E-955, E-957
- [ ] AUTH-02 #3 «إعادة الإرسال»: S-951, E-956
- [ ] AUTH-02 field 1 رقم الهاتف: E-002
- [ ] AUTH-02 field 2 رمز التحقق: E-955
- [ ] AUTH-03 #1 «حفظ كلمة المرور»: S-952, E-953, E-958, E-959
- [ ] AUTH-03 field 1 كلمة المرور الحالية: E-958
- [ ] AUTH-03 field 2 كلمة المرور الجديدة: E-953
- [ ] AUTH-03 field 3 تأكيد كلمة المرور: E-959
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-001 | هذا الحقل مطلوب. |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-902 | انتهت الجلسة. سجّل الدخول مرة أخرى. |
| E-952 | تم إيقاف الدخول مؤقتاً بعد محاولات خاطئة. حاول بعد {الدقائق} دقيقة. |
| E-953 | كلمة المرور يجب أن تكون 8 خانات على الأقل وفيها حرف ورقم. |
| E-955 | رمز التحقق غير صحيح. |
| E-956 | طلبت الرمز مرات كثيرة. حاول بعد ساعة. |
| E-957 | انتهت صلاحية الرمز. اطلب رمزاً جديداً. |
| E-958 | كلمة المرور الحالية غير صحيحة. |
| E-959 | كلمتا المرور غير متطابقتين. |
| S-951 | إن كان الرقم مسجلاً، فسيصلك رمز التحقق على واتساب. |
| S-952 | تم حفظ كلمة المرور الجديدة. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |
| W-950 | لديك بيانات غير محفوظة من جلستك السابقة. هل تريد استرجاعها؟ \[استرجاع\]\[تجاهل\] |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-30 | إنشاء مستخدم أو «إعادة إرسال بيانات الدخول» | المستخدم | واتساب | «أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.» | AUTH-01 | BR-002 |
| N-31 | طلب رمز تحقق في AUTH-02 | المستخدم | واتساب | «رمز التحقق لنظام دانيا بيبرس: {الرمز}. صالح 10 دقائق. لا تشاركه مع أحد.» | — | 7.1 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| users | المستخدمون الداخليون | name، phone (فريد)، password_hash، role (sa، admin، employee، warehouse)، branch_id، base_salary_fils، is_active، must_change_password، failed_attempts، locked_until، last_login_at | branches؛ bookings |
| otp_codes | رموز التحقق | user_id، code_hash، expires_at، attempts، sent_count | users |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### AUTH-02 · نسيت كلمة المرور

**التعريف:** صفحة بخطوتين لكل الأدوار: (1) إدخال الرقم وإرسال الرمز بواتساب (N-31)؛ (2) إدخال الرمز. الخروج إلى AUTH-03 أو AUTH-01.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | رقم الهاتف · phone | CMP-08 | نعم | صيغة CMP-08 | E-001، E-002 | الرقم المدخل في AUTH-01 | — | المستخدم | الخطوة 1 |
| 2 | رمز التحقق · otp | 6 خانات أرقام | نعم | 6 أرقام | E-001، E-955 | فارغ | N-31 | المستخدم | الخطوة 2، ويقبل اللصق والتعبئة التلقائية |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إرسال الرمز» | الخطوة 1 | الكل | الرقم معبأ | يرسل N-31 إن كان الرقم لحساب نشط، وينتقل للخطوة 2 في كل الأحوال | — | S-951 | E-956، E-900 | لا تكشف الشاشة إن كان الرقم مسجلاً |
| 2 | «تحقق» | الخطوة 2 | الكل | 6 أرقام مدخلة | يتحقق من الرمز | — | — | E-955، E-957، E-900 | يفتح AUTH-03 |
| 3 | «إعادة الإرسال» | الخطوة 2 | الكل | بعد 60 ثانية من آخر إرسال (عداد ظاهر) | مثل الزر 1 | — | S-951 | E-956، E-900 | الرمز السابق يُلغى |
| 4 | «رجوع لتسجيل الدخول» | أسفل الصفحة | الكل | دائماً | يفتح AUTH-01 | — | — | — | تنقّل |

**الحالات:** بدون إنترنت: W-901. **قواعد العمل:** 7.1. الحساب المعطّل لا يُرسل له رمز. إذا تعذّر وصول الرمز يطلب المستخدم من المديرة «إعادة إرسال بيانات الدخول» من SET-01 \[ASSUMPTION A-101\]، ويظهر في الخطوة 2 تحت زر «تحقق» سطر «لم يصلك الرمز؟ تواصل مع المديرة لإعادة إرسال بيانات الدخول.» (من مراجعة النموذج الأولي). **الإشعارات:** N-31. **سجل التدقيق:** طلب الرمز ونجاح التحقق أو فشله.

**معايير القبول:** (1) بافتراض رمز مرّ عليه 11 دقيقة، عند «تحقق»، فإن E-957 يظهر. (2) بافتراض 3 إرسالات في الساعة، عند الرابعة، فإن E-956 يظهر.

#### AUTH-03 · تعيين كلمة مرور جديدة

**التعريف:** صفحة لكل الأدوار، تُفتح بعد أول دخول بكلمة مؤقتة أو بعد التحقق في AUTH-02، ومن AUTH-04 «تغيير كلمة المرور» (مع حقل إضافي «كلمة المرور الحالية»). لا يمكن تجاوزها في الحالتين الأوليين.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | كلمة المرور الحالية · current_password | كلمة مرور | نعم عند الدخول من AUTH-04 فقط | تطابق الحالية | E-001، E-958 | فارغ | — | المستخدم | — |
| 2 | كلمة المرور الجديدة · new_password | كلمة مرور مع مؤشر قوة | نعم | 8 خانات فأكثر، حرف ورقم، لا تساوي المؤقتة | E-001، E-953 | فارغ | — | المستخدم | — |
| 3 | تأكيد كلمة المرور · confirm_password | كلمة مرور | نعم | تطابق الحقل 2 | E-001، E-959 | فارغ | — | المستخدم | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ كلمة المرور» | أسفل الحقول | الكل | الحقول معبأة | يحفظ وينهي الجلسات الأخرى | — | S-952 | E-001، E-953، E-958، E-959، E-900 | الصفحة الرئيسية للدور، وقيد سجل |
| 2 | «إلغاء» | أسفل الحقول | الكل عند الدخول من AUTH-04 فقط | دائماً | يعود إلى AUTH-04 | — | — | — | — |
| 3 | «تسجيل الخروج» | أسفل الصفحة | الكل في الحالتين الإلزاميتين | دائماً | ينهي الجلسة | — | — | — | AUTH-01 |
| 4 | إظهار كلمة المرور | داخل كل حقل | الكل | دائماً | يبدّل الإظهار | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** 7.1. **الإشعارات:** لا توجد. **سجل التدقيق:** تغيير كلمة المرور (دون قيمتها).

**معايير القبول:** بافتراض كلمة جديدة «abcdefgh» بلا أرقام، عند الحفظ، فإن E-953 يظهر.

#### 7.1 قواعد الدخول والجلسة

- اسم الدخول رقم هاتف المستخدم (SET-02)، وكلمة المرور 8 خانات على الأقل فيها حرف ورقم (E-953).

- أول دخول بكلمة مرور مؤقتة (N-30) يفرض AUTH-03 قبل أي شاشة.

- 5 محاولات خاطئة متتالية تقفل الحساب 15 دقيقة (E-952).

- الجلسة تنتهي بعد 12 ساعة من عدم النشاط، أو 30 يوماً إذا اختير «تذكرني على هذا الجهاز» \[ASSUMPTION A-96\]. عند انتهائها يظهر E-902 وينتقل المستخدم لـ AUTH-01، وبعد الدخول يعود للشاشة التي كان فيها؛ النموذج غير المحفوظ يُبقى في الجهاز ويُعرض استرجاعه (W-950).

- تعطيل الحساب أو تغيير دوره أو كلمة مروره ينهي كل جلساته فوراً (القسم 3.3).

- «تسجيل الخروج» من قائمة صورة المستخدم (CMP-01) بلا تأكيد، ينهي جلسة الجهاز الحالي ويفتح AUTH-01، ويُسجَّل في SET-10.

- رمز التحقق لاستعادة كلمة المرور: 6 أرقام يُرسل بواتساب (N-31)، صالح 10 دقائق، 3 إرسالات بحد أقصى في الساعة (E-956)، و5 محاولات خاطئة تُلغيه (E-955).

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- AUTH-02 «دانيا بيبرس»
  - Fields and filters: رقم الهاتف
  - Buttons: إرسال الرمز · لوحة المراجعة
- AUTH-03 «دانيا بيبرس»
  - Fields and filters: كلمة المرور الجديدة · تأكيد كلمة المرور
  - Buttons: إظهار كلمة المرور · حفظ كلمة المرور · تسجيل الخروج · لوحة المراجعة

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

## US-005 · Deactivate a staff member with a hand-over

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
US-005 · Deactivate a staff member with a hand-over  
Epic: EP01 Platform, sign-in and accounts · Priority: Must · Execution order: 43 of 99  
As a manager (AD), I want to disable a staff account and hand her open bookings to another user in the same step, so that no booking is left without a follower and her commissions stay intact.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-004 Manage staff accounts and roles
- US-043 Transfer follow-up of open bookings

### SCOPE
Functional requirements (FSD screen and action numbers): SET-01 actions #5  
Out of scope: account creation (US-004); manual transfer of one booking (US-043)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a staff member who follows 12 open bookings (draft, confirmed, postponed, delivered or returned), when AD chooses «⋮» then «تعطيل», then the window shows «لديها 12 حجوزات مفتوحة» and a required field «نقل المتابعة إلى» listing active AD and EM users only. (BR-005, SET-01 #5)  
AC-2. Given the hand-over field is empty, when AD taps «تعطيل ونقل المتابعة», then E-805 shows and the account stays active. (BR-005)  
AC-3. Given a hand-over user is chosen, when AD confirms, then S-803 shows, the account is disabled, all its sessions end at once, the 12 bookings get the new follower and the new follower receives N-23. (BR-005, BR-039, §7.1)  
AC-4. Given the bookings handed over, when their creator is checked, then the creator (commission owner) of each booking is unchanged, and the disabled user's commissions and salary statements stay in COM-01 and COM-02. (BR-005, BR-150)  
AC-5. Given the staff member is assigned as internal team on upcoming bookings, when the window opens, then W-801 shows. (SET-01 #5)  
AC-6. Given a disabled account, when AD chooses «⋮» then «تفعيل» and confirms C-802, then S-804 shows and the user can sign in with the same password. (SET-01 #6)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Also covers AC-4 (E-804, last active manager) and AC-5 (E-803, disabling yourself), moved here from US-004.
- [تعديل مراجعة] AC-6 (reactivate) is in scope here only; remove it from US-004 if it was built there.
- [تعديل مراجعة] Also build the case with no open bookings: same button, S-803 with a count of 0. The audit line names the person who takes over.
- [تعديل مراجعة] AC-4: test only that the creator of each booking is unchanged; COM-01 and COM-02 are built later.
- [تعديل مراجعة] AC-5 (W-801) needs team assignments from US-037-a: if US-037-a is not built yet, report it and skip that test.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-002** تضيف المديرة الموظفين وتعدلهم وتعطلهم. لكل موظف فرع كحقل تعريفي فقط؛ تستطيع…
- **BR-005** عند تعطيل موظفة تُنقل متابعة حجوزاتها المفتوحة لغيرها، وتبقى عمولاتها المستحقة
- **BR-039** ثلاث مسؤوليات مستقلة في الحجز: مثبّتة الحجز (صاحبة العمولة، ثابتة)، الموظفة…
- **BR-150** عمولة 2% (قابلة للتعديل من الإعدادات) من السعر النهائي لحجوزات «المناسبة»…

Workflow (Workflow Document v1.3): WF-42, WF-21, WF-80  
Data (ERD v0.1 tables): users, bookings, user_sessions, notifications, audit_logs  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-01 #5 «⋮» ثم «تعطيل»: S-803, E-803, E-804, E-805
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-802 | تفعيل حساب {الاسم}؟ \[تفعيل\]\[تراجع\] |
| E-803 | لا يمكنك تعطيل حسابك. |
| E-804 | لا يمكن تعطيل آخر حساب مديرة نشط. |
| E-805 | اختر من ستنتقل إليها متابعة الحجوزات المفتوحة. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-803 | تم تعطيل الحساب ونُقلت متابعة {العدد} حجوزات. |
| S-804 | تم تفعيل الحساب. |
| W-801 | {الاسم} معيّنة في {العدد} حجوزات قادمة. عدّل الفريق فيها من صفحة الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-23 | نقل متابعة حجوزات إلى مستخدمة (تعطيل أخرى أو تغيير «المسؤولة» في حجز) | المسؤولة الجديدة | تطبيق | «أصبحتِ مسؤولة عن متابعة {العدد} حجوزات{ منها رقم_الحجز}.» | BKG-07 أو BKG-01 بفلتر «حجوزاتي» | BR-005 |
| N-30 | إنشاء مستخدم أو «إعادة إرسال بيانات الدخول» | المستخدم | واتساب | «أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.» | AUTH-01 | BR-002 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| users | المستخدمون الداخليون | name، phone (فريد)، password_hash، role (sa، admin، employee، warehouse)، branch_id، base_salary_fils، is_active، must_change_password، failed_attempts، locked_until، last_login_at | branches؛ bookings |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| user_sessions | جلسات الأجهزة | user_id، device، remember، last_seen_at، push_subscription | users |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #5 of SET-01 belong to this story; the other action rows are omitted.)

#### SET-01 · المستخدمون

**التعريف:** صفحة لـ SA وAD: عرض وإضافة وتعديل وتعطيل وتفعيل وإعادة إرسال بيانات الدخول. حساب SA لا يظهر في القائمة \[ASSUMPTION A-01\]. الدخول من «الإعدادات ← المستخدمون»، والخروج إلى SET-02.

**القائمة**

- الأعمدة: الاسم، رقم الهاتف، الدور (مديرة، موظفة، موظف مستودع)، الفرع التعريفي، آخر دخول، الحالة.

- الترتيب الافتراضي: الاسم؛ القابلة للترتيب: الاسم، آخر دخول. الفلاتر: الدور، الفرع، الحالة (الافتراضي «نشط»). البحث: الاسم، الرقم.

- إجراءات الصف: النقر يفتح SET-02؛ «⋮»: «تعديل»، «إعادة إرسال بيانات الدخول»، «تعطيل» أو «تفعيل». لا حذف للمستخدمين (تعطيل فقط، لحفظ السجل والعمولات). لا إجراءات جماعية ولا تصدير ولا ترقيم.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 5 | «⋮» ثم «تعطيل» | الصف | SA، AD | المستخدم نشط وليس المستخدم الحالي | يفتح نافذة التعطيل (أدناه) | داخل النافذة | S-803 | E-803، E-804، E-805، E-900 | الحساب معطّل وجلساته منتهية، قيد سجل |

**نافذة التعطيل (BR-005):** نص «تعطيل {الاسم}؟ لن يستطيع تسجيل الدخول.» ثم: إن كان للمستخدمة حجوزات مفتوحة هي مسؤولتها (مسودة، مؤكد، مؤجل، مُسلَّم، مُرجَع) يظهر «لديها {العدد} حجوزات مفتوحة» وحقل إلزامي «نقل المتابعة إلى» (المستخدمات النشطات من AD وEM، E-805 إن تُرك فارغاً)؛ وإن كانت معيّنة كفريق داخلي في حجوزات قادمة يظهر W-801. الزران: «تعطيل ونقل المتابعة» و«تراجع». عمولاتها وكشوفها تبقى كما هي (BR-005).

**الحالات:** CMP-04. **قواعد العمل:** BR-001، BR-002، BR-005، A-01. لا يمكن تعطيل آخر حساب مديرة نشط (E-804) ولا الحساب الحالي (E-803). إذا تعذّر وصول N-30 (لا رقم واتساب أو فشل الإرسال) تبلغ المديرة المستخدم بكلمة المرور المؤقتة هاتفياً، ويُطلب تغييرها عند أول دخول \[ASSUMPTION A-100\]. **الإشعارات:** N-30 عند إعادة الإرسال. **سجل التدقيق:** إعادة إرسال، تعطيل مع اسم المستلمة ونقل الحجوزات، تفعيل.

**معايير القبول:** (1) بافتراض موظفة مسؤولة عن 5 حجوزات مفتوحة، عند تعطيلها مع نقل المتابعة إلى «ريم»، فإن الحجوزات الخمس تصبح مسؤوليتها ريم وتبقى عمولات الأولى في COM-01. (2) بافتراض مديرة واحدة نشطة، عند محاولة تعطيلها من SA، فإن E-804 يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-01 «المستخدمون»
  - Table columns: الاسم ▲ · رقم الهاتف · الدور · الفرع التعريفي · آخر دخول · الحالة
  - Buttons: مستخدم · مسح · فلترة · × · إجراءات دانيا بيبرس · إجراءات رنا الخطيب · إجراءات سارة المومني · إجراءات سجى عبيدات · إجراءات محمود الزعبي · إجراءات هبة العمري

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

## US-003 · Manage my account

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
US-003 · Manage my account  
Epic: EP01 Platform, sign-in and accounts · Priority: Should · Execution order: 63 of 99  
As a staff member (EM), I want to change my password and photo and sign out of all my devices, so that my account stays secure when I use a shared or lost phone.  
Roles that use it: Staff member (EM), Manager (AD), Warehouse keeper (WH), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): AUTH-04 (all actions)  
Out of scope: reset by code (US-002); notification list (US-006)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a signed-in user on AUTH-04, when they tap «تغيير كلمة المرور», then AUTH-03 opens and the new password must be at least 8 characters with a letter and a digit, or E-953 shows. (§7.1, AUTH-04 #1)  
AC-2. Given sessions open on a phone and a computer, when the user taps «تسجيل الخروج من كل الأجهزة» on the phone and confirms C-950, then the next request from the computer shows E-902 and opens AUTH-01. (AUTH-04 #5)  
AC-3. Given a photo that breaks the upload rules (type or size), when the user uploads it, then the matching message from E-010 to E-013 shows and the old photo stays; a valid photo is saved at once with S-001. (AUTH-04 #2, CMP-06)  
AC-4. Given a browser that supports notifications, when the user turns on the notifications switch and refuses the browser permission, then E-960 shows and no device is registered. (AUTH-04 #3, A-97)  
AC-5. Given the app is not installed and the browser supports installing, when the user taps «تثبيت التطبيق على الهاتف», then the install window or the add-to-home-screen guide shows. (AUTH-04 #4, NFR-16)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] When AUTH-03 is opened from AUTH-04, it also asks for the current password (E-958) and has a cancel button.
- [تعديل مراجعة] AC-4 (push notifications switch) and AC-5 (install the app) are manual QA. Build the push switch as the FSD states.
- [تعديل مراجعة] Build the push part (service worker, manifest, VAPID keys) as a separate PR in the same branch series if it grows large.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…

Workflow (Workflow Document v1.3): WF-93, WF-98  
Data (ERD v0.1 tables): users, user_sessions, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Browser push notifications (AUTH-04 #3) rest on assumption A-97 and are not in the BRD (ERD conflict C-14). Build the switch only after the decision.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] AUTH-04 #2 أزرار CMP-06 للصورة: C-003, S-001, E-010, E-013
- [ ] AUTH-04 #3 مفتاح إشعارات المتصفح: S-001, E-960
- [ ] AUTH-04 #5 «تسجيل الخروج من كل الأجهزة»: C-950
- [ ] AUTH-04 field 1 الصورة الشخصية: E-010, E-013
- [ ] AUTH-04 field 2 إشعارات المتصفح: E-960
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-97 | إشعارات المتصفح اختيارية لكل جهاز. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-003 | حذف هذه الصورة؟ \[حذف\]\[تراجع\] |
| C-950 | تسجيل الخروج من كل الأجهزة؟ \[خروج من الكل\]\[تراجع\] |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-902 | انتهت الجلسة. سجّل الدخول مرة أخرى. |
| E-952 | تم إيقاف الدخول مؤقتاً بعد محاولات خاطئة. حاول بعد {الدقائق} دقيقة. |
| E-953 | كلمة المرور يجب أن تكون 8 خانات على الأقل وفيها حرف ورقم. |
| E-955 | رمز التحقق غير صحيح. |
| E-956 | طلبت الرمز مرات كثيرة. حاول بعد ساعة. |
| E-960 | لم يُسمح بالإشعارات في المتصفح. فعّلها من إعدادات المتصفح. |
| S-001 | تم الحفظ. |
| W-950 | لديك بيانات غير محفوظة من جلستك السابقة. هل تريد استرجاعها؟ \[استرجاع\]\[تجاهل\] |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-30 | إنشاء مستخدم أو «إعادة إرسال بيانات الدخول» | المستخدم | واتساب | «أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.» | AUTH-01 | BR-002 |
| N-31 | طلب رمز تحقق في AUTH-02 | المستخدم | واتساب | «رمز التحقق لنظام دانيا بيبرس: {الرمز}. صالح 10 دقائق. لا تشاركه مع أحد.» | — | 7.1 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| users | المستخدمون الداخليون | name، phone (فريد)، password_hash، role (sa، admin، employee، warehouse)، branch_id، base_salary_fils، is_active، must_change_password، failed_attempts، locked_until، last_login_at | branches؛ bookings |
| user_sessions | جلسات الأجهزة | user_id، device، remember، last_seen_at، push_subscription | users |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### AUTH-04 · حسابي

**التعريف:** صفحة لكل الأدوار من قائمة صورة المستخدم. تعرض للقراءة: الاسم، الرقم، الدور، الفرع التعريفي (تعديلها من SET-02 فقط).

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الصورة الشخصية · avatar | CMP-06 (صورة واحدة) | لا | CMP-06 | E-010 إلى E-013 | الحرف الأول من الاسم | — | المستخدم | — |
| 2 | إشعارات المتصفح · push_enabled | مفتاح | لا | — | E-960 | مغلق | — | المستخدم | تشغيله يطلب إذن المتصفح \[ASSUMPTION A-97\] |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «تغيير كلمة المرور» | الصفحة | الكل | دائماً | يفتح AUTH-03 | — | — | — | تنقّل |
| 2 | أزرار CMP-06 للصورة | الحقل 1 | الكل | دائماً | رفع أو حذف ويُحفظ فوراً | C-003 للحذف | S-001 | E-010 إلى E-013، E-900 | — |
| 3 | مفتاح إشعارات المتصفح | الحقل 2 | الكل | المتصفح يدعمها | يطلب الإذن ويسجّل الجهاز | — | S-001 | E-960 | — |
| 4 | «تثبيت التطبيق على الهاتف» | الصفحة | الكل | التطبيق غير مثبّت والمتصفح يدعم ذلك | يعرض نافذة التثبيت أو إرشادات الإضافة للشاشة الرئيسية | — | — | — | \[ASSUMPTION A-05\] |
| 5 | «تسجيل الخروج من كل الأجهزة» | أسفل الصفحة | الكل | دائماً | ينهي كل الجلسات | C-950 | — | E-900 | AUTH-01، قيد سجل |

**الحالات:** CMP-04. **قواعد العمل:** 7.1، A-05، A-97. **الإشعارات:** لا توجد. **سجل التدقيق:** تغيير الصورة، الخروج من كل الأجهزة. **معايير القبول:** بافتراض جلستين على هاتف وحاسوب، عند «تسجيل الخروج من كل الأجهزة» من الهاتف، فإن أي طلب من الحاسوب يعرض E-902.

#### 7.1 قواعد الدخول والجلسة

- اسم الدخول رقم هاتف المستخدم (SET-02)، وكلمة المرور 8 خانات على الأقل فيها حرف ورقم (E-953).

- أول دخول بكلمة مرور مؤقتة (N-30) يفرض AUTH-03 قبل أي شاشة.

- 5 محاولات خاطئة متتالية تقفل الحساب 15 دقيقة (E-952).

- الجلسة تنتهي بعد 12 ساعة من عدم النشاط، أو 30 يوماً إذا اختير «تذكرني على هذا الجهاز» \[ASSUMPTION A-96\]. عند انتهائها يظهر E-902 وينتقل المستخدم لـ AUTH-01، وبعد الدخول يعود للشاشة التي كان فيها؛ النموذج غير المحفوظ يُبقى في الجهاز ويُعرض استرجاعه (W-950).

- تعطيل الحساب أو تغيير دوره أو كلمة مروره ينهي كل جلساته فوراً (القسم 3.3).

- «تسجيل الخروج» من قائمة صورة المستخدم (CMP-01) بلا تأكيد، ينهي جلسة الجهاز الحالي ويفتح AUTH-01، ويُسجَّل في SET-10.

- رمز التحقق لاستعادة كلمة المرور: 6 أرقام يُرسل بواتساب (N-31)، صالح 10 دقائق، 3 إرسالات بحد أقصى في الساعة (E-956)، و5 محاولات خاطئة تُلغيه (E-955).

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- AUTH-04 «حسابي»
  - Fields and filters: الصورة الشخصية · الكاميرا · المعرض · إشعارات المتصفح
  - Buttons: تغيير كلمة المرور · تثبيت التطبيق على الهاتف · تسجيل الخروج من كل الأجهزة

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

## US-007 · Search customers, bookings and freelancers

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
US-007 · Search customers, bookings and freelancers  
Epic: EP01 Platform, sign-in and accounts · Priority: Should · Execution order: 64 of 99  
As a staff member (EM), I want to search bookings, customers, freelancers, suppliers, stock and catalogue from one field, so that I reach any record without going through the menus.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-019 Create and edit customers
- US-049 List bookings

### SCOPE
Functional requirements (FSD screen and action numbers): GEN-01 (all actions)  
Out of scope: list-screen filters (each list story)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a customer «فاطمة» with two bookings, when the user types «فاطمه», then the customer and both bookings appear, because search ignores hamza and taa marbuta. (GEN-01, BR-101)  
AC-2. Given one character typed, when the user stops typing, then no search runs; search starts only from 2 characters, 300 ms after typing stops. (GEN-01 field 1)  
AC-3. Given a result group with more than 5 matches, when results show, then 5 rows show with «عرض الكل», which opens that group's list screen with the same search text. (GEN-01 #3)  
AC-4. Given a result row whose record was deleted after the search, when the user opens it, then E-904 shows. (GEN-01 #2)  
AC-5. Given a warehouse keeper (WH) is signed in, when they look at the header, then there is no search icon, and a direct request to the search is refused. (BR-004, WF-103)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] A customer result opens CUS-03 (the customer file), not CUS-02 (gap GEN-01).
- [تعديل مراجعة] Results that open screens not built yet (FRL-03, SUP-03 and others) open the «قيد البناء» placeholder.
- [تعديل مراجعة] Also build: under 2 characters, show the user's last 5 opened records; spaces inside numbers are ignored; no prices in results; Ctrl+K opens and Esc closes; a «no results» state; results respect the user's permissions.
- [تعديل مراجعة] MySQL does not treat أ/ا/إ/آ, ة/ه or ى/ي as equal: keep a normalised search column (or equivalent) and test AC-1 with Arabic text from the FSD .md.
- [تعديل مراجعة] «عرض الكل» opens the list screen with ?q= set to the search text.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-004** موظف المستودع لا يرى بيانات العملاء ولا أي معلومات مالية، وله واجهة مستقلة…
- **BR-101** منع تكرار العميل برقم الهاتف إن وُجد، والبحث بالاسم أو الرقم أثناء إنشاء الحجز

Workflow (Workflow Document v1.3): WF-50  
Data (ERD v0.1 tables): bookings, customers, freelancers, suppliers, inventory_items, products, services, koshas, packages  
Non-functional constraints (FSD §12):
- NFR-02 (Performance): Search and filters return in 1 s; yearly reports in 5 s
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-904 | هذا السجل غير موجود أو تم حذفه. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| customers | العملاء | name، phone (فريد إن وُجد)، whatsapp، area، source، notes | bookings، customer_credit_ledger، customer_points_ledger |
| freelancers | الفري لانسرز | name، whatsapp (فريد)، notes، is_active | freelancer_roles، booking_assignments |
| suppliers | الموردون | name، supplies، phone، whatsapp، notes، is_active | purchases، payables |
| inventory_items | أغراض التأجير | name_ar، name_en، location (فرع أو warehouse)، quantity، notes، is_active، إعدادات الموقع | branch_prices، inventory_movements |
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### GEN-01 · البحث العام

**التعريف:** حقل بحث يفتح من أيقونة البحث في الترويسة لـ SA وAD وEM (WH لا وصول). يبحث في: الحجوزات (الرقم، اسم العميل ورقمه، المكان)، العملاء، الفري لانسرز، الموردين، الأغراض والمنتجات، الخدمات والكوشات والباقات.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نص البحث · q | نص (100) | — | حرفان فأكثر لبدء البحث | — | فارغ | — | المستخدم | البحث يبدأ بعد توقف الكتابة 300 مللي ثانية، ويتجاهل الهمزات والتاء المربوطة والمسافات في الأرقام |

**النتائج:** مجمّعة حسب النوع، 5 لكل نوع مع «عرض الكل». سطر الحجز: الرقم، العميل، التاريخ، الحالة؛ سطر الشخص: الاسم والرقم؛ سطر العنصر: الصورة والاسم. الأسعار لا تظهر في النتائج.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | أيقونة البحث (أو Ctrl+K على الحاسوب) | الترويسة | SA، AD، EM | دائماً | يفتح الحقل في طبقة علوية | — | — | — | — |
| 2 | سطر نتيجة | النتائج | SA، AD، EM | دائماً | يفتح الشاشة: BKG-07، CUS-02، FRL-03، SUP-03، INV-02، INV-04، CAT-02، CAT-04، CAT-06 | — | — | E-904 | تنقّل |
| 3 | «عرض الكل» | آخر كل مجموعة | SA، AD، EM | نتائج المجموعة أكثر من 5 | يفتح شاشة القائمة بالبحث نفسه | — | — | — | تنقّل |
| 4 | «×» أو Esc | الطبقة | SA، AD، EM | دائماً | يغلق | — | — | — | — |

**الحالات:** بلا نتائج: «لا توجد نتائج لـ «{النص}».». أقل من حرفين: آخر 5 سجلات فتحها المستخدم. التحميل والخطأ: CMP-04. **قواعد العمل:** BR-003، BR-101، والنتائج تحترم صلاحيات المستخدم (القسم 3). **سجل التدقيق:** لا يوجد. **معايير القبول:** بافتراض عميل «فاطمة» لها حجزان، عند كتابة «فاطمه»، فإن العميلة وحجزيها يظهرون.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- GEN-01 «البحث العام» (window)
  - Buttons: إغلاق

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
