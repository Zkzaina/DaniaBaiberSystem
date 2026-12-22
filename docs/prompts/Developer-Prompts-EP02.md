# Developer prompts — EP02 · Settings and administration

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP02 - Settings and administration" (47 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 7 | US-008 Maintain branches and branch prices | Must | US-001 |
| 8 | US-009 Maintain reference lists | Must | US-001 |
| 9 | US-010 Maintain general business settings | Must | US-001 |
| 10 | US-012 Maintain WhatsApp message templates | Must | US-010 |
| 11 | US-013 Configure the messaging provider and technical settings | Must | US-001 |
| 14 | US-014 Maintain the contract template and terms | Must | US-009 |
| 19 | US-018 Maintain website content and visibility | Must | US-008, US-023 |
| 65 | US-011 Maintain loyalty points settings | Should | US-010 |
| 66 | US-015-a Import master data from Excel (customers, freelancers, items, products) | Should | US-008, US-009, US-019, US-021, US-026, US-027 |
| 67 | US-015-b Import opening bookings with their paid amounts | Should | US-015-a, US-036, US-035 |
| 68 | US-016 Restore deleted records from the recycle bin | Should | US-019, US-021, US-023, US-026 |
| 69 | US-017 Review the audit trail | Should | US-004 |

---

## US-008 · Maintain branches and branch prices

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
US-008 · Maintain branches and branch prices  
Epic: EP02 Settings and administration · Priority: Must · Execution order: 7 of 99  
As a manager (AD), I want to maintain branches with their contact details and prices, so that every price, box and website contact belongs to the right branch.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): SET-03 (all actions)  
Out of scope: website branch page (US-074)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given AD fills both names, the Arabic address, the phone number and saves a new branch, When saved, Then S-001 shows and the catalogue shows an empty price column for the branch with W-802 at the top of its lists until every active item has a price. (BR-011, SET-03)  
AC-2. Given an Arabic name already used by another branch, When AD saves, Then E-014 shows under the name field and nothing is saved. (SET-03, BR-011)  
AC-3. Given a branch with a future non-cancelled booking, When AD disables it, Then E-806 shows and the branch stays active. (BR-094, SET-03)  
AC-4. Given a new branch form, When AD types the phone number, Then the WhatsApp field starts with the same value and can be changed. (BR-172)  
AC-5. Given sort order 0, When AD saves, Then E-008 shows and nothing is saved. (SET-03)  
AC-6. Given a staff member (EM) signs in, When they look for branches in settings, Then SET-03 is not offered. (BR-001, NFR-08)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1: the catalogue and stock lists (CAT-01, INV-01, INV-03 and the other price lists) are built later (US-023, US-026, US-027). Here, test only S-001, the saved branch, and that the new branch has no price rows. Move the W-802 check to US-023, US-026 and US-027: W-802 shows at the top of all six catalogue and stock lists until the new branch has a price for every active item (prototype and gap log).
- [تعديل مراجعة] AC-3: bookings (US-030) and revenue entries (US-035) do not exist yet. Put the E-806 check in one place (for example a BranchDeactivationGuard) that refuses when the branch has an upcoming booking that is not cancelled, draft or completed, or a revenue entry «بانتظار التأكيد» on its box (FSD SET-03 and prototype). Until those tables exist, test the guard with a fake; mark the real test as a Pest todo() that US-030 and US-035 complete.
- [تعديل مراجعة] Compare Arabic names for E-014 with the same normalisation as CMP-02 search (hamza forms, ة/ه, ى/ي, diacritics and spaces) so «فرع السوق» and «فرع السّوق» count as the same name.
- [تعديل مراجعة] Creating a branch also creates its stock location (the prototype adds the branch to the stock locations; ERD stock_locations). Branches have no delete action. A disabled branch is hidden from new forms but still shows on older records.
- [تعديل مراجعة] AC-4: the WhatsApp number follows the phone number only for a new branch and only until the user edits the WhatsApp field (prototype). Both numbers are stored in 962… form through CMP-08.
- [تعديل مراجعة] «الترتيب» defaults to the next number (highest + 1). Use it to order branch price columns and branch filters everywhere.
- [تعديل مراجعة] AC-6: also check WH, and check that a direct request to the SET-03 route and its Livewire actions by EM or WH is refused on the server (E-903 state), not only hidden from the menu.
- [تعديل مراجعة] The prompt lists table price_entries; the data dictionary row says branch_prices. Use the ERD v0.1 name and say which one you used in the PR.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…
- **BR-011** سعر مستقل لكل عنصر في كل فرع
- **BR-094** طرق الدفع: نقداً، كليك، تحويل بنكي. لكل فرع صندوق، وكل حركة تُسجَّل على صندوق…
- **BR-172** «اطلب عبر واتساب» يفتح محادثة الفرع برسالة جاهزة، دون حجز أو دفع عبر الموقع

Workflow (Workflow Document v1.3): WF-43, WF-81  
Data (ERD v0.1 tables): branches, stock_locations, price_entries  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-03 #3 «حفظ»: W-802, S-001, E-002, E-008, E-014, E-017, E-806
- [ ] SET-03 field 1 الاسم بالعربية: E-014
- [ ] SET-03 field 4 رقم الهاتف: E-002
- [ ] SET-03 field 5 رقم واتساب الفرع: E-002
- [ ] SET-03 field 6 رابط الخريطة: E-017
- [ ] SET-03 field 8 الترتيب: E-008
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| E-001 | هذا الحقل مطلوب. |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-806 | لا يمكن تعطيل فرع عليه حجوزات قادمة أو حركات بانتظار التأكيد. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |
| W-802 | أكمل أسعار الفرع الجديد {الفرع} في الكتالوج والمخزون. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| branches | الفروع وصناديقها | name_ar، name_en، address_ar، address_en، phone، whatsapp، map_url، hours_ar، hours_en، sort، is_active | الأسعار والحركات والحجوزات |
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-03 · الفروع

**التعريف:** صفحة لـ SA وAD بقائمة الفروع (فرع السوق وفرع المول مُدخلان عند التسليم)، مع نافذة تعديل لكل فرع. لكل فرع صندوقه (BR-094) وأسعاره (BR-011).

**الحقول (نافذة الفرع)**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاسم بالعربية · name_ar | نص (60) | نعم | غير مكرر | E-001، E-009، E-014 | فارغ | — | SA، AD | — |
| 2 | الاسم بالإنجليزية · name_en | نص (60) | نعم | — | E-001، E-009 | فارغ | — | SA، AD | للموقع |
| 3 | العنوان بالعربية والإنجليزية · address_ar/en | نص (200) لكل لغة | نعم للعربية | — | E-001، E-009 | فارغ | — | SA، AD | العقد والإيصال وWEB-08 |
| 4 | رقم الهاتف · phone | CMP-08 | نعم | — | E-001، E-002 | فارغ | — | SA، AD | ترويسة المستندات |
| 5 | رقم واتساب الفرع · whatsapp | CMP-08 | نعم | — | E-001، E-002 | رقم الهاتف | — | SA، AD | زر «اطلب عبر واتساب» (BR-172) |
| 6 | رابط الخريطة · map_url | رابط | لا | https:// | E-017 | فارغ | — | SA، AD | WEB-08 |
| 7 | ساعات العمل بالعربية والإنجليزية · hours_ar/en | نص (100) | لا | — | E-009 | فارغ | — | SA، AD | WEB-08 |
| 8 | الترتيب · sort | رقم | نعم | 1 فأكثر | E-008 | التالي | — | SA، AD | ترتيب أعمدة الأسعار والفلاتر |
| 9 | الحالة · is_active | مفتاح | نعم | — | — | نشط | — | SA، AD | الفرع المعطّل لا يظهر في النماذج الجديدة |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ فرع» | أعلى القائمة | SA، AD | دائماً | يفتح النافذة فارغة | — | — | — | — |
| 2 | النقر على فرع | القائمة | SA، AD | دائماً | يفتح النافذة | — | — | E-904 | — |
| 3 | «حفظ» | النافذة | SA، AD | دائماً | يحفظ؛ الفرع الجديد يضيف عمود سعر فارغاً في الكتالوج ويُطلب إكماله (W-802) | — | S-001 | E-001، E-002، E-008، E-009، E-014، E-017، E-806، E-905، E-900 | قيد سجل |
| 4 | «إلغاء» و«×» | النافذة | SA، AD | دائماً | يغلق | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-011، BR-094. لا يُعطَّل فرع عليه حجوزات قادمة غير ملغاة أو حركات بانتظار التأكيد (E-806). لا حذف للفروع. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء، تعديل.

**معايير القبول:** بافتراض إضافة فرع ثالث، عند فتح CAT-01، فإن عمود سعر الفرع الجديد يظهر فارغاً، ويظهر W-802 في أعلى الصفحة حتى تُكمل الأسعار.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-03 «الفروع»
  - Buttons: فرع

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

## US-009 · Maintain reference lists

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
US-009 · Maintain reference lists  
Epic: EP02 Settings and administration · Priority: Must · Execution order: 8 of 99  
As a manager (AD), I want to maintain the reference lists (event types, arrangement categories, contract elements, costume colours, freelancer roles, violation types), so that staff pick values from agreed lists instead of typing them.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): SET-04 (all actions)  
Out of scope: contract text (US-014)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given AD adds event type «حنة» with English name «Henna» and saves, When an event booking form is opened, Then «حنة» is offered at the end of the event-type list and the rating form shows «Henna». (BR-020)  
AC-2. Given an Arabic name already used in the same tab, When AD saves, Then E-014 shows and nothing is saved. (SET-04)  
AC-3. Given a dress colour used by at least one booking, When AD taps «حذف», Then E-807 shows and the colour is not deleted. Given an unused colour, When AD confirms C-002, Then it moves to the recycle bin and S-002 shows. (BR-006, BR-047)  
AC-4. Given an inactive event type, When a staff member creates a new event booking, Then the type is not offered; When an older booking that uses it is opened, Then the type still shows. (A-58)  
AC-5. Given a category set to auto-fill from the booking location, When the booking's location changes, Then the category value follows the new location. (BR-040, BR-042)  
AC-6. Given a staff member (EM) signs in, When they look for reference lists, Then SET-04 is not offered. (BR-001, NFR-08)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1, AC-4 and AC-5 test screens built later: the event booking form (US-030), the rating page WEB-09 (US-069) and the organisation sheet ORG-01/ORG-02 (US-050). Here, build one shared query per list that returns active items in «الترتيب» order and still resolves an inactive item by id, and test that: a new «حنة» comes last with English name «Henna»; an inactive type is not offered for new records but its name still loads on an old record; a category's «تعبئة تلقائية من» value is saved. Move the screen-level checks to US-030 (event type list), US-069 (English name) and US-050 (auto-fill follows the location).
- [تعديل مراجعة] AC-3: bookings and costume colours on bookings (US-037-c) do not exist yet. Build the «in use» check for E-807 as one method per list that later stories extend with their foreign keys; test it now with a fake usage, and mark the real AC-3 test as a Pest todo() for US-037-c. An unused item goes to the recycle bin (soft delete) with C-002 and S-002.
- [تعديل مراجعة] Build the inline behaviour of the FSD and prototype: «+ إضافة» adds an empty row at the top; a name saves when the field loses focus or on Enter (S-001); an empty new row is discarded; disabling asks C-803; the empty tab shows «لا توجد عناصر بعد.»; the violation default amount uses CMP-07 and shows E-004; the colour tab has a colour picker.
- [تعديل مراجعة] Drag-to-reorder must work on phones (360 px, touch). HTML5 drag and drop does not work on touch screens: use a touch-capable library (for example SortableJS or the Livewire sortable plugin). The new order saves immediately and writes one audit line.
- [تعديل مراجعة] Check E-014 within the tab only, ignoring soft-deleted items, using the CMP-02 Arabic normalisation. In MySQL there are no partial unique indexes: enforce this in validation, or with a unique index on a generated column that is NULL when deleted_at is set.
- [تعديل مراجعة] Each row saves on its own: send the row's version with each inline save and show E-905 on conflict (US-089).
- [تعديل مراجعة] AC-6: also check WH, and check that the server refuses SET-04 requests from EM and WH. EM may still add a freelancer role during team assignment (BR-054); that is built in US-037-a, not here.
- [تعديل مراجعة] Do not seed list values: the agreed seeders are SA, AD and the two branches only. If the team wants the prototype's starting lists (عرس، حنة، خطوبة…) seeded, ask first; AC-1 adds «حنة», so its test must start from an empty list.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…
- **BR-006** لا حذف نهائي من الواجهة: سلة محذوفات تستعيد منها المديرة، وسجل لكل إنشاء…
- **BR-020** قائمة «أنواع المناسبات» (عرس، حنة، خطوبة، تخرج…) تعدلها المديرة، ولكل حجز نوع…
- **BR-040** «تصنيفات التنظيمات» قائمة تعدلها المديرة من لوحة التحكم (مثل المطلوب، المكان)…
- **BR-042** «الوقت» و«المكان» يُعبَّآن تلقائياً من بيانات الحجز، وتستطيع الموظفة تفصيلهما…
- **BR-044** عناصر الحفل للعقد: قائمة قياسية تعدلها المديرة. الموظفة تُدخل تفاصيل المطلوب…
- **BR-047** لون اللباس: قائمة ألوان تعدلها المديرة، وفي الحجز يُعيَّن لون لكل مجموعة من…
- **BR-054** عند التعيين تختار الموظفة دور الشخص في هذا الحجز من أدواره، أو تكتب دوراً…
- **BR-082** الغرامات: حقل اختياري في صفحة الحجز بسطور متعددة (نوع المخالفة أو المفقود،…

Workflow (Workflow Document v1.3): WF-43, WF-81  
Data (ERD v0.1 tables): event_types, organization_categories, contract_elements, costume_colors, freelancer_roles, violation_types  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-04 #3 النقر على الاسم: S-001, E-014
- [ ] SET-04 #4 السحب بالمقبض: S-001
- [ ] SET-04 #5 مفتاح الحالة: C-803, S-001
- [ ] SET-04 #6 «حذف»: C-002, S-002, E-807
- [ ] SET-04 #7 منتقي اللون، والمبلغ الافتراضي، و«تعبئة : S-001, E-004
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-58 | العنصر المعطّل في القوائم المرجعية لا يُختار مجدداً ويبقى في السجلات السابقة. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-002 | سيُنقل «{الاسم}» إلى سلة المحذوفات، وتستطيع المديرة استعادته. هل تريد المتابعة؟ \[حذف\]\[تراجع\] |
| C-803 | تعطيل «{الاسم}»؟ لن يظهر للاختيار في السجلات الجديدة، ويبقى في السجلات السابقة. \[تعطيل\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-807 | لا يمكن حذف عنصر مستخدم في سجلات. يمكنك تعطيله بدلاً من ذلك. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |
| S-002 | تم الحذف ونُقل إلى سلة المحذوفات. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-04 · القوائم المرجعية

**التعريف:** صفحة بتبويبات لـ SA وAD، لكل تبويب قائمة قابلة للترتيب بالسحب. التبويبات وحقولها:

| التبويب | الحقول الإضافية على «الاسم» و«الترتيب» و«الحالة» | أين يُستخدم | BRD |
|---|---|---|---|
| أنواع المناسبات | الاسم بالإنجليزية (لصفحة التقييم WEB-09) | BKG-03، الفلاتر، REV | BR-020 |
| تصنيفات التنظيمات | «تعبئة تلقائية من»: لا شيء، المكان، الوقت | ORG-01، ORG-02 (الترتيب = ترتيب الأعمدة) | BR-040، BR-041 |
| ألوان اللباس | عيّنة اللون (منتقي ألوان) | BKG-03 الزر 24، ORG-02 | BR-047 |
| عناصر الحفل | — | BKG-03، DOC-01 (الترتيب = ترتيب العقد) | BR-044 |
| أدوار الفري لانسرز | — | FRL-02، BKG-09 | BR-050، BR-054 |
| أنواع المخالفات | المبلغ الافتراضي (CMP-07، اختياري) \[ASSUMPTION A-42\] | BKG-12 | BR-082 |

**الحقول المشتركة:** الاسم بالعربية (نص 60، إلزامي، غير مكرر داخل التبويب، E-001، E-009، E-014)، الترتيب (بالسحب)، الحالة (مفتاح، نشط). العنصر المعطّل لا يُختار في السجلات الجديدة ويبقى بقيمته في القديمة \[ASSUMPTION A-58\].

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التبويبات | أعلى الصفحة | SA، AD | دائماً | يعرض القائمة | — | — | E-900 | — |
| 2 | «+ إضافة» | أعلى القائمة | SA، AD | دائماً | سطر إدخال جديد في أعلى القائمة | — | — | — | — |
| 3 | النقر على الاسم | السطر | SA، AD | دائماً | تعديل في المكان، ويُحفظ عند الخروج من الحقل أو Enter | — | S-001 | E-001، E-009، E-014، E-905، E-900 | قيد سجل |
| 4 | السحب بالمقبض | السطر | SA، AD | أكثر من عنصر | يعيد الترتيب ويحفظه فوراً | — | S-001 | E-900 | قيد سجل |
| 5 | مفتاح الحالة | السطر | SA، AD | دائماً | يعطّل أو يفعّل | C-803 للتعطيل | S-001 | E-900 | قيد سجل |
| 6 | «حذف» | السطر | SA، AD | العنصر غير مستخدم في أي سجل | ينقله إلى السلة | C-002 | S-002 | E-807، E-900 | قيد سجل |
| 7 | منتقي اللون، والمبلغ الافتراضي، و«تعبئة تلقائية من» | السطر حسب التبويب | SA، AD | دائماً | يحفظ القيمة | — | S-001 | E-004، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغ لكل تبويب: «لا توجد عناصر بعد.». **قواعد العمل:** BR-020، BR-040، BR-044، BR-047، BR-050، BR-054، BR-082، A-42، A-58. **الإشعارات:** لا توجد. **سجل التدقيق:** كل إضافة وتعديل وترتيب وتعطيل وحذف.

**معايير القبول:** (1) بافتراض نقل تصنيف «المكان» إلى أول القائمة، عند فتح ORG-02، فإن عموده يصبح الأول. (2) بافتراض لون لباس مستخدم في حجز، عند «حذف»، فإن E-807 يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-04 «القوائم المرجعية»
  - Tabs: أنواع المناسبات · تصنيفات التنظيمات · ألوان اللباس · عناصر الحفل · أدوار الفري لانسرز · أنواع المخالفات
  - Fields and filters: نشط
  - Buttons: أنواع المناسبات · تصنيفات التنظيمات · ألوان اللباس · عناصر الحفل · أدوار الفري لانسرز · أنواع المخالفات · إضافة · حذف عرس · حذف حنة · حذف خطوبة · حذف تخرج · حذف عيد ميلاد · حذف استقبال مولود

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

## US-010 · Maintain general business settings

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
US-010 · Maintain general business settings  
Epic: EP02 Settings and administration · Priority: Must · Execution order: 9 of 99  
As a manager (AD), I want to set the commission rate, henna share threshold, message times and alert windows, so that commissions and scheduled messages follow the business rules.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): SET-07 actions #1, #2, #3  
Out of scope: loyalty settings (US-011); technical settings (US-013)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given the commission is 2, When AD changes it to 3 and confirms C-806, Then a booking confirmed the next day earns 3%, and bookings confirmed before the change keep 2%. (BR-150)  
AC-2. Given the commission is set to 101, When AD saves, Then E-018 shows under the field and nothing is saved. (SET-07)  
AC-3. Given the henna threshold is 0, When AD saves, Then E-003 shows and nothing is saved. (BR-151, SET-07)  
AC-4. Given the morning summary time is set to 07:30, When the clock reaches 07:30, Then N-13 is sent. (BR-113, SET-07)  
AC-5. Given the alert window is 0, When AD saves, Then E-008 shows (valid range 1 to 168 hours). (SET-07)  
AC-6. Given AD saves a change to the commission or henna values, When the change is saved, Then the audit trail records the old and new value. (NFR-11, §7.5)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Build SET-07 fields 1 to 9 only. The «نقاط الولاء» section (fields 10 to 12) is added by US-011; do not show it yet. C-806 shows here when field 3, 4 or 5 changed.
- [تعديل مراجعة] AC-1: booking confirmation (US-036) and commissions (US-081) are built later. Store every change of fields 3, 4 and 5 with the time it takes effect, and give later stories one helper that returns the value in force at a given time (for example Settings::valueAt('commission_rate', $confirmedAt)). Test the helper here: before the change it returns 2, after it returns 3. Move the booking-level check to US-081. Ask the team if they prefer copying the rate onto the booking at confirmation instead.
- [تعديل مراجعة] AC-4: the morning summary N-13 is built in US-061-a. Here, test only that 07:30 is saved and validated (E-006 for an invalid time). Move the «N-13 is sent at 07:30» test to US-061-a.
- [تعديل مراجعة] Store percentages without floats: commission_rate and henna_rate as integer hundredths of a percent (2.00% = 200) or DECIMAL(5,2); henna_threshold in fils. Accept at most two decimals; anything else or above 100 shows E-018.
- [تعديل مراجعة] AC-5: E-008 says only «whole number greater than zero» while the valid range is 1 to 168 (UC-25). Show E-008 for 0 and for 169 as the prototype does, and report UC-25 in the PR. Test both ends: 1 and 168 save, 0 and 169 do not.
- [تعديل مراجعة] Defaults on first open: «دانيا بيبرس», commission 2, henna threshold 31 JOD, henna rate 30, both times 08:00, alert window 48, review link on. The logo is required: seed the delivered logo from the brand kit so the first save does not fail with E-001.
- [تعديل مراجعة] «حفظ» and «إلغاء» are enabled only when something changed; «إلغاء» asks C-001 and restores the saved values. Each changed field writes its own audit line with old and new value (AC-6).
- [تعديل مراجعة] Times are stored as Asia/Amman wall-clock times (TIME column). Scheduled jobs that use them (N-08, N-09, N-13, backups) should run every minute and check the saved time, not read the time once when the schedule is defined.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-113** ملخص صباحي لكل موظفة بحجوزات اليوم ومهامه
- **BR-126** تذكير تلقائي صباح يوم المناسبة للفري لانسرز المعيّنين على الحجز
- **BR-150** عمولة 2% (قابلة للتعديل من الإعدادات) من السعر النهائي لحجوزات «المناسبة»…
- **BR-151** نسبة رسم الحنة: إذا بلغ مجموع حجوزات رسم الحنة التي سجّلتها الموظفة في اليوم…

Workflow (Workflow Document v1.3): WF-43, WF-97  
Data (ERD v0.1 tables): settings, audit_logs  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-25: E-008 reads «whole number greater than zero» but SET-07 alert window allows 1 to 168 and SET-11 retention 7 to 365. The prototype shows E-008 for 0 and 6, so the user is not told the range. Same family as the INV-02 gap.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-07 #1 «حفظ»: C-806, S-001, E-003, E-006, E-008, E-018
- [ ] SET-07 #3 أزرار CMP-06 للشعار: E-010, E-013
- [ ] SET-07 field 2 شعار النشاط: E-010, E-013
- [ ] SET-07 field 3 نسبة عمولة المناسبات: E-018
- [ ] SET-07 field 4 حد نسبة الحنة اليومي: E-003
- [ ] SET-07 field 5 نسبة الحنة: E-018
- [ ] SET-07 field 6 وقت الملخص الصباحي: E-006
- [ ] SET-07 field 7 وقت تذكير يوم المناسبة: E-006
- [ ] SET-07 field 8 مهلة تنبيهات الحجوزات القريبة بالساعات: E-008
- [ ] SET-07 field 10 مبلغ نقطة الولاء: E-003
- [ ] SET-07 field 11 أقل استبدال بالنقاط: E-008
- [ ] SET-07 field 12 عدد النقاط مقابل الدينار: E-008
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-806 | تغيير نسب العمولة أو الحنة أو إعدادات نقاط الولاء يسري على ما يُحتسب بعد الحفظ فقط. متابعة؟ \[حفظ\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-006 | الوقت غير صحيح. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-018 | النسبة يجب أن تكون بين 0 و100. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-08 | صباح يوم المناسبة (وقت SET-07) | عميل حجز المناسبة المؤكد | واتساب | «صباح الخير {اسم_العميل}، نذكّرك بمناسبتك اليوم الساعة {الوقت} في {المكان}. فريق دانيا بيبرس جاهز. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-09 | صباح يوم المناسبة (وقت SET-07) | كل فري لانسر معيّن | واتساب | «تذكير: اليوم الساعة {الوقت} مناسبة في {المكان} {رابط_الخريطة}. دورك: {الدور}. لون اللباس: {اللون}.» | — | BR-126 |
| N-12 | تأكيد انتهاء الحجز مع تشغيل SET-07 الحقل 9 | العميل (إن وُجد رقمه) | واتساب | «شكراً لاختيارك دانيا بيبرس. يسعدنا تقييمك لمناسبتك: {رابط_التقييم}» | WEB-09 | BR-130 |
| N-13 | يومياً في وقت الملخص (SET-07)، إذا كان للموظفة حجز اليوم أو ما يحتاج متابعة | كل موظفة نشطة وكل مديرة | واتساب + تطبيق | «صباح الخير {الاسم}، لديك اليوم {العدد} حجوزات و{عدد_المتابعة} تحتاج متابعة. التفاصيل: {رابط_يومي}» | DSH-02 لـ EM، DSH-01 لـ AD | BR-113 |
| N-19 | حجز مناسبة مؤكد يبدأ خلال مهلة التنبيه (48 ساعة) وليس فيه أي تعيين (فحص كل ساعة) | الموظفة المسؤولة وكل المديرات | تطبيق | «الحجز {رقم_الحجز} يبدأ بعد {الساعات} ساعة وليس فيه أي فري لانسر.» | BKG-07 | BR-045، BR-120 |
| N-20 | تعيين «غير مؤكد» في حجز يبدأ خلال المهلة | الموظفة المسؤولة | تطبيق | «{الاسم} ({الدور}) لم يُؤكَّد حضوره في الحجز {رقم_الحجز} يوم {التاريخ}.» | BKG-07 تبويب «الفريق» | BR-055، BR-120 |
| N-21 | مخزون خارجي «غير مؤكد» من المورد في حجز يبدأ خلال المهلة | الموظفة المسؤولة | تطبيق | «المورد {الاسم} لم يُؤشَّر تأكيده للحجز {رقم_الحجز} يوم {التاريخ}.» | BKG-07 | BR-162، BR-120 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| settings | الإعدادات العامة والتقنية | key، value (القيم السرية مشفّرة)؛ منها points_earn_amount وpoints_min_redeem وpoints_per_jod | SET-06، SET-07، SET-11 |
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #1, #2, #3 of SET-07 belong to this story; the other action rows are omitted.)

#### SET-07 · الإعدادات العامة

**التعريف:** صفحة لـ SA وAD بإعدادات تشغيل النظام. الدخول من «الإعدادات ← الإعدادات العامة». كل تغيير يسري على ما يُنشأ أو يُحسب بعد الحفظ، ولا يغيّر ما سبق.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | اسم النشاط في المستندات · business_name | نص (100) | نعم | — | E-001، E-009 | دانيا بيبرس | — | SA، AD | ترويسة DOC والتقارير والموقع |
| 2 | شعار النشاط · logo | CMP-06 (صورة واحدة، PNG بخلفية شفافة مفضلة) | نعم | CMP-06 | E-001، E-010 إلى E-013 | الشعار المسلَّم | — | SA، AD | DOC-01، DOC-02، RPT، WEB |
| 3 | نسبة عمولة المناسبات · commission_rate | نسبة مئوية بخانتين عشريتين | نعم | 0 إلى 100 | E-001، E-018 | 2 | — | SA، AD | BR-150. تسري على الحجوزات المؤكدة بعد الحفظ |
| 4 | حد نسبة الحنة اليومي · henna_threshold | CMP-07 | نعم | أكبر من صفر | E-001، E-003 | 31 | — | SA، AD | BR-151: النسبة تُستحق إذا بلغ المجموع اليومي هذا الحد فأكثر |
| 5 | نسبة الحنة · henna_rate | نسبة مئوية | نعم | 0 إلى 100 | E-001، E-018 | 30 | — | SA، AD | BR-151 |
| 6 | وقت الملخص الصباحي · morning_summary_time | وقت (CMP-09) | نعم | — | E-001، E-006 | 08:00 | — | SA، AD | N-13 \[ASSUMPTION A-07\] |
| 7 | وقت تذكير يوم المناسبة · event_reminder_time | وقت | نعم | — | E-001، E-006 | 08:00 | — | SA، AD | N-08، N-09 (BR-126) |
| 8 | مهلة تنبيهات الحجوزات القريبة بالساعات · alert_hours | عدد صحيح | نعم | 1 إلى 168 | E-001، E-008 | 48 | — | SA، AD | N-19، N-20، N-21، وبطاقتا DSH-01 رقم 3 و4 |
| 9 | إرسال رابط التقييم تلقائياً · auto_review_link | مفتاح | نعم | — | — | مفعّل | — | SA، AD | N-12 (BR-130) |
| 10 | مبلغ نقطة الولاء · points_earn_amount | CMP-07 | نعم | أكبر من صفر | E-001، E-003 | 10 | — | SA، AD | BR-191، BR-196: نقطة لكل هذا المبلغ من الدفعات المؤهلة المؤكدة |
| 11 | أقل استبدال بالنقاط · points_min_redeem | عدد صحيح | نعم | 1 فأكثر | E-001، E-008 | 10 | — | SA، AD | BR-193، BR-196 |
| 12 | عدد النقاط مقابل الدينار · points_per_jod | عدد صحيح | نعم | 1 فأكثر | E-001، E-008 | 10 | — | SA، AD | BR-193، BR-196: قيمة النقطة = 1 ÷ هذا العدد د.أ |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل الصفحة | SA، AD | يوجد تغيير | يتحقق ويحفظ | C-806 إذا تغيّر الحقل 3 أو 4 أو 5 أو 10 أو 11 أو 12 | S-001 | E-001، E-003، E-006، E-008، E-009، E-018، E-905، E-900 | قيد سجل بالقيمتين |
| 2 | «إلغاء» | أسفل الصفحة | SA، AD | يوجد تغيير | يعيد القيم المحفوظة | C-001 | — | — | — |
| 3 | أزرار CMP-06 للشعار | الحقل 2 | SA، AD | دائماً | رفع أو استبدال | — | — | E-010 إلى E-013 | — |

**الحالات:** CMP-04. الحقول 10 إلى 12 في قسم «نقاط الولاء». **قواعد العمل:** BR-113، BR-126، BR-130، BR-150، BR-151، BR-196، A-07. **الإشعارات:** لا توجد. **سجل التدقيق:** كل حقل بالقيمتين.

**معايير القبول:** (1) بافتراض تغيير نسبة العمولة من 2 إلى 3 اليوم، عند تأكيد حجز غداً، فإن عمولته 3%، وتبقى عمولات الحجوزات المؤكدة قبل اليوم 2%. (2) بافتراض وقت الملخص 07:30، عند الساعة 07:30، فإن N-13 يُرسل. (3) بافتراض تغيير مبلغ نقطة الولاء من 10 إلى 20، عند تأكيد دفعة 100 على حجز جديد بعد الحفظ، فإن العميل يكسب 5 نقاط، ولا تتغير النقاط المكتسبة قبل الحفظ.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-07 «الإعدادات العامة»
  - Fields and filters: اسم النشاط في المستندات · شعار النشاط صورة واحدة PNG، بخلفية شفافة مفضلة · نسبة عمولة المناسبات · حد نسبة الحنة اليومي · نسبة الحنة · وقت الملخص الصباحي · وقت تذكير يوم المناسبة · مهلة تنبيهات الحجوزات القريبة بالساعات · إرسال رابط التقييم تلقائياً · مبلغ نقطة الولاء (نقطة لكل) · أقل استبدال بالنقاط · عدد النقاط مقابل الدينار
  - Buttons: × · حفظ · إلغاء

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

## US-012 · Maintain WhatsApp message templates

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
US-012 · Maintain WhatsApp message templates  
Epic: EP02 Settings and administration · Priority: Must · Execution order: 10 of 99  
As a manager (AD), I want to edit, preview, test and switch on or off the WhatsApp message templates, so that customers, freelancers and suppliers get correct approved messages.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-010 Maintain general business settings

### SCOPE
Functional requirements (FSD screen and action numbers): SET-05 (all actions)  
Out of scope: provider connection (US-013); message log (US-060)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given the N-01 template is approved, When AD edits and saves it, Then its status becomes «pending approval», and a booking confirmed before approval is sent with the previously approved text. (BR-125, SET-05)  
AC-2. Given the body contains a variable not in the list, When AD saves, Then E-808 shows and nothing is saved. (SET-05)  
AC-3. Given the N-30 template, When AD opens it, Then the on/off switch is not shown. (SET-05, BR-001)  
AC-4. Given a template the provider has rejected, When an event triggers it, Then nothing is sent and no line is written to the message log. (BR-125, BR-124)  
AC-5. Given an approved template, When AD taps «إرسال تجربة لرقمي», Then S-806 shows, one example message reaches AD's phone, and a line appears in MSG-01. (BR-124)  
AC-6. Given a staff member (EM) or a warehouse user signs in, When they look for templates, Then SET-05 is not offered. (BR-001)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Seed one template per WhatsApp notice in FSD §8 (N-01 to N-13, N-27, N-30, N-31) with its name, recipient, «متى يُرسل», default text and the list of variables found in that default text. E-808 shows when the body uses a variable that is not in the template's own list (prototype).
- [تعديل مراجعة] Keep two texts per template: the approved text (used for sending) and the edited text waiting for approval. Saving a changed text asks C-804, sets «بانتظار الاعتماد» and shows S-805; if the text is changed back to the approved text, the status returns to «معتمد» and S-001 shows (prototype).
- [تعديل مراجعة] Approval status comes from the provider (US-013, US-090). Until then the «log» driver has no approval step, so «إرسال تجربة لرقمي» would stay disabled forever. Decide with the team: seed templates as «معتمد», and let the log driver approve a submitted text when «اختبار الاتصال» runs (the prototype does this). Write the choice in the PR.
- [تعديل مراجعة] AC-1 and AC-4: sending is built in US-090 and booking confirmation in US-036. Here, test one resolver used by every sender: it returns the approved text while a new text is pending, and returns nothing for a rejected or switched-off template. Move the end-to-end checks (booking confirmed before approval; rejected template sends nothing and writes no message-log line) to US-090.
- [تعديل مراجعة] AC-3: the on/off switch is hidden for N-31 as well as N-30, in the window and in the list (the list shows «دائماً»).
- [تعديل مراجعة] AC-5: the test message goes through the WhatsApp interface (log driver; fake in tests) to the signed-in user's phone with sample data and the approved text; E-722 if the user has no number; E-809 if the template is not approved. Write a messages row so it shows in MSG-01 when US-060 is built; test the row, not the screen.
- [تعديل مراجعة] Also build: «معاينة» shows the text with sample data; «استعادة النص الأصلي» puts the §8 default text back without saving and is disabled when the text already matches; clicking a variable inserts it at the cursor; switching off asks C-805; the list has search by name and no paging.
- [تعديل مراجعة] Every created template, text change, on/off change and test send writes an audit line.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…
- **BR-121** رسائل واتساب تلقائية وفورية للفري لانسرز عند التعيين والتعديل والإلغاء
- **BR-122** رسائل واتساب تلقائية للعميل (إن وُجد رقمه): تأكيد الحجز، التذكير، رابط…
- **BR-124** سجل لكل رسالة: المستلم، الوقت، الحالة (أُرسلت، فشلت)
- **BR-125** الإرسال عبر WhatsApp Business: منصة Meta مباشرة أو مزوّد وسيط (مثل Lutra)…

Workflow (Workflow Document v1.3): WF-46, WF-77  
Data (ERD v0.1 tables): message_templates, messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-18 (Maintainability): WhatsApp provider can be replaced without rebuilding (BR-125)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-05 #3 «إرسال تجربة لرقمي»: S-806, E-722, E-809
- [ ] SET-05 #4 «حفظ»: C-804, S-805, E-808
- [ ] SET-05 #7 مفتاح «مفعّل» في القائمة: C-805, S-001
- [ ] SET-05 field 1 نص الرسالة: E-808
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-804 | تغيير نص القالب يحتاج اعتماداً جديداً من مزوّد واتساب، ويُستخدم النص المعتمد الحالي حتى ذلك. متابعة؟ \[حفظ وإرسال للاعتماد\]\[تراجع\] |
| C-805 | إيقاف إرسال «{القالب}»؟ لن تُرسل هذه الرسالة لأحد حتى تُفعّلها. \[إيقاف\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-722 | لا يوجد رقم واتساب لهذا المستلم. |
| E-808 | يحتوي النص على متغير غير معروف: {المتغير}. |
| E-809 | القالب غير معتمد لدى مزوّد واتساب بعد. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |
| S-805 | تم حفظ القالب وأُرسل للاعتماد. |
| S-806 | أُرسلت رسالة التجربة إلى رقمك. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-30 | إنشاء مستخدم أو «إعادة إرسال بيانات الدخول» | المستخدم | واتساب | «أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.» | AUTH-01 | BR-002 |
| N-31 | طلب رمز تحقق في AUTH-02 | المستخدم | واتساب | «رمز التحقق لنظام دانيا بيبرس: {الرمز}. صالح 10 دقائق. لا تشاركه مع أحد.» | — | 7.1 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| message_templates | القوالب | code (N-xx)، body، approved_body، is_active، approval_status، provider_template_id | messages |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-05 · قوالب الرسائل

**التعريف:** صفحة لـ SA وAD بقائمة قوالب واتساب (رسالة لكل إشعار واتساب في القسم 8)، ولكل قالب نافذة تعديل. القوالب تحتاج اعتماد المزوّد (Meta) قبل الاستخدام (BR-125).

**القائمة:** الأعمدة: اسم القالب، رمز الإشعار، المستلم، متى يُرسل، حالة الاعتماد لدى المزوّد (معتمد، بانتظار الاعتماد، مرفوض)، مفعّل. لا فلاتر؛ بحث بالاسم.

**الحقول (نافذة القالب)**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نص الرسالة · body | نص (1000) مع إدراج متغيرات بالنقر | نعم | المتغيرات من قائمة القالب فقط | E-001، E-009، E-808 | النص المعتمد في القسم 8 | — | SA، AD | متغيرات مثل {اسم_العميل} {التاريخ} {الوقت} {المكان} {رابط_الخريطة} {الدور} |
| 2 | مفعّل · is_active | مفتاح | نعم | — | — | مفعّل | — | SA، AD | N-30 وN-31 لا يمكن تعطيلهما (المفتاح مخفي) |
| 3 | حالة الاعتماد | للقراءة | — | — | — | من المزوّد | SET-11 | لا أحد | تتحدث تلقائياً |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | النقر على قالب | القائمة | SA، AD | دائماً | يفتح النافذة | — | — | E-904 | — |
| 2 | «معاينة» | النافذة | SA، AD | دائماً | يعرض الرسالة ببيانات مثال | — | — | — | — |
| 3 | «إرسال تجربة لرقمي» | النافذة | SA، AD | القالب معتمد | يرسل الرسالة ببيانات مثال لرقم المستخدمة | — | S-806 | E-722، E-809، E-900 | سطر في MSG-01 |
| 4 | «حفظ» | النافذة | SA، AD | يوجد تغيير | يحفظ النص؛ تغيير النص يرسله للاعتماد ويستمر استخدام النص المعتمد السابق حتى يُعتمد الجديد | C-804 | S-805 | E-001، E-009، E-808، E-905، E-900 | حالة «بانتظار الاعتماد»، قيد سجل |
| 5 | «استعادة النص الأصلي» | النافذة | SA، AD | النص مختلف عن الأصلي | يعيد نص القسم 8 إلى الحقل دون حفظ | — | — | — | — |
| 6 | «إلغاء» و«×» | النافذة | SA، AD | دائماً | يغلق | C-001 إن وُجدت تغييرات | — | — | — |
| 7 | مفتاح «مفعّل» في القائمة | الصف | SA، AD | القالب ليس N-30 أو N-31 | يفعّل أو يعطّل الإرسال | C-805 للتعطيل | S-001 | E-900 | الإشعار لا يُرسل ولا يُسجَّل في MSG-01، قيد سجل |

**الحالات:** CMP-04. **قواعد العمل:** BR-121، BR-122، BR-125. القالب المرفوض لا يُرسل ويظهر عليه وسم أحمر. **الإشعارات:** لا توجد. **سجل التدقيق:** تعديل النص، التفعيل والتعطيل، إرسال تجربة.

**معايير القبول:** بافتراض تعديل نص N-01 وحفظه، عند تأكيد حجز قبل اعتماد النص الجديد، فإن الرسالة تُرسل بالنص المعتمد السابق.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-05 «قوالب الرسائل»
  - Table columns: اسم القالب · رمز الإشعار ▲ · المستلم · متى يُرسل · حالة الاعتماد · مفعّل
  - Buttons: مسح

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

## US-013 · Configure the messaging provider and technical settings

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
US-013 · Configure the messaging provider and technical settings  
Epic: EP02 Settings and administration · Priority: Must · Execution order: 11 of 99  
As a system administrator (SA), I want to configure the WhatsApp provider, backups and technical settings, so that messages are delivered and data is backed up every day.

### ALREADY BUILT (prerequisites)
- US-001 Sign in with phone number and password

### SCOPE
Functional requirements (FSD screen and action numbers): SET-11 (all actions)  
Out of scope: template texts (US-012)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given SA changes the provider and enters valid credentials, When SA taps «اختبار الاتصال», Then S-809 shows and the approval status of each template in SET-05 is refreshed. (BR-125, NFR-18)  
AC-2. Given retention is 6 days, When SA saves, Then E-008 shows (valid range 7 to 365). (NFR-06)  
AC-3. Given credentials were saved earlier, When SA reopens SET-11, Then the credential fields show no value. (NFR-07, SET-11)  
AC-4. Given a scheduled backup fails, When the failure is detected, Then N-32 is sent to SA and the error appears in the error log tab with technical details. (NFR-06, NFR-20)  
AC-5. Given AD signs in, When AD looks for technical settings, Then SET-11 is not offered. (A-02, NFR-08)  
AC-6. Given a backup is running, When SA looks at «نسخة احتياطية الآن», Then the button is disabled, and a second backup cannot start until the first ends. (SET-11)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Put backups behind an interface. The real driver dumps the MySQL database (mysqldump path set in .env; on Windows give the full path to mysqldump.exe), encrypts the file and stores it on a private disk, never under public/. Tests use a fake. Old backups beyond «مدة الاحتفاظ» are deleted by a daily job.
- [تعديل مراجعة] AC-6: stop two backups running at once with an atomic cache lock (Cache::lock) held for the whole run, not only by disabling the button; with the database cache store this works on MySQL. Test that a second start is refused while the lock is held.
- [تعديل مراجعة] AC-4: N-32 is an in-app notice («تطبيق» channel in FSD §8), not WhatsApp: create it in the notifications table for every active SA (NTF-01 from US-006). Test with the fake backup driver throwing an error.
- [تعديل مراجعة] Build «سجل أخطاء النظام» (NFR-20): register an exception reporter that writes every server error to system_error_logs (time, source, message, technical details), with passwords, tokens and provider keys removed. Clicking a row shows the details.
- [تعديل مراجعة] AC-3: save provider credentials with Laravel's encrypted cast and never send them back to the browser. Show an empty field with a «محفوظ» hint; leaving it empty keeps the saved value; it is required only when the provider changes or nothing is saved yet (prototype). The audit line records that credentials changed, never their values.
- [تعديل مراجعة] Changing the provider asks C-809 and stops all WhatsApp sending until «اختبار الاتصال» succeeds; show that state on the WhatsApp tab. US-090 must check this flag before sending.
- [تعديل مراجعة] AC-1: there is no real provider yet. Build «اختبار الاتصال» through the WhatsApp interface: the log driver always succeeds (S-809) and refreshes template statuses; a failure shows E-814 with the reason. Enable the button only when credentials and sender number are saved.
- [تعديل مراجعة] The daily backup time comes from SET-11: schedule a command every minute that starts the backup once a day when the saved time is reached. Say in the PR that the server needs the Laravel scheduler (cron, or Task Scheduler on Windows; schedule:work for local testing).
- [تعديل مراجعة] AC-2: E-008 for 6 and for 366, as the prototype does; the message does not state the range (UC-25). «تنزيل» on a finished backup writes an audit line.
- [تعديل مراجعة] AC-5: also refuse EM and WH, and test that a direct request to SET-11 by AD is refused on the server (A-02).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-125** الإرسال عبر WhatsApp Business: منصة Meta مباشرة أو مزوّد وسيط (مثل Lutra)…

Workflow (Workflow Document v1.3): WF-01, WF-46  
Data (ERD v0.1 tables): settings, system_error_logs  
Non-functional constraints (FSD §12):
- NFR-06 (Continuity): Daily backup kept 30 days; maximum loss 24 h; restore within 8 h
- NFR-07 (Security): HTTPS only; passwords hashed (bcrypt or Argon2); keys encrypted; CSRF, XSS and SQL injection protection
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-18 (Maintainability): WhatsApp provider can be replaced without rebuilding (BR-125)
- NFR-20 (Monitoring): Every server error logged in SET-11; a failed backup sends N-32

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-25: E-008 reads «whole number greater than zero» but SET-07 alert window allows 1 to 168 and SET-11 retention 7 to 365. The prototype shows E-008 for 0 and 6, so the user is not told the range. Same family as the INV-02 gap.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-11 #2 «حفظ»: C-809, S-001, E-002, E-006, E-008
- [ ] SET-11 #3 «اختبار الاتصال»: S-809, E-814
- [ ] SET-11 #4 «نسخة احتياطية الآن»: S-810
- [ ] SET-11 field 3 رقم الإرسال: E-002
- [ ] SET-11 field 4 وقت النسخ الاحتياطي اليومي: E-006
- [ ] SET-11 field 5 مدة الاحتفاظ بالنسخ بالأيام: E-008
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-02 | الإعدادات التقنية (مزوّد واتساب، النسخ الاحتياطي، سجل الأخطاء) لـ SA فقط. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-809 | تغيير مزوّد واتساب يوقف الإرسال حتى ينجح اختبار الاتصال. متابعة؟ \[حفظ\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-006 | الوقت غير صحيح. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-814 | تعذّر الاتصال بمزوّد واتساب: {السبب}. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-001 | تم الحفظ. |
| S-809 | الاتصال بمزوّد واتساب يعمل. |
| S-810 | بدأ النسخ الاحتياطي. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-32 | فشل النسخ الاحتياطي اليومي | SA | تطبيق | «فشل النسخ الاحتياطي اليومي: {السبب}.» | SET-11 | القسم 12 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| settings | الإعدادات العامة والتقنية | key، value (القيم السرية مشفّرة)؛ منها points_earn_amount وpoints_min_redeem وpoints_per_jod | SET-06، SET-07، SET-11 |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-11 · الإعدادات التقنية

**التعريف:** صفحة لـ SA فقط \[ASSUMPTION A-02\] بتبويبات: «واتساب»، «النسخ الاحتياطي»، «سجل أخطاء النظام». تمكّن تبديل مزوّد واتساب دون إعادة بناء (BR-125).

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | مزوّد واتساب · wa_provider | اختيار: Meta مباشرة، مزوّد وسيط | نعم | — | E-001 | يُحدَّد عند التنفيذ | — | SA | BR-125 |
| 2 | بيانات الربط (المعرّفات والمفاتيح حسب المزوّد) | حقول نصية مخفية العرض | نعم | — | E-001 | — | — | SA | تُحفظ مشفّرة ولا تُعرض بعد الحفظ |
| 3 | رقم الإرسال · sender_number | CMP-08 | نعم | — | E-001، E-002 | — | — | SA | رقم WhatsApp Business للنشاط |
| 4 | وقت النسخ الاحتياطي اليومي · backup_time | وقت | نعم | — | E-001، E-006 | 03:00 | — | SA | — |
| 5 | مدة الاحتفاظ بالنسخ بالأيام · backup_retention | عدد صحيح | نعم | 7 إلى 365 | E-001، E-008 | 30 | — | SA | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التبويبات الثلاثة | أعلى الصفحة | SA | دائماً | يبدّل | — | — | — | — |
| 2 | «حفظ» | كل تبويب | SA | يوجد تغيير | يحفظ | C-809 عند تغيير المزوّد | S-001 | E-001، E-002، E-006، E-008، E-900 | قيد سجل (دون قيم المفاتيح) |
| 3 | «اختبار الاتصال» | تبويب واتساب | SA | البيانات مكتملة | يتحقق من الربط مع المزوّد ويحدّث حالات اعتماد القوالب | — | S-809 | E-814 | — |
| 4 | «نسخة احتياطية الآن» | تبويب النسخ | SA | لا توجد نسخة جارية | يبدأ نسخة | — | S-810 | E-900 | سطر جديد في قائمة النسخ |
| 5 | «تنزيل» | سطر نسخة | SA | النسخة مكتملة | ينزّل الملف المشفّر | — | — | E-900 | قيد سجل |
| 6 | النقر على خطأ | تبويب سجل الأخطاء | SA | دائماً | يعرض التفاصيل التقنية | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-125، A-02. الاستعادة من نسخة احتياطية إجراء تقني خارج الواجهة. **الإشعارات:** فشل النسخ الاحتياطي يرسل N-32 لـ SA. **سجل التدقيق:** الحفظ، النسخ، التنزيل.

**معايير القبول:** بافتراض تبديل المزوّد وحفظ بيانات صحيحة، عند «اختبار الاتصال»، فإن S-809 يظهر وتُرسل الرسائل التالية عبر المزوّد الجديد دون تغيير في باقي الشاشات.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-11 «الإعدادات التقنية»
  - Tabs: واتساب · النسخ الاحتياطي · سجل أخطاء النظام
  - Fields and filters: مزوّد واتساب · معرّف الحساب · مفتاح الربط · رقم الإرسال
  - Buttons: واتساب · النسخ الاحتياطي · سجل أخطاء النظام · حفظ · اختبار الاتصال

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

## US-014 · Maintain the contract template and terms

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
US-014 · Maintain the contract template and terms  
Epic: EP02 Settings and administration · Priority: Must · Execution order: 14 of 99  
As a manager (AD), I want to maintain the contract text and terms, so that every printed contract carries the current approved terms.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-009 Maintain reference lists

### SCOPE
Functional requirements (FSD screen and action numbers): SET-06 (all actions)  
Out of scope: contract printing (US-052)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given AD changes the cancellation terms and saves, When a contract is printed for a booking created before the change, Then the new terms are printed. (BR-070, SET-06)  
AC-2. Given cancellation terms over 3000 characters, When AD saves, Then E-009 shows and nothing is saved. (SET-06)  
AC-3. Given unsaved changes, When AD taps «معاينة العقد», Then DOC-01 shows the draft text with sample data and nothing is saved. (SET-06)  
AC-4. Given a contract is previewed or printed, When it is displayed, Then it shows no costs, no freelancer dues and no supplier names. (BR-071, NFR-10)  
AC-5. Given a staff member (EM) signs in, When they look for contract settings, Then SET-06 is not offered. (BR-001, NFR-08)  
AC-6. Given AD saves a change to the terms, When the change is saved, Then the audit trail records the old and new text. (§7.5, NFR-11)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1 and AC-4: contract printing DOC-01 is built in US-052. Here, build the terms block (the five terms and the footer note) as one shared Blade component that reads the saved terms when it renders (no copy kept per booking), and test that. Move AC-1 (an older booking prints the new terms) and AC-4 (no costs, freelancer dues or supplier names) to US-052.
- [تعديل مراجعة] AC-3: until US-052 exists, «معاينة العقد» opens a simple DOC-01 preview page with sample data and the shared terms block, using the unsaved text and saving nothing; E-701 if it fails. US-052 replaces the shell and keeps the same terms block.
- [تعديل مراجعة] AC-2 follows the FSD (UC-24): do not stop typing at 3000 characters; show E-009 on save. Count the visible characters, not the HTML tags. Footer note limit is 300.
- [تعديل مراجعة] The rich text allows only bold and lists. Clean the HTML on the server with an allow-list (b/strong, ul, ol, li, p, br) before saving, to prevent script injection (NFR-07).
- [تعديل مراجعة] «حفظ» and «إلغاء» are enabled only when something changed; «إلغاء» asks C-001 and restores the last saved text. Each save writes one audit line with old and new text per changed field (AC-6).
- [تعديل مراجعة] The default texts are «النص الذي يصيغه المزوّد»: ask the team for the approved starting text before seeding it. Until then, seed empty terms and say so in the PR.
- [تعديل مراجعة] Store the five terms as TEXT columns (not VARCHAR) because the HTML can be longer than 3000 characters.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-001** ثلاثة أدوار: المديرة (Admin)، الموظفة، موظف المستودع. يمكن وجود أكثر من حساب…
- **BR-070** زر «طباعة العقد» متاح في أي مرحلة بعد إنشاء الحجز. العقد بتصميم يُعدّه…
- **BR-071** العقد لا يُظهر التكاليف ولا مستحقات الفري لانسرز، لأن الزبون يحتفظ بنسخة منه

Workflow (Workflow Document v1.3): WF-43, WF-24  
Data (ERD v0.1 tables): settings, contract_elements  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-24: SET-06 stops typing at 3000 characters (field limit) and never shows E-009. The FSD says E-009 shows when the text is too long.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-06 #1 «معاينة العقد»: E-701
- [ ] SET-06 #2 «حفظ»: S-001
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-701 | تعذّر تجهيز المستند. حاول مرة أخرى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| settings | الإعدادات العامة والتقنية | key، value (القيم السرية مشفّرة)؛ منها points_earn_amount وpoints_min_redeem وpoints_per_jod | SET-06، SET-07، SET-11 |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-06 · نموذج العقد وشروطه

**التعريف:** صفحة لـ SA وAD لتحرير نص شروط التعامل الذي يظهر في DOC-01 (BR-070). تصميم العقد نفسه يُعدَّل من المزوّد حسب طلب العميلة، لا من الواجهة.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | شروط الإلغاء · terms_cancellation | نص منسق بسيط (عريض، قوائم) حتى 3000 حرف | لا | — | E-009 | النص الذي يصيغه المزوّد | — | SA، AD | — |
| 2 | شروط العربون · terms_deposit | نص منسق بسيط حتى 3000 حرف | لا | — | E-009 | النص الذي يصيغه المزوّد | — | SA، AD | — |
| 3 | شروط التأمين · terms_security | نص منسق بسيط حتى 3000 حرف | لا | — | E-009 | النص الذي يصيغه المزوّد | — | SA، AD | — |
| 4 | شروط الغرامات · terms_fines | نص منسق بسيط حتى 3000 حرف | لا | — | E-009 | النص الذي يصيغه المزوّد | — | SA، AD | — |
| 5 | شروط أخرى · terms_other | نص منسق بسيط حتى 3000 حرف | لا | — | E-009 | فارغ | — | SA، AD | — |
| 6 | ملاحظة أسفل العقد · footer_note | نص (300) | لا | — | E-009 | فارغ | — | SA، AD | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «معاينة العقد» | أعلى الصفحة | SA، AD | دائماً | يفتح DOC-01 ببيانات مثال وبالنص غير المحفوظ | — | — | E-701 | — |
| 2 | «حفظ» | أسفل الصفحة | SA، AD | يوجد تغيير | يحفظ؛ العقود المطبوعة بعده تستخدم النص الجديد | — | S-001 | E-009، E-905، E-900 | قيد سجل بالنص القديم والجديد |
| 3 | «إلغاء» | أسفل الصفحة | SA، AD | يوجد تغيير | يعيد آخر نص محفوظ | C-001 | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-070، BR-071. **الإشعارات:** لا توجد. **سجل التدقيق:** كل حفظ.

**معايير القبول:** بافتراض تعديل شروط الإلغاء وحفظها، عند طباعة عقد حجز قديم، فإن النص الجديد يظهر فيه.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-06 «نموذج العقد وشروطه»
  - Buttons: معاينة العقد · B عريض · • قائمة · حفظ · إلغاء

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

## US-018 · Maintain website content and visibility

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
US-018 · Maintain website content and visibility  
Epic: EP02 Settings and administration · Priority: Must · Execution order: 19 of 99  
As a manager (AD), I want to edit the website texts, photos, featured items, gallery and links in Arabic and English, so that the public site shows current content without a developer.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-008 Maintain branches and branch prices
- US-023 Manage services

### SCOPE
Functional requirements (FSD screen and action numbers): SET-12 (all actions)  
Out of scope: catalogue website switches (US-023 to US-027)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a featured item, when it is hidden from the website in the catalogue, then it disappears from «العناصر المميزة» on WEB-01 without any change in SET-12. (SET-12, BR-170)  
AC-2. Given a home text filled in Arabic with the English field empty, when the English site is opened, then the Arabic text shows in its place. (A-94)  
AC-3. Given unsaved changes in SET-12, when AD taps «معاينة الموقع» and then «حفظ ونشر», then the preview opens the page with the unsaved content in a new tab, and after publishing S-811 shows and the changes are live on WEB-01 to WEB-08. (SET-12 #5, #6, WF-47)  
AC-4. Given more than 8 featured items are chosen, when AD taps «حفظ ونشر», then E-815 shows and nothing is published. (SET-12 #6)  
AC-5. Given a social link that does not start with https://, when AD taps «حفظ ونشر», then E-017 shows under the link. (SET-12 #6)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Split into two PRs: (1) texts, «من نحن», «التواصل», «محركات البحث» and featured items; (2) photos: hero images (up to 5, one required), about photo and gallery (up to 60, category, short description, drag order).
- [تعديل مراجعة] AC-1, AC-2 and AC-3 check the public pages WEB-01 to WEB-08, which are built later (US-071, US-073, US-074, US-075). Here, test the content service those pages will use: featured items exclude anything hidden from the website; an empty English field returns the Arabic text (A-94); «حفظ ونشر» stores the content and shows S-811. Move the page-level checks to US-071 (home and featured), US-073 (gallery) and US-074 (contact).
- [تعديل مراجعة] Only services (US-023) exist at this point; koshas, packages, items and products are added in US-024 to US-027. Build the featured-items picker on one «visible on the website» catalogue query that those stories extend, and test it with services.
- [تعديل مراجعة] «معاينة الموقع» opens a new tab with the unsaved content: keep the draft in the session or cache under a short token and open a preview route with it. Until the public pages exist, the preview opens the «قيد البناء» placeholder. Mark the new-tab behaviour as manual QA.
- [تعديل مراجعة] Store gallery, hero and about photos as public images through CMP-06; internal photos from bookings and the warehouse must never use this public disk (§7.2, NFR-10). Deleting a photo asks C-003.
- [تعديل مراجعة] Switching tabs with unsaved changes asks C-001. The «التواصل» tab also holds the default branch for the public WhatsApp button; list active branches only.
- [تعديل مراجعة] AC-4: E-815 also shows when «+ عنصر مميز» is tapped with 8 already chosen (button disabled at 8). AC-5: also check Facebook and TikTok links, each with E-017 under its own field.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…
- **BR-174** الموقع جذاب وعملي ولافت. النسخة الأولى تحقق المتطلبات الأساسية أعلاه،…

Workflow (Workflow Document v1.3): WF-47, WF-83  
Data (ERD v0.1 tables): website_content, gallery_images, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-12 #3 أزرار CMP-06 والسحب للترتيب: C-003, E-010, E-013
- [ ] SET-12 #4 «+ عنصر مميز» و«×»: E-815
- [ ] SET-12 #6 «حفظ ونشر»: S-811, E-017, E-815
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-94 | الحقل الإنجليزي الفارغ على الموقع يظهر بنصه العربي. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-003 | حذف هذه الصورة؟ \[حذف\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-017 | أدخل رابطاً صحيحاً يبدأ بـ https:// |
| E-815 | اختر 8 عناصر مميزة كحد أقصى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-811 | تم الحفظ والنشر على الموقع. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-12 · محتوى الموقع

**التعريف:** صفحة بتبويبات لـ SA وAD لإدارة محتوى الموقع غير الآتي من الكتالوج (BR-170، BR-174). كل حقل نصي له نسختان عربية وإنجليزية. الحفظ ينشر فوراً.

**التبويبات وحقولها**

| التبويب | الحقول | التحقق |
|---|---|---|
| الرئيسية | صور الواجهة (CMP-06، حتى 5، صورة واحدة إلزامية)، العنوان الرئيسي (80)، العنوان الفرعي (200)، نص زر الدعوة (30)، «عناصر مميزة» (اختيار حتى 8 من عناصر الكتالوج الظاهرة على الموقع) | E-001، E-009، E-010 إلى E-013، E-815 |
| من نحن | النص (2000)، صورة (اختيارية) | E-009 |
| المعرض | صور (حتى 60) لكل صورة: التصنيف (أعراس، حنة، كوشات، أخرى)، وصف قصير (100)، الترتيب بالسحب | E-009، E-010 إلى E-013 |
| التواصل | روابط: إنستغرام، فيسبوك، تيك توك (https://)، والفرع الافتراضي لزر واتساب العام | E-017 |
| محركات البحث | عنوان الصفحة (60) ووصفها (160) لكل صفحة رئيسية | E-009 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التبويبات | أعلى الصفحة | SA، AD | دائماً | يبدّل، مع C-001 إن وُجدت تغييرات | C-001 | — | — | — |
| 2 | «عربي» و«English» | داخل كل تبويب | SA، AD | دائماً | يبدّل لغة الحقول المعروضة | — | — | — | — |
| 3 | أزرار CMP-06 والسحب للترتيب | حقول الصور | SA، AD | دائماً | رفع وحذف وترتيب | C-003 للحذف | — | E-010 إلى E-013 | — |
| 4 | «+ عنصر مميز» و«×» | تبويب الرئيسية | SA، AD | أقل من 8 للإضافة | بحث في العناصر الظاهرة على الموقع | — | — | E-815 | — |
| 5 | «معاينة الموقع» | أعلى الصفحة | SA، AD | دائماً | يفتح الصفحة المعنية في تبويب جديد بالمحتوى غير المحفوظ | — | — | — | — |
| 6 | «حفظ ونشر» | أسفل التبويب | SA، AD | يوجد تغيير | يحفظ وينشر | — | S-811 | E-001، E-009، E-017، E-815، E-905، E-900 | قيد سجل |

**الحالات:** CMP-04. **قواعد العمل:** BR-170، BR-174. الحقل الإنجليزي الفارغ يظهر في الموقع الإنجليزي بنصه العربي \[ASSUMPTION A-94\]. **الإشعارات:** لا توجد. **سجل التدقيق:** كل حفظ.

**معايير القبول:** بافتراض إخفاء عنصر مميز من الموقع في الكتالوج، عند فتح WEB-01، فإنه يختفي من «العناصر المميزة» تلقائياً.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-12 «محتوى الموقع»
  - Tabs: الرئيسية · من نحن · المعرض · التواصل · محركات البحث
  - Fields and filters: عربي · English · صور الواجهة حتى 5 · الكاميرا · المعرض · العنوان الرئيسي (عربي) · العنوان الفرعي (عربي) · نص زر الدعوة (عربي) · عناصر مميزة حتى 8 من عناصر الكتالوج الظاهرة على الموقع
  - Buttons: معاينة الموقع · الرئيسية · من نحن · المعرض · التواصل · محركات البحث · × · حفظ ونشر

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

## US-011 · Maintain loyalty points settings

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
US-011 · Maintain loyalty points settings  
Epic: EP02 Settings and administration · Priority: Should · Execution order: 65 of 99  
As a manager (AD), I want to set how loyalty points are earned and redeemed, so that the loyalty programme follows the owner's rules without code changes.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-010 Maintain general business settings

### SCOPE
Functional requirements (FSD screen and action numbers): SET-07 actions #1, #2  
Out of scope: earning (US-083); paying with points (US-084)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given SET-07 opened for the first time, when AD looks at the loyalty fields, then «مبلغ نقطة الولاء» shows 10, «أقل استبدال بالنقاط» 10 and «عدد النقاط مقابل الدينار» 10. (BR-196, SET-07 fields 10–12)  
AC-2. Given «مبلغ نقطة الولاء» is 0, when AD taps «حفظ», then E-003 shows under the field and nothing is saved. (SET-07 field 10)  
AC-3. Given «أقل استبدال بالنقاط» or «عدد النقاط مقابل الدينار» is 0, when AD taps «حفظ», then E-008 shows under the field and nothing is saved. (SET-07 fields 11–12)  
AC-4. Given points were earned at 1 point per 10 JOD, when AD changes the amount to 20 and saves with C-806, then existing ledger lines keep their points and only entries confirmed after saving earn 1 point per 20 JOD. (BR-196, A-109)  
AC-5. Given «عدد النقاط مقابل الدينار» is changed from 10 to 20, when a points payment is recorded after saving, then 1 JOD costs 20 points, and earlier points payments are unchanged. (BR-193, BR-196)  
AC-6. Given any loyalty setting is changed, when saved, then an audit line holds the old and new values with the user and time. (FSD 7.5)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] This story adds the «نقاط الولاء» section (fields 10 to 12) to SET-07 built in US-010, with the same save, C-806 and audit. Do not create customer_points_ledger here; US-083 creates it.
- [تعديل مراجعة] AC-4 tests earning (US-083) and AC-5 tests paying with points (US-084); both are built later. Here, test only that the values save and are read by one settings helper. Move AC-4 to US-083 and AC-5 to US-084.
- [تعديل مراجعة] AC-4 as written («only entries confirmed after saving earn 1 point per 20 JOD») does not match A-103 and A-109: booking points are recalculated on the whole booking total with the setting in force, and only a positive difference is added. When moved to US-083, test the FSD criterion instead: after changing 10 to 20, a 100 JOD payment confirmed on a new booking earns 5 points, and points earned before do not change.
- [تعديل مراجعة] Store «مبلغ نقطة الولاء» in fils (10 JOD = 10000) and show it with CMP-07 (10.000). E-003 for 0 or more than three decimals.
- [تعديل مراجعة] The prompt's checklist lists SET-07 fields 3 and 4 (commission, henna): those belong to US-010. Test only fields 10, 11 and 12 here.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-193** الاستبدال طريقة دفع «نقاط الولاء» في كل أنواع الحجز، بحد أدنى وقيمة من الإعدادات…
- **BR-196** إعدادات النقاط الثلاثة افتراضية تغيّرها المديرة، ولا تمس ما سبق

Workflow (Workflow Document v1.3): WF-43, WF-51  
Data (ERD v0.1 tables): settings, customer_points_ledger  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- The FSD text of E-008 does not state the allowed range (conflict C-25).
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-07 #1 «حفظ»: C-806, S-001, E-003, E-006, E-008, E-018
- [ ] SET-07 field 2 شعار النشاط: E-010, E-013
- [ ] SET-07 field 3 نسبة عمولة المناسبات: E-018
- [ ] SET-07 field 4 حد نسبة الحنة اليومي: E-003
- [ ] SET-07 field 5 نسبة الحنة: E-018
- [ ] SET-07 field 6 وقت الملخص الصباحي: E-006
- [ ] SET-07 field 7 وقت تذكير يوم المناسبة: E-006
- [ ] SET-07 field 8 مهلة تنبيهات الحجوزات القريبة بالساعات: E-008
- [ ] SET-07 field 10 مبلغ نقطة الولاء: E-003
- [ ] SET-07 field 11 أقل استبدال بالنقاط: E-008
- [ ] SET-07 field 12 عدد النقاط مقابل الدينار: E-008
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-109 | تغيير إعدادات النقاط لا يُنقص نقاطاً مكتسبة؛ إذا صار حساب الحجز بالإعداد الجديد أقل مما كُسب فلا يُضاف ولا يُخصم شيء إلا عند إلغاء دفعة. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-806 | تغيير نسب العمولة أو الحنة أو إعدادات نقاط الولاء يسري على ما يُحتسب بعد الحفظ فقط. متابعة؟ \[حفظ\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-006 | الوقت غير صحيح. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-018 | النسبة يجب أن تكون بين 0 و100. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-001 | تم الحفظ. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-08 | صباح يوم المناسبة (وقت SET-07) | عميل حجز المناسبة المؤكد | واتساب | «صباح الخير {اسم_العميل}، نذكّرك بمناسبتك اليوم الساعة {الوقت} في {المكان}. فريق دانيا بيبرس جاهز. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-09 | صباح يوم المناسبة (وقت SET-07) | كل فري لانسر معيّن | واتساب | «تذكير: اليوم الساعة {الوقت} مناسبة في {المكان} {رابط_الخريطة}. دورك: {الدور}. لون اللباس: {اللون}.» | — | BR-126 |
| N-12 | تأكيد انتهاء الحجز مع تشغيل SET-07 الحقل 9 | العميل (إن وُجد رقمه) | واتساب | «شكراً لاختيارك دانيا بيبرس. يسعدنا تقييمك لمناسبتك: {رابط_التقييم}» | WEB-09 | BR-130 |
| N-13 | يومياً في وقت الملخص (SET-07)، إذا كان للموظفة حجز اليوم أو ما يحتاج متابعة | كل موظفة نشطة وكل مديرة | واتساب + تطبيق | «صباح الخير {الاسم}، لديك اليوم {العدد} حجوزات و{عدد_المتابعة} تحتاج متابعة. التفاصيل: {رابط_يومي}» | DSH-02 لـ EM، DSH-01 لـ AD | BR-113 |
| N-19 | حجز مناسبة مؤكد يبدأ خلال مهلة التنبيه (48 ساعة) وليس فيه أي تعيين (فحص كل ساعة) | الموظفة المسؤولة وكل المديرات | تطبيق | «الحجز {رقم_الحجز} يبدأ بعد {الساعات} ساعة وليس فيه أي فري لانسر.» | BKG-07 | BR-045، BR-120 |
| N-20 | تعيين «غير مؤكد» في حجز يبدأ خلال المهلة | الموظفة المسؤولة | تطبيق | «{الاسم} ({الدور}) لم يُؤكَّد حضوره في الحجز {رقم_الحجز} يوم {التاريخ}.» | BKG-07 تبويب «الفريق» | BR-055، BR-120 |
| N-21 | مخزون خارجي «غير مؤكد» من المورد في حجز يبدأ خلال المهلة | الموظفة المسؤولة | تطبيق | «المورد {الاسم} لم يُؤشَّر تأكيده للحجز {رقم_الحجز} يوم {التاريخ}.» | BKG-07 | BR-162، BR-120 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-09 | التاريخ والوقت | تقويم ميلادي بأسماء الأشهر المستخدمة في الأردن (كانون الثاني… كانون الأول)، والأسبوع يبدأ السبت. التاريخ يُعرض dd/mm/yyyy مع اسم اليوم حيث يلزم. الوقت بنظام 12 ساعة (ص/م) بخطوات 15 دقيقة، مع إمكانية الكتابة المباشرة. كل الأوقات بتوقيت عمّان. الأخطاء: E-005 «التاريخ غير صحيح.»، E-006 «الوقت غير صحيح.»، E-007 «وقت النهاية يجب أن يكون بعد وقت البداية.»، E-016 «تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده.». إذا كان وقت النهاية أصغر من وقت البداية يسأل النظام C-004 «هل تنتهي المناسبة بعد منتصف الليل؟» \[نعم، في اليوم التالي\] \[تعديل الوقت\] \[ASSUMPTION A-22\] |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| settings | الإعدادات العامة والتقنية | key، value (القيم السرية مشفّرة)؛ منها points_earn_amount وpoints_min_redeem وpoints_per_jod | SET-06، SET-07، SET-11 |
| customer_points_ledger | دفتر نقاط الولاء (BR-195) | customer_id، booking_id، kind (earned، redeemed، returned_payment، deducted، returned_booking)، points (موجب أو سالب)، payment_id، transaction_id، earn_amount_fils وpoints_per_jod (لقطة الإعداد وقت الحركة)، note، created_by | customers، bookings، booking_payments |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Only actions #1, #2 of SET-07 belong to this story; the other action rows are omitted.)

#### SET-07 · الإعدادات العامة

**التعريف:** صفحة لـ SA وAD بإعدادات تشغيل النظام. الدخول من «الإعدادات ← الإعدادات العامة». كل تغيير يسري على ما يُنشأ أو يُحسب بعد الحفظ، ولا يغيّر ما سبق.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | اسم النشاط في المستندات · business_name | نص (100) | نعم | — | E-001، E-009 | دانيا بيبرس | — | SA، AD | ترويسة DOC والتقارير والموقع |
| 2 | شعار النشاط · logo | CMP-06 (صورة واحدة، PNG بخلفية شفافة مفضلة) | نعم | CMP-06 | E-001، E-010 إلى E-013 | الشعار المسلَّم | — | SA، AD | DOC-01، DOC-02، RPT، WEB |
| 3 | نسبة عمولة المناسبات · commission_rate | نسبة مئوية بخانتين عشريتين | نعم | 0 إلى 100 | E-001، E-018 | 2 | — | SA، AD | BR-150. تسري على الحجوزات المؤكدة بعد الحفظ |
| 4 | حد نسبة الحنة اليومي · henna_threshold | CMP-07 | نعم | أكبر من صفر | E-001، E-003 | 31 | — | SA، AD | BR-151: النسبة تُستحق إذا بلغ المجموع اليومي هذا الحد فأكثر |
| 5 | نسبة الحنة · henna_rate | نسبة مئوية | نعم | 0 إلى 100 | E-001، E-018 | 30 | — | SA، AD | BR-151 |
| 6 | وقت الملخص الصباحي · morning_summary_time | وقت (CMP-09) | نعم | — | E-001، E-006 | 08:00 | — | SA، AD | N-13 \[ASSUMPTION A-07\] |
| 7 | وقت تذكير يوم المناسبة · event_reminder_time | وقت | نعم | — | E-001، E-006 | 08:00 | — | SA، AD | N-08، N-09 (BR-126) |
| 8 | مهلة تنبيهات الحجوزات القريبة بالساعات · alert_hours | عدد صحيح | نعم | 1 إلى 168 | E-001، E-008 | 48 | — | SA، AD | N-19، N-20، N-21، وبطاقتا DSH-01 رقم 3 و4 |
| 9 | إرسال رابط التقييم تلقائياً · auto_review_link | مفتاح | نعم | — | — | مفعّل | — | SA، AD | N-12 (BR-130) |
| 10 | مبلغ نقطة الولاء · points_earn_amount | CMP-07 | نعم | أكبر من صفر | E-001، E-003 | 10 | — | SA، AD | BR-191، BR-196: نقطة لكل هذا المبلغ من الدفعات المؤهلة المؤكدة |
| 11 | أقل استبدال بالنقاط · points_min_redeem | عدد صحيح | نعم | 1 فأكثر | E-001، E-008 | 10 | — | SA، AD | BR-193، BR-196 |
| 12 | عدد النقاط مقابل الدينار · points_per_jod | عدد صحيح | نعم | 1 فأكثر | E-001، E-008 | 10 | — | SA، AD | BR-193، BR-196: قيمة النقطة = 1 ÷ هذا العدد د.أ |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل الصفحة | SA، AD | يوجد تغيير | يتحقق ويحفظ | C-806 إذا تغيّر الحقل 3 أو 4 أو 5 أو 10 أو 11 أو 12 | S-001 | E-001، E-003، E-006، E-008، E-009، E-018، E-905، E-900 | قيد سجل بالقيمتين |
| 2 | «إلغاء» | أسفل الصفحة | SA، AD | يوجد تغيير | يعيد القيم المحفوظة | C-001 | — | — | — |

**الحالات:** CMP-04. الحقول 10 إلى 12 في قسم «نقاط الولاء». **قواعد العمل:** BR-113، BR-126، BR-130، BR-150، BR-151، BR-196، A-07. **الإشعارات:** لا توجد. **سجل التدقيق:** كل حقل بالقيمتين.

**معايير القبول:** (1) بافتراض تغيير نسبة العمولة من 2 إلى 3 اليوم، عند تأكيد حجز غداً، فإن عمولته 3%، وتبقى عمولات الحجوزات المؤكدة قبل اليوم 2%. (2) بافتراض وقت الملخص 07:30، عند الساعة 07:30، فإن N-13 يُرسل. (3) بافتراض تغيير مبلغ نقطة الولاء من 10 إلى 20، عند تأكيد دفعة 100 على حجز جديد بعد الحفظ، فإن العميل يكسب 5 نقاط، ولا تتغير النقاط المكتسبة قبل الحفظ.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-07 «الإعدادات العامة»
  - Fields and filters: اسم النشاط في المستندات · شعار النشاط صورة واحدة PNG، بخلفية شفافة مفضلة · نسبة عمولة المناسبات · حد نسبة الحنة اليومي · نسبة الحنة · وقت الملخص الصباحي · وقت تذكير يوم المناسبة · مهلة تنبيهات الحجوزات القريبة بالساعات · إرسال رابط التقييم تلقائياً · مبلغ نقطة الولاء (نقطة لكل) · أقل استبدال بالنقاط · عدد النقاط مقابل الدينار
  - Buttons: × · حفظ · إلغاء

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

## US-015-a · Import master data from Excel (customers, freelancers, items, products)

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
US-015-a · Import master data from Excel (customers, freelancers, items, products)  
Epic: EP02 Settings and administration · Priority: Should · Execution order: 66 of 99  
As a manager (AD), I want to import customers, freelancers, items and products from Excel files, so that the business starts with its existing records instead of typing them again.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-008 Maintain branches and branch prices
- US-009 Maintain reference lists
- US-019 Create and edit customers
- US-021 Manage freelancers
- US-026 Manage items and their locations
- US-027 Manage ready products

### SCOPE
Functional requirements (FSD screen and action numbers): SET-08 (all actions)  
Out of scope: opening bookings (US-015-b)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given AD needs the file layout, when AD downloads the template of a kind, then the Excel template for that kind downloads. (SET-08 #1, BR-141)  
AC-2. Given a customers file of 100 rows with 3 duplicate phone numbers and 1 row with neither name nor phone, when AD uploads and checks it, then 96 rows show as valid and 4 rows appear in the errors table with their reasons. (SET-08, BR-101, BR-141)  
AC-3. Given a checked file with errors, when AD imports, then only the valid rows are imported, and the error rows can be downloaded with their reasons. (SET-08 #4, BR-141)  
AC-4. Given imported customers, when their files are opened, then each loyalty balance is 0. (A-108)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Split into three PRs: (1) the SET-08 wizard, upload checks (E-810, E-811, E-812), error table and error file, with customers; (2) freelancers; (3) items and products, with a price column per active branch, location, quantity and opening product cost (A-71: the average cost starts from it).
- [تعديل مراجعة] Offer only the four kinds built here (customers, freelancers, items, products). US-015-b adds «الحجوزات القادمة».
- [تعديل مراجعة] Raise the upload limits: PHP's default upload_max_filesize (2M) and post_max_size (8M) block a 10 MB file, so set them above 10 MB in php.ini on the Windows laptops and on the server, and set Livewire's temporary upload rule to 10 MB. Check the 10 MB and 5000-row limits yourself and show E-811.
- [تعديل مراجعة] Run the check and the import in a queued job with a progress bar (queue driver database; run queue:work locally), and warn before the browser tab is closed during the job. Use an Excel library that supports PHP 8.5; check before adding it.
- [تعديل مراجعة] Duplicates: normalise every phone with CMP-08 first. A row whose number already belongs to a customer, or repeats an earlier row in the same file, is skipped as «مكرر»; the first occurrence in the file is valid. Freelancers are matched on WhatsApp number (A-62). Write the AC-2 file so its 3 duplicates and 1 empty row give 96 valid rows.
- [تعديل مراجعة] Row-error texts missing from FSD §13 (gap log): use the prototype's temporary texts «مكرر», «التاريخ قبل اليوم», «عنصر غير موجود في الكتالوج: …», «مستخدمة غير موجودة» from lang/ar/messages.php under temporary keys, and list them in the PR for approval.
- [تعديل مراجعة] The template has the kind's columns on sheet 1 and instructions on sheet 2. The error file holds the wrong rows with a «سبب الخطأ» column. Each import writes an audit line with kind, file name, valid and skipped counts and user. The import asks C-807 and ends with S-807.
- [تعديل مراجعة] AC-4: the points balance on the customer file is shown only from US-085. Here, test that importing creates no customer_points_ledger or credit-ledger rows; move the screen check to US-085.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-101** منع تكرار العميل برقم الهاتف إن وُجد، والبحث بالاسم أو الرقم أثناء إنشاء الحجز
- **BR-141** الاستيراد من إكسل للبيانات الأساسية: العملاء، الفري لانسرز، الأغراض…
- **BR-180** استيراد البيانات الأولية من ملفات الإكسل الحالية

Workflow (Workflow Document v1.3): WF-44  
Data (ERD v0.1 tables): import_jobs, customers, freelancers, inventory_items, products  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-19 (Training and rollout): Train staff and the warehouse; vendor attends real events during rollout; load starting data (BR-180, BR-181)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-08 #2 «رفع الملف»: E-810, E-811, E-812
- [ ] SET-08 #4 «استيراد {العدد} صفاً سليماً»: C-807, S-807
- [ ] SET-08 field 2 الملف: E-810, E-811, E-812
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-108 | الحجوزات المستوردة بدفعة «رصيد افتتاحي» لا تكسب نقاطاً، والعملاء المستوردون يبدؤون برصيد صفر. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-807 | استيراد {العدد} صفاً سليماً من «{الملف}»؟ \[استيراد\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-810 | نوع الملف غير مدعوم. ارفع ملف xlsx. |
| E-811 | الملف أكبر من المسموح (10 ميغابايت أو 5000 صف). |
| E-812 | أعمدة الملف لا تطابق القالب. نزّل القالب واستخدمه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-807 | تم استيراد {العدد} صفاً وتخطي {المتخطى}. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| import_jobs | عمليات الاستيراد | type، file_name، ok_count، skipped_count، errors_file، user_id | SET-08 |
| customers | العملاء | name، phone (فريد إن وُجد)، whatsapp، area، source، notes | bookings، customer_credit_ledger، customer_points_ledger |
| freelancers | الفري لانسرز | name، whatsapp (فريد)، notes، is_active | freelancer_roles، booking_assignments |
| inventory_items | أغراض التأجير | name_ar، name_en، location (فرع أو warehouse)، quantity، notes، is_active، إعدادات الموقع | branch_prices، inventory_movements |
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-08 · استيراد البيانات

**التعريف:** صفحة بخطوات لـ SA وAD لاستيراد البيانات الأولية من ملفات الإكسل الحالية (BR-141، BR-180). الدخول من «الإعدادات ← استيراد البيانات».

**الخطوات:** (1) اختيار نوع البيانات: العملاء، الفري لانسرز، الأغراض، المنتجات، الحجوزات القادمة. (2) «تنزيل القالب» (ملف إكسل بأعمدة النوع وتعليمات في ورقة ثانية). (3) رفع الملف. (4) المعاينة والتحقق: عدد الصفوف السليمة، وجدول الأخطاء (رقم الصف، العمود، الرسالة). (5) الاستيراد وملخص النتيجة مع ملف أخطاء قابل للتنزيل.

**قواعد الاستيراد:**

- تُستورد الصفوف السليمة فقط، وتُتخطى ذات الأخطاء مع تقرير.

- العملاء والفري لانسرز: صف برقم موجود يُتخطى بسبب «مكرر» (BR-101، A-62).

- الأغراض والمنتجات: الاسم بالعربية والموقع والكمية والسعر لكل فرع؛ والمنتج بتكلفته الافتتاحية \[ASSUMPTION A-71\].

- الحجوزات القادمة: تُنشأ بحالة «مؤكد» ببنودها المطابقة بالاسم للكتالوج، ويُسجَّل ما دُفع منها دفعة واحدة من نوع «رصيد افتتاحي» مؤكدة خارج الصناديق فلا تدخل حركة اليوم؛ ولا تُرسل رسائل واتساب، وتُنشأ مهام المستودع والمستحقات كالمعتاد \[ASSUMPTION A-91\].

- الحد الأقصى 5000 صف و10 ميغابايت لكل ملف.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع البيانات · import_type | اختيار (5 أنواع) | نعم | — | E-001 | لا شيء | — | SA، AD | الخطوة 1 |
| 2 | الملف · file | رفع ملف xlsx | نعم | xlsx، حتى 10 ميغابايت و5000 صف، أعمدة القالب نفسها | E-001، E-810، E-811، E-812 | — | — | SA، AD | الخطوة 3 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «تنزيل القالب» | الخطوة 2 | SA، AD | اختير النوع | ينزّل القالب | — | — | E-900 | — |
| 2 | «رفع الملف» | الخطوة 3 | SA، AD | اختير النوع | يرفع الملف ويفحصه | — | — | E-810، E-811، E-812، E-900 | الانتقال إلى المعاينة |
| 3 | «تنزيل الأخطاء» | الخطوة 4 والخطوة 5 | SA، AD | يوجد خطأ | ينزّل ملفاً بالصفوف الخاطئة وعمود «سبب الخطأ» | — | — | E-900 | — |
| 4 | «استيراد {العدد} صفاً سليماً» | الخطوة 4 | SA، AD | يوجد صف سليم | يستورد | C-807 | S-807 | E-900 | السجلات الجديدة، وقيد سجل بعدد الصفوف والملف |
| 5 | «رجوع» و«البدء من جديد» | أسفل كل خطوة | SA، AD | دائماً | يعود خطوة أو إلى الخطوة 1 | C-001 بعد رفع ملف | — | — | — |

**الحالات:** CMP-04. أثناء الفحص والاستيراد شريط تقدم والصفحة لا تُغلق بالخطأ (تأكيد المتصفح). **قواعد العمل:** BR-141، BR-180، BR-101، A-62، A-71، A-91. **الإشعارات:** لا توجد. **سجل التدقيق:** كل استيراد: النوع، اسم الملف، عدد السليم والمتخطى، والمستخدمة.

**معايير القبول:** (1) بافتراض ملف عملاء فيه 100 صف منها 3 بأرقام مكررة وصف بلا اسم ولا رقم، عند الفحص، فإن 96 صفاً سليمة و4 في جدول الأخطاء. (2) بافتراض استيراد حجز قادم مدفوع منه 200، عند فتح FIN-04 ليوم الاستيراد، فإن الـ200 لا تظهر في حركة اليوم.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-08 «استيراد البيانات»
  - Fields and filters: نوع البيانات
  - Buttons: العملاء · الفري لانسرز · الأغراض · المنتجات · الحجوزات القادمة · التالي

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

## US-015-b · Import opening bookings with their paid amounts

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
US-015-b · Import opening bookings with their paid amounts  
Epic: EP02 Settings and administration · Priority: Should · Execution order: 67 of 99  
As a manager (AD), I want to import the bookings that already exist, with what each customer has paid, so that the system starts with the real calendar and balances.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-015-a Import master data from Excel (customers, freelancers, items, products)
- US-036 Confirm an event booking after the deposit
- US-035 Record a customer payment

### SCOPE
Functional requirements (FSD screen and action numbers): SET-08 (referenced, no actions)  
Out of scope: master data (US-015-a)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an imported upcoming booking with 200 JOD already paid, when FIN-04 is opened for the import day, then the 200 JOD is not in that day's movement. (SET-08, A-91)  
AC-2. Given imported bookings, when they are opened, then each is Confirmed with an opening-balance payment, and no WhatsApp message was sent for any of them. (A-91)  
AC-3. Given an opening-balance payment, when its entry is confirmed, then it earns no loyalty points. (A-108)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Add «الحجوزات القادمة» as the fifth kind on SET-08. FSD gives no column list for this template: get the team to agree the columns (booking type, event type, date, time, place, branch, customer phone and name, lines by catalogue name, final price, amount paid, responsible user) before you start.
- [تعديل مراجعة] AC-3: earning points is built in US-083 (order 94). Make «رصيد افتتاحي» its own payment type so US-083 can exclude it, and move AC-3 to US-083.
- [تعديل مراجعة] Do not count imported bookings for commission (prototype, gap log SET-08/A-91): mark them as imported and exclude them in the COM-01 calculation built in US-081.
- [تعديل مراجعة] Imported bookings send no WhatsApp message (A-91) but create warehouse tasks and payables as usual. Ask the team whether the in-app notice N-17 for new warehouse tasks fires on import; until answered, do not send it, and say so in the PR.
- [تعديل مراجعة] Rows with a date before today, a line not found in the catalogue, or an unknown responsible user are skipped with the temporary texts from US-015-a.
- [تعديل مراجعة] Create the bookings, the opening-balance payment and its revenue entry in one database transaction per row, so a failed row leaves nothing behind.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-141** الاستيراد من إكسل للبيانات الأساسية: العملاء، الفري لانسرز، الأغراض…
- **BR-180** استيراد البيانات الأولية من ملفات الإكسل الحالية

Workflow (Workflow Document v1.3): WF-44  
Data (ERD v0.1 tables): import_jobs, bookings, booking_payments, transactions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-19 (Training and rollout): Train staff and the warehouse; vendor attends real events during rollout; load starting data (BR-180, BR-181)

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-91 | الحجوزات المستوردة مؤكدة بدفعة «رصيد افتتاحي» خارج الصناديق ودون رسائل. |
| A-108 | الحجوزات المستوردة بدفعة «رصيد افتتاحي» لا تكسب نقاطاً، والعملاء المستوردون يبدؤون برصيد صفر. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-807 | استيراد {العدد} صفاً سليماً من «{الملف}»؟ \[استيراد\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-810 | نوع الملف غير مدعوم. ارفع ملف xlsx. |
| E-811 | الملف أكبر من المسموح (10 ميغابايت أو 5000 صف). |
| E-812 | أعمدة الملف لا تطابق القالب. نزّل القالب واستخدمه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-807 | تم استيراد {العدد} صفاً وتخطي {المتخطى}. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| import_jobs | عمليات الاستيراد | type، file_name، ok_count، skipped_count، errors_file، user_id | SET-08 |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Referenced: the actions of SET-08 belong to other stories; the specification is given for context.)

#### SET-08 · استيراد البيانات

**التعريف:** صفحة بخطوات لـ SA وAD لاستيراد البيانات الأولية من ملفات الإكسل الحالية (BR-141، BR-180). الدخول من «الإعدادات ← استيراد البيانات».

**الخطوات:** (1) اختيار نوع البيانات: العملاء، الفري لانسرز، الأغراض، المنتجات، الحجوزات القادمة. (2) «تنزيل القالب» (ملف إكسل بأعمدة النوع وتعليمات في ورقة ثانية). (3) رفع الملف. (4) المعاينة والتحقق: عدد الصفوف السليمة، وجدول الأخطاء (رقم الصف، العمود، الرسالة). (5) الاستيراد وملخص النتيجة مع ملف أخطاء قابل للتنزيل.

**قواعد الاستيراد:**

- تُستورد الصفوف السليمة فقط، وتُتخطى ذات الأخطاء مع تقرير.

- العملاء والفري لانسرز: صف برقم موجود يُتخطى بسبب «مكرر» (BR-101، A-62).

- الأغراض والمنتجات: الاسم بالعربية والموقع والكمية والسعر لكل فرع؛ والمنتج بتكلفته الافتتاحية \[ASSUMPTION A-71\].

- الحجوزات القادمة: تُنشأ بحالة «مؤكد» ببنودها المطابقة بالاسم للكتالوج، ويُسجَّل ما دُفع منها دفعة واحدة من نوع «رصيد افتتاحي» مؤكدة خارج الصناديق فلا تدخل حركة اليوم؛ ولا تُرسل رسائل واتساب، وتُنشأ مهام المستودع والمستحقات كالمعتاد \[ASSUMPTION A-91\].

- الحد الأقصى 5000 صف و10 ميغابايت لكل ملف.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | نوع البيانات · import_type | اختيار (5 أنواع) | نعم | — | E-001 | لا شيء | — | SA، AD | الخطوة 1 |
| 2 | الملف · file | رفع ملف xlsx | نعم | xlsx، حتى 10 ميغابايت و5000 صف، أعمدة القالب نفسها | E-001، E-810، E-811، E-812 | — | — | SA، AD | الخطوة 3 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «تنزيل القالب» | الخطوة 2 | SA، AD | اختير النوع | ينزّل القالب | — | — | E-900 | — |
| 2 | «رفع الملف» | الخطوة 3 | SA، AD | اختير النوع | يرفع الملف ويفحصه | — | — | E-810، E-811، E-812، E-900 | الانتقال إلى المعاينة |
| 3 | «تنزيل الأخطاء» | الخطوة 4 والخطوة 5 | SA، AD | يوجد خطأ | ينزّل ملفاً بالصفوف الخاطئة وعمود «سبب الخطأ» | — | — | E-900 | — |
| 4 | «استيراد {العدد} صفاً سليماً» | الخطوة 4 | SA، AD | يوجد صف سليم | يستورد | C-807 | S-807 | E-900 | السجلات الجديدة، وقيد سجل بعدد الصفوف والملف |
| 5 | «رجوع» و«البدء من جديد» | أسفل كل خطوة | SA، AD | دائماً | يعود خطوة أو إلى الخطوة 1 | C-001 بعد رفع ملف | — | — | — |

**الحالات:** CMP-04. أثناء الفحص والاستيراد شريط تقدم والصفحة لا تُغلق بالخطأ (تأكيد المتصفح). **قواعد العمل:** BR-141، BR-180، BR-101، A-62، A-71، A-91. **الإشعارات:** لا توجد. **سجل التدقيق:** كل استيراد: النوع، اسم الملف، عدد السليم والمتخطى، والمستخدمة.

**معايير القبول:** (1) بافتراض ملف عملاء فيه 100 صف منها 3 بأرقام مكررة وصف بلا اسم ولا رقم، عند الفحص، فإن 96 صفاً سليمة و4 في جدول الأخطاء. (2) بافتراض استيراد حجز قادم مدفوع منه 200، عند فتح FIN-04 ليوم الاستيراد، فإن الـ200 لا تظهر في حركة اليوم.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-08 «استيراد البيانات»
  - Fields and filters: نوع البيانات
  - Buttons: العملاء · الفري لانسرز · الأغراض · المنتجات · الحجوزات القادمة · التالي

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

## US-016 · Restore deleted records from the recycle bin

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
US-016 · Restore deleted records from the recycle bin  
Epic: EP02 Settings and administration · Priority: Should · Execution order: 68 of 99  
As a manager (AD), I want to restore records that were deleted to the recycle bin, so that a mistaken delete never loses data.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-019 Create and edit customers
- US-021 Manage freelancers
- US-023 Manage services
- US-026 Manage items and their locations

### SCOPE
Functional requirements (FSD screen and action numbers): SET-09 (all actions)  
Out of scope: audit log (US-017)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a deleted customer and a new customer created later with the same phone number, when AD restores the deleted one, then E-813 shows and nothing is restored. (SET-09, BR-006)  
AC-2. Given a draft booking deleted by staff, when AD restores it and confirms C-808, then it returns as Draft with all its data. (WF-60, WF-81)  
AC-3. Given a staff member (EM) is signed in, when they open the recycle bin link, then the no-permission state shows. (BR-006, §3)  
AC-4. Given records in the recycle bin, when days pass, then they stay there with no automatic expiry. (A-92)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] «حذفه» (who deleted) needs a deleted_by user on every soft-deleted row; Laravel's SoftDeletes does not record it. Read it from the delete line in audit_logs, or add deleted_by to the shared soft-delete trait; check that the earlier stories wrote it.
- [تعديل مراجعة] Build the list with one UNION ALL query over the soft-deleted tables (draft booking, customer, freelancer, supplier, item, product, service, kosha, package, reference-list item), with filters by type, period and who deleted, search by name or number, sort by delete time descending, and CMP-03 paging. Index deleted_at on each table.
- [تعديل مراجعة] E-813: check each type's own unique key before restoring: customer phone, freelancer WhatsApp number (A-62), names for catalogue and reference lists (with CMP-02 normalisation). Restore asks C-808 and shows S-808 with the name.
- [تعديل مراجعة] AC-2: deleting a draft is built in US-044-b (order 77, after this story). Test with a draft soft-deleted directly in the test; restore brings back the booking and the child rows deleted with it.
- [تعديل مراجعة] AC-4: do not use Laravel's Prunable on these models and schedule no cleanup; test with $this->travel(400)->days() that the record is still in the bin.
- [تعديل مراجعة] The empty state reads «سلة المحذوفات فارغة.». There is no permanent delete, no bulk action and no export. AC-3: also refuse WH.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-006** لا حذف نهائي من الواجهة: سلة محذوفات تستعيد منها المديرة، وسجل لكل إنشاء…

Workflow (Workflow Document v1.3): WF-45, WF-81  
Data (ERD v0.1 tables): all tables with deleted_at  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-09 #1 البحث والفلاتر والترقيم: E-016
- [ ] SET-09 #2 «استعادة»: C-808, S-808, E-813
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-92 | سلة المحذوفات بلا مدة انتهاء. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-808 | استعادة «{الاسم}»؟ \[استعادة\]\[تراجع\] |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-813 | لا يمكن الاستعادة: يوجد سجل حالي بالاسم أو الرقم نفسه ({القيمة}). |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-808 | تمت استعادة «{الاسم}». |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-09 · سلة المحذوفات

**التعريف:** صفحة لـ SA وAD بكل ما حُذف من الواجهة، مع الاستعادة (BR-006). لا حذف نهائي من الواجهة، والسلة تُحفظ دون مدة انتهاء \[ASSUMPTION A-92\].

**القائمة:** الأعمدة: النوع (حجز مسودة، عميل، فري لانسر، مورد، غرض، منتج، خدمة، كوشة، باقة، عنصر قائمة مرجعية)، الاسم أو الرقم، حذفه، وقت الحذف. الترتيب: وقت الحذف تنازلياً. الفلاتر: النوع، الفترة، من حذف. البحث: الاسم أو الرقم. إجراء الصف: «استعادة». لا إجراءات جماعية ولا تصدير. الترقيم CMP-03.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | البحث والفلاتر والترقيم | أعلى القائمة | SA، AD | دائماً | CMP-02، CMP-03 | — | — | E-016، E-900 | — |
| 2 | «استعادة» | الصف | SA، AD | دائماً | يعيد السجل لمكانه بحالته قبل الحذف | C-808 | S-808 | E-813، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغة: «سلة المحذوفات فارغة.». **قواعد العمل:** BR-006، A-92. استعادة سجل يتعارض مع سجل حالي (اسم أو رقم مكرر) تُرفض (E-813). **الإشعارات:** لا توجد. **سجل التدقيق:** الاستعادة.

**معايير القبول:** بافتراض حذف عميل ثم إنشاء عميل جديد بالرقم نفسه، عند استعادة المحذوف، فإن E-813 يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-09 «سلة المحذوفات»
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

## US-017 · Review the audit trail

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
US-017 · Review the audit trail  
Epic: EP02 Settings and administration · Priority: Should · Execution order: 69 of 99  
As a manager (AD), I want to review who changed what and when, so that every change to money, bookings and settings can be traced.  
Roles that use it: Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-004 Manage staff accounts and roles

### SCOPE
Functional requirements (FSD screen and action numbers): SET-10 (all actions)  
Out of scope: per-record «السجل» tabs (CMP-15) in each screen story

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a booking whose final price was changed from 500 to 450, when AD opens its audit line, then «السعر النهائي: 500 ← 450» shows with the user's name and the time. (SET-10, BR-006)  
AC-2. Given an audit line, when any user tries to change or delete it, then no action exists for that, and lines are kept at least two years. (A-93, NFR-11)  
AC-3. Given a staff member (EM) is signed in, when they open the audit log link, then the no-permission state shows. (BR-006, §3)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-2: make audit lines unchangeable in MySQL too: add a trigger on audit_logs that raises SIGNAL SQLSTATE '45000' on UPDATE and DELETE (or give the app's database user INSERT and SELECT only on that table). Add no prune job. Test that an update through the model fails.
- [تعديل مراجعة] Show the user column as the FSD says: «النظام» for scheduled jobs, «دعم بياناتي» for SA, «العميل عبر الرابط» for the public review page, otherwise the user's name.
- [تعديل مراجعة] The details panel shows every changed field with old and new value, and the device address and type. Check that audit_logs (EN-01f) stores IP address and user agent; add them if missing.
- [تعديل مراجعة] Default filter period is today; filters: user, action, record type; search on the reference; the reference opens the record's screen unless the record is deleted (E-904). Export uses CMP-11 and is the only action this screen writes to the audit log.
- [تعديل مراجعة] Index audit_logs on created_at, user_id and (auditable_type, auditable_id), and store changes in a MySQL JSON column, so the list stays under 1 s with two years of lines (NFR-01, NFR-02).
- [تعديل مراجعة] AC-3: also refuse WH, and refuse direct requests to the export route.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-006** لا حذف نهائي من الواجهة: سلة محذوفات تستعيد منها المديرة، وسجل لكل إنشاء…

Workflow (Workflow Document v1.3): WF-45  
Data (ERD v0.1 tables): audit_logs  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] SET-10 #1 البحث والفلاتر والترقيم: E-016, E-760
- [ ] SET-10 #4 «تصدير»: S-003, E-019, E-020
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-93 | سجل التدقيق يُحفظ سنتين على الأقل. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-760 | الفترة أطول من سنة. اختر فترة أقصر. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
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
| audit_logs | سجل التدقيق | actor_type، user_id، action، entity_type، entity_id، changes (القديم والجديد)، ip، device | كل الكيانات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### SET-10 · سجل التدقيق

**التعريف:** صفحة للقراءة لـ SA وAD بكل إنشاء وتعديل وحذف واستعادة وتأكيد وإلغاء وطباعة وتصدير وتسجيل دخول (BR-006). لا يعدّله أحد ولا يُحذف منه شيء.

**القائمة:** الأعمدة: الوقت، المستخدم (أو «النظام» للمهام المجدولة، أو «دعم بياناتي» لـ SA، أو «العميل عبر الرابط»)، الإجراء، نوع السجل، المرجع (رقم الحجز أو الاسم، رابط)، ملخص التغيير. الترتيب: الوقت تنازلياً. الفلاتر: الفترة (الافتراضي اليوم)، المستخدم، الإجراء، نوع السجل. البحث: المرجع. النقر على صف يفتح لوحة بالتفاصيل: كل حقل تغيّر بقيمته القديمة والجديدة، وعنوان الجهاز ونوعه. الترقيم CMP-03. التصدير CMP-11.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | البحث والفلاتر والترقيم | أعلى القائمة | SA، AD | دائماً | CMP-02، CMP-03 | — | — | E-016، E-760، E-900 | — |
| 2 | النقر على صف | القائمة | SA، AD | دائماً | يفتح لوحة التفاصيل | — | — | E-904 | — |
| 3 | المرجع | الصف واللوحة | SA، AD | السجل غير محذوف | يفتح شاشة السجل | — | — | E-904 | تنقّل |
| 4 | «تصدير» | أعلى القائمة | SA، AD | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | قيد سجل |
| 5 | «×» | اللوحة | SA، AD | دائماً | يغلق اللوحة | — | — | — | — |

**الحالات:** CMP-04. فارغة: «لا توجد سجلات في هذه الفترة.». **قواعد العمل:** BR-006. القيود تُحفظ سنتين على الأقل \[ASSUMPTION A-93\]. **الإشعارات:** لا توجد. **سجل التدقيق:** التصدير فقط.

**معايير القبول:** بافتراض تعديل سعر حجز من 500 إلى 450، عند فتح قيده، فإن «السعر النهائي: 500 ← 450» يظهر مع اسم المستخدمة والوقت.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- SET-10 «سجل التدقيق»
  - Table columns: الوقت ▼ · المستخدم · الإجراء · نوع السجل · المرجع · ملخص التغيير
  - Buttons: تصدير · مسح · فلترة · ×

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
