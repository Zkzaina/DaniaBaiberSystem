# Developer prompts — EP07 · Arrangements and documents

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP07 - Arrangements and documents" (24 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 45 | US-052 Print the contract | Must | US-014, US-034-a |
| 46 | US-053 Print a receipt for each payment | Must | US-035 |
| 78 | US-050 Record the organisation details of a booking | Should | US-030 |
| 79 | US-051 Issue the daily organisation sheet | Should | US-050, US-037-a |

---

## US-052 · Print the contract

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
US-052 · Print the contract  
Epic: EP07 Arrangements and documents · Priority: Must · Execution order: 45 of 99  
As a staff member (EM), I want to preview, print or download the contract of a booking at any stage, so that the customer signs a contract with the agreed items and terms.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-014 Maintain the contract template and terms
- US-034-a Add catalogue lines (package, service, kosha) with editable prices

### SCOPE
Functional requirements (FSD screen and action numbers): DOC-01 (all actions); BKG-07 actions #9; BKG-01 actions #14  
Out of scope: contract text (US-014); receipts (US-053)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a booking with 3 ceremony elements filled out of a list of 10, when DOC-01 opens, then the 3 elements show with their values and the other 7 read «لا ينطبق». (DOC-01, BR-044)  
AC-2. Given a booking with a freelancer paid 40 and supplier stock costing 60, when the PDF is downloaded, then the file holds neither amount nor the supplier's name. (DOC-01, BR-071)  
AC-3. Given a draft booking, when the contract is previewed, then the mark «مسودة» shows on every page. (DOC-01, BR-070)  
AC-4. Given a cancelled or postponed booking, when the contract is printed, then it prints with a matching watermark. (BR-070, A-83)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-4: A-83 and the prototype put the «مؤجل» watermark only on a booking postponed without a new date. A postponed booking with a new date prints without a watermark. Test three cases: «مسودة», «ملغى», and «مؤجل» without a date.
- [تعديل مراجعة] Sections 6 and 7 need fines (US-039, order 75) and the security deposit (US-038, order 74), which are built later. For now: «الإجمالي المستحق» equals the final price, no fine lines are shown, and the security section reads «لا يوجد تأمين.» for event and rental bookings. Add to US-038 and US-039 a criterion that DOC-01 shows their data.
- [تعديل مراجعة] Follow the gaps log decisions. Supplier items and other requests are listed by name, without supplier name or price. External payments are hidden. «عناصر الحفل» shows for event bookings only. The items section is hidden for henna bookings. The payments table lists confirmed and pending payments (pending marked «بانتظار التأكيد») and leaves out cancelled ones.
- [تعديل مراجعة] BR-071 on the server: the view model of the contract must not load any cost, payable, supplier or profit field, so a direct request cannot expose them. AC-2: assert on the rendered HTML and on the text extracted from the PDF (for example with smalot/pdfparser) that 40, 60 and the supplier name are absent. Check that the Arabic text extracts readably with the chosen PDF engine.
- [تعديل مراجعة] AC-3 (watermark on every page): build a booking whose contract runs to at least two pages, and check the page count and the watermark on each page in the PDF. Visual placement is manual QA. Also build the footer «صفحة {س} من {ص}» and the issue time.
- [تعديل مراجعة] «تنزيل PDF» names the file {رقم الحجز}-عقد.pdf. Send the Arabic file name with Content-Disposition filename* (UTF-8). Opening the share sheet on a phone is manual QA. Errors use E-701. Print and download each write an audit line with the booking number.
- [تعديل مراجعة] Empty terms in SET-06 show W-701 above the preview, and W-701 is not printed. Replace the placeholders that earlier stories left for BKG-07 #9 and BKG-01 #14. The contract is available for every booking type and status (FSD DOC-01, BKG-07 #9).
- [تعديل مراجعة] Team decision, not for the developer: FSD 6.10 builds the contract from current data on every request, so a reprint uses the current SET-06 terms, not the terms the customer signed. The team must confirm this or ask for a stored copy of the terms at confirmation. Until they answer, build as the FSD says and record it in the PR.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-044** عناصر الحفل للعقد: قائمة قياسية تعدلها المديرة. الموظفة تُدخل تفاصيل المطلوب…
- **BR-070** زر «طباعة العقد» متاح في أي مرحلة بعد إنشاء الحجز. العقد بتصميم يُعدّه…
- **BR-071** العقد لا يُظهر التكاليف ولا مستحقات الفري لانسرز، لأن الزبون يحتفظ بنسخة منه

Workflow (Workflow Document v1.3): WF-24  
Data (ERD v0.1 tables): bookings, booking_items, booking_contract_elements, contract_elements  
Non-functional constraints (FSD §12):
- NFR-10 (Privacy): Contract and organisation report show no costs (BR-071); internal photos not public (§7.2)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] DOC-01 #2 «طباعة»: E-701
- [ ] DOC-01 #3 «تنزيل PDF»: S-003, E-701
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-83 | علامة مائية على عقد المسودة والملغى والمؤجل بلا موعد. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-701 | تعذّر تجهيز المستند. حاول مرة أخرى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-003 | تم تجهيز الملف. |
| S-124 | أُعيد إرسال الرسالة. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |
| W-701 | لم تُضف شروط التعامل بعد من الإعدادات. |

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
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_items | بنود الحجز | booking_id، line_type (package، service، kosha، inventory_item، product، external_item، other_request)، ref_id، name_snapshot، qty، unit_price_fils، total_fils، parent_line_id (لبنود الباقة)، kosha_options (نص)، product_status (للمنتج حسب الطلب)، delivery_due_at، supplier_id، cost_fils، supplier_receive_at، supplier_return_at، supplier_confirmed_at، supplier_return_status، notes | bookings، catalog، suppliers |
| booking_contract_elements | عناصر الحفل | booking_id، element_id، value | contract_elements |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### DOC-01 · معاينة العقد وطباعته

**التعريف**

- المنصة: صفحة معاينة طباعة على الحاسوب والهاتف.

- الأدوار: SA وAD وEM: معاينة وطباعة وتنزيل PDF. WH لا وصول.

- الغرض: عقد الحجز بكل تفاصيله التعاقدية وشروط التعامل.

- الدخول من: BKG-07 زر «طباعة العقد»، وBKG-01 «⋮» ثم «طباعة العقد». متاح في كل حالات الحجز وكل أنواعه (BR-070).

- الخروج إلى: BKG-07.

**التخطيط (من الأعلى للأسفل، صفحة A4 عمودية):**

1. الترويسة: شعار دانيا بيبرس، اسم الفرع وعنوانه ورقم هاتفه (SET-03)، «عقد حجز» ورقم الحجز DB-سنة-تسلسل وتاريخ الإصدار.

2. بيانات العميل: الاسم والرقم، أو «—» لكل ما لم يُدخل (BR-021).

3. بيانات الحجز: النوع، نوع المناسبة، التاريخ ووقت البداية والنهاية، المكان ورابطه نصاً، وللتأجير تاريخا التسليم والإرجاع وطريقة التسليم.

4. عناصر الحفل: جدول بكل عناصر القائمة المرجعية (SET-04) بترتيبها؛ ما أدخلته الموظفة يظهر بقيمته، والباقي «لا ينطبق» (BR-044). لا يظهر هذا القسم لحجز رسم الحنة والبيع.

5. البنود: الاسم، الكمية، الخيارات المختارة للكوشة، ووسم «ضمن الباقة» لسطور الباقة؛ دون سعر لكل سطر، ودون المخزون الخارجي والطلبات الأخرى بأسماء مورديها \[ASSUMPTION A-82\].

6. المبالغ: السعر النهائي، الغرامات الفعّالة (سطر لكل غرامة)، الإجمالي المستحق، جدول الدفعات المؤكدة والمنتظرة (التاريخ، النوع، الطريقة، المبلغ) دون الملغاة، المدفوع، المتبقي.

7. التأمين: المبلغ، النوع (مسترد أو غير مسترد)، وحالته (محتجز، مُرجَع، مخصوم منه) (BR-084).

8. شروط التعامل: نص SET-06 كما هو (الإلغاء، العربون، التأمين، الغرامات).

9. التوقيعات: «توقيع العميل» و«عن دانيا بيبرس» واسم الموظفة المسؤولة.

10. التذييل: «صفحة {س} من {ص}» ووقت الإصدار.

حجز «مسودة» يحمل علامة مائية «مسودة»، و«ملغى» يحمل «ملغى»، و«مؤجل» بلا موعد يحمل «مؤجل» \[ASSUMPTION A-83\].

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | يعود إلى BKG-07 | — | — | — | تنقّل |
| 2 | «طباعة» | شريط أعلى المعاينة | SA، AD، EM | المعاينة محمّلة | يفتح نافذة الطباعة في المتصفح بتنسيق A4 | — | — | E-701 | قيد سجل «طباعة العقد» |
| 3 | «تنزيل PDF» | شريط أعلى المعاينة | SA، AD، EM | المعاينة محمّلة | يولّد ملف PDF باسم {رقم الحجز}-عقد.pdf وينزّله (على الهاتف يفتح المشاركة) | — | S-003 | E-701، E-900 | قيد سجل «تنزيل العقد» |

**الحالات:** التحميل: هيكل صفحة A4 رمادي. الخطأ والصلاحية والإنترنت: CMP-04 (بدون إنترنت تبقى المعاينة المحمّلة قابلة للطباعة). شروط فارغة في SET-06: يظهر القسم 8 بعنوانه فقط مع تنبيه للمستخدمة فوق المعاينة «لم تُضف شروط التعامل بعد من الإعدادات.» (W-701) ولا يُطبع التنبيه.

**قواعد العمل:** BR-070، BR-071، BR-044، BR-084، A-82، A-83. لا يُعرض أي حقل تكلفة أو مستحق أو ربح حتى لو طُلب الملف مباشرة (يُفحص في الخادم). **الإشعارات:** لا توجد. **سجل التدقيق:** طباعة وتنزيل مع رقم الحجز والمستخدم.

**معايير القبول**

1. بافتراض حجز فيه 3 عناصر حفل مدخلة من قائمة من 10، عند فتح DOC-01، فإن العناصر الثلاثة تظهر بقيمها والسبعة الباقية «لا ينطبق».

2. بافتراض حجز فيه فري لانسر بأجر 40 ومخزون خارجي بتكلفة 60، عند تنزيل PDF، فإن الملف لا يحوي المبلغين ولا اسم المورد.

3. بافتراض حجز مسودة، عند المعاينة، فإن علامة «مسودة» تظهر على كل صفحة.

(Only actions #9 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 9 | «طباعة العقد» | شريط الإجراءات أو «المزيد» | SA، AD، EM | دائماً؛ الحجز الملغى يُطبع بعلامة مائية «ملغى» (A-83) | يفتح DOC-01 | — | — | — | — |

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

(Only actions #14 of BKG-01 belong to this story; the other action rows are omitted.)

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
| 14 | «⋮» ثم «طباعة العقد» | الصف | SA، AD، EM | دائماً؛ الحجز الملغى يُطبع بعلامة مائية «ملغى» (A-83) | يفتح DOC-01 | — | — | — | — |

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
- DOC-01 «عقد الحجز DB-2026-0101»
  - Table columns: العنصر · التفاصيل · البند · الكمية · التاريخ · النوع · الطريقة · المبلغ
  - Buttons: طباعة · تنزيل PDF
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

## US-053 · Print a receipt for each payment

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
US-053 · Print a receipt for each payment  
Epic: EP07 Arrangements and documents · Priority: Must · Execution order: 46 of 99  
As a staff member (EM), I want to print or download a receipt for each customer payment, so that the customer has proof of every amount she paid.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment

### SCOPE
Functional requirements (FSD screen and action numbers): DOC-02 (all actions)  
Out of scope: contract (US-052)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a 500 JOD booking with 100 paid and then a payment of 150, when the receipt of the second payment is printed, then «المدفوع حتى هذه الدفعة» reads 250 and «المتبقي» 250. (DOC-02, BR-072)  
AC-2. Given a cancelled payment, when its receipt is printed, then the mark «ملغى» shows. (DOC-02, BR-095)  
AC-3. Given any receipt, when it is printed, then its number is the number of the payment's revenue entry. (A-84)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-2 has no way in from the screens: BKG-07 #36 offers «إيصال» only for non-cancelled payments, and the prototype hides «إيصال» for cancelled entries in FIN-01. Cancelling a payment from FIN-01 (#6) also comes only with US-065 (order 53). Test AC-2 with a seeded cancelled payment opened by its DOC-02 route, and report the missing entry point to the team.
- [تعديل مراجعة] «المدفوع حتى هذه الدفعة» = the sum of the booking's non-cancelled payments (confirmed and pending) with paid_at up to this payment's, tie-broken by id. «المتبقي بعدها» = total due (final price + active fines) − that sum, never below 0. This is how the prototype computes them; test AC-1 with it.
- [تعديل مراجعة] Amount in words: build one tested helper ported from the prototype's moneyWords: دينار أردني واحد / ديناران أردنيان / 3–10 دنانير أردنية / 11+ and round hundreds ديناراً أردنياً / فلساً for the fils part, ending «فقط لا غير». Test at least 1, 2, 5, 11, 50, 100, 150, 1000 and 150.250.
- [تعديل مراجعة] Wire the entry points: BKG-07 #36 «إيصال» (a placeholder from US-035) and the «طباعة الإيصال» button in S-109 after a payment is recorded. FIN-01 «⋮ إيصال» comes with US-065, only for incoming entries linked to a booking (gaps log). Add it to US-065.
- [تعديل مراجعة] No receipt for outgoing transactions or «رد تأمين» (the server refuses them). Payment methods and kinds added later (loyalty points in US-084, fine in US-039) only need their labels here. Never print the points balance (BR-195).
- [تعديل مراجعة] Layout per A-84 and the prototype: half A4 landscape on an A4 sheet with a cut line. File name {رقم الحجز}-إيصال-{رقم الحركة}.pdf. Audit «طباعة إيصال» and «تنزيل إيصال». The receipt number is the transactions.number created in US-035 (AC-3).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-072** الطباعة أو الحفظ PDF، وإيصال قبض لكل دفعة بالطريقة نفسها
- **BR-095** الحركات المؤكدة لا تُحذف؛ الإلغاء يُبقيها ظاهرة بحالة «ملغاة» مع من ألغاها ومتى

Workflow (Workflow Document v1.3): WF-24, WF-16  
Data (ERD v0.1 tables): booking_payments, transactions, bookings  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-84 | الإيصال نصف صفحة A4، ورقمه رقم حركة الإيراد. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| S-109 | تم تسجيل الدفعة {المبلغ} د.أ. |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### DOC-02 · إيصال قبض

**التعريف**

- المنصة: صفحة معاينة طباعة، بحجم نصف A4 أفقي على ورقة A4 \[ASSUMPTION A-84\].

- الأدوار: SA وAD وEM: معاينة وطباعة وتنزيل. WH لا وصول.

- الغرض: إيصال لكل دفعة مقبوضة من الزبون (BR-072).

- الدخول من: BKG-07 تبويب «الدفعات» أيقونة «إيصال» على السطر، ورسالة نجاح تسجيل الدفعة S-109 بزر «طباعة الإيصال»، وFIN-01 «⋮» ثم «إيصال» للحركات الداخلة المرتبطة بحجز.

- الخروج إلى: الصفحة السابقة.

**المحتوى:** شعار دانيا بيبرس وبيانات الفرع؛ «إيصال قبض» ورقمه (رقم الحركة في الإيرادات)؛ التاريخ والوقت؛ «استلمنا من» اسم العميل أو «—»؛ المبلغ رقماً وكتابةً بالعربية («خمسون ديناراً أردنياً فقط لا غير»)؛ النوع (عربون، دفعة، تأمين، غرامة)؛ الطريقة (نقداً، كليك، تحويل بنكي، رصيد العميل، نقاط الولاء؛ دون رصيد النقاط، BR-195)؛ رقم الحجز ونوعه وتاريخه؛ السعر النهائي والمدفوع حتى هذه الدفعة والمتبقي بعدها؛ اسم المستلِمة وتوقيعها. الدفعة الملغاة يُطبع إيصالها بعلامة مائية «ملغى»، والمنتظرة التأكيد تُطبع عادياً.

**الأزرار والإجراءات:** الأزرار 1 إلى 3 مطابقة لأزرار DOC-01 بالأرقام نفسها، واسم الملف {رقم الحجز}-إيصال-{رقم الحركة}.pdf، وقيد السجل «طباعة إيصال» أو «تنزيل إيصال».

**الحالات:** مثل DOC-01. **قواعد العمل:** BR-072، BR-094. الإيصال لا يظهر لحركات المصروف ولا لحركات «رد تأمين». **الإشعارات:** لا توجد. **سجل التدقيق:** طباعة وتنزيل.

**معايير القبول:** (1) بافتراض حجز سعره 500 دُفع منه 100 ثم سُجلت دفعة 150، عند طباعة إيصال الدفعة الثانية، فإن «المدفوع حتى هذه الدفعة» 250 و«المتبقي» 250. (2) بافتراض دفعة ملغاة، عند طباعة إيصالها، فإن علامة «ملغى» تظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- DOC-02 «إيصال قبض»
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

## US-050 · Record the organisation details of a booking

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
US-050 · Record the organisation details of a booking  
Epic: EP07 Arrangements and documents · Priority: Should · Execution order: 78 of 99  
As a staff member (EM), I want to record the arrangement details of an event by category, so that the team gets complete arrangements for each party.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-030 Create an event booking as a draft

### SCOPE
Functional requirements (FSD screen and action numbers): ORG-01 (all actions); BKG-07 actions #8, #20; BKG-01 actions #13  
Out of scope: the day report (US-051)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a booking at «قاعة النخيل» and the category «المكان» marked for auto-fill, when staff open ORG-01 for the first time, then the «المكان» line exists with «قاعة النخيل» and the time field is filled from the booking. (ORG-01, BR-042)  
AC-2. Given the field «المطلوب» is selected, when staff tap «إدراج» next to «سارة», then the name is inserted into the field without typing. (ORG-01, BR-041)  
AC-3. Given a line added without a value, when staff tap «حفظ», then E-001 shows under it. (ORG-01)  
AC-4. Given a completed booking, when the window opens, then the fields are read-only and «حفظ» is not shown. (ORG-01, A-27)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Several parties per booking (FSD §10 party_no, ERD C-33) is not in ORG-01 or the prototype. Build one booking_organizations row per event booking (party_no = 1) and no multi-party screen until the team answers C-33.
- [تعديل مراجعة] Do not store the defaults. Until staff save ORG-01, read the time («{البداية} – {النهاية}») and the auto-filled «المكان» line (SET-04 category flagged «يُعبّأ من مكان الحجز») live from the booking, as the prototype does, so that ORG-02 shows them and later venue or time changes carry through. An emptied time field falls back to the booking time. «استعادة من الحجز» shows only when the value differs from the booking.
- [تعديل مراجعة] The «الفريق» section and «إدراج» (AC-2) read booking_assignments and costume colours from US-037-a and US-037-c, both built earlier (orders 32 and 34); seed an assigned «سارة» for AC-2. «إدراج» inserts at the cursor of the last focused field, otherwise into the last value field. AC-2 is a browser test (Pest browser plugin).
- [تعديل مراجعة] Read-only for completed and cancelled bookings (FSD ORG-01, AC-4); test both. ORG-01 opens for event bookings only; refuse henna, rental and sale bookings on the server.
- [تعديل مراجعة] E-201 (category already added): add a unique index on (booking_organization_id, category_id) in booking_organization_values. A category deactivated in SET-04 cannot be added again, but it stays shown with its value where it was used (A-58).
- [تعديل مراجعة] Save shows S-201, sends no message, and writes «تعديل التنظيمات» for each added, changed or removed line with the old and new values. Replace the placeholders for BKG-07 #8, #20 and BKG-01 #13. Empty texts: «لم تُضَف تصنيفات بعد. تضيفها المديرة من الإعدادات.» and «لم يُعيَّن أحد بعد.».

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-041** زر «التنظيمات» يظهر داخل الحجز بعد إنشائه ويفتح نافذة منبثقة: تختار الموظفة…
- **BR-042** «الوقت» و«المكان» يُعبَّآن تلقائياً من بيانات الحجز، وتستطيع الموظفة تفصيلهما…

Workflow (Workflow Document v1.3): WF-23  
Data (ERD v0.1 tables): booking_organizations, booking_organization_values, organization_categories  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Several parties per booking (FSD §10 party_no) is ERD conflict C-33.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] ORG-01 #2 «+ تصنيف»: E-201
- [ ] ORG-01 #5 «حفظ»: S-201
- [ ] ORG-01 field 2 التصنيف: E-201
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-27 | الحجز المنتهي للقراءة عدا الغرامات والدفعات ورد التأمين. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-201 | هذا التصنيف مضاف مسبقاً. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-124 | أُعيد إرسال الرسالة. |
| S-201 | تم حفظ التنظيمات. |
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
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |
| CMP-15 | تبويب «السجل» | قائمة تغييرات السجل من سجل التدقيق، الأحدث أولاً: التاريخ والوقت، المستخدم، الإجراء، الحقل، القيمة السابقة، القيمة الجديدة. يظهر لـ SA وAD فقط (BRD 5، ملاحظة 3). فارغ: «لا توجد تغييرات مسجلة.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| booking_organizations | التنظيمات (صف لكل حفلة) | booking_id، party_label، party_no، time_text، transport_text، participants_text | booking_organization_values |
| booking_organization_values | قيم تصنيفات التنظيمات | organization_id، category_id، value | organization_categories |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### ORG-01 · التنظيمات

**التعريف**

- الوحدة: التنظيمات · المنصة: نافذة منبثقة كبيرة (شاشة كاملة على الهاتف).

- الأدوار: SA وAD وEM: إضافة وتعديل وحذف التصنيفات وقيمها. WH: لا وصول.

- الغرض: إدخال تنظيمات حجز مناسبة بعد إنشائه (BR-041).

- الدخول من: «التنظيمات» و«فتح التنظيمات» في BKG-07، و«⋮ التنظيمات» في BKG-01، والنقر على صف في ORG-02.

- الخروج إلى: الشاشة التي فتحتها.

- الوضع: للقراءة فقط إذا كان الحجز منتهياً أو ملغى.

**التخطيط**

1. الترويسة: «التنظيمات — {رقم الحجز}» وتحتها التاريخ والمكان، و«×».

2. قسم «الفريق»: أسماء المعيّنين بأدوارهم وألوان لباسهم للقراءة، وبجانب كل اسم زر «إدراج».

3. حقل «الوقت».

4. سطور التصنيفات المضافة، كل سطر: اسم التصنيف، حقل القيمة، زر «×».

5. زر «+ تصنيف».

6. الأزرار: «حفظ»، «إلغاء».

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الوقت · org_time_text | نص متعدد الأسطر (255) | لا | — | E-009 | «{البداية} – {النهاية}» من الحجز | BKG-03 | SA، AD، EM | يمكن تفصيله (مثل الدخلة الأولى والثانية). إذا فُرّغ يعود للقيمة الافتراضية |
| 2 | التصنيف · category_id (لكل سطر) | للقراءة بعد الإضافة | — | لا يتكرر في الحجز | E-201 | — | SET-04 «تصنيفات التنظيمات» | — | BR-040 |
| 3 | قيمة التصنيف · value (لكل سطر) | نص متعدد الأسطر (500) | نعم للسطر المضاف | — | E-001، E-009 | فارغ، أو مكان الحجز لتصنيف «المكان» | كتابة يدوية أو «إدراج» أسماء الفريق | SA، AD، EM | نص حر (BR-041، BR-042) |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إدراج» بجانب اسم | قسم الفريق | SA، AD، EM | يوجد حقل قيمة محدد أو حقل الوقت، والوضع ليس للقراءة | يضيف «{الاسم}» مكان المؤشر في آخر حقل نُقر فيه، وإن لم يوجد يضيفه لآخر حقل قيمة | — | — | — | — |
| 2 | «+ تصنيف» | أسفل السطور | SA، AD، EM | بقيت تصنيفات نشطة غير مضافة | يفتح قائمة التصنيفات غير المضافة، والاختيار يضيف سطراً ويضع المؤشر في قيمته | — | — | E-201 | سطر جديد |
| 3 | «×» على سطر تصنيف | السطر | SA، AD، EM | الوضع ليس للقراءة | يزيل السطر من النافذة (يُطبَّق عند الحفظ)، فيظهر في التقرير «لا ينطبق» | — | — | — | — |
| 4 | «استعادة من الحجز» | بجانب حقل الوقت وسطر «المكان» | SA، AD، EM | القيمة تختلف عن بيانات الحجز | يعيد القيمة من الحجز | — | — | — | — |
| 5 | «حفظ» | أسفل النافذة | SA، AD، EM | الوضع ليس للقراءة | يتحقق ويحفظ كل السطور | — | S-201 «تم حفظ التنظيمات.» | E-001، E-009، E-905، E-900 | تنظيمات الحجز، وقيد سجل بالقيم السابقة والجديدة. لا تُرسل رسائل |
| 6 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. لا توجد تصنيفات في القائمة المرجعية: «لم تُضَف تصنيفات بعد. تضيفها المديرة من الإعدادات.»؛ لا فريق معيّن: «لم يُعيَّن أحد بعد.».

**قواعد العمل:** BR-041، BR-042؛ التنظيمات لحجوزات «المناسبة» فقط؛ التصنيف المعطّل في SET-04 لا يُضاف لحجوزات جديدة ويبقى ظاهراً بقيمته في الحجوزات التي استخدمته \[ASSUMPTION A-58\].

**الإشعارات:** لا توجد. **سجل التدقيق:** «تعديل التنظيمات» لكل سطر أُضيف أو عُدّل أو حُذف.

**معايير القبول**

1. بافتراض حجز مكانه «قاعة النخيل» وتصنيف «المكان» مؤشّر للتعبئة التلقائية، عندما تفتح الموظفة ORG-01 لأول مرة، فإن سطر «المكان» موجود بقيمة «قاعة النخيل» وحقل الوقت معبأ من الحجز.

2. بافتراض حقل «المطلوب» محدد، عندما تنقر «إدراج» بجانب «سارة»، فإن الاسم يُضاف في الحقل دون كتابة.

3. بافتراض سطر مضاف بلا قيمة، عندما تنقر «حفظ»، فإن E-001 يظهر تحته.

4. بافتراض حجز منتهٍ، عندما تفتح النافذة، فإن الحقول للقراءة وزر «حفظ» لا يظهر.

(Only actions #8, #20 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 8 | «التنظيمات» | شريط الإجراءات | SA، AD، EM | حجز مناسبة | يفتح ORG-01 (للقراءة فقط إن كان منتهياً أو ملغى) | — | — | — | — |
| 20 | «فتح التنظيمات» | الملخص | SA، AD، EM | مناسبة | يفتح ORG-01 | — | — | — | — |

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

(Only actions #13 of BKG-01 belong to this story; the other action rows are omitted.)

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
| 13 | «⋮» ثم «التنظيمات» | الصف | SA، AD، EM | حجز مناسبة ليس ملغى | يفتح ORG-01 | — | — | — | — |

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
- ORG-01 «التنظيمات — DB-2026-0101» (window)
  - Fields and filters: الفريق · الوقت
  - Buttons: إغلاق · إدراج · استعادة من الحجز · إزالة المطلوب · إزالة المكان · إزالة الزفة · تصنيف · حفظ · إلغاء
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

## US-051 · Issue the daily organisation sheet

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
US-051 · Issue the daily organisation sheet  
Epic: EP07 Arrangements and documents · Priority: Should · Execution order: 79 of 99  
As a staff member (EM), I want to issue the day's arrangements sheet for all events of a date, so that the team has one printable plan for the day.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-050 Record the organisation details of a booking
- US-037-a Assign, edit and remove team members

### SCOPE
Functional requirements (FSD screen and action numbers): ORG-02 (all actions); BKG-01 actions #2  
Out of scope: report centre versions (US-077, US-078)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 3 confirmed parties tomorrow, two of them with the category «المطلوب», when the report is issued for tomorrow, then the «المطلوب» column shows and the third cell reads «لا ينطبق». (ORG-02, BR-043)  
AC-2. Given the category «الزفة» is not used by any party that day, when the report is issued, then its column is not shown. (ORG-02, BR-043)  
AC-3. Given Sara is assigned in red in two parties, when the report is issued, then her name shows once under «أحمر» in «لباس الفرقة» and she is counted once in the number of participants. (ORG-02, BR-047)  
AC-4. Given a draft on the same day, when the report is issued, then the draft is not in it. (ORG-02, A-24)  
AC-5. Given a graduation party with no customer, when the report is issued, then the «الحفلة» column shows «تخرج». (ORG-02, BR-146)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Rows: event bookings that are confirmed or completed on the chosen date (A-57); leave out drafts (AC-4), cancelled bookings, and bookings postponed without a date. Add tests for cancelled and for postponed without a date. Pick the date by the local start date in Asia/Amman (an event that ends after midnight belongs to its start date), filter by branch, and sort by start time and then booking number. «رقم الحفلة» is the position in that order.
- [تعديل مراجعة] Column order (gaps log): رقم الحفلة، الحفلة، الوقت، المشاركون، المواصلات, then one column for each category used that day, in the manager's SET-04 order. «الحفلة» shows the customer name, or the event type when there is no customer (AC-5).
- [تعديل مراجعة] Participants: freelancers and staff users, grouped by costume colour; people without a colour go under «بدون لون»; a party with no assignments shows «بدون فري لانسر» (BR-045). As the gaps log decided, the driver shows under «المواصلات» only and is not counted. The «لباس الفرقة» section and «المشاركون اليوم: {العدد}» count each person once (AC-3).
- [تعديل مراجعة] Use the defaults from US-050 when ORG-01 was never saved: the booking time, and «المكان» from the booking venue. Show no amounts and no phone numbers.
- [تعديل مراجعة] Print (A4 landscape, header repeated on each page), «حفظ PDF» «تنظيمات_{yyyy-mm-dd}.pdf», «حفظ صورة» (PNG) and «مشاركة» (phone only) use CMP-12 from EN-01d. These buttons are disabled when the day has no parties. Check the PNG output and the share sheet by manual QA. Audit «طباعة تقرير» or «تصدير تقرير» with the date.
- [تعديل مراجعة] Wire the entry points: BKG-01 #2 «إصدار التنظيمات» and the «المزيد» menu entry (replace the US-088 placeholder). RPT-01 comes with US-077. Clicking a row opens ORG-01 and the report is rebuilt after saving.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-043** زر «إصدار التنظيمات» في صفحة الحجوزات ليوم واحد فقط. كل صف حفلة (لا وقت)،…
- **BR-047** لون اللباس: قائمة ألوان تعدلها المديرة، وفي الحجز يُعيَّن لون لكل مجموعة من…
- **BR-048** المواصلات في الحجز: سائق (فري لانسر بدور سائق، أو موظفة، أو المديرة) أو…
- **BR-146** تقرير التنظيمات اليومي (BR-043) بشكل الجدول الحالي، تقرير مستقل عن تقارير…

Workflow (Workflow Document v1.3): WF-23  
Data (ERD v0.1 tables): bookings, booking_organizations, booking_organization_values, booking_assignments  
Non-functional constraints (FSD §12):
- NFR-10 (Privacy): Contract and organisation report show no costs (BR-071); internal photos not public (§7.2)
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] ORG-02 #3 حقل التاريخ وقائمة الفرع: E-005
- [ ] ORG-02 #5 «حفظ PDF»: S-003
- [ ] ORG-02 #6 «حفظ صورة»: S-003
- [ ] ORG-02 field 1 التاريخ: E-005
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
| CMP-12 | الطباعة وPDF والصورة | معاينة بحجم A4 (عمودي، أو أفقي للتقارير العريضة) بشعار دانيا بيبرس وبيانات الفرع في الأعلى، ورقم الصفحة وتاريخ ووقت الإصدار في الأسفل. الأزرار: «طباعة» (نافذة طباعة الجهاز)، «حفظ PDF» (تنزيل)، «حفظ صورة» (PNG، للتقارير فقط)، «مشاركة» على الهاتف (قائمة المشاركة في الجهاز مع ملف PDF أو الصورة)، «إغلاق» يعود للشاشة السابقة. خطأ التوليد E-900 |
| CMP-13 | شارات الحالة | شارة بنص الحالة ولونها، ولا يُعتمد على اللون وحده. الحجز: مسودة رمادي، مؤكد أزرق، مؤجل برتقالي، مُسلَّم بنفسجي، مُرجَع سماوي، منتهٍ أخضر، ملغى أحمر. الإيراد: بانتظار التأكيد برتقالي، مؤكد أخضر، ملغى أحمر. المدفوع: مستحق برتقالي، مدفوع أخضر، ملغى أحمر. وسوم إضافية: «بدون فري لانسر» أحمر فاتح، «معدّلة» برتقالي، «غير مؤكد» أصفر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| booking_organizations | التنظيمات (صف لكل حفلة) | booking_id، party_label، party_no، time_text، transport_text، participants_text | booking_organization_values |
| booking_organization_values | قيم تصنيفات التنظيمات | organization_id، category_id، value | organization_categories |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### ORG-02 · إصدار التنظيمات (تقرير التنظيمات اليومي)

**التعريف**

- الوحدة: التنظيمات · المنصة: صفحة تعرض التقرير، ومعاينة طباعة A4 أفقية (CMP-12).

- الأدوار: SA وAD وEM: عرض وطباعة وحفظ ومشاركة. WH: لا وصول.

- الغرض: إصدار جدول تنظيمات يوم واحد بشكل الجدول الحالي، تشاركه الموظفة بنفسها (BR-043، BR-146).

- الدخول من: «إصدار التنظيمات» في BKG-01، وقائمة «المزيد»، وRPT-01.

- الخروج إلى: ORG-01 بالنقر على صف، أو الشاشة السابقة.

**التخطيط**

1. شريط التحكم: التاريخ (يوم واحد، افتراضياً اليوم) مع سهمي «اليوم السابق» و«اليوم التالي»، الفرع (الكل افتراضياً)، أزرار CMP-12.

2. العنوان: «تنظيمات يوم {اسم اليوم} {التاريخ}» بشعار دانيا بيبرس.

3. الجدول: صف لكل حفلة، بالأعمدة حسب جدول «مصادر القيم» أعلاه، مرتبة حسب وقت البداية. المشاركون يُعرضون مجمّعين حسب اللون، مثل: «أحمر: سارة (طبالة)، ليلى (عضو فرقة)»، ومن لا لون له تحت «بدون لون». الحفلة بلا تعيينات يظهر في خانة المشاركين لها «بدون فري لانسر» (BR-045).

4. أسفل الجدول: قسم «لباس الفرقة» (لكل لون، أسماء من يلبسه ذلك اليوم دون تكرار)، ثم «المشاركون اليوم: {العدد}» مع الأسماء دون تكرار (BR-043).

**الحقول (الفلاتر)**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التاريخ · date | تاريخ | نعم | يوم واحد | E-001، E-005 | اليوم | — | SA، AD، EM | BR-043 ليوم واحد فقط |
| 2 | الفرع · branch_id | قائمة: الكل، فرع السوق، فرع المول | لا | — | — | الكل | SET-03 | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الرجوع | الترويسة | SA، AD، EM | دائماً | CMP-01 | — | — | — | تنقّل |
| 2 | «اليوم السابق» و«اليوم التالي» | بجانب التاريخ | SA، AD، EM | دائماً | يغيّر التاريخ يوماً ويعيد التوليد | — | — | E-900 | تحديث التقرير |
| 3 | حقل التاريخ وقائمة الفرع | شريط التحكم | SA، AD، EM | دائماً | التغيير يعيد التوليد | — | — | E-005، E-900 | تحديث التقرير |
| 4 | «طباعة» | شريط التحكم | SA، AD، EM | يوجد صف واحد على الأقل | CMP-12 (A4 أفقي) | — | — | E-900 | قيد سجل «طباعة تقرير» |
| 5 | «حفظ PDF» | شريط التحكم | SA، AD، EM | يوجد صف | CMP-12، اسم الملف «تنظيمات\_{yyyy-mm-dd}.pdf» | — | S-003 | E-900 | قيد سجل |
| 6 | «حفظ صورة» | شريط التحكم | SA، AD، EM | يوجد صف | CMP-12 (PNG) | — | S-003 | E-900 | قيد سجل |
| 7 | «مشاركة» | شريط التحكم (هاتف) | SA، AD، EM | يوجد صف | يفتح قائمة المشاركة بالملف (CMP-12) | — | — | E-900 | الموظفة تشارك بنفسها، والنظام لا يرسل شيئاً (BR-043) |
| 8 | النقر على صف حفلة | الجدول على الشاشة | SA، AD، EM | دائماً | يفتح ORG-01 للحجز، وبعد الحفظ يُعاد توليد التقرير | — | — | — | — |

**القائمة:** الصفوف حجوزات «المناسبة» بحالة مؤكد أو منتهٍ في التاريخ المختار، دون المسودات والملغاة والمؤجلة بلا موعد \[ASSUMPTION A-57\]؛ الترتيب حسب وقت البداية ثم رقم الحجز، ولا ترتيب يدوي؛ لا بحث ولا ترقيم (كل الصفوف في صفحة واحدة، والطباعة تنقسم على صفحات مع تكرار رأس الجدول)؛ لا إجراءات جماعية.

**الحالات:** CMP-04. فارغ: «لا توجد حفلات مؤكدة في هذا اليوم.» وأزرار الطباعة معطلة.

**قواعد العمل:** BR-043، BR-146 (تقرير مستقل عن تقارير التنظيم RPT-02 وRPT-03)، BR-047، BR-048. لا تظهر في التقرير أي مبالغ أو أرقام هواتف.

**الإشعارات:** لا توجد. **سجل التدقيق:** «طباعة تقرير» أو «تصدير تقرير» مع التاريخ.

**معايير القبول**

1. بافتراض 3 حفلات مؤكدة غداً، اثنتان منها فيهما تصنيف «المطلوب»، عندما يُصدَر التقرير للغد، فإن عمود «المطلوب» يظهر والخانة الثالثة «لا ينطبق».

2. بافتراض تصنيف «الزفة» لم يُستخدم في أي حفلة ذلك اليوم، عند الإصدار، فإن عموده لا يظهر.

3. بافتراض سارة معيّنة باللون الأحمر في حفلتين، عند الإصدار، فإن اسمها يظهر مرة واحدة تحت «أحمر» في «لباس الفرقة»، وتُحسب مرة واحدة في عدد المشاركين.

4. بافتراض مسودة في اليوم نفسه، عند الإصدار، فإنها لا تظهر.

5. بافتراض حفلة بلا عميل نوعها «تخرج»، عند الإصدار، فإن عمود «الحفلة» يعرض «تخرج».

(Only actions #2 of BKG-01 belong to this story; the other action rows are omitted.)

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
| 2 | «إصدار التنظيمات» | شريط الأزرار | SA، AD، EM | دائماً | يفتح ORG-02 بتاريخ اليوم | — | — | — | تنقّل |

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
- ORG-02 «إصدار التنظيمات»
  - Fields and filters: التاريخ · الفرع
  - Table columns: رقم الحفلة · الحفلة · الوقت · المشاركون · المواصلات · المطلوب · المكان · الزفة
  - Buttons: اليوم السابق · اختيار التاريخ · اليوم التالي · طباعة · حفظ PDF · حفظ صورة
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
