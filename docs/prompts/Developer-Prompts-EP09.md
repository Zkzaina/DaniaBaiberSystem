# Developer prompts — EP09 · Finance

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP09 - Finance" (18 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 53 | US-065 Record and confirm revenue | Must | US-035 |
| 55 | US-066 Track and pay payables | Must | US-031, US-034-c, US-034-d, US-037-a |
| 56 | US-068 Close the daily cash box | Must | US-065, US-066 |
| 85 | US-067 Record a standalone income or expense | Should | US-065, US-066 |

---

## US-065 · Record and confirm revenue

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
US-065 · Record and confirm revenue  
Epic: EP09 Finance · Priority: Must · Execution order: 53 of 99  
As a staff member (EM), I want to confirm or cancel revenue entries, so that only money actually received counts in the boxes.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-035 Record a customer payment

### SCOPE
Functional requirements (FSD screen and action numbers): FIN-01 (all actions)  
Out of scope: points on confirmation (US-083, US-086)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a deposit recorded today, when FIN-01 opens, then it is under «بانتظار التأكيد»; after «تأكيد» it is «مؤكد» and counts in the branch box's confirmed receipts. (FIN-01, BR-090)  
AC-2. Given a confirmed entry, when it is cancelled with a reason, then it stays listed as «ملغى» with who cancelled it and when, and the booking's remaining grows. (FIN-01, BR-095)  
AC-3. Given a closed day, when staff try to cancel an entry of that day, then E-401 shows. (FIN-01, BR-096)  
AC-4. Given several pending entries selected, when the user taps «تأكيد المحدد», then all of them become confirmed. (FIN-01 #7)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-1 «counts in the branch box's confirmed receipts»: FIN-04 is built in US-068. Here, assert that the entry becomes confirmed with confirmer, time, branch box and box date; the FIN-04 total is covered by US-068 AC-1.
- [تعديل مراجعة] Use the closed-day guard already built in US-035 (BKG-10 E-401); do not write a second one. The day of an entry is the local date (Asia/Amman) of its own date and time, for its branch box, not today.
- [تعديل مراجعة] Store a box_date (DATE) and the branch box on each transaction and index (cash_branch_id, box_date, status), so FIN-01, FIN-04 and E-402 counts do not scan by datetime.
- [تعديل مراجعة] Confirm and cancel run in a database transaction that locks the branch-day closing row (the same lock US-068 uses to close), so an entry cannot be confirmed or cancelled while the day is being closed.
- [تعديل مراجعة] «تأكيد المحدد»: skip entries whose day is closed. As the prototype does, show S-407 with the number confirmed, then E-401 followed by «({العدد} متجاوزة)» for the skipped ones; add that suffix to lang and list it in the PR.
- [تعديل مراجعة] Cancel effects in scope: the booking's remaining grows; a «رصيد العميل» payment returns its amount to the customer's credit with a ledger line «إعادة بعد إلغاء دفعة». Points (W-127, return of points) belong to US-086-a, security entries to US-038 and fines «من التأمين» to US-039: leave one cancel-effects hook they can extend.
- [تعديل مراجعة] «+ إيراد مستقل» opens FIN-03 (US-067) and «تقرير الفترة» opens RPT-04 (US-079): open the placeholder until then. As the prototype does, «إيصال» shows only for entries linked to a booking (gaps log); it opens DOC-02 from US-053.
- [تعديل مراجعة] Make the FIN-01 filters readable from the URL (date, branch, status), because FIN-04 «مراجعة المعلّق» (US-068) opens FIN-01 with them.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-090** صفحة الإيرادات: كل مبلغ يدخل على حجز (عربون، دفعة أو تكملة، تأمين، غرامة، بيع…
- **BR-095** الحركات المؤكدة لا تُحذف؛ الإلغاء يُبقيها ظاهرة بحالة «ملغاة» مع من ألغاها ومتى
- **BR-096** تسكير يومي لصندوق كل فرع: ملخص المقبوض والمدفوع حسب طريقة الدفع والصافي،…

Workflow (Workflow Document v1.3): WF-27, WF-65  
Data (ERD v0.1 tables): transactions, booking_payments  
Non-functional constraints (FSD §12):
- NFR-04 (Volume): 2 branches, 30 concurrent users, 10,000 bookings a year; NFR-01 holds with 5 years of data
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FIN-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] FIN-01 #3 الشرائح السريعة والبحث والفلاتر: E-016
- [ ] FIN-01 #5 «تأكيد»: S-401, E-401
- [ ] FIN-01 #6 «إلغاء»: C-403, W-127, S-403, E-401
- [ ] FIN-01 #7 «تأكيد المحدد»: C-404, S-407, E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-403 | إلغاء الحركة بقيمة {المبلغ} د.أ؟ ستبقى ظاهرة بحالة «ملغاة». (سبب إلزامي) \[إلغاء الحركة\]\[تراجع\] |
| C-404 | تأكيد {العدد} حركات بمجموع {المبلغ} د.أ؟ \[تأكيد\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-003 | تم تجهيز الملف. |
| S-401 | تم تأكيد الحركة. |
| S-403 | تم إلغاء الحركة. |
| S-407 | تم تأكيد {العدد} حركات. |
| W-127 | إلغاء هذه الدفعة يخصم {ن} نقطة من نقاط {العميل}، ويصبح رصيده {الرصيد} نقطة. |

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
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| booking_payments | دفعات العميل | booking_id، kind (deposit، payment، completion، fine، henna، sale، opening)، amount_fils، method (cash، cliq، bank، customer_credit، loyalty_points، from_security)، points_used (لـ loyalty_points)، branch_id، received_by، paid_at، transaction_id | transactions، customer_points_ledger |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### FIN-01 · الإيرادات

**التعريف**

- الوحدة: المالية · المنصة: هاتف وحاسوب.

- الأدوار: SA وAD وEM: عرض وتأكيد وإلغاء وتصدير (BRD 5). WH: لا وصول.

- الغرض: مراجعة كل ما دخل وتأكيده (BR-090).

- الدخول من: القائمة «الإيرادات»، بطاقة DSH-01 رقم 10، FIN-04. الخروج إلى: BKG-07، DOC-02، FIN-03.

**القائمة**

- الأعمدة: مربع اختيار، التاريخ والوقت، النوع، المبلغ، الطريقة، الصندوق، الحجز ونوعه (أو البيان للمستقل)، العميل، المستلم، الحالة، من أكّد أو ألغى ومتى.

- الشرائح السريعة: «بانتظار التأكيد» (الافتراضية)، «اليوم»، «هذا الشهر»، «الكل».

- الترتيب الافتراضي: التاريخ تنازلياً؛ القابلة للترتيب: التاريخ، المبلغ.

- الفلاتر: الفترة، الفرع، الطريقة، النوع، نوع الحجز، الحالة، المستلم. البحث في: رقم الحجز، اسم العميل، البيان.

- شريط المجاميع للفلتر الحالي: مجموع المؤكد، مجموع بانتظار التأكيد.

- إجراءات الصف: «تأكيد»، «إلغاء»، «فتح الحجز»، «إيصال». إجراء جماعي: «تأكيد المحدد». التصدير: CMP-11 باسم «الإيرادات» ويضيف رقم المرجع وسبب الإلغاء.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ إيراد مستقل» | أعلى القائمة | SA، AD، EM | دائماً | يفتح FIN-03 باتجاه «إيراد» | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | الشرائح السريعة والبحث والفلاتر | أعلى القائمة | SA، AD، EM | دائماً | CMP-02 | — | — | E-016 | تحديث القائمة والمجاميع |
| 4 | عناوين الأعمدة والترقيم | الجدول | SA، AD، EM | دائماً | ترتيب، CMP-03 | — | — | E-900 | — |
| 5 | «تأكيد» | الصف | SA، AD، EM | الحالة «بانتظار التأكيد»، واليوم غير مسكّر | يؤكد الحركة | — | S-401 | E-401، E-905، E-900 | «مؤكد»، مع المؤكِّد والوقت، ونقاط الولاء للدفعة المؤهلة (6.6.1)، وقيد سجل |
| 6 | «إلغاء» | الصف | SA، AD، EM | الحالة ليست «ملغى»، واليوم غير مسكّر | يطلب السبب ثم يلغي | C-403 مع سبب إلزامي، ومعه W-127 إن كان الإلغاء يخصم نقاطاً | S-403 | E-001، E-401، E-905، E-900 | «ملغى» مع الملغي والوقت والسبب، وآثاره على الحجز ونقاط الولاء (6.6.1)، وقيد سجل |
| 7 | «تأكيد المحدد» | فوق القائمة | SA، AD، EM | صف أو أكثر بانتظار التأكيد محدد | يؤكد المحدد، ويتجاوز ما يومه مسكّر مع ذكر عدده | C-404 | S-407 | E-401 (للمتجاوَزة)، E-900 | نقاط الولاء لكل دفعة مؤهلة (6.6.1)، وقيد سجل لكل حركة |
| 8 | «فتح الحجز» | الصف | SA، AD، EM | الحركة مرتبطة بحجز | يفتح BKG-07 | — | — | — | تنقّل |
| 9 | «إيصال» | الصف | SA، AD، EM | الحركة غير ملغاة | يفتح DOC-02 | — | — | — | — |
| 10 | «تقرير الفترة» | أعلى القائمة | SA، AD، EM | دائماً | يفتح RPT-04 بفترة الفلتر الحالي وفرعه | — | — | — | تنقّل |

**الحالات:** CMP-04. فارغ شريحة «بانتظار التأكيد»: «لا توجد حركات بانتظار التأكيد.»؛ وغيرها: «لا توجد إيرادات في هذه الفترة.».

**قواعد العمل:** BR-090، BR-094، BR-095، BR-191، BR-192، BR-197، A-10، A-17، A-41. عمود «الطريقة» وفلترها يشملان «رصيد العميل» و«نقاط الولاء». **الإشعارات:** لا توجد. **سجل التدقيق:** تأكيد، إلغاء (مع السبب)، تصدير (BRD 5 ملاحظة 3)؛ حركات النقاط الناتجة تُسجَّل مع القيد.

**معايير القبول**

1. بافتراض عربون سُجّل اليوم، عند فتح FIN-01، فإنه يظهر في «بانتظار التأكيد»؛ وبعد «تأكيد» يصبح «مؤكداً» ويدخل في المقبوض المؤكد لصندوق الفرع.

2. بافتراض إيراد مؤكد، عندما يُلغى بسبب، فإنه يبقى ظاهراً بحالة «ملغى» مع اسم من ألغاه ومتى، ويزيد متبقي الحجز.

3. بافتراض يوم مسكّر، عند محاولة إلغاء حركة فيه، فإن E-401 يظهر.

4. بافتراض عربون 100 نقداً بانتظار التأكيد على حجز له عميل، عند «تأكيد»، فإن العميل يكسب 10 نقاط؛ وبافتراض العربون نفسه بطريقة «رصيد العميل» أو قيد تأمين أو غرامة، عند تأكيده، فإنه لا يكسب نقاطاً (BR-191).

5. بافتراض دفعة مؤكدة 100 كسبت 10 نقاط ورصيد العميل 4 نقاط، عندما تُلغى بسبب، فإن W-127 يظهر مع C-403، وبعد الإلغاء يصبح الرصيد −6 (BR-197).

6. بافتراض دفعة 20 بطريقة «نقاط الولاء»، عندما يُلغى قيدها، فإن 200 نقطة تعود لرصيد العميل.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FIN-01 «الإيرادات»
  - Table columns: التاريخ والوقت ▼ · النوع · المبلغ · الطريقة · الصندوق · الحجز أو البيان · العميل · المستلم · الحالة · من أكّد أو ألغى
  - Buttons: إيراد مستقل · تصدير · تقرير الفترة · بانتظار التأكيد · اليوم · هذا الشهر · الكل · مسح · فلترة · تأكيد · المزيد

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

## US-066 · Track and pay payables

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
US-066 · Track and pay payables  
Epic: EP09 Finance · Priority: Must · Execution order: 55 of 99  
As a staff member (EM), I want to track amounts due to freelancers, suppliers and others and pay them, so that nobody is paid twice or forgotten.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-031 Manage suppliers
- US-034-c Add supplier items to a booking
- US-034-d Add other requests and external payments to a booking
- US-037-a Assign, edit and remove team members

### SCOPE
Functional requirements (FSD screen and action numbers): FIN-02 (all actions)  
Out of scope: standalone expenses (US-067)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a supplier payable of 100, when 60 is paid, then the remaining is 40, the status stays «مستحق» and it carries the tag «مدفوع جزئياً». (FIN-02, A-64)  
AC-2. Given a payable paid 70 in cash from the Souq box today, when FIN-04 opens for that branch, then cash paid grows by 70. (FIN-02, BR-094)  
AC-3. Given a payable paid on a closed day, when staff tap «إلغاء الدفع», then E-401 shows. (FIN-02, BR-096)  
AC-4. Given a due payable, when staff cancel it with a reason, then it shows «ملغى» with who and when. (FIN-02 #10, BR-095)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-2: FIN-04 is built in US-068 (next in order). Here, assert the outgoing transaction is saved with the Souq box, method cash, today's box date and 70; US-068 AC-1 covers the FIN-04 figure.
- [تعديل مراجعة] Lock the payable row (SELECT … FOR UPDATE) when recording a payment, and check amount ≤ remaining under the lock, so two users cannot overpay (E-403). Use the closed-day guard from US-035 for the chosen box and paid_at date (E-401), and E-116 for a future date.
- [تعديل مراجعة] «دفع المحدد» pays each selected payable's full remaining in one database transaction, one outgoing transaction per payable, with the total shown read-only.
- [تعديل مراجعة] «إلغاء الدفع» cancels the latest non-cancelled payment only; E-401 if that payment's day is closed (AC-3). «إلغاء المستحق» only when there is no payment; it reduces the linked booking's costs (profit).
- [تعديل مراجعة] UC-21 is still open for the team. Until it is decided, follow the prototype: a directly paid expense (security refund, standalone expense «مدفوع الآن») shows «إلغاء الحركة» (C-403 with reason, E-401 on a closed day) instead of «إلغاء الدفع». Build the row action here with a flag on the payable; US-038 (refund back to «محتجز») and US-067 (expense «ملغى») plug in their effects.
- [تعديل مراجعة] As the prototype does (gaps log, A-39), a payable for an assigned internal staff member shows type «مستخدم» with the staff member as the party.
- [تعديل مراجعة] Payment methods here are cash, CliQ and bank transfer only. The box defaults to the booking's branch, otherwise the user's branch; the payer list holds active AD and EM users.
- [تعديل مراجعة] «+ مصروف مستقل» opens FIN-03 (US-067) and «فتح الجهة» opens FRL-03 or SUP-03 (US-022, US-032): use the placeholder until they exist.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-053** مستحقات كل فري لانسر تظهر في صفحة المدفوعات فور تعيينه، وله كشف بالحجوزات…
- **BR-068** المخزون الخارجي: أغراض تُستأجر من مورد لحجز معين، لكل منها: المورد، الكمية،…
- **BR-083** المدفوعات الخارجية: قائمة مفتوحة داخل الحجز (اسم + مبلغ) تمثل تكاليف على…
- **BR-091** صفحة المدفوعات: كل مبلغ مستحق على حجز (فري لانسر، مدفوعات خارجية، مخزون…
- **BR-094** طرق الدفع: نقداً، كليك، تحويل بنكي. لكل فرع صندوق، وكل حركة تُسجَّل على صندوق…
- **BR-095** الحركات المؤكدة لا تُحذف؛ الإلغاء يُبقيها ظاهرة بحالة «ملغاة» مع من ألغاها ومتى
- **BR-096** تسكير يومي لصندوق كل فرع: ملخص المقبوض والمدفوع حسب طريقة الدفع والصافي،…

Workflow (Workflow Document v1.3): WF-28, WF-66, WF-67  
Data (ERD v0.1 tables): payables, transactions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-21: Direct expenses use «Cancel entry» (C-403). The FSD is silent on this, so it is a prototype design.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FIN-02 #2 «تصدير»: S-003, E-019, E-020
- [ ] FIN-02 #3 الشرائح والبحث والفلاتر: E-016
- [ ] FIN-02 #6 «تأكيد الدفع»: S-402, E-003, E-116, E-401, E-403
- [ ] FIN-02 #9 «إلغاء الدفع»: C-405, S-403, E-401
- [ ] FIN-02 #10 «إلغاء المستحق»: C-406, S-403
- [ ] FIN-02 field 1 المبلغ: E-003, E-403
- [ ] FIN-02 field 3 الصندوق: E-401
- [ ] FIN-02 field 4 التاريخ والوقت: E-116, E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-64 | المستحقات تقبل الدفع الجزئي وتبقى «مستحقة» حتى السداد الكامل. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-405 | إلغاء الدفع وإرجاع المبلغ إلى «مستحق»؟ (سبب إلزامي) \[إلغاء الدفع\]\[تراجع\] |
| C-406 | إلغاء المستحق بقيمة {المبلغ} د.أ؟ (سبب إلزامي) \[إلغاء المستحق\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-116 | لا يمكن أن يكون التاريخ والوقت في المستقبل. |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-403 | المبلغ أكبر من المتبقي ({المتبقي} د.أ). |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-003 | تم تجهيز الملف. |
| S-402 | تم تسجيل الدفع. |
| S-403 | تم إلغاء الحركة. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### FIN-02 · المدفوعات

**التعريف**

- الوحدة: المالية · المنصة: هاتف وحاسوب، مع نافذة «تسجيل الدفع».

- الأدوار: SA وAD وEM: عرض وتسجيل دفع وإلغاء وتصدير. WH: لا وصول.

- الغرض: كل ما هو مستحق أو مدفوع (BR-091، BR-053، BR-083، BR-068، BR-161).

- الدخول من: القائمة «المدفوعات»، FRL-03، SUP-03، FIN-04. الخروج إلى: BKG-07، FRL-03، SUP-03، FIN-03.

**القائمة**

- الأعمدة: مربع اختيار، تاريخ الاستحقاق، الجهة (فري لانسر أو مورد أو الجهة المستفيدة)، النوع، الحجز (أو البيان)، المبلغ، المدفوع، المتبقي، الحالة (مع وسم «مدفوع جزئياً»)، آخر دفع (التاريخ، الطريقة، الصندوق).

- الشرائح السريعة: «مستحق» (الافتراضية)، «مستحق خلال 7 أيام»، «مدفوع هذا الشهر»، «الكل».

- الترتيب الافتراضي: تاريخ الاستحقاق تصاعدياً؛ القابلة للترتيب: التاريخ، المبلغ، المتبقي.

- الفلاتر: فترة الاستحقاق، فترة الدفع، النوع، الجهة، الحالة، الفرع. البحث في: اسم الجهة، رقم الحجز، البيان.

- شريط المجاميع: المتبقي المستحق، المدفوع في الفلتر.

- إجراءات الصف: «تسجيل الدفع»، «إلغاء الدفع»، «إلغاء المستحق»، «فتح الحجز»، «فتح الجهة». إجراء جماعي: «دفع المحدد». التصدير: CMP-11 باسم «المدفوعات».

**حقول نافذة «تسجيل الدفع»**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | المبلغ · amount | CMP-07 | نعم | أكبر من صفر ولا يتجاوز المتبقي | E-001، E-003، E-403 | المتبقي | — | SA، AD، EM | للدفع الجماعي يُعرض المجموع للقراءة ويُدفع متبقي كل مستحق كاملاً |
| 2 | الطريقة · method | اختيار: نقداً، كليك، تحويل بنكي | نعم | — | E-001 | نقداً | — | SA، AD، EM | BR-094 |
| 3 | الصندوق · cash_branch_id | قائمة الفروع | نعم | اليوم غير مسكّر | E-001، E-401 | فرع الحجز، وإلا فرع المستخدم | SET-03 | SA، AD، EM | — |
| 4 | التاريخ والوقت · paid_at | تاريخ ووقت | نعم | ليس في المستقبل | E-001، E-116، E-401 | الآن | — | SA، AD، EM | — |
| 5 | الدافع · paid_by | قائمة المستخدمين النشطين (AD، EM) | نعم | — | E-001 | المستخدم الحالي | SET-01 | SA، AD، EM | — |
| 6 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «+ مصروف مستقل» | أعلى القائمة | SA، AD، EM | دائماً | يفتح FIN-03 باتجاه «مصروف» | — | — | — | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | الشرائح والبحث والفلاتر | أعلى القائمة | SA، AD، EM | دائماً | CMP-02 | — | — | E-016 | تحديث |
| 4 | عناوين الأعمدة والترقيم | الجدول | SA، AD، EM | دائماً | ترتيب، CMP-03 | — | — | E-900 | — |
| 5 | «تسجيل الدفع» | الصف | SA، AD، EM | الحالة «مستحق» | يفتح النافذة بالحقول أعلاه | — | — | — | — |
| 6 | «تأكيد الدفع» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق ويسجل حركة خارجة لكل مستحق | — | S-402 | E-001، E-003، E-116، E-401، E-403، E-905، E-900 | المدفوع يزيد؛ الحالة «مدفوع» إن سُدّد المبلغ كاملاً، وإلا يبقى «مستحقاً» بوسم «مدفوع جزئياً»؛ قيد سجل |
| 7 | «إلغاء» و«×» في النافذة | النافذة | SA، AD، EM | دائماً | يغلق دون تغيير | — | — | — | — |
| 8 | «دفع المحدد» | فوق القائمة | SA، AD، EM | مستحق أو أكثر محدد | يفتح النافذة بمجموع المتبقي | — | — | — | — |
| 9 | «إلغاء الدفع» | الصف | SA، AD، EM | للمستحق دفعة غير ملغاة، ويومها غير مسكّر | يلغي آخر دفعة ويعيد المبلغ إلى المتبقي | C-405 مع سبب | S-403 | E-001، E-401، E-900 | الحركة الخارجة «ملغاة»، المستحق «مستحق»، قيد سجل |
| 10 | «إلغاء المستحق» | الصف | SA، AD، EM | الحالة «مستحق» ولا دفعات عليه | يلغي المستحق | C-406 مع سبب | S-403 | E-001، E-900 | «ملغى»، وينعكس على ربح الحجز إن كان مرتبطاً به، قيد سجل |
| 11 | «فتح الحجز» و«فتح الجهة» | الصف | SA، AD، EM | يوجد ارتباط | يفتح BKG-07 أو FRL-03 أو SUP-03 | — | — | — | تنقّل |

**الحالات:** CMP-04. فارغ «مستحق»: «لا توجد مستحقات غير مدفوعة.»؛ غيرها: «لا توجد مدفوعات في هذه الفترة.».

**قواعد العمل:** BR-091، BR-053 (مستحق الفري لانسر يظهر فور تعيينه في حجز مؤكد، وتاريخ استحقاقه تاريخ المناسبة \[ASSUMPTION A-18\])، BR-083، BR-068، BR-161، BR-095، A-64. **الإشعارات:** لا توجد. **سجل التدقيق:** تسجيل دفع، إلغاء دفع، إلغاء مستحق، تصدير.

**معايير القبول**

1. بافتراض مستحق مورد 100، عندما يُدفع منه 60، فإن المتبقي 40 والحالة «مستحق» بوسم «مدفوع جزئياً».

2. بافتراض دفع مستحق بـ 70 نقداً من صندوق فرع السوق اليوم، عند فتح FIN-04 للفرع، فإن المدفوع نقداً يزيد 70.

3. بافتراض مستحق مدفوع في يوم مسكّر، عند «إلغاء الدفع»، فإن E-401 يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FIN-02 «المدفوعات»
  - Table columns: تاريخ الاستحقاق ▲ · الجهة · النوع · الحجز أو البيان · المبلغ · المدفوع · المتبقي · الحالة · آخر دفع
  - Buttons: مصروف مستقل · تصدير · مستحق · مستحق خلال 7 أيام · مدفوع هذا الشهر · الكل · مسح · فلترة · تسجيل الدفع · المزيد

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

## US-068 · Close the daily cash box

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
US-068 · Close the daily cash box  
Epic: EP09 Finance · Priority: Must · Execution order: 56 of 99  
As a staff member (EM), I want to review each branch's daily box and close the day, so that the day's cash is checked and locked.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-065 Record and confirm revenue
- US-066 Track and pay payables

### SCOPE
Functional requirements (FSD screen and action numbers): FIN-04 (all actions)  
Out of scope: reports (US-079)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given confirmed receipts today at the Souq branch of 200 cash and 100 CliQ, and 50 paid in cash, when FIN-04 opens, then net cash is 150, net CliQ 100 and the total 250. (FIN-04, BR-093)  
AC-2. Given two entries still pending, when staff tap «تسكير اليوم», then E-402 shows with the number 2. (FIN-04, A-17)  
AC-3. Given a closed day, when a staff member (EM) opens it, then «إعادة فتح اليوم» is not shown. (FIN-04, A-10)  
AC-4. Given a closed day, when AD reopens it with a reason, then it is open again and the reason is logged. (FIN-04 #4, A-10)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Reuse the closing table and closed-day guard created for US-035 AC-4; if US-035 only stored a flag, move it to cash_closings here (unique branch_id + date) and keep one guard.
- [تعديل مراجعة] Close in one database transaction: create the branch-day row if missing, lock it (SELECT … FOR UPDATE), count pending entries, then close. US-035, US-065, US-066 and US-067 lock the same row before writing, so nothing can be added, confirmed or cancelled during closing.
- [تعديل مراجعة] Pending loyalty-points and customer-credit entries vs closing (ERD C-22) needs a team decision. Until then, build as the FSD (A-17) and the prototype do: E-402 counts every pending revenue entry of that branch and day, including credit and points, while the summary table leaves out «رصيد العميل», «نقاط الولاء» and «من التأمين». The E-402 number can therefore be larger than the pending column: state it in the PR.
- [تعديل مراجعة] «تسكير اليوم»: E-405 for a future date (Asia/Amman). A day with no entries can be closed with zero totals. Save the totals per method, the user and the time on the closing row.
- [تعديل مراجعة] Reopen (SA, AD only; server-side check): reason required (E-001). As the prototype does, the closing log keeps one line per day holding the first closing, the reopening with its reason and user, and the re-closing time; totals are updated on re-close. Every close and reopen is also an audit line.
- [تعديل مراجعة] «مراجعة المعلّق» opens FIN-01 with the day, branch and «بانتظار التأكيد» filters; clicking an entry opens it in FIN-01 or FIN-02.
- [تعديل مراجعة] Also add the FIN-04 checks left open in US-065 AC-1 and US-066 AC-2.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-093** عرض اليوم الحالي وأي يوم سابق: إجمالي المقبوض، إجمالي المدفوع، صافي الحركة…
- **BR-094** طرق الدفع: نقداً، كليك، تحويل بنكي. لكل فرع صندوق، وكل حركة تُسجَّل على صندوق…
- **BR-096** تسكير يومي لصندوق كل فرع: ملخص المقبوض والمدفوع حسب طريقة الدفع والصافي،…

Workflow (Workflow Document v1.3): WF-30, WF-70  
Data (ERD v0.1 tables): cash_closings, transactions  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Whether pending points and credit entries block closing is ERD conflict C-22.
- Open decision: build as FSD v1.5 states until the client answers (see the items above).

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FIN-04 #1 الفرع والتاريخ: E-005
- [ ] FIN-04 #3 «تسكير اليوم»: C-401, S-404, E-402, E-405
- [ ] FIN-04 #4 «إعادة فتح اليوم»: C-402, S-405
- [ ] FIN-04 #7 التبويبان وفلاتر السجل: E-016
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-10 | المديرة تستطيع إعادة فتح يوم مسكّر بسبب مسجل. |
| A-17 | تسكير اليوم يتطلب ألا توجد حركات بانتظار التأكيد لذلك الفرع واليوم. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-401 | تسكير صندوق {الفرع} ليوم {التاريخ}؟ بعد التسكير لا يمكن إضافة حركات أو تعديلها على هذا اليوم. \[تسكير\]\[تراجع\] |
| C-402 | إعادة فتح يوم {التاريخ} لصندوق {الفرع}؟ (سبب إلزامي) \[إعادة الفتح\]\[تراجع\] |
| E-001 | هذا الحقل مطلوب. |
| E-005 | التاريخ غير صحيح. |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-402 | لا يمكن تسكير اليوم لوجود {العدد} حركات بانتظار التأكيد. |
| E-405 | لا يمكن تسكير يوم لم يأتِ بعد. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-905 | عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل. |
| S-404 | تم تسكير صندوق {الفرع} ليوم {التاريخ}. |
| S-405 | تمت إعادة فتح اليوم. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-12 | الطباعة وPDF والصورة | معاينة بحجم A4 (عمودي، أو أفقي للتقارير العريضة) بشعار دانيا بيبرس وبيانات الفرع في الأعلى، ورقم الصفحة وتاريخ ووقت الإصدار في الأسفل. الأزرار: «طباعة» (نافذة طباعة الجهاز)، «حفظ PDF» (تنزيل)، «حفظ صورة» (PNG، للتقارير فقط)، «مشاركة» على الهاتف (قائمة المشاركة في الجهاز مع ملف PDF أو الصورة)، «إغلاق» يعود للشاشة السابقة. خطأ التوليد E-900 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| cash_closings | تسكير الصندوق | branch_id، closing_date، totals (لكل طريقة)، closed_by، closed_at، reopened_by، reopened_at، reopen_reason | branches |
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### FIN-04 · الصندوق اليومي والتسكير

**التعريف**

- الوحدة: المالية · المنصة: صفحة بتبويبين: «اليوم» و«سجل التسكير».

- الأدوار: SA وAD وEM: العرض والتسكير (BR-096). SA وAD: إعادة فتح يوم مسكّر \[ASSUMPTION A-10\]. WH: لا وصول.

- الغرض: ملخص صندوق فرع ليوم حسب طريقة الدفع، وتسكيره (BR-093، BR-094، BR-096).

- الدخول من: القائمة «الصندوق اليومي»، بطاقة DSH-01 رقم 9. الخروج إلى: FIN-01، FIN-02.

**التخطيط:** الفرع (افتراضياً فرع المستخدم) والتاريخ (افتراضياً اليوم) مع شارة الحالة (مفتوح، مسكّر بواسطة {الاسم} في {الوقت})؛ جدول الملخص: لكل طريقة (نقداً، كليك، تحويل بنكي) وللمجموع: المقبوض المؤكد، بانتظار التأكيد، المدفوع، الصافي (= المقبوض المؤكد − المدفوع)؛ قائمة حركات اليوم (الوقت، داخل أو خارج، النوع، المبلغ، الطريقة، الحجز أو البيان، الحالة)؛ الأزرار. تبويب «سجل التسكير»: التاريخ، الفرع، المقبوض، المدفوع، الصافي، من سكّر ومتى، من أعاد الفتح ومتى ولماذا، الأحدث أولاً، مع فلتري الفرع والفترة.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الفرع والتاريخ | الأعلى | SA، AD، EM | دائماً | يعيد حساب الملخص | — | — | E-005، E-900 | — |
| 2 | «مراجعة المعلّق» | تحت الملخص | SA، AD، EM | توجد حركات بانتظار التأكيد لليوم والفرع | يفتح FIN-01 بفلتر اليوم والفرع و«بانتظار التأكيد» | — | — | — | تنقّل |
| 3 | «تسكير اليوم» | أسفل الملخص | SA، AD، EM | اليوم مفتوح والتاريخ اليوم أو قبله | يتحقق من عدم وجود معلّق ثم يسكّر | C-401 | S-404 | E-402، E-405، E-905، E-900 | سجل تسكير بالمجاميع والمستخدم والوقت، واليوم مقفل، وقيد سجل |
| 4 | «إعادة فتح اليوم» | بجانب شارة الحالة | SA، AD | اليوم مسكّر | يطلب السبب ثم يفتح اليوم | C-402 مع سبب إلزامي | S-405 | E-001، E-900 | اليوم «مفتوح»، وسجل التسكير يحتفظ بالتسكير السابق وبإعادة الفتح، وقيد سجل |
| 5 | «طباعة الملخص» | أعلى الصفحة | SA، AD، EM | دائماً | CMP-12 | — | — | E-900 | — |
| 6 | النقر على حركة | القائمة | SA، AD، EM | دائماً | يفتح الحركة في FIN-01 أو FIN-02 | — | — | — | تنقّل |
| 7 | التبويبان وفلاتر السجل | أعلى المحتوى | SA، AD، EM | دائماً | يعرض التبويب ويرشّح السجل | — | — | E-016 | — |

**الحالات:** CMP-04. يوم بلا حركات: «لا توجد حركات لهذا الصندوق في هذا اليوم.» ويبقى التسكير متاحاً بمجاميع صفرية.

**قواعد العمل:** BR-093، BR-094، BR-096، A-10، A-17. حركات «رصيد العميل» و«نقاط الولاء» و«من التأمين» لا تدخل في ملخص الصندوق لأنها لا تحرّك نقداً. **الإشعارات:** لا توجد (انظر P-05). **سجل التدقيق:** تسكير، إعادة فتح مع السبب.

**معايير القبول**

1. بافتراض مقبوض مؤكد اليوم في فرع السوق: 200 نقداً و100 كليك، ومدفوع 50 نقداً، عند فتح FIN-04، فإن صافي النقد 150 وصافي كليك 100 والمجموع 250.

2. بافتراض حركتين بانتظار التأكيد، عند «تسكير اليوم»، فإن E-402 يظهر بالعدد 2.

3. بافتراض يوم مسكّر، عندما تفتحه موظفة (EM)، فإن زر «إعادة فتح اليوم» لا يظهر.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FIN-04 «الصندوق اليومي والتسكير»
  - Tabs: اليوم · سجل التسكير
  - Fields and filters: الفرع · التاريخ
  - Table columns: الطريقة · المقبوض المؤكد · بانتظار التأكيد · المدفوع · الصافي · الوقت · داخل أو خارج · النوع · المبلغ · الحجز أو البيان · الحالة
  - Buttons: طباعة الملخص · اليوم · سجل التسكير · اختيار التاريخ · مراجعة المعلّق (2) · تسكير اليوم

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

## US-067 · Record a standalone income or expense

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
US-067 · Record a standalone income or expense  
Epic: EP09 Finance · Priority: Should · Execution order: 85 of 99  
As a staff member (EM), I want to record standalone income or expenses, linked to a booking when they belong to one, so that money outside bookings is still in the books.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-065 Record and confirm revenue
- US-066 Track and pay payables

### SCOPE
Functional requirements (FSD screen and action numbers): FIN-03 (all actions)  
Out of scope: booking payments (US-035)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a standalone expense of 30 in cash marked «مدفوع الآن», when saved, then it shows as paid in FIN-02 and counts in the day's payments. (FIN-03, BR-092)  
AC-2. Given an expense linked to a booking, when saved, then the booking profit falls by its amount. (FIN-03, BR-084)  
AC-3. Given standalone income, when saved, then it waits for confirmation in FIN-01. (WF-29, BR-090)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Replace the FIN-03 placeholders opened from FIN-01 «+ إيراد مستقل» and FIN-02 «+ مصروف مستقل»; the direction defaults to the screen that opened it.
- [تعديل مراجعة] Income is saved «بانتظار التأكيد» in FIN-01 (AC-3). An expense «مدفوع الآن» creates a paid payable and its outgoing transaction (box, method, date); «مستحق» creates a payable with its due date and no transaction.
- [تعديل مراجعة] A-67: an expense linked to a booking counts in that booking's costs as an external payment (AC-2); income linked to a booking does not change the booking's remaining. Check that the remaining formula from US-035 reads booking payments only.
- [تعديل مراجعة] Use the closed-day guard and branch-day lock from US-068 (E-401), E-116 for a future date.
- [تعديل مراجعة] UC-21: give a paid-now standalone expense the «إلغاء الحركة» action built in US-066 (the expense becomes «ملغى»), unless the team has reverted UC-21.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-084** ربح الحجز = السعر النهائي + الغرامات − (مستحقات الفري لانسرز + المدفوعات… (+ قيمة نقاط الولاء المستبدلة منذ 4.4)
- **BR-090** صفحة الإيرادات: كل مبلغ يدخل على حجز (عربون، دفعة أو تكملة، تأمين، غرامة، بيع…
- **BR-092** إضافة إيراد أو مصروف مستقل غير مرتبط بحجز، أو ربطه بحجز يدوياً

Workflow (Workflow Document v1.3): WF-29  
Data (ERD v0.1 tables): transactions, payables  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] FIN-03 #1 «حفظ»: S-406, E-003, E-116, E-401
- [ ] FIN-03 field 3 المبلغ: E-003
- [ ] FIN-03 field 6 تاريخ الاستحقاق: E-005
- [ ] FIN-03 field 8 الصندوق: E-401
- [ ] FIN-03 field 9 التاريخ والوقت: E-116, E-401
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-001 | لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟ \[الخروج دون حفظ\]\[متابعة التعديل\] |
| E-001 | هذا الحقل مطلوب. |
| E-003 | أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى. |
| E-005 | التاريخ غير صحيح. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-116 | لا يمكن أن يكون التاريخ والوقت في المستقبل. |
| E-401 | هذا اليوم مسكّر لصندوق {الفرع}. لا يمكن إضافة حركة أو تعديلها عليه. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-406 | تم حفظ الحركة. |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-07 | حقل المبلغ | لوحة أرقام عشرية، حتى ثلاث خانات عشرية، ويُعرض بفاصل الآلاف وبثلاث خانات مع «د.أ» (مثال: 1,250.500 د.أ). حقول السعر تقبل الصفر وخطؤها E-004 «أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.»، وحقول الدفعات والتكاليف لا تقبل الصفر وخطؤها E-003 «أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.» |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| transactions | الحركات المالية | number، direction (in، out)، kind، amount_fils، method، branch_id، tx_date، booking_id، payable_id، description، status (pending، confirmed، cancelled)، created_by، confirmed_by، confirmed_at، cancelled_by، cancelled_at، cancel_reason | branches، bookings، payables |
| payables | المستحقات | type (freelancer، user_assignment، external_payment، external_stock، purchase، standalone)، booking_id، freelancer_id، supplier_id، description، amount_fils، paid_fils، due_date، status (due، paid، cancelled) | transactions |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### FIN-03 · حركة مستقلة (إيراد أو مصروف)

**التعريف:** نافذة منبثقة لـ SA وAD وEM (WH لا وصول) لإضافة إيراد أو مصروف غير مرتبط بحجز، أو ربطه بحجز يدوياً (BR-092). الدخول من FIN-01 وFIN-02، والخروج إليهما.

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | الاتجاه · direction | شريحتان: إيراد، مصروف | نعم | — | — | حسب الشاشة التي فتحتها | — | SA، AD، EM | — |
| 2 | البيان · description | نص (255) | نعم | — | E-001، E-009 | فارغ | اقتراحات من البيانات السابقة | SA، AD، EM | مثل «فاتورة كهرباء» (انظر P-03) |
| 3 | المبلغ · amount | CMP-07 | نعم | أكبر من صفر | E-001، E-003 | فارغ | — | SA، AD، EM | — |
| 4 | الحجز المرتبط · booking_id | بحث برقم الحجز أو اسم العميل | لا | حجز غير محذوف | — | فارغ | BKG | SA، AD، EM | المصروف المرتبط يدخل في تكاليف الحجز وربحه كمدفوع خارجي، والإيراد المرتبط لا يغيّر متبقي الحجز \[ASSUMPTION A-67\] |
| 5 | الحالة (للمصروف) · status | اختيار: مدفوع الآن، مستحق | نعم للمصروف | — | — | مدفوع الآن | — | SA، AD، EM | \[ASSUMPTION A-65\] |
| 6 | تاريخ الاستحقاق · due_date | تاريخ | نعم إذا «مستحق» | — | E-001، E-005 | اليوم | — | SA، AD، EM | — |
| 7 | الطريقة · method | اختيار: نقداً، كليك، تحويل بنكي | نعم للإيراد والمصروف «مدفوع الآن» | — | E-001 | نقداً | — | SA، AD، EM | — |
| 8 | الصندوق · cash_branch_id | قائمة الفروع | نعم مع الحقل 7 | اليوم غير مسكّر | E-001، E-401 | فرع المستخدم | SET-03 | SA، AD، EM | — |
| 9 | التاريخ والوقت · occurred_at | تاريخ ووقت | نعم مع الحقل 7 | ليس في المستقبل | E-001، E-116، E-401 | الآن | — | SA، AD، EM | — |
| 10 | ملاحظة · note | نص (255) | لا | — | E-009 | فارغ | — | SA، AD، EM | — |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «حفظ» | أسفل النافذة | SA، AD، EM | دائماً | يتحقق ويحفظ | — | S-406 | E-001، E-003، E-009، E-116، E-401، E-900 | إيراد «بانتظار التأكيد»، أو مصروف «مدفوع» أو «مستحق»؛ قيد سجل |
| 2 | «إلغاء» و«×» | النافذة | SA، AD، EM | دائماً | يغلق دون حفظ | C-001 إن وُجدت تغييرات | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-092، BR-094، BR-096، A-65، A-67. **الإشعارات:** لا توجد. **سجل التدقيق:** إنشاء حركة مستقلة.

**معايير القبول**

1. بافتراض مصروف مستقل 30 نقداً «مدفوع الآن»، عند الحفظ، فإنه يظهر في FIN-02 «مدفوعاً» ويدخل في مدفوعات اليوم.

2. بافتراض مصروف مرتبط بحجز، عند الحفظ، فإن ربح الحجز ينقص بمبلغه.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- FIN-03 «حركة مستقلة» (window)
  - Fields and filters: الاتجاه · إيراد · مصروف · البيان · المبلغ · الحجز المرتبط · الحالة · مدفوع الآن · مستحق · الطريقة · نقداً · كليك · تحويل بنكي · الصندوق · التاريخ · الوقت · ملاحظة
  - Buttons: إغلاق · اختيار التاريخ · حفظ · إلغاء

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
