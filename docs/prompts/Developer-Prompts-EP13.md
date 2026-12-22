# Developer prompts — EP13 · Public website

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP13 - Public website" (14 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 57 | US-071 Browse the public home page and catalogue | Must | US-018, US-023, US-024, US-025, US-026, US-027 |
| 58 | US-072 View item details and request by WhatsApp | Must | US-071, US-012 |
| 59 | US-074 Find branches and contact the branch | Must | US-008, US-018 |
| 60 | US-075 Switch site language and see the not-found page | Must | US-071 |
| 88 | US-073 Browse the gallery | Should | US-018 |

---

## US-071 · Browse the public home page and catalogue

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
US-071 · Browse the public home page and catalogue  
Epic: EP13 Public website · Priority: Must · Execution order: 57 of 99  
As a website visitor (VIS), I want to browse the home page and the services, packages, koshas and products pages in Arabic or English, so that I can see what Dania Baibars offers before I contact them.

### ALREADY BUILT (prerequisites)
- US-018 Maintain website content and visibility
- US-023 Manage services
- US-024 Manage koshas and their option groups
- US-025 Manage packages
- US-026 Manage items and their locations
- US-027 Manage ready products

### SCOPE
Functional requirements (FSD screen and action numbers): WEB-01 (all actions); WEB-02 (all actions); WEB-03 (all actions); WEB-04 (all actions); WEB-05 (all actions)  
Out of scope: item page (US-072)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 6 services visible on the website, when the home page opens, then the services section shows 4 cards and «عرض الكل». (WEB-01, BR-170)  
AC-2. Given no package is visible, when the home page opens, then the packages section is not shown. (WEB-01, BR-170)  
AC-3. Given a visible package with display mode «ابتداءً من» and a display price of 350, when WEB-03 opens, then its card shows «ابتداءً من 350 د.أ». (WEB-02, BR-171)  
AC-4. Given an element with display mode «إخفاء», when its card shows, then no price is shown. (BR-171)  
AC-5. Given any website page, when the visitor switches to English, then the same page shows in English, and texts with no English version show in Arabic. (WF-104, A-94)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] This is the first website story, so build the shared website frame here. It follows the common rules of FSD 6.16, which are not in the prompt. (1) Every URL carries the language: /ar/… (default, RTL) and /en/… (LTR). The language button opens the same page in the other language, and an empty English field shows its Arabic text (A-94). (2) Header: logo (to WEB-01), menu (الرئيسية، الخدمات، الباقات، الكوشات والديكور، المنتجات، المعرض، الفروع وتواصل معنا), language button; «☰» menu on a phone. (3) Footer: branches with numbers and WhatsApp buttons, social links (SET-12), «© دانيا بيبرس {السنة}». (4) The unified item card: first photo, name, price by display mode; tapping it opens WEB-06.
- [تعديل مراجعة] Price display (FSD 6.16, A-73) uses the item's «السعر المعروض»: «السعر» → «{السعر} د.أ»; «ابتداءً من» → «ابتداءً من {السعر} د.أ»; «إخفاء» → «اسألنا عن السعر», which opens WhatsApp. The ready WhatsApp message is «مرحباً، أود الاستفسار عن: {اسم العنصر} — {رابط الصفحة}» on item pages and «مرحباً، أود الاستفسار عن خدماتكم.» elsewhere, in the page's language. It is a wa.me link, not a SET-05 template and not the US-090 service.
- [تعديل مراجعة] An item shows only when it is active and «يظهر على الموقع» is on. A package card also shows «تشمل {العدد} عناصر». A made-to-order product card shows «يُجهَّز خلال {الأيام} أيام». List pages: 2 columns on a phone, 4 on a computer, catalogue order then name, «عرض المزيد» every 24, no search and no filters (A-95). Empty list: W-880 with a WhatsApp button. A home-page section with no items is hidden entirely.
- [تعديل مراجعة] Links to pages built later open the «قيد البناء» placeholder: item page WEB-06 (US-072), gallery WEB-07 and «المعرض الكامل» (US-073), branches WEB-08 (US-074).
- [تعديل مراجعة] English texts: the FSD gives the fixed website texts in Arabic only. Put every website text in lang/ar and lang/en. Use the prototype's English for now, and list the English texts in the PR as not yet approved.
- [تعديل مراجعة] Render website pages with Blade on the server (Alpine only for the hero slider, which changes every 5 seconds, and the menus), so that NFR-03 and NFR-17 can be met. Also build NFR-17: a title and description per page from SET-12 and the item, Open Graph tags, hreflang ar/en, and sitemap.xml with the visible items. Test the tags and sitemap with Pest. The Lighthouse score of 80 or more and first view within 2.5 s (NFR-03) are manual QA. Load images lazily in sizes suitable for a phone.
- [تعديل مراجعة] UC-06 (V16 sections) and UC-05 (WEB-04 shows koshas only): follow the team's decision in PROJECT CONTEXT. Until it is written, build only what the FSD lists, and WEB-04 shows koshas only.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…
- **BR-171** إظهار السعر لكل عنصر: السعر، أو «ابتداءً من»، أو إخفاء
- **BR-174** الموقع جذاب وعملي ولافت. النسخة الأولى تحقق المتطلبات الأساسية أعلاه،…

Workflow (Workflow Document v1.3): WF-48, WF-05  
Data (ERD v0.1 tables): website_content, services, koshas, packages, products, price_entries, media  
Non-functional constraints (FSD §12):
- NFR-03 (Performance): Public pages: first view in 2.5 s on mobile; Lighthouse performance score 80 or higher
- NFR-05 (Availability): System and website available 99.5% monthly; scheduled maintenance 02:00 to 05:00
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-17 (Search engine): Page titles and descriptions per page; sitemap.xml; Open Graph tags; hreflang for both languages

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-05: The website page «Koshas and decor» (WEB-04) shows koshas only. Decor items are rental items with no website switch in INV-02.
- UC-06: Five V16 landing-page sections are not in the FSD: henna studio, decor colour tones, enquiry form, services strip with decor ideas, package details and add-ons. None is built.

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-94 | الحقل الإنجليزي الفارغ على الموقع يظهر بنصه العربي. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| W-880 | لا توجد عناصر للعرض حالياً. تواصل معنا عبر واتساب. / Nothing to show right now. Contact us on WhatsApp. |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WEB-01 · الرئيسية

**التعريف:** صفحة موقع لـ VIS. الغرض: تعريف سريع وجذاب بالنشاط والوصول للطلب بأقل نقرات. الخروج إلى كل صفحات الموقع وواتساب.

**التخطيط:** (1) واجهة بصور متحركة من SET-12 مع العنوان والعنوان الفرعي وزر الدعوة «اطلب عبر واتساب». (2) «عناصر مميزة» (حتى 8 من SET-12). (3) أربعة أقسام: الخدمات، الباقات، الكوشات والديكور، المنتجات؛ لكل قسم حتى 4 بطاقات وزر «عرض الكل». (4) شريط من 6 صور من المعرض مع «المعرض الكامل». (5) «من نحن» مختصر. (6) بطاقات الفروع.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | عناصر القائمة والشعار وزر اللغة | الترويسة | VIS | دائماً | تنقّل حسب القواعد المشتركة | — | — | — | تنقّل |
| 2 | «اطلب عبر واتساب» | الواجهة | VIS | يوجد فرع نشط | يفتح واتساب برقم الفرع الافتراضي (SET-12) والرسالة العامة | — | — | — | خروج إلى واتساب |
| 3 | أسهم الصور ونقاطها | الواجهة | VIS | أكثر من صورة | تبديل الصورة (وتتبدل تلقائياً كل 5 ثوانٍ) | — | — | — | — |
| 4 | بطاقة عنصر | الأقسام | VIS | دائماً | يفتح WEB-06 | — | — | — | تنقّل |
| 5 | «عرض الكل» | أسفل كل قسم | VIS | للقسم عنصر واحد على الأقل | يفتح WEB-02 أو WEB-03 أو WEB-04 أو WEB-05 | — | — | — | تنقّل |
| 6 | «المعرض الكامل» | شريط المعرض | VIS | توجد صور | يفتح WEB-07 | — | — | — | تنقّل |
| 7 | «اتصال» و«واتساب» و«الموقع على الخريطة» | بطاقة كل فرع | VIS | القيمة موجودة | tel: أو واتساب الفرع أو رابط الخريطة في نافذة جديدة | — | — | — | خروج |

**الحالات:** القسم الذي لا عناصر له يختفي كاملاً. التحميل: هياكل رمادية. خطأ الخادم: صفحة «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» (E-900). **قواعد العمل:** BR-170، BR-171، BR-172، BR-174. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد.

**معايير القبول:** (1) بافتراض 6 خدمات ظاهرة، عند فتح الرئيسية، فإن قسم الخدمات يعرض 4 بطاقات وزر «عرض الكل». (2) بافتراض لا باقات ظاهرة، عند فتح الرئيسية، فإن قسم الباقات لا يظهر.

#### WEB-02 · الخدمات، WEB-03 · الباقات، WEB-04 · الكوشات والديكور، WEB-05 · المنتجات

**التعريف:** أربع صفحات قوائم لـ VIS بالبنية نفسها، كل واحدة لنوع: الخدمات (CAT-01)، الباقات (CAT-05)، الكوشات (CAT-03)، المنتجات (INV-03). الغرض: تصفح العناصر الظاهرة على الموقع.

**القائمة:** عنوان الصفحة ووصف قصير (SET-12)، ثم شبكة بطاقات (عمودان على الهاتف، 4 على الحاسوب)، الترتيب حسب ترتيب الكتالوج ثم الاسم. لا فلاتر ولا بحث في النسخة الأولى \[ASSUMPTION A-95\]. الترقيم: «عرض المزيد» كل 24 عنصراً. بطاقة الباقة تعرض أيضاً «تشمل {العدد} عناصر»؛ وبطاقة المنتج حسب الطلب تعرض «يُجهَّز خلال {الأيام} أيام» (A-72).

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | عناصر الترويسة | الترويسة | VIS | دائماً | مثل WEB-01 الزر 1 | — | — | — | تنقّل |
| 2 | بطاقة عنصر | الشبكة | VIS | دائماً | يفتح WEB-06 | — | — | — | تنقّل |
| 3 | «عرض المزيد» | أسفل الشبكة | VIS | توجد عناصر أخرى | يحمّل 24 عنصراً إضافياً | — | — | E-900 | — |
| 4 | «اطلب عبر واتساب» العائم | أسفل الشاشة على الهاتف | VIS | يوجد فرع نشط | مثل WEB-01 الزر 2 | — | — | — | خروج |

**الحالات:** فارغة: «لا توجد عناصر للعرض حالياً. تواصل معنا عبر واتساب.» (W-880) مع زر واتساب. التحميل والخطأ: مثل WEB-01. **قواعد العمل:** BR-170، BR-171، A-95. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد.

**معايير القبول:** بافتراض باقة مفعّل لها «يظهر على الموقع» وطريقة العرض «ابتداءً من» والسعر المعروض 350، عند فتح WEB-03، فإن بطاقتها تعرض «ابتداءً من 350 د.أ».

#### WEB-03

(No section of its own in the FSD: it follows the WEB-02 specification, which is included in this prompt.)

#### WEB-04

(No section of its own in the FSD: it follows the WEB-02 specification, which is included in this prompt.)

#### WEB-05

(No section of its own in the FSD: it follows the WEB-02 specification, which is included in this prompt.)

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WEB-01 «كل مُناسبة تستحق حِكاية»
  - Buttons: English · اطلب عبر واتساب · ‹ · 1 · 2 · 3 · › · عرض الكل · البكج الفضي · عرض التفاصيل والصور ← · البكج الذهبي · البكج الماسي · المعرض الكامل · اتصال · واتساب · الموقع على الخريطة · لوحة المراجعة
- WEB-02 «الخدمات (الموقع)»
  - Buttons: English · لوحة المراجعة
- WEB-03 «الباقات (الموقع)»
  - Buttons: English · البكج الفضي · عرض التفاصيل والصور ← · البكج الذهبي · البكج الماسي · لوحة المراجعة
- WEB-04 «الكوشات والديكور (الموقع)»
  - Buttons: English · لوحة المراجعة
- WEB-05 «المنتجات (الموقع)»
  - Buttons: English · لوحة المراجعة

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

## US-072 · View item details and request by WhatsApp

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
US-072 · View item details and request by WhatsApp  
Epic: EP13 Public website · Priority: Must · Execution order: 58 of 99  
As a website visitor (VIS), I want to open an item, choose a branch and order it through WhatsApp, so that I reach the branch with a ready message instead of typing one.

### ALREADY BUILT (prerequisites)
- US-071 Browse the public home page and catalogue
- US-012 Maintain WhatsApp message templates

### SCOPE
Functional requirements (FSD screen and action numbers): WEB-06 (all actions)  
Out of scope: browsing pages (US-071)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given «فرع المول» chosen on a kosha page, when the visitor taps «اطلب عبر واتساب», then a chat opens with the Mall branch WhatsApp number, holding the kosha's name and link. (WEB-06, BR-172)  
AC-2. Given an item whose «يظهر على الموقع» was switched off, when its old link is opened, then WEB-10 shows. (WEB-06, BR-170)  
AC-3. Given the website, when the visitor uses it, then there is no booking or payment on the site. (BR-172, A-95)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-2 needs WEB-10, which is built in US-075 (build order 60, after this story). Build US-075 before US-072. If you cannot, return abort(404) here, test the 404 status only, and let US-075 add the page.
- [تعديل مراجعة] The dependency on US-012 is not needed. The ready message is the fixed FSD 6.16 text sent through a wa.me link, not a SET-05 template. Do not send it through the US-090 service.
- [تعديل مراجعة] Branch choice: show the branch buttons only when there is more than one active branch. The default is the SET-12 branch. The chosen branch's WhatsApp number builds the wa.me link. URL-encode the message, which holds the item's name and its /ar or /en link. In the AC-1 test, check the generated href.
- [تعديل مراجعة] Also build: the photo gallery with swipe and zoom; type-specific blocks («تشمل» with contents and quantities and no prices; «خيارات متاحة» for koshas; «مدة التجهيز» for made-to-order products); «نسخ الرابط» → S-880; up to 4 similar items of the same type; the breadcrumb; the floating WhatsApp button on a phone. A missing, hidden or inactive item shows WEB-10 with HTTP 404.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…
- **BR-171** إظهار السعر لكل عنصر: السعر، أو «ابتداءً من»، أو إخفاء
- **BR-172** «اطلب عبر واتساب» يفتح محادثة الفرع برسالة جاهزة، دون حجز أو دفع عبر الموقع

Workflow (Workflow Document v1.3): WF-48, WF-05  
Data (ERD v0.1 tables): branches, services, koshas, packages, products  
Non-functional constraints (FSD §12):
- NFR-03 (Performance): Public pages: first view in 2.5 s on mobile; Lighthouse performance score 80 or higher
- NFR-10 (Privacy): Contract and organisation report show no costs (BR-071); internal photos not public (§7.2)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-17 (Search engine): Page titles and descriptions per page; sitemap.xml; Open Graph tags; hreflang for both languages

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-06: Five V16 landing-page sections are not in the FSD: henna studio, decor colour tones, enquiry form, services strip with decor ideas, package details and add-ons. None is built.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] WEB-06 #6 «نسخ الرابط»: S-880
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-95 | النسخة الأولى من الموقع بلا بحث ولا فلاتر ولا نموذج تواصل؛ التواصل عبر واتساب. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| S-880 | تم نسخ الرابط. / Link copied. |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| branches | الفروع وصناديقها | name_ar، name_en، address_ar، address_en، phone، whatsapp، map_url، hours_ar، hours_en، sort، is_active | الأسعار والحركات والحجوزات |
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WEB-06 · صفحة العنصر و«اطلب عبر واتساب»

**التعريف:** صفحة موقع لـ VIS لأي عنصر ظاهر. الدخول من بطاقات WEB-01 إلى WEB-05. الخروج إلى واتساب الفرع أو صفحة القائمة.

**التخطيط:** (1) معرض صور العنصر (سحب على الهاتف، تكبير بالنقر). (2) الاسم، السعر حسب العرض. (3) الوصف. (4) حسب النوع: الباقة «تشمل» بقائمة محتواها وكمياتها دون أسعار؛ الكوشة «خيارات متاحة» بمجموعاتها وخياراتها للعلم؛ المنتج حسب الطلب «مدة التجهيز {الأيام} أيام». (5) اختيار الفرع (يظهر فقط إن وُجد أكثر من فرع نشط؛ الافتراضي فرع SET-12). (6) زر «اطلب عبر واتساب» كبير. (7) «عناصر مشابهة» حتى 4 من النوع نفسه.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع · branch | أزرار اختيار بأسماء الفروع | نعم عند وجود أكثر من فرع | فرع نشط | — | فرع SET-12 | SET-03 | VIS | يحدد رقم واتساب المحادثة |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الصور المصغرة والأسهم | المعرض | VIS | أكثر من صورة | تبديل الصورة | — | — | — | — |
| 2 | النقر على الصورة الكبيرة و«×» | المعرض | VIS | دائماً | فتح وإغلاق العرض المكبّر | — | — | — | — |
| 3 | أزرار الفروع | فوق زر الطلب | VIS | أكثر من فرع | تحديد الفرع | — | — | — | — |
| 4 | «اطلب عبر واتساب» | تحت الوصف، وعائم أسفل الشاشة على الهاتف | VIS | يوجد فرع نشط | يفتح wa.me برقم الفرع المحدد والرسالة الجاهزة باسم العنصر ورابطه | — | — | — | خروج إلى واتساب |
| 5 | «اسألنا عن السعر» | مكان السعر | VIS | طريقة العرض «إخفاء» | مثل الزر 4 | — | — | — | خروج |
| 6 | «نسخ الرابط» | بجانب الاسم | VIS | دائماً | ينسخ رابط الصفحة | — | S-880 | — | — |
| 7 | بطاقة عنصر مشابه | أسفل الصفحة | VIS | يوجد | يفتح WEB-06 له | — | — | — | تنقّل |
| 8 | مسار التنقل (الرئيسية › القسم) | أعلى الصفحة | VIS | دائماً | ينقل إلى الصفحة | — | — | — | تنقّل |

**الحالات:** عنصر غير موجود أو مخفي أو معطّل: WEB-10. التحميل والخطأ: مثل WEB-01. **قواعد العمل:** BR-171، BR-172، A-73، A-94. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد.

**معايير القبول:** (1) بافتراض اختيار «فرع المول» على صفحة كوشة، عند «اطلب عبر واتساب»، فإن محادثة رقم واتساب فرع المول تُفتح وفيها اسم الكوشة ورابطها. (2) بافتراض عنصر أُطفئ له «يظهر على الموقع»، عند فتح رابطه القديم، فإن WEB-10 يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WEB-06 «زفة نسائية»
  - Fields and filters: الفرع
  - Buttons: English · تكبير · نسخ الرابط · فرع السوق · فرع المول · اطلب عبر واتساب · لوحة المراجعة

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

## US-074 · Find branches and contact the branch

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
US-074 · Find branches and contact the branch  
Epic: EP13 Public website · Priority: Must · Execution order: 59 of 99  
As a website visitor (VIS), I want to find the branches with address, hours, map and WhatsApp, so that I can visit or contact the nearest branch.

### ALREADY BUILT (prerequisites)
- US-008 Maintain branches and branch prices
- US-018 Maintain website content and visibility

### SCOPE
Functional requirements (FSD screen and action numbers): WEB-08 (all actions)  
Out of scope: branch maintenance (US-008)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a branch with no map link, when the page opens, then «الموقع على الخريطة» is not shown for that branch. (WEB-08, BR-170)  
AC-2. Given an inactive branch in SET-03, when the page opens, then it has no card; only active branches are shown. (WEB-08, BR-170)  
AC-3. Given a branch with no phone, when its card shows, then «اتصال» is not shown. (WEB-08 #1)  
AC-4. Given the page, when the visitor looks for a contact form, then there is none; contact is by phone, WhatsApp or the social links. (WEB-08, A-95)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Show only active branches (SET-03), each with name, address, hours (hours_ar or hours_en by language), phone, WhatsApp and map link, then the social links from SET-12. Hide «اتصال», «الموقع على الخريطة» and each social icon when its value is empty. The map opens in a new window (rel="noopener").
- [تعديل مراجعة] «واتساب» uses the general ready message «مرحباً، أود الاستفسار عن خدماتكم.» in the page's language (FSD 6.16). There is no contact form (A-95).
- [تعديل مراجعة] Replace the WEB-08 placeholder left by US-071 in the header and on the home-page branch cards.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…
- **BR-172** «اطلب عبر واتساب» يفتح محادثة الفرع برسالة جاهزة، دون حجز أو دفع عبر الموقع

Workflow (Workflow Document v1.3): WF-48  
Data (ERD v0.1 tables): branches  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-17 (Search engine): Page titles and descriptions per page; sitemap.xml; Open Graph tags; hreflang for both languages

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-95 | النسخة الأولى من الموقع بلا بحث ولا فلاتر ولا نموذج تواصل؛ التواصل عبر واتساب. |

### MESSAGES (FSD §13 — show these texts exactly)
- None.

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| branches | الفروع وصناديقها | name_ar، name_en، address_ar، address_en، phone، whatsapp، map_url، hours_ar، hours_en، sort، is_active | الأسعار والحركات والحجوزات |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WEB-08 · الفروع وتواصل معنا

**التعريف:** صفحة موقع لـ VIS ببطاقة لكل فرع نشط من SET-03: الاسم، العنوان، ساعات العمل، الهاتف، واتساب، رابط الخريطة؛ ثم روابط حسابات التواصل (SET-12). لا نموذج تواصل \[ASSUMPTION A-95\].

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «اتصال» | بطاقة الفرع | VIS | يوجد هاتف | tel: | — | — | — | خروج |
| 2 | «واتساب» | بطاقة الفرع | VIS | دائماً | واتساب الفرع بالرسالة العامة | — | — | — | خروج |
| 3 | «الموقع على الخريطة» | بطاقة الفرع | VIS | يوجد رابط | يفتح الرابط في نافذة جديدة | — | — | — | خروج |
| 4 | أيقونات التواصل الاجتماعي | أسفل الصفحة | VIS | يوجد رابط | تفتح الحساب في نافذة جديدة | — | — | — | خروج |

**الحالات:** مثل WEB-01. **قواعد العمل:** BR-170، BR-172. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد. **معايير القبول:** بافتراض فرع بلا رابط خريطة، عند فتح الصفحة، فإن زر «الموقع على الخريطة» لا يظهر لذلك الفرع.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WEB-08 «الفروع وتواصل معنا (الموقع)»
  - Buttons: English · اتصال · واتساب · الموقع على الخريطة · إنستغرام · فيسبوك · لوحة المراجعة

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

## US-075 · Switch site language and see the not-found page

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
US-075 · Switch site language and see the not-found page  
Epic: EP13 Public website · Priority: Must · Execution order: 60 of 99  
As a website visitor (VIS), I want to get a clear page when a link is wrong or an item is hidden, so that I never hit a dead end.

### ALREADY BUILT (prerequisites)
- US-071 Browse the public home page and catalogue

### SCOPE
Functional requirements (FSD screen and action numbers): WEB-10 (all actions)  
Out of scope: content editing (US-018)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given the link /ar/xyz, when it is opened, then WEB-10 shows in Arabic with «الصفحة غير موجودة.» and the server returns HTTP 404. (WEB-10, BR-170)  
AC-2. Given WEB-10, when the visitor taps «العودة إلى الرئيسية» or «تواصل عبر واتساب», then WEB-01 opens, or a WhatsApp chat as on WEB-01. (WEB-10)  
AC-3. Given the link /en/xyz, when it is opened, then WEB-10 shows in English with «Page not found.». (WEB-10, BR-170)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Language switching and the /ar and /en URLs are already built in US-071 (AC-5 there). This story only adds WEB-10; do not rebuild switching.
- [تعديل مراجعة] Route every unknown /ar/… and /en/… URL, and every missing, hidden or inactive item, to WEB-10 with HTTP 404. Use the website layout in the URL's language. «العودة إلى الرئيسية» opens WEB-01 in the same language. «تواصل عبر واتساب» uses the SET-12 default branch and the general message. Add noindex to this page.
- [تعديل مراجعة] If US-072 used a plain abort(404), replace it with this page now.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…

Workflow (Workflow Document v1.3): WF-48, WF-104  
Data (ERD v0.1 tables): website_content  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)
- NFR-17 (Search engine): Page titles and descriptions per page; sitemap.xml; Open Graph tags; hreflang for both languages

### MESSAGES (FSD §13 — show these texts exactly)
- None.

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WEB-10 · الصفحة غير موجودة

**التعريف:** صفحة موقع لـ VIS وCUS لأي رابط غير موجود أو عنصر مخفي. المحتوى: «الصفحة غير موجودة.» / «Page not found.» وزرّان: «العودة إلى الرئيسية» (WEB-01) و«تواصل عبر واتساب» (مثل WEB-01 الزر 2). تُرجع رمز 404 لمحركات البحث. **قواعد العمل:** BR-170. **معايير القبول:** بافتراض رابط /ar/xyz، عند فتحه، فإن WEB-10 يظهر بالعربية.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WEB-10 «الصفحة غير موجودة.»
  - Buttons: English · العودة إلى الرئيسية · تواصل عبر واتساب · لوحة المراجعة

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

## US-073 · Browse the gallery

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
US-073 · Browse the gallery  
Epic: EP13 Public website · Priority: Should · Execution order: 88 of 99  
As a website visitor (VIS), I want to browse the photo gallery by category, so that I see real examples of past events.

### ALREADY BUILT (prerequisites)
- US-018 Maintain website content and visibility

### SCOPE
Functional requirements (FSD screen and action numbers): WEB-07 (all actions)  
Out of scope: gallery management (US-018)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 10 photos of which 3 are «كوشات», when the visitor chooses the tab «كوشات», then only those 3 show. (WEB-07, BR-170)  
AC-2. Given a category with no photos, when the page opens, then its tab is not shown. (WEB-07)  
AC-3. Given a photo, when the visitor taps it, then an enlarged view opens with its short caption and arrows to the previous and next photo. (WEB-07)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Categories in this order: الكل، أعراس، حنة، كوشات، أخرى. Hide any empty category (except «الكل»). «عرض المزيد» loads 24 more photos. With no photos at all, show W-880. Captions use caption_ar or caption_en by language, with the Arabic text when the English one is empty (A-94).
- [تعديل مراجعة] The enlarged view has the caption, previous and next arrows, «×», and swipe on a phone. AC-3 is a browser test; swipe is manual QA.
- [تعديل مراجعة] Replace the WEB-07 placeholder left by US-071 (header menu, gallery strip and «المعرض الكامل»).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…

Workflow (Workflow Document v1.3): WF-48  
Data (ERD v0.1 tables): gallery_images, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| W-880 | لا توجد عناصر للعرض حالياً. تواصل معنا عبر واتساب. / Nothing to show right now. Contact us on WhatsApp. |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WEB-07 · المعرض

**التعريف:** صفحة موقع لـ VIS بصور المعرض من SET-12. **التخطيط:** تبويبات التصنيف (الكل، أعراس، حنة، كوشات، أخرى؛ يختفي التصنيف الفارغ)، ثم شبكة صور، والنقر يفتح عرضاً مكبّراً بالوصف القصير وأسهم التنقل.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | تبويبات التصنيف | أعلى الشبكة | VIS | للتصنيف صورة | تصفية الصور | — | — | — | — |
| 2 | صورة | الشبكة | VIS | دائماً | عرض مكبّر | — | — | — | — |
| 3 | الأسهم و«×» والسحب | العرض المكبّر | VIS | دائماً | التالي والسابق والإغلاق | — | — | — | — |
| 4 | «عرض المزيد» | أسفل الشبكة | VIS | أكثر من 24 صورة | تحميل 24 إضافية | — | — | E-900 | — |

**الحالات:** فارغة: W-880. **قواعد العمل:** BR-170. **الإشعارات:** لا توجد. **سجل التدقيق:** لا يوجد. **معايير القبول:** بافتراض 10 صور منها 3 «كوشات»، عند اختيار تبويب «كوشات»، فإن 3 صور فقط تظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WEB-07 «المعرض (الموقع)»
  - Buttons: English · الكل · أعراس · حنة · كوشات · أخرى · ركن ليلة الحنة · كوشة البكج الفضي · كوشة البكج الذهبي · كوشة البكج الماسي مدخل بالسدو والورد · تزيين المدخل · صينية البخور · توزيعات من الفخار · سلة القش · أكياس الحنة · مناديل الحنة · فرقة الفلكلور · مرآة الترحيب · لوحة الترحيب · لوحة المراجعة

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
