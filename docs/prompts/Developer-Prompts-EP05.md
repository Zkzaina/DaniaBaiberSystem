# Developer prompts — EP05 · Catalogue and stock items

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP05 - Catalogue and stock items" (23 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 18 | US-023 Manage services | Must | US-008, US-009 |
| 20 | US-024 Manage koshas and their option groups | Must | US-023 |
| 21 | US-026 Manage items and their locations | Must | US-008 |
| 22 | US-025 Manage packages | Must | US-023, US-026 |
| 23 | US-027 Manage ready products | Must | US-008 |

---

## US-023 · Manage services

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
US-023 · Manage services  
Epic: EP05 Catalogue and stock items · Priority: Must · Execution order: 18 of 99  
As a staff member (EM), I want to add and maintain services with a price for each branch and their website settings, so that bookings pick services at the right branch price.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-008 Maintain branches and branch prices
- US-009 Maintain reference lists

### SCOPE
Functional requirements (FSD screen and action numbers): CAT-01 (all actions); CAT-02 (all actions)  
Out of scope: koshas (US-024); packages (US-025)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an inactive service, when staff search for it in a booking form, then it does not appear. (CAT-01, A-58)  
AC-2. Given a service used in a booking, when the user taps «حذف», then E-651 shows and it is not deleted. (CAT-01, A-81)  
AC-3. Given «يظهر على الموقع» switched on with no English name, when the user saves, then E-001 shows under the English name field. (CAT-02, BR-170)  
AC-4. Given a service price changed from 100 to 120, when an older booking that holds it is opened, then its line price is still 100. (CAT-02, BR-034)  
AC-5. Given a branch price left empty for an active branch, when the user saves, then E-001 shows on that price line. (CAT-02, BR-011)  
AC-6. Given a name already used by another service, when the user saves, then E-014 shows. (CAT-02)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1, AC-2 and AC-4 need booking lines and the BKG-03 item search, which US-034-a (order 26) builds. Move these three criteria to US-034-a. Here, build an «active only» scope for the booking search and one «is used» check for deletion. The check returns false until US-034-a adds booking_items and US-025 adds package_items. Test the scope and the check directly.
- [تعديل مراجعة] E-651 blocks deleting a service used in a booking or in a package (A-81). US-025 must extend the same «is used» check to package_items. Write this in the PR so that it is not forgotten.
- [تعديل مراجعة] Build branch prices once, as a shared trait or table that US-024 to US-027 reuse. Use the ERD v0.1 table price_entries (priceable_type, priceable_id, branch_id, price_fils), which FSD §10 calls branch_prices. Add one price line, and one list column, per active branch only. Audit each branch price with its old and new values.
- [تعديل مراجعة] Website settings (FSD 6.7, shared): when «يظهر على الموقع» is on, the English name (E-001, AC-3) and at least one photo (E-506) are required; add a test for E-506. «طريقة عرض السعر» defaults to «ابتداءً من». «السعر المعروض» shows only for «السعر» and «ابتداءً من», and defaults to the lowest branch price (A-73). Build this as a shared piece that US-024, US-025 and US-027 reuse. An item is shown on the website only when the switch is on and the item is active (gaps log).
- [تعديل مراجعة] Also build «نسخ» (CAT-01 #5). It opens an unsaved CAT-02 form named «{الاسم} (نسخة)». The photos are copied as new media files, not shared references. After saving, show S-654.
- [تعديل مراجعة] Deactivate uses C-504 and then S-352; activate uses S-353. The status filter defaults to «نشط». Empty text: «لا توجد خدمات بعد.».
- [تعديل مراجعة] E-014 (Arabic name already used by another service): ignore deleted services, trim spaces, and check in the application (MySQL has no partial unique index with soft delete). Decide the column collation (utf8mb4_0900_ai_ci or utf8mb4_bin) and say in the PR which Arabic letter variants count as the same name.
- [تعديل مراجعة] US-008's acceptance criterion «third branch → empty price column and W-802 on CAT-01» can only be tested now. Show W-802 at the top of CAT-01 while an active item has no price for an active branch. The gaps log extends this to all six catalogue and inventory lists, so leave the check reusable.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-010** إدارة الخدمات والكوشات والباقات وأغراض التأجير والمنتجات بأسماء عربية…
- **BR-011** سعر مستقل لكل عنصر في كل فرع
- **BR-034** كل بند يُضاف للحجز (خدمة، كوشة، غرض من المخزون أو المخزون الخارجي، منتج، مبلغ…
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…
- **BR-171** إظهار السعر لكل عنصر: السعر، أو «ابتداءً من»، أو إخفاء

Workflow (Workflow Document v1.3): WF-36, WF-81, WF-83  
Data (ERD v0.1 tables): services, price_entries, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] CAT-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] CAT-01 #5 «⋮» ثم «نسخ»: S-654
- [ ] CAT-01 #6 «⋮» ثم «تعطيل» أو «تفعيل»: C-504, S-352, S-353
- [ ] CAT-01 #7 «⋮» ثم «حذف»: C-002, S-002, E-651
- [ ] CAT-02 #1 «حفظ»: S-651, E-004, E-014, E-506, E-021
- [ ] CAT-02 #3 «الكاميرا» و«المعرض» و«×» على صورة: C-003, E-010, E-013
- [ ] CAT-02 #4 «حذف»: C-002, S-002, E-651
- [ ] CAT-02 field 1 الاسم بالعربية: E-014
- [ ] CAT-02 field 5 الصور: E-010, E-013, E-506
- [ ] CAT-02 field 6 سعر الفرع: E-004
- [ ] CAT-02 field 9 السعر المعروض: E-004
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
| C-003 | حذف هذه الصورة؟ \[حذف\]\[تراجع\] |
| C-504 | تعطيل «{الاسم}»؟ لن يظهر عند إضافة البنود ولا على الموقع. \[تعطيل\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-021 | راجع الحقول المظللة بالأحمر. |
| E-506 | أضف صورة واحدة على الأقل للعنصر المعروض على الموقع. |
| E-651 | لا يمكن حذف عنصر مستخدم في حجوزات أو باقات. يمكنك تعطيله بدلاً من ذلك. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-002 | تم الحذف ونُقل إلى سلة المحذوفات. |
| S-003 | تم تجهيز الملف. |
| S-352 | تم تعطيل {الاسم}. |
| S-353 | تم تفعيل {الاسم}. |
| S-651 | تم حفظ الخدمة. |
| S-654 | تم حفظ النسخة «{الاسم}». |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### CAT-01 · الخدمات

**التعريف:** صفحة على الهاتف والحاسوب لـ SA وAD وEM: عرض وإضافة وتعديل وتعطيل وحذف ونسخ وتصدير؛ WH لا وصول. الغرض قائمة الخدمات (فرقة، زفة، تصوير، ضيافة وغيرها مما تضيفه المديرة) بأسعار الفرعين. الدخول من القائمة «الكتالوج»، والخروج إلى CAT-02.

**القائمة**

- الأعمدة: الصورة المصغرة، الاسم بالعربية، سعر فرع السوق، سعر فرع المول (عمود لكل فرع نشط)، «على الموقع» (نعم/لا)، الحالة.

- الترتيب الافتراضي: الاسم؛ القابلة للترتيب: الاسم، كل عمود سعر. الفلاتر: الحالة (الافتراضي «نشط»)، «على الموقع». البحث في: الاسم بالعربية والإنجليزية.

- إجراءات الصف: النقر يفتح CAT-02؛ «⋮»: «تعديل»، «نسخ»، «تعطيل» أو «تفعيل»، «حذف». لا إجراءات جماعية. التصدير CMP-11 بالأعمدة نفسها. الترقيم CMP-03.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ خدمة» | أعلى القائمة | SA، AD، EM | دائماً | يفتح CAT-02 فارغاً | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | البحث والفلاتر والترتيب والترقيم | القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03 | — | — | E-900 | — |
| 4 | النقر على صف أو «⋮» ثم «تعديل» | الصف | SA، AD، EM | دائماً | يفتح CAT-02 بالبيانات | — | — | E-904 | تنقّل |
| 5 | «⋮» ثم «نسخ» | الصف | SA، AD، EM | دائماً | يفتح CAT-02 بنسخة غير محفوظة، والاسم «{الاسم} (نسخة)» والصور منسوخة | — | S-654 بعد الحفظ | أخطاء CAT-02 | عنصر جديد بعد الحفظ |
| 6 | «⋮» ثم «تعطيل» أو «تفعيل» | الصف | SA، AD، EM | حسب الحالة | يغيّر الحالة | C-504 للتعطيل | S-352 أو S-353 | E-905، E-900 | قيد سجل |
| 7 | «⋮» ثم «حذف» | الصف | SA، AD، EM | العنصر غير مستخدم | ينقله إلى السلة | C-002 | S-002 | E-651، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغة: «لا توجد خدمات بعد.» مع زر «+ خدمة». **قواعد العمل:** BR-010، BR-011، BR-006، A-81. **الإشعارات:** لا توجد. **سجل التدقيق:** تعطيل، تفعيل، حذف، تصدير.

**معايير القبول:** (1) بافتراض خدمة معطّلة، عند البحث عنها في BKG-03، فإنها لا تظهر. (2) بافتراض خدمة مستخدمة في حجز، عند «حذف»، فإن E-651 يظهر.

#### CAT-02 · نموذج خدمة

**التعريف:** صفحة لـ SA وAD وEM لإضافة خدمة أو تعديلها. الدخول من CAT-01، والخروج إليها.

**التخطيط:** قسم «البيانات»، قسم «الأسعار» (سطر لكل فرع نشط)، قسم «الموقع»، ثم أزرار الحفظ.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاسم بالعربية · name_ar | نص (100) | نعم | غير مكرر بين الخدمات | E-001، E-009، E-014 | فارغ | — | SA، AD، EM | BR-010 |
| 2 | الاسم بالإنجليزية · name_en | نص (100) | لا، ونعم عند تشغيل الحقل 7 | — | E-001، E-009 | فارغ | — | SA، AD، EM | BR-010، BR-170 |
| 3 | الوصف بالعربية · description_ar | نص (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر في WEB-06 |
| 4 | الوصف بالإنجليزية · description_en | نص (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر في WEB-06 بالإنجليزية |
| 5 | الصور · photos | CMP-06 (حتى 10) | لا، وصورة واحدة عند تشغيل الحقل 7 | CMP-06 | E-010 إلى E-013، E-506 | — | — | SA، AD، EM | الأولى هي المصغرة |
| 6 | سعر الفرع · branch_price (سطر لكل فرع نشط) | CMP-07 | نعم لكل فرع | صفر أو أكثر | E-001، E-004 | فارغ | SET-03 | SA، AD، EM | BR-011. يُنسخ إلى البند عند إضافته لحجز، ويبقى قابلاً للتعديل في الحجز |
| 7 | يظهر على الموقع · show_on_website | مفتاح | نعم | — | — | مغلق | — | SA، AD، EM | إعدادات الموقع المشتركة (6.7) |
| 8 | طريقة عرض السعر · price_display | اختيار: السعر، ابتداءً من، إخفاء | يظهر عند تشغيل الحقل 7 | — | — | ابتداءً من | — | SA، AD، EM | BR-171 |
| 9 | السعر المعروض · display_price | CMP-07 | يظهر عند «السعر» أو «ابتداءً من» | صفر أو أكثر | E-001، E-004 | أقل أسعار الفروع | — | SA، AD، EM | \[ASSUMPTION A-73\] |
| 10 | الحالة · is_active | مفتاح | نعم | — | — | نشط | — | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل الصفحة | SA، AD، EM | دائماً | يتحقق ويحفظ ثم يعود إلى CAT-01 | — | S-651 | E-001، E-004، E-009، E-014، E-506، E-021، E-905، E-900 | خدمة جديدة أو معدّلة، قيد سجل |
| 2 | «إلغاء» والرجوع | أسفل الصفحة والترويسة | SA، AD، EM | دائماً | يعود دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |
| 3 | «الكاميرا» و«المعرض» و«×» على صورة | قسم البيانات | SA، AD، EM | دائماً | CMP-06 | C-003 للحذف | — | E-010 إلى E-013 | — |
| 4 | «حذف» | أسفل الصفحة في التعديل | SA، AD، EM | الخدمة غير مستخدمة | مثل CAT-01 الزر 7 | C-002 | S-002 | E-651 | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-010، BR-011، BR-170، BR-171، A-73. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء، تعديل كل حقل (ومنه كل سعر فرع بالقيمتين القديمة والجديدة).

**معايير القبول:** (1) بافتراض تشغيل «يظهر على الموقع» دون اسم إنجليزي، عند الحفظ، فإن E-001 يظهر تحت الحقل 2. (2) بافتراض تعديل سعر خدمة من 100 إلى 120، عند فتح حجز قديم يحويها، فإن سعر بندها يبقى 100.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- CAT-01 «الخدمات»
  - Table columns: الصورة · الاسم بالعربية ▲ · سعر فرع السوق · سعر فرع المول · على الموقع · الحالة
  - Buttons: خدمة · تصدير · مسح · فلترة · × · إجراءات تزيين المدخل · إجراءات تصوير · إجراءات دي جي · إجراءات رسم حنة للعروس · إجراءات زفة نسائية · إجراءات طبالة · إجراءات فقرة دبكة
- CAT-02 «خدمة جديدة»
  - Fields and filters: الاسم بالعربية · الاسم بالإنجليزية · الوصف بالعربية · الوصف بالإنجليزية · الصور (حتى 10) الأولى هي المصغرة · الكاميرا · المعرض · السعر في فرع السوق · السعر في فرع المول · يظهر على الموقع · نشط
  - Buttons: رجوع · حفظ · إلغاء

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

## US-024 · Manage koshas and their option groups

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
US-024 · Manage koshas and their option groups  
Epic: EP05 Catalogue and stock items · Priority: Must · Execution order: 20 of 99  
As a staff member (EM), I want to add and maintain koshas with their option groups (theme, colours, flowers), so that staff choose one option from each group when booking a kosha.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-023 Manage services

### SCOPE
Functional requirements (FSD screen and action numbers): CAT-03 (all actions); CAT-04 (all actions)  
Out of scope: services (US-023); packages (US-025)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given the option group «الألوان» has no options, when the user saves, then E-653 shows. (CAT-04, BR-012)  
AC-2. Given two groups with the same name in one kosha, when the user saves, then E-652 shows. (CAT-04, BR-012)  
AC-3. Given a kosha with three option groups, when it is added to a booking in BKG-03, then three option lists show under its line. (CAT-04, BR-012)  
AC-4. Given a kosha whose location is the warehouse, when a booking that holds it is confirmed, then it appears in the warehouse keeper's prep task. (CAT-03, BR-061, A-68)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3 needs BKG-03 (US-034-a) and AC-4 needs warehouse prep tasks created on confirmation (US-054). Move AC-3 to US-034-a and AC-4 to US-054. As the gaps log records, the option lists in the booking are built from the kosha's own groups, in their order, and each choice is saved as text with its group name.
- [تعديل مراجعة] Location (field 11): the active branches plus «المستودع» (A-70), default «المستودع». Choose one storage form here (for example a nullable branch_id, where NULL means «المستودع») and reuse it in US-026 and US-027. Changing the location does not change tasks that already exist.
- [تعديل مراجعة] A new kosha opens with three suggested groups, «الثيمة» «الألوان» «الورد», each without options. Saving with an empty group shows E-653, as AC-1 says. E-652 shows both for a repeated group name in the kosha and for a repeated option inside one group (fields 12 and 13). Group names and option texts are 50 characters at most (E-009).
- [تعديل مراجعة] Removing a group asks C-651. Dragging reorders groups and options; store a sort column on both tables (kosha_option_groups, kosha_option_values). Success message S-652. Audit each changed field, group and option.
- [تعديل مراجعة] Reuse from US-023: list actions 1 to 7 (with «+ كوشة», copy, which also copies the groups and options, deactivate C-504, delete E-651, which US-025 extends to packages), branch prices, website settings and W-802. Empty text: «لا توجد كوشات بعد.».

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-011** سعر مستقل لكل عنصر في كل فرع
- **BR-012** الكوشة قطعة واحدة بخيارات (ثيمة، ألوان، ورد) تُختار عند الحجز
- **BR-061** عند تأكيد حجز فيه أغراض من «المستودع» تُنشأ مهمة تجهيز لموظف المستودع، فيها…
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…

Workflow (Workflow Document v1.3): WF-36, WF-83  
Data (ERD v0.1 tables): koshas, kosha_option_groups, kosha_option_values, price_entries, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-05: The website page «Koshas and decor» (WEB-04) shows koshas only. Decor items are rental items with no website switch in INV-02.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] CAT-04 #6 «× » على مجموعة: C-651
- [ ] CAT-04 field 12 اسم المجموعة: E-652
- [ ] CAT-04 field 13 خيارات المجموعة: E-653, E-652
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-68 | للكوشة موقع، وكوشات المستودع تدخل مهام التجهيز والإرجاع. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-651 | حذف مجموعة «{الاسم}» وخياراتها؟ لا تتأثر الحجوزات السابقة. \[حذف\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-652 | هذا الاسم مضاف مسبقاً في هذه الكوشة. |
| E-653 | أضف خياراً واحداً على الأقل لكل مجموعة، أو احذف المجموعة. |
| S-652 | تم حفظ الكوشة. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### CAT-03 · الكوشات

**التعريف:** مثل CAT-01 للكوشات، بالأدوار نفسها. الأعمدة: الصورة، الاسم، الموقع (فرع أو المستودع) \[ASSUMPTION A-68\]، عدد مجموعات الخيارات، أسعار الفروع، «على الموقع»، الحالة. الفلاتر: الحالة، الموقع، «على الموقع». البحث: الاسم. الخروج إلى CAT-04.

**الأزرار والإجراءات:** مطابقة لأزرار CAT-01 من 1 إلى 7 بالأرقام نفسها، مع «+ كوشة» للزر 1 وفتح CAT-04 بدل CAT-02. الحالة الفارغة: «لا توجد كوشات بعد.».

**قواعد العمل:** BR-012، BR-011، A-68، A-81. **الإشعارات:** لا توجد. **سجل التدقيق:** كما في CAT-01.

**معايير القبول:** بافتراض كوشة موقعها المستودع، عند تأكيد حجز يحويها، فإنها تظهر في مهمة تجهيز WH (BR-061).

#### CAT-04 · نموذج كوشة وخياراتها

**التعريف:** صفحة لـ SA وAD وEM. الدخول من CAT-03 والخروج إليها.

**التخطيط:** قسم «البيانات» (الحقول 1 إلى 5 مطابقة لحقول CAT-02 من 1 إلى 5 بالأرقام نفسها)، ثم «الموقع»، ثم «مجموعات الخيارات»، ثم «الأسعار» و«الموقع الإلكتروني» (الحقول 6 إلى 10 مطابقة لحقول CAT-02 من 6 إلى 10).

**الحقول الإضافية**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 11 | الموقع · location | اختيار: الفروع النشطة + المستودع | نعم | — | E-001 | المستودع | SET-03 | SA، AD، EM | يحدد ظهورها في مهام WH \[ASSUMPTION A-68، A-70\] |
| 12 | اسم المجموعة · option_group.name | نص (50) | نعم لكل مجموعة | غير مكرر داخل الكوشة | E-001، E-009، E-652 | ثلاث مجموعات مقترحة: «الثيمة»، «الألوان»، «الورد» | — | SA، AD، EM | BR-012 |
| 13 | خيارات المجموعة · option_group.values | قائمة نصوص (50 لكل خيار) | خيار واحد على الأقل لكل مجموعة | غير مكرر داخل المجموعة | E-653، E-009، E-652 | فارغ | — | SA، AD، EM | يُختار خيار واحد من كل مجموعة عند الحجز في BKG-03، والاختيار اختياري هناك |

**الأزرار والإجراءات:** الأزرار 1 إلى 4 مطابقة لأزرار CAT-02 بالأرقام نفسها، مع S-652 للحفظ وإضافة E-652 وE-653 إلى أخطائه، ثم:

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 5 | «+ مجموعة» | قسم الخيارات | SA، AD، EM | دائماً | يضيف مجموعة فارغة | — | — | — | — |
| 6 | «× » على مجموعة | رأس المجموعة | SA، AD، EM | دائماً | يحذفها من النموذج | C-651 | — | — | الحجوزات القديمة تحتفظ باختياراتها نصاً |
| 7 | «+ خيار» | داخل المجموعة | SA، AD، EM | دائماً | يضيف حقل خيار | — | — | — | — |
| 8 | «×» على خيار | بجانب الخيار | SA، AD، EM | دائماً | يحذفه من النموذج | — | — | — | — |
| 9 | سحب المجموعة أو الخيار | المقبض | SA، AD، EM | أكثر من عنصر | يعيد الترتيب كما يظهر في BKG-03 | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-012، BR-011، A-68. اختيار الخيار في الحجز يُحفظ نصاً، فتعديل الخيارات لاحقاً لا يغيّر الحجوزات القديمة. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء، تعديل كل حقل ومجموعة وخيار.

**معايير القبول:** (1) بافتراض مجموعة «الألوان» بلا خيارات، عند الحفظ، فإن E-653 يظهر. (2) بافتراض كوشة بثلاث مجموعات، عند إضافتها في BKG-03، فإن ثلاث قوائم اختيار تظهر تحت البند.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- CAT-03 «الكوشات»
  - Table columns: الصورة · الاسم ▲ · الموقع · مجموعات الخيارات · سعر فرع السوق · سعر فرع المول · على الموقع · الحالة
  - Buttons: كوشة · تصدير · مسح · فلترة · × · إجراءات كوشة التراث الأحمر · إجراءات كوشة الذهبي · إجراءات كوشة الورد الأبيض
- CAT-04 «كوشة جديدة»
  - Fields and filters: الاسم بالعربية · الاسم بالإنجليزية · الوصف بالعربية · الوصف بالإنجليزية · الصور (حتى 10) الأولى هي المصغرة · الكاميرا · المعرض · الموقع · اسم المجموعة · السعر في فرع السوق · السعر في فرع المول · يظهر على الموقع · نشط
  - Buttons: رجوع · حذف مجموعة الثيمة · حذف الخيار · + خيار · حذف مجموعة الألوان · حذف مجموعة الورد · مجموعة · حفظ · إلغاء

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

## US-026 · Manage items and their locations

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
US-026 · Manage items and their locations  
Epic: EP05 Catalogue and stock items · Priority: Must · Execution order: 21 of 99  
As a staff member (EM), I want to add and maintain rental items with their location, quantity and branch prices, so that rental bookings and warehouse tasks use correct stock.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-008 Maintain branches and branch prices

### SCOPE
Functional requirements (FSD screen and action numbers): INV-01 (all actions); INV-02 (all actions)  
Out of scope: products (US-027); warehouse view (US-058)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an item used in a booking, when the user tries to delete it, then E-501 shows. (INV-01, A-81)  
AC-2. Given an inactive item, when staff open BKG-08, then it does not appear in the search. (INV-01, A-58)  
AC-3. Given a Souq price of 10 and a Mall price of 12, when the item is added to a Mall booking, then the line price is 12. (INV-02, BR-011)  
AC-4. Given the quantity changed from 20 to 18, when the user saves, then the record's audit holds «تعديل كمية» from 20 to 18. (INV-02, FSD 7.5)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1, AC-2 and AC-3 need booking lines and BKG-08, which US-034-b (order 27) builds. Move them to US-034-b. Here, build the «active only» search scope and the «is used» delete check behind one method, and test them directly.
- [تعديل مراجعة] As the gaps log records, deleting an item that is inside a package is also blocked, with E-501 as written. US-025 must extend the «is used» check to package_items.
- [تعديل مراجعة] Website settings: do not add website fields or columns to inventory_items. INV-02 and the prototype have none; only FSD §10 lists them (ERD conflict C-04, UC-05). Record this in the PR; the team answers UC-05.
- [تعديل مراجعة] Quantity (field 5): store and change it through inventory_movements. Creating the item writes reason «opening». A manual change writes reason «manual» with qty_change and the user (A-69), and the audit line «تعديل كمية» with the old and new values (AC-4).
- [تعديل مراجعة] E-008 reads «greater than zero», but quantity accepts zero. Follow the gaps log: accept 0 and show E-008 only for negative or decimal values. The team owes a «zero or more» message text (FSD §13).
- [تعديل مراجعة] Reuse the location field and branch prices from US-023 and US-024. «يُؤجَّر» off hides the item from BKG-05 (US-046). Deactivate uses C-504 and then S-504. Export «الأغراض» adds the English name and the notes. WH has no access to INV-01 or INV-02; test the refusal on the server.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-010** إدارة الخدمات والكوشات والباقات وأغراض التأجير والمنتجات بأسماء عربية…
- **BR-011** سعر مستقل لكل عنصر في كل فرع
- **BR-060** مستودع رئيسي واحد، ولكل غرض أو منتج موقع: فرع السوق، فرع المول، المستودع.…

Workflow (Workflow Document v1.3): WF-35, WF-81  
Data (ERD v0.1 tables): inventory_items, price_entries, stock_locations, inventory_movements, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-05: The website page «Koshas and decor» (WEB-04) shows koshas only. Decor items are rental items with no website switch in INV-02.
- FSD §10 gives items website settings; INV-02 and the prototype do not (ERD conflict C-04).
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] INV-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] INV-01 #5 «⋮» ثم «تعطيل» أو «تفعيل»: C-504, S-504
- [ ] INV-01 #6 «⋮» ثم «حذف»: C-002, S-002, E-501
- [ ] INV-02 #2 «+ إضافة صورة» و«×» على صورة: C-003, E-010, E-013
- [ ] INV-02 #3 «حفظ»: S-504, E-004, E-008, E-014
- [ ] INV-02 #4 «حذف»: C-002, S-002, E-501
- [ ] INV-02 field 1 الاسم بالعربية: E-014
- [ ] INV-02 field 3 الصور: E-010, E-013
- [ ] INV-02 field 5 الكمية الكلية: E-008
- [ ] INV-02 field 7 السعر في كل فرع: E-004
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
| C-003 | حذف هذه الصورة؟ \[حذف\]\[تراجع\] |
| C-504 | تعطيل «{الاسم}»؟ لن يظهر عند إضافة البنود ولا على الموقع. \[تعطيل\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-010 | صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP. |
| E-013 | تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى. |
| E-014 | هذا الاسم مستخدم مسبقاً. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-501 | لا يمكن حذف عنصر مستخدم في حجوزات. يمكنك تعطيله بدلاً من ذلك. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-002 | تم الحذف ونُقل إلى سلة المحذوفات. |
| S-003 | تم تجهيز الملف. |
| S-504 | تم حفظ العنصر. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-01 | الترويسة والتنقل | ترويسة ثابتة أعلى كل شاشة داخلية: زر الرجوع «→» في الشاشات الفرعية، عنوان الشاشة، أيقونة البحث (تفتح GEN-01، لا تظهر لـ WH)، جرس الإشعارات مع عدد غير المقروء (يظهر «99+» فوق 99، ويفتح NTF-01)، صورة المستخدم أو أول حرف من اسمه (تفتح قائمة: «حسابي» ← AUTH-04، «تسجيل الخروج»). على الهاتف (عرض أقل من 1024 بكسل) شريط سفلي حسب الدور كما في 4.4، والزر الحالي ملوّن. على الحاسوب قائمة جانبية على اليمين قابلة للطي. زر الرجوع: إن وُجدت تغييرات غير محفوظة تظهر C-001، وإلا يعود للشاشة السابقة، وإن لم توجد شاشة سابقة يفتح الصفحة الرئيسية للدور (4.2) |
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-06 | رفع الصور | زر «إضافة صورة» يفتح خيارين: «الكاميرا» و«المعرض». حتى 10 صور لكل حقل، بصيغ JPG أو PNG أو HEIC، وحجم أقصى 10 ميغابايت للصورة قبل الضغط. يضغط النظام الصورة على الجهاز إلى 1600 بكسل للضلع الأطول قبل الرفع. تظهر الصور مصغرات مع شريط تقدم الرفع؛ النقر على المصغرة يكبرها، و«×» عليها يحذفها بعد C-003 «حذف هذه الصورة؟». الأخطاء: E-010 «صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC.»، E-011 «حجم الصورة أكبر من 10 ميغابايت.»، E-012 «الحد الأقصى {الحد} صور.»، E-013 «تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| inventory_items | أغراض التأجير | name_ar، name_en، location (فرع أو warehouse)، quantity، notes، is_active، إعدادات الموقع | branch_prices، inventory_movements |
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |
| inventory_movements | حركات الكميات | movable_type، movable_id، qty_change، reason (manual، sale، cancel، receipt، opening)، reference، user_id | inventory_items، products |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### INV-01 · الأغراض

**التعريف:** الوحدة: المخزون · المنصة: هاتف وحاسوب · الأدوار: SA وAD وEM: عرض وإضافة وتعديل وتعطيل وحذف وتصدير (BRD 5)؛ WH: لا وصول (يستخدم WH-06) · الغرض: إدارة أغراض التأجير والاستخدام (BR-010، BR-060) · الدخول من: القائمة «الأغراض» · الخروج إلى: INV-02.

**القائمة**

- الأعمدة: الصورة، الاسم، الموقع، الكمية الكلية، يُؤجَّر (نعم، لا)، السعر في فرع السوق، السعر في فرع المول، الحالة (نشط، معطّل).

- الترتيب الافتراضي: الاسم؛ القابلة للترتيب: الاسم، الكمية، السعران. الفلاتر: الموقع، يُؤجَّر، الحالة (افتراضياً «نشط»). البحث في: الاسم بالعربية والإنجليزية.

- إجراءات الصف: النقر يفتح INV-02؛ «⋮»: «تعطيل» أو «تفعيل»، «حذف». لا إجراءات جماعية. التصدير: CMP-11 باسم «الأغراض» ويضيف الاسم بالإنجليزية والملاحظات.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ غرض» | أعلى القائمة | SA، AD، EM | دائماً | يفتح INV-02 | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | البحث والفلاتر والترتيب والترقيم | القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03 | — | — | E-900 | — |
| 4 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح INV-02 بوضع التعديل | — | — | E-904 | تنقّل |
| 5 | «⋮» ثم «تعطيل» أو «تفعيل» | الصف | SA، AD، EM | حسب الحالة | يغيّر الحالة؛ المعطّل لا يظهر في BKG-08 ويبقى في الحجوزات القائمة | C-504 للتعطيل | S-504 | E-900 | قيد سجل |
| 6 | «⋮» ثم «حذف» | الصف | SA، AD، EM | غير مستخدم في أي حجز | ينقله إلى السلة | C-002 | S-002 | E-501، E-900 | قيد سجل |

**الحالات:** CMP-04. فارغ: «لا توجد أغراض بعد.» مع «+ غرض». **قواعد العمل:** BR-010، BR-011، BR-060، BR-140. **الإشعارات:** لا توجد. **سجل التدقيق:** تعطيل، تفعيل، حذف، تصدير.

**معايير القبول:** (1) بافتراض غرض مستخدم في حجز، عند محاولة حذفه، فإن E-501 يظهر. (2) بافتراض تعطيل غرض، عند فتح BKG-08، فإنه لا يظهر في البحث.

#### INV-02 · نموذج غرض

**التعريف:** صفحة لـ SA وAD وEM (WH لا وصول) لإضافة غرض أو تعديله. الدخول من INV-01، والخروج إليها.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاسم بالعربية · name_ar | نص (100) | نعم | غير مكرر | E-001، E-009، E-014 | فارغ | — | SA، AD، EM | BR-010 |
| 2 | الاسم بالإنجليزية · name_en | نص (100) | لا | — | E-009 | فارغ | — | SA، AD، EM | BR-010 |
| 3 | الصور · photos | CMP-06 | لا | CMP-06 | E-010 إلى E-013 | — | — | SA، AD، EM | الصورة الأولى هي المصغرة |
| 4 | الموقع · location | اختيار: الفروع النشطة + المستودع | نعم | — | E-001 | المستودع | SET-03 | SA، AD، EM | BR-060 \[ASSUMPTION A-70\] |
| 5 | الكمية الكلية · quantity | عدد صحيح | نعم | صفر فأكثر | E-001، E-008 | 1 | — | SA، AD، EM | تغييرها يُسجَّل «تعديل كمية» \[ASSUMPTION A-69\] |
| 6 | يُؤجَّر · is_rentable | مفتاح | نعم | — | — | مفعّل | — | SA، AD، EM | غير المؤجَّر يُستخدم في المناسبات فقط ولا يظهر في BKG-05 |
| 7 | السعر في كل فرع · branch_prices | CMP-07 لكل فرع نشط | نعم | صفر فأكثر | E-001، E-004 | فارغ | — | SA، AD، EM | سعر مستقل لكل فرع (BR-011)، ويُعبَّأ منه البند (BR-034) |
| 8 | ملاحظات · notes | نص (500) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |
| 9 | الحالة · is_active | مفتاح | نعم | — | — | نشط | — | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | C-001 إن وُجدت تغييرات | — | — | تنقّل |
| 2 | «+ إضافة صورة» و«×» على صورة | قسم الصور | SA، AD، EM | دائماً | CMP-06 | C-003 للحذف | — | E-010 إلى E-013 | — |
| 3 | «حفظ» | أسفل الصفحة | SA، AD، EM | دائماً | يتحقق ويحفظ | — | S-504 | E-001، E-004، E-008، E-009، E-014، E-905، E-900 | غرض جديد أو معدّل، قيد سجل لكل حقل ولتعديل الكمية |
| 4 | «حذف» | أسفل الصفحة (التعديل) | SA، AD، EM | غير مستخدم في حجوزات | مثل INV-01 الزر 6 | C-002 | S-002 | E-501، E-900 | تنقّل إلى INV-01 |
| 5 | «إلغاء» | أسفل الصفحة | SA، AD، EM | دائماً | يعود دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-010، BR-011، BR-060، A-69، A-70. تغيير الموقع لا يغيّر المهام المنشأة سابقاً، ويُطبَّق على الحجوزات التي تُؤكَّد بعده. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء، تعديل، تعديل كمية، حذف.

**معايير القبول:** (1) بافتراض سعر فرع السوق 10 والمول 12، عند إضافة الغرض لحجز في فرع المول، فإن سعر البند 12. (2) بافتراض تغيير الكمية من 20 إلى 18، عند الحفظ، فإن السجل يحوي «تعديل كمية» من 20 إلى 18.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- INV-01 «الأغراض»
  - Table columns: الصورة · الاسم ▲ · الموقع · الكمية الكلية · يُؤجَّر · سعر فرع السوق · سعر فرع المول · الحالة
  - Buttons: غرض · تصدير · مسح · فلترة · × · إجراءات توزيعات من الفخار · إجراءات ثوب العروس التراثي · إجراءات زهور ركن الحنة · إجراءات سلة القش · إجراءات صينية البخور · إجراءات كراسي ذهبية · إجراءات مرآة ترحيب · إجراءات مناديل الحنة
- INV-02 «غرض جديد»
  - Fields and filters: الاسم بالعربية · الاسم بالإنجليزية · الصور (حتى 10) الأولى هي المصغرة · الكاميرا · المعرض · الموقع · الكمية الكلية · يُؤجَّر · السعر في فرع السوق · السعر في فرع المول · ملاحظات · نشط
  - Buttons: رجوع · حفظ · إلغاء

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

## US-025 · Manage packages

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
US-025 · Manage packages  
Epic: EP05 Catalogue and stock items · Priority: Must · Execution order: 22 of 99  
As a staff member (EM), I want to build packages from services, koshas, items and products with a package price per branch, so that staff fill a booking in one step and can still edit every line.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-023 Manage services
- US-026 Manage items and their locations

### SCOPE
Functional requirements (FSD screen and action numbers): CAT-05 (all actions); CAT-06 (all actions)  
Out of scope: booking lines (US-034)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a 500 JOD package holding a kosha and a band, when it is added to a booking, then a package line of 500 shows with two lines under it marked «ضمن الباقة». (CAT-06, BR-013)  
AC-2. Given the same service added twice to one package, when the user saves, then E-655 shows. (CAT-06)  
AC-3. Given a package that holds an inactive service, when CAT-05 opens, then its row carries ⚠ and W-651 shows on hover. (CAT-05)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Package lines can be products (CAT-06 field 11), but US-027 (products) is order 23 and this story is order 22. Build US-027 first, or swap the order in the plan.
- [تعديل مراجعة] AC-1 needs BKG-03 (US-034-a). Move it to US-034-a. Here, test that the package, its branch prices and its ordered package_items are saved.
- [تعديل مراجعة] Extend the delete check written in US-023, US-024, US-026 and US-027: a service or kosha used in a package shows E-651, and an item or product used in a package shows E-501 (gaps log). A package itself is checked against bookings only, because a package cannot hold another package.
- [تعديل مراجعة] Package content: item_type plus item_id (polymorphic, so no MySQL foreign key; check in the application), quantity 1 or more (E-008), at least one line (E-654), no repeated item (E-655, AC-2). Only active items can be chosen; an item deactivated later shows faded with W-651 listing {الأسماء}.
- [تعديل مراجعة] Show «مجموع أسعار المحتوى» read-only beside each branch's package price: the sum of each line's branch price × quantity. Also build field 12 «ملاحظة تُنسخ للحجز» (500 characters).
- [تعديل مراجعة] AC-3: W-651 on hover does not work on a phone. Also show it on tap, or as the ⚠ icon's accessible label. Test it as a browser test (Pest browser plugin).
- [تعديل مراجعة] Success message S-653. Empty text: «لا توجد باقات بعد.». Reuse copy, deactivate, website settings and W-802 from US-023.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-011** سعر مستقل لكل عنصر في كل فرع
- **BR-013** الباقة تملأ الحجز بمحتواها، ويبقى كل شيء قابلاً للتعديل

Workflow (Workflow Document v1.3): WF-36, WF-83  
Data (ERD v0.1 tables): packages, package_items, price_entries  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] CAT-06 field 11 محتوى الباقة: E-654, E-008, E-655
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-001 | هذا الحقل مطلوب. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-654 | أضف عنصراً واحداً على الأقل إلى الباقة. |
| E-655 | هذا العنصر مضاف مسبقاً في الباقة. عدّل الكمية بدلاً من تكراره. |
| S-653 | تم حفظ الباقة. |
| W-651 | هذه الباقة تحوي عناصر معطّلة: {الأسماء}. لن تُضاف عند اختيار الباقة. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| package_items | محتوى الباقة | package_id، item_type، item_id، qty، sort | packages |
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### CAT-05 · الباقات

**التعريف:** مثل CAT-01 للباقات، بالأدوار نفسها. الأعمدة: الصورة، الاسم، عدد العناصر، سعر الباقة لكل فرع، «على الموقع»، الحالة، وتنبيه ⚠ إن احتوت عنصراً معطّلاً. الفلاتر: الحالة، «على الموقع». البحث: الاسم. الخروج إلى CAT-06.

**الأزرار والإجراءات:** مطابقة لأزرار CAT-01 من 1 إلى 7 بالأرقام نفسها، مع «+ باقة» للزر 1 وفتح CAT-06. الباقة لا تُستخدم كعنصر داخل باقة أخرى، فحذفها يفحص الحجوزات فقط. الحالة الفارغة: «لا توجد باقات بعد.».

**قواعد العمل:** BR-013، BR-011، A-47، A-81. **الإشعارات:** لا توجد. **سجل التدقيق:** كما في CAT-01.

**معايير القبول:** بافتراض باقة فيها خدمة معطّلة، عند فتح CAT-05، فإن الصف يحمل ⚠ ونصه عند المرور W-651.

#### CAT-06 · نموذج باقة

**التعريف:** صفحة لـ SA وAD وEM. الدخول من CAT-05 والخروج إليها.

**الحقول:** الحقول 1 إلى 5 و7 إلى 10 مطابقة لحقول CAT-02 بالأرقام نفسها، والحقل 6 «سعر الباقة» لكل فرع (CMP-07، إلزامي، صفر أو أكثر، E-001، E-004)، ويظهر بجانبه للقراءة «مجموع أسعار المحتوى» في الفرع نفسه للمقارنة. وإضافة:

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 11 | محتوى الباقة · package_items: النوع (خدمة، كوشة، غرض تأجير، منتج)، العنصر (بحث)، الكمية | جدول سطور | نعم، عنصر واحد على الأقل | العنصر نشط؛ الكمية 1 فأكثر؛ لا يتكرر العنصر | E-654، E-001، E-008، E-655 | فارغ | CAT، INV | SA، AD، EM | BR-013 |
| 12 | ملاحظة تُنسخ للحجز · booking_note | نص (500) | لا | — | E-009 | فارغ | — | SA، AD، EM | تُضاف لملاحظات الحجز عند اختيار الباقة |

**الأزرار والإجراءات:** الأزرار 1 إلى 4 مطابقة لأزرار CAT-02 بالأرقام نفسها، مع S-653 للحفظ وإضافة E-654 وE-655 إلى أخطائه، ثم:

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 5 | «+ عنصر» | أسفل المحتوى | SA، AD، EM | دائماً | يضيف سطراً فارغاً | — | — | — | — |
| 6 | «×» على سطر | السطر | SA، AD، EM | دائماً | يحذفه من النموذج | — | — | — | — |
| 7 | سحب السطر | المقبض | SA، AD، EM | أكثر من سطر | يعيد الترتيب كما يُنسخ للحجز | — | — | — | — |

**الحالات:** CMP-04. سطر عنصر معطّل يظهر بخط باهت مع W-651.

**قواعد العمل:** BR-013، A-47. عند اختيار الباقة في BKG-03 يُضاف سطر الباقة بسعرها في فرع الحجز، وتحته سطور المحتوى «ضمن الباقة» بكمياتها؛ العناصر المعطّلة لا تُضاف (W-651)؛ كل السطور قابلة للتعديل والحذف في الحجز. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء، تعديل كل حقل وسطر.

**معايير القبول:** (1) بافتراض باقة بسعر 500 فيها كوشة وفرقة، عند إضافتها لحجز، فإن سطر الباقة 500 وتحته سطران «ضمن الباقة». (2) بافتراض إضافة الخدمة نفسها مرتين، عند الحفظ، فإن E-655 يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- CAT-05 «الباقات»
  - Table columns: الصورة · الاسم ▲ · عدد العناصر · سعر الباقة — فرع السوق · سعر الباقة — فرع المول · على الموقع · الحالة
  - Buttons: باقة · تصدير · مسح · فلترة · × · إجراءات البكج الذهبي · إجراءات البكج الفضي · إجراءات البكج الماسي
- CAT-06 «باقة جديدة»
  - Fields and filters: الاسم بالعربية · الاسم بالإنجليزية · الوصف بالعربية · الوصف بالإنجليزية · الصور (حتى 10) الأولى هي المصغرة · الكاميرا · المعرض · ملاحظة تُنسخ للحجز · سعر الباقة في فرع السوق · سعر الباقة في فرع المول · يظهر على الموقع · نشط
  - Buttons: رجوع · عنصر · حفظ · إلغاء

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

## US-027 · Manage ready products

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
US-027 · Manage ready products  
Epic: EP05 Catalogue and stock items · Priority: Must · Execution order: 23 of 99  
As a staff member (EM), I want to add and maintain products for sale, ready or made to order, with branch prices, so that sales deduct stock and keep the average cost right.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-008 Maintain branches and branch prices

### SCOPE
Functional requirements (FSD screen and action numbers): INV-03 (all actions); INV-04 (all actions)  
Out of scope: purchase orders (US-033); sales (US-047)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given the filter «الكمية صفر», when applied, then only ready products with zero quantity are listed. (INV-03, BR-066)  
AC-2. Given «يظهر على الموقع» switched on with no English name, when the user saves, then E-001 shows under the English name. (INV-04, BR-170)  
AC-3. Given a product with 10 pieces at an average cost of 2 JOD, when 10 pieces are received at 3 JOD, then the average becomes 2.500 and the quantity 20. (INV-04, BR-161, A-71)  
AC-4. Given a made-to-order product, when the form opens, then it has a default lead time and no stock quantity. (INV-04, BR-066, A-72)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-4 does not match the FSD or the prototype. In INV-04, «مدة التجهيز بالأيام» (P5) is empty by default. A-72 means the lead time fills the delivery date in BKG-08 (US-034-b), not that the field has a default value. Test instead: for «حسب الطلب», the quantity field is hidden and the lead-time field shows empty.
- [تعديل مراجعة] AC-3 needs shipment receipt (WH-05, US-059, order 81). Put the average-cost formula in one service method, (current qty × current average + received qty × unit cost) ÷ (current qty + received qty), and unit-test it here (10 at 2.000 + 10 at 3.000 → 2.500, quantity 20). US-059 calls this method. Work in integer fils and round half up; state this in the PR.
- [تعديل مراجعة] «+ أمر شراء» (INV-03 #7) opens the «قيد البناء» placeholder until US-033 builds SUP-05.
- [تعديل مراجعة] Opening cost (P3) can be entered at creation only and sets the first average (A-71). The average cost is read-only. Creating a ready product writes an «opening» inventory movement. A manual quantity change writes a «manual» movement and the audit line «تعديل كمية». A product has one quantity whatever the branch; its location is for display, filtering and WH-06 only (gaps log).
- [تعديل مراجعة] Changing a product from «جاهز» to «حسب الطلب» keeps its quantity, which is no longer used. AC-1: the filter «الكمية صفر» lists only ready products with quantity 0.
- [تعديل مراجعة] Quantity and lead days accept 0. E-008 shows only for negative or decimal values (gaps log; the team owes a «zero or more» message text).
- [تعديل مراجعة] Reuse the website settings (E-506), branch prices, location and W-802 from US-023 and US-024. WH never receives products, costs or prices; test the refusal on the server.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-011** سعر مستقل لكل عنصر في كل فرع
- **BR-066** المنتجات الجاهزة تنقص كمياتها عند البيع، والمنتجات حسب الطلب تمر بحالات:…
- **BR-161** تسجيل مشتريات المنتجات (المورد، الكمية، سعر الوحدة)، وتظهر لموظف المستودع…
- **BR-170** موقع بالعربية والإنجليزية، يُدار محتواه من النظام. صفحاته: الرئيسية، الخدمات،…

Workflow (Workflow Document v1.3): WF-35, WF-83  
Data (ERD v0.1 tables): products, price_entries, inventory_movements, media  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] INV-04 field P2 الكمية: E-008
- [ ] INV-04 field P3 تكلفة الوحدة الافتتاحية: E-004
- [ ] INV-04 field P5 مدة التجهيز بالأيام: E-008
- [ ] INV-04 field P7 إعدادات الموقع: E-004, E-506
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-71 | التكلفة الافتتاحية للمنتج تبدأ بها متوسط التكلفة. |
| A-72 | «مدة التجهيز بالأيام» للمنتج حسب الطلب تملأ موعد التسليم افتراضياً. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-001 | هذا الحقل مطلوب. |
| E-004 | أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى. |
| E-008 | أدخل عدداً صحيحاً أكبر من صفر. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-506 | أضف صورة واحدة على الأقل للعنصر المعروض على الموقع. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| products | المنتجات | name_ar، name_en، kind (ready، made_to_order)، quantity، avg_cost_fils، last_purchase_cost_fils، lead_days، location، is_active، إعدادات الموقع | branch_prices، purchase_lines |
| branch_prices | السعر لكل فرع | priceable_type، priceable_id، branch_id، price_fils | branches، الكتالوج والمخزون |
| inventory_movements | حركات الكميات | movable_type، movable_id، qty_change، reason (manual، sale، cancel، receipt، opening)، reference، user_id | inventory_items، products |
| media | الصور | owner_type، owner_id، collection، path، sort، uploaded_by | كل ما يحمل صوراً |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### INV-03 · المنتجات

**التعريف:** مثل INV-01 في المنصة والأدوار، والغرض إدارة المنتجات الجاهزة وحسب الطلب (BR-066). الدخول من القائمة «المنتجات»، والخروج إلى INV-04 وSUP-05.

**القائمة**

- الأعمدة: الصورة، الاسم، النوع (جاهز، حسب الطلب)، الموقع، الكمية (للجاهز)، متوسط التكلفة، سعر البيع في الفرعين، يظهر على الموقع، الحالة.

- الترتيب الافتراضي: الاسم؛ القابلة للترتيب: الاسم، الكمية، التكلفة، السعر. الفلاتر: النوع، الموقع، «الكمية صفر»، يظهر على الموقع، الحالة. البحث في: الاسم باللغتين.

- إجراءات الصف: النقر يفتح INV-04؛ «⋮»: «+ أمر شراء» (يفتح SUP-05 بالمنتج)، «تعطيل» أو «تفعيل»، «حذف». لا إجراءات جماعية. التصدير: CMP-11 باسم «المنتجات».

**الأزرار والإجراءات:** أزرار INV-01 من 1 إلى 6 بالسلوك نفسه مع استبدال «+ غرض» بـ «+ منتج» وINV-02 بـ INV-04، ويُضاف:

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 7 | «⋮» ثم «+ أمر شراء» | الصف | SA، AD، EM | المنتج نشط | يفتح SUP-05 والمنتج مضاف سطراً | — | — | — | تنقّل |

**الحالات:** CMP-04. فارغ: «لا توجد منتجات بعد.». **قواعد العمل:** BR-066، BR-161، BR-140. **الإشعارات:** لا توجد. **سجل التدقيق:** مثل INV-01.

**معايير القبول:** بافتراض فلتر «الكمية صفر»، عند التطبيق، فإن القائمة تعرض المنتجات الجاهزة النافدة فقط.

#### INV-04 · نموذج منتج

**التعريف:** صفحة لـ SA وAD وEM (WH لا وصول). الدخول من INV-03، والخروج إليها.

**الحقول:** الحقول 1 و 2 و 3 و 4 و 7 و 8 و 9 مطابقة لحقول INV-02 بالأرقام نفسها (الحقل 7 هنا «سعر البيع في كل فرع»)، والحقول المختلفة:

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| P1 | نوع المنتج · stock_type | اختيار: جاهز، حسب الطلب | نعم | — | E-001 | جاهز | — | SA، AD، EM | BR-066 |
| P2 | الكمية · quantity | عدد صحيح | نعم للجاهز | صفر فأكثر | E-001، E-008 | 0 | — | SA، AD، EM | لا يظهر للمنتج حسب الطلب؛ تغييره يُسجَّل «تعديل كمية» |
| P3 | تكلفة الوحدة الافتتاحية · opening_cost | CMP-07 | لا | صفر فأكثر | E-004 | فارغ | — | SA، AD، EM (عند الإنشاء فقط) | تبدأ منها متوسط التكلفة \[ASSUMPTION A-71\] |
| P4 | متوسط التكلفة · avg_cost | محسوب للقراءة | — | — | — | — | BR-161 | لا أحد | يُستخدم في ربح الحجز (BR-084) |
| P5 | مدة التجهيز بالأيام · lead_days | عدد صحيح | لا | صفر فأكثر | E-008 | فارغ | — | SA، AD، EM | للمنتج حسب الطلب؛ يملأ موعد التسليم في BKG-08 \[ASSUMPTION A-72\] |
| P6 | الوصف بالعربية والإنجليزية · description_ar/en | نصان (1000) | لا | — | E-009 | فارغ | — | SA، AD، EM | يظهر على الموقع |
| P7 | إعدادات الموقع | الثلاثة المشتركة في 6.7 | — | 6.7 | E-001، E-004، E-506 | 6.7 | — | SA، AD، EM | BR-170، BR-171 |

**الأزرار والإجراءات:** مطابقة لأزرار INV-02 من 1 إلى 5، مع رسالة الخطأ E-506 للحفظ.

**الحالات:** CMP-04. **قواعد العمل:** BR-010، BR-011، BR-066، BR-161، BR-170، BR-171، A-71، A-72، A-73. تحويل منتج من «جاهز» إلى «حسب الطلب» يُبقي كميته الحالية دون استخدام. **الإشعارات:** لا توجد. **سجل التدقيق:** مثل INV-02.

**معايير القبول:** (1) بافتراض تشغيل «يظهر على الموقع» دون اسم إنجليزي، عند الحفظ، فإن E-001 يظهر تحت الاسم الإنجليزي. (2) بافتراض منتج بـ 10 قطع متوسطها 2 د.أ، عند استلام 10 قطع بـ 3 د.أ، فإن المتوسط يصبح 2.500 والكمية 20.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- INV-03 «المنتجات»
  - Table columns: الصورة · الاسم ▲ · النوع · الموقع · الكمية · متوسط التكلفة · سعر البيع — فرع السوق · سعر البيع — فرع المول · على الموقع · الحالة
  - Buttons: منتج · تصدير · مسح · فلترة · × · إجراءات أكياس الحنة · إجراءات توزيعات شمع معطّر · إجراءات علب حنة مزيّنة · إجراءات لوحة ترحيب خشبية
- INV-04 «منتج جديد»
  - Fields and filters: الاسم بالعربية · الاسم بالإنجليزية · الوصف بالعربية · الوصف بالإنجليزية · الصور (حتى 10) الأولى هي المصغرة · الكاميرا · المعرض · نوع المنتج · جاهز · حسب الطلب · الموقع · الكمية · تكلفة الوحدة الافتتاحية · سعر البيع في فرع السوق · سعر البيع في فرع المول · يظهر على الموقع · ملاحظات · نشط
  - Buttons: رجوع · حفظ · إلغاء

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
