# Developer prompts — EP10 · Messages, notifications and reviews

Dania Baibars System · Companion to User Stories v1.2.1 · 20 December 2026 · Draft, not approved

**Team edition, 22-12-2026:** every prompt starts with the PROJECT CONTEXT block, and review changes are marked [تعديل مراجعة].

One prompt per story, in build order. Each prompt is complete on its own: copy the whole box into a new chat or give it to a developer. The screen specification inside each prompt is copied word for word from FSD v1.5 (Arabic); the Arabic text governs.

> Reconstructed from the PDF "Developer Prompts EP10 - Messages notifications and reviews" (25 pages). English text is copied from the PDF; every Arabic passage is taken verbatim from FSD v1.5 (§6.0, §7, §8, §10, §13, §14.1, §15, screen sections) and User Stories v1.2, because the PDF's Arabic text layer is not extractable. Each prompt runs from its `##` heading to the horizontal rule that follows it.

| Order | Story | Priority | Needs first |
|---|---|---|---|
| 12 | US-090 Send WhatsApp messages through the provider with retries and logging | Must | US-012, US-013 |
| 51 | US-060 Review the message log | Must | US-012, US-036, US-090 |
| 82 | US-061-a Receive the morning summary | Should | US-010, US-037-a, US-090 |
| 83 | US-061-b Send event-day reminders to customers and freelancers | Should | US-010, US-037-a, US-090 |
| 86 | US-069 Leave a rating after the event | Should | US-042 |
| 87 | US-070 Review customer ratings | Should | US-069 |
| 99 | US-091 Be alerted 48 hours before an event that has no team or an unconfirmed team member | Should | US-037-a, US-006, US-010 |

---

## US-090 · Send WhatsApp messages through the provider with retries and logging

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
US-090 · Send WhatsApp messages through the provider with retries and logging  
Epic: EP10 Messages, notifications and reviews · Priority: Must · Execution order: 12 of 99  
As a manager (AD), I want to every WhatsApp message the system triggers to be sent from its approved template, retried, and logged, so that customers, freelancers and suppliers get their messages, and staff see every failure.  
Roles that use it: Manager (AD), Staff member (EM), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-012 Maintain WhatsApp message templates
- US-013 Configure the messaging provider and technical settings

### SCOPE
Functional requirements (FSD screen and action numbers): none of its own; cross-cutting rules from the FSD sections named in the criteria  
Out of scope: template editing (US-012); provider settings (US-013); log screen (US-060)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given an event whose template is approved and switched on, when the event happens, then one message per recipient is queued with the template filled from the record, sent, and logged as «أُرسلت» with its exact text. (WF-96, BR-124)  
AC-2. Given the provider rejects a message or does not answer, when 3 tries within 15 minutes fail, then the message is logged «فشلت» and the booking's follower and all managers receive N-22. (A-85, N-22)  
AC-3. Given a recipient with no number, when a message is due, then nothing is sent and the log shows «لم تُرسل — لا يوجد رقم». (A-86, BR-031)  
AC-4. Given a template switched off in SET-05, when its event happens, then nothing is sent and nothing is logged. (WF-77)  
AC-5. Given a template whose new text is pending approval, when its event happens, then the last approved text is sent. (WF-77, BR-125)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Build one sending service that every later story calls, for example Messages::send(templateCode, recipient, variables, booking = null). It loads the template from SET-05, fills it, writes a messages row with status «قيد الإرسال», and pushes a queued job. Later stories (US-002, US-036, US-037-a, US-040, US-041, US-042, US-087 and others) only call this service.
- [تعديل مراجعة] This story replaces the «log» driver with the real provider driver behind the same interface. Use the provider chosen in SET-11 (US-013). Ask the team which provider to build first (Meta Cloud API directly or a broker such as Lutra) and for test credentials. Keep the «log» driver for local work and use the fake (Http::fake) in tests.
- [تعديل مراجعة] Retries (A-85): the job has 3 tries, with backoff chosen so that all 3 fall within 15 minutes (for example 0, 5 and 10 minutes). A timeout counts as a failed try. After the last failure, set «فشلت», save failure_reason and attempts, and send N-22. Test this with Queue and Http fakes and $this->travel(), not with real waiting.
- [تعديل مراجعة] Message status cycle (FSD 6.11): «قيد الإرسال» → «أُرسلت» (the provider accepted it) or «فشلت». «لم تُرسل — لا يوجد رقم» is a final status for a recipient with no WhatsApp number: write the row with the filled text and do not call the provider. Store the status as a string column backed by a PHP enum, not a MySQL ENUM.
- [تعديل مراجعة] Also apply the general rules of FSD §8, which are not in the prompt. (1) A variable that is empty removes its whole line from the message (for example «لون اللباس» when no colour is set). (2) No WhatsApp message is sent for a draft booking (A-24, A-25). (3) Store the exact text that was sent in messages.body.
- [تعديل مراجعة] Template states (SET-05). A template that is switched off: nothing is sent and nothing is logged (AC-4). A template with a new text waiting for approval: send approved_body (AC-5). A template that is rejected or has never had an approved text: also send nothing and log nothing (the prototype does the same). Add a test for the never-approved case.
- [تعديل مراجعة] N-22 goes to the booking's follower (bookings.responsible_user_id) and every active manager (AD), and opens MSG-01 filtered on that message. MSG-01 is built in US-060: until then it opens the «قيد البناء» placeholder. The bookings table does not exist yet at build order 12. Test AC-2 with a message that has no booking (managers only); US-060 AC-5 tests the follower.
- [تعديل مراجعة] MySQL: create messages.booking_id as a nullable unsigned BIGINT with an index but no foreign key, because bookings is created later (US-030). Add the foreign key in the US-030 migration and note this in the PR. Add indexes on (status, created_at) and (recipient_type, recipient_id) for MSG-01 and the DSH-01 failed-messages card.
- [تعديل مراجعة] N-30 (the temporary password) is stored with the password masked (••••••••), as US-004 already does (UC-12). Also mask the code in N-31 (the verification code) in messages.body, because US-002 stores the code hashed. Report this second masking in the PR as an assumption.
- [تعديل مراجعة] Delivery receipts from the provider (FSD §11, «receives the delivery status») are not in the criteria. Do not build a webhook. Write in the PR that «أُرسلت» means «accepted by the provider».
- [تعديل مراجعة] Production needs a running queue worker (database queue driver) and the scheduler cron. Write the commands in the README and in the PR. The hosting setup is still open (UC-26).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-031** اسم العميل ورقمه اختياريان في كل أنواع الحجز. إذا لم يُدخل الرقم لا تُرسل…
- **BR-121** رسائل واتساب تلقائية وفورية للفري لانسرز عند التعيين والتعديل والإلغاء
- **BR-122** رسائل واتساب تلقائية للعميل (إن وُجد رقمه): تأكيد الحجز، التذكير، رابط…
- **BR-123** رسائل التعديل تصل المتأثرين بالتعديل فقط
- **BR-124** سجل لكل رسالة: المستلم، الوقت، الحالة (أُرسلت، فشلت)
- **BR-125** الإرسال عبر WhatsApp Business: منصة Meta مباشرة أو مزوّد وسيط (مثل Lutra)…
- **BR-127** رسالة تلقائية للمورد عند تأكيد حجز فيه أغراض من المخزون الخارجي (الصنف،…

Workflow (Workflow Document v1.3): WF-96, WF-76, WF-77  
Data (ERD v0.1 tables): messages, message_templates, notifications  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- Replies from freelancers, suppliers and customers never enter the system (A-06).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-06 | النظام لا يستقبل ردود واتساب؛ تأكيد الفري لانسرز والموردين تؤشره الموظفة يدوياً. |
| A-85 | رسالة واتساب تُحاوَل 3 مرات خلال 15 دقيقة قبل «فشلت». |
| A-86 | المستلم بلا رقم يُسجَّل له سطر «لم تُرسل — لا يوجد رقم». |

### MESSAGES (FSD §13 — show these texts exactly)
- None.

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-22 | رسالة واتساب بحالة «فشلت» | الموظفة المسؤولة عن الحجز (إن وُجد) وكل المديرات | تطبيق | «تعذّر إرسال رسالة «{القالب}» إلى {المستلم}{ — الحجز رقم_الحجز}.» | MSG-01 مفلترة | BR-124 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| message_templates | القوالب | code (N-xx)، body، approved_body، is_active، approval_status، provider_template_id | messages |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### 8. دليل الإشعارات

**قواعد عامة:**

- القناة «واتساب» تُرسل عبر المزوّد بقالب معتمد (SET-05، BR-125)، وتُسجَّل في MSG-01؛ المستلم بلا رقم يُسجَّل بحالة «لم تُرسل — لا يوجد رقم» \[ASSUMPTION A-86\].

- القناة «تطبيق» تظهر في NTF-01 وكإشعار متصفح إن فُعّل \[ASSUMPTION A-97\].

- رسائل التعديل تصل المتأثرين فقط (BR-123)، ولا تُرسل رسائل واتساب لحجوزات المسودة \[ASSUMPTION A-24، A-25\].

- نصوص واتساب أدناه هي النصوص الافتراضية المرسلة للاعتماد، وتعدّلها المديرة من SET-05. المتغير الفارغ يُحذف سطره من الرسالة (مثل لون اللباس غير المحدد).

- الإشعارات المجدولة ينفذها SYS مرة واحدة لكل حدث ومستلم (لا تتكرر في كل فحص). الرمزان N-28 وN-29 غير مستخدمين.

| الرمز | الحدث | المستلم | القناة | النص | يفتح | BRD |
|---|---|---|---|---|---|---|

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

## US-060 · Review the message log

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
US-060 · Review the message log  
Epic: EP10 Messages, notifications and reviews · Priority: Must · Execution order: 51 of 99  
As a staff member (EM), I want to review the WhatsApp message log and resend failed messages, so that every message that matters reaches its person.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-012 Maintain WhatsApp message templates
- US-036 Confirm an event booking after the deposit
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): MSG-01 (all actions); BKG-07 actions #42  
Out of scope: template texts (US-012)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a failed assignment message to a freelancer and a newer change message to him on the same booking, when staff resend the first, then E-721 shows. (MSG-01, BR-124)  
AC-2. Given 3 selected messages, one of which may not be resent, when staff tap «إعادة إرسال المحدد», then two return to «قيد الإرسال» and S-722 shows the number 2. (MSG-01, BR-124)  
AC-3. Given a confirmed booking with no customer number, when it is confirmed, then a line for N-01 shows «لم تُرسل — لا يوجد رقم». (MSG-01, A-86)  
AC-4. Given a message line in a booking's «الرسائل» tab, when staff tap «عرض النص», then the exact sent text shows. (BKG-07 #42, BR-124)  
AC-5. Given a message logged «فشلت», when the failure is recorded, then the booking's follower and all managers receive N-22, which opens MSG-01 filtered. (N-22, BR-124)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Ignore C-116, E-121, W-101, W-105 and S-124 in the MESSAGES list. They came from other BKG-07 actions and are not used by MSG-01 or BKG-07 #42. The MSG-01 messages are C-721, S-721, E-721, E-722, C-722, S-722, S-003, E-019, E-020, E-016, E-900 and E-904.
- [تعديل مراجعة] E-721 (do as the prototype does; gap log §10): a failed message cannot be resent if any newer message was logged for the same recipient and the same booking, whatever the template. «إعادة إرسال المحدد» skips such messages without an error.
- [تعديل مراجعة] Lines with «لم تُرسل — لا يوجد رقم» have no checkbox and no «إعادة الإرسال» button. Only «فشلت» lines can be selected. If the recipient has no number at the time of a resend, show E-722.
- [تعديل مراجعة] A resend uses the same row: the status goes back to «قيد الإرسال» with the same body, and the US-090 job and its 3 tries run again. Write an audit line for every resent message. The side panel shows the exact body, the number of attempts, the last failure reason and sent_at from the messages columns. Ask before you add any table for attempts.
- [تعديل مراجعة] List rules (FSD MSG-01): the default period is the last 7 days; sort by time, newest first. Filters: period, status, recipient type, message type, branch. Search: recipient name, number, booking number. Use the CMP-02 and CMP-03 components from EN-01. Empty text: «لا توجد رسائل في هذه الفترة.». Only SA and AD can export; WH gets E-903.
- [تعديل مراجعة] The N-30 text is already stored masked (US-004, UC-12). Show it as stored and do not unmask it. The UC-12 note in this prompt is resolved.
- [تعديل مراجعة] AC-3 and AC-5 cover behaviour that US-036 and US-090 already built. Here, check the log line and the N-22 link, which opens MSG-01 filtered on that message (replace the placeholder from US-090).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-123** رسائل التعديل تصل المتأثرين بالتعديل فقط
- **BR-124** سجل لكل رسالة: المستلم، الوقت، الحالة (أُرسلت، فشلت)

Workflow (Workflow Document v1.3): WF-38, WF-76  
Data (ERD v0.1 tables): messages  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- UC-12: The password appears in the N-30 text, but SET-02 says it is never shown in the interface. The message log shows each message's text.

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] MSG-01 #1 البحث والفلاتر والترتيب والترقيم: E-016
- [ ] MSG-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] MSG-01 #5 «إعادة الإرسال»: C-721, S-721, E-721, E-722
- [ ] MSG-01 #7 «إعادة إرسال المحدد»: C-722, S-722
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-86 | المستلم بلا رقم يُسجَّل له سطر «لم تُرسل — لا يوجد رقم». |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| C-116 | تسجيل استلام أغراض الحجز {الرقم} من العميل الآن؟ \[استلام\]\[تراجع\] |
| C-721 | إعادة إرسال الرسالة إلى {الاسم}؟ \[إعادة الإرسال\]\[تراجع\] |
| C-722 | إعادة إرسال {العدد} رسائل فاشلة؟ تُتخطى الرسائل القديمة. \[إعادة الإرسال\]\[تراجع\] |
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-121 | لا يمكن إلغاء غرامة مقبوضة وقيدها مؤكد. لإرجاع المبلغ سجّل مصروفاً مرتبطاً بالحجز. |
| E-721 | هذه الرسالة قديمة؛ صدرت بعدها رسالة أحدث لنفس المستلم والحجز. |
| E-722 | لا يوجد رقم واتساب لهذا المستلم. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-003 | تم تجهيز الملف. |
| S-124 | أُعيد إرسال الرسالة. |
| S-721 | أُعيدت الرسالة إلى قائمة الإرسال. |
| S-722 | أُعيد إرسال {العدد} رسائل. |
| W-101 | تعارض: «{الغرض}» محجوز في {الحجز} بالوقت نفسه (المتاح {المتاح}). |
| W-105 | لا توجد دفعات فعّالة على هذا الحجز. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-01 | تأكيد الحجز (أول عربون) أو حفظ رسم حنة أو بيع | العميل (إن وُجد رقمه) | واتساب | «أهلاً {اسم_العميل}، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: {رقم_الحجز} · {نوع_المناسبة} · {التاريخ} {الوقت} · {المكان}. المدفوع: {المدفوع} د.أ، المتبقي: {المتبقي} د.أ. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-02 | تعيين فري لانسر في حجز مؤكد، أو تأكيد حجز فيه تعيينات | الفري لانسر | واتساب | «مرحباً {الاسم}، تم تعيينك ({الدور}) في مناسبة يوم {اليوم} {التاريخ} الساعة {الوقت} في {المكان} {رابط_الخريطة}. لون اللباس: {اللون}. الأجر: {المبلغ} د.أ. للتأكيد تواصل مع {اسم_الموظفة} {رقم_الموظفة}.» | — | BR-121 |
| N-04 | إلغاء تعيين شخص في حجز مؤكد | الفري لانسر | واتساب | «مرحباً {الاسم}، تم إلغاء تعيينك في مناسبة يوم {التاريخ} الساعة {الوقت}. شكراً لتفهمك.» | — | BR-121 |
| N-22 | رسالة واتساب بحالة «فشلت» | الموظفة المسؤولة عن الحجز (إن وُجد) وكل المديرات | تطبيق | «تعذّر إرسال رسالة «{القالب}» إلى {المستلم}{ — الحجز رقم_الحجز}.» | MSG-01 مفلترة | BR-124 |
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
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### MSG-01 · سجل الرسائل

**التعريف**

- المنصة: صفحة على الحاسوب والهاتف (على الهاتف بطاقات).

- الأدوار: SA وAD: عرض وإعادة إرسال وتصدير؛ EM: عرض وإعادة إرسال؛ WH: لا وصول.

- الغرض: متابعة وصول الرسائل وإعادة إرسال الفاشلة.

- الدخول من: القائمة «سجل الرسائل»، إشعار N-22 (يفتح الصفحة مفلترة على الرسالة)، BKG-07 «سجل الرسائل» (مفلترة على الحجز).

- الخروج إلى: BKG-07.

**القائمة**

- الأعمدة: الوقت، المستلم (الاسم)، نوع المستلم (عميل، فري لانسر، مورد، موظفة)، الرقم، نوع الرسالة (اسم القالب)، رقم الحجز (رابط)، الحالة، سبب الفشل.

- الترتيب الافتراضي: الوقت تنازلياً؛ القابلة للترتيب: الوقت، الحالة.

- الفلاتر: الفترة (الافتراضي آخر 7 أيام)، الحالة، نوع المستلم، نوع الرسالة، الفرع.

- البحث في: اسم المستلم، رقمه، رقم الحجز.

- إجراءات الصف: النقر يفتح لوحة جانبية بنص الرسالة كما أُرسل ومحاولاتها؛ «إعادة الإرسال» للفاشلة.

- الإجراء الجماعي: تحديد صفوف فاشلة ثم «إعادة إرسال المحدد».

- التصدير: CMP-11 (SA وAD). الترقيم CMP-03.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | البحث والفلاتر والترتيب والترقيم | أعلى القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03 | — | — | E-016، E-900 | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح لوحة النص والمحاولات | — | — | E-904 | — |
| 4 | رقم الحجز | الصف واللوحة | SA، AD، EM | يوجد حجز | يفتح BKG-07 | — | — | E-904 | تنقّل |
| 5 | «إعادة الإرسال» | الصف واللوحة | SA، AD، EM | الحالة «فشلت» والرسالة أحدث رسالة من نوعها لهذا المستلم وهذا الحجز | يعيدها «قيد الإرسال» بالنص نفسه | C-721 | S-721 | E-721، E-722، E-900 | محاولة جديدة وقيد سجل |
| 6 | مربع تحديد الصف ومربع «تحديد الكل» | الصف ورأس الجدول | SA، AD، EM | الصف «فشلت» | يحدد للإجراء الجماعي | — | — | — | — |
| 7 | «إعادة إرسال المحدد» | شريط يظهر عند التحديد | SA، AD، EM | تحديد صف واحد على الأقل | يعيد إرسال المؤهَّل منها ويتخطى غيره | C-722 | S-722 | E-900 | قيد سجل لكل رسالة |
| 8 | «×» | اللوحة الجانبية | SA، AD، EM | دائماً | يغلق اللوحة | — | — | — | — |

**الحالات:** CMP-04. فارغة: «لا توجد رسائل في هذه الفترة.». **قواعد العمل:** BR-123، BR-124، BR-125، A-06، A-85، A-86. الرسالة القديمة لا تُعاد إن صدرت بعدها رسالة أحدث للمستلم والحجز نفسيهما، حتى لا يصله وضع قديم (E-721). **الإشعارات:** N-22 يصدر عن النظام لا عن الشاشة. **سجل التدقيق:** إعادة إرسال، تصدير.

**معايير القبول**

1. بافتراض رسالة تعيين فاشلة لفري لانسر ثم رسالة تعديل أحدث له على الحجز نفسه، عند «إعادة الإرسال» على الأولى، فإن E-721 يظهر.

2. بافتراض 3 رسائل محددة منها واحدة لا تستحق الإعادة، عند «إعادة إرسال المحدد»، فإن رسالتين تعودان «قيد الإرسال» ويظهر S-722 بالعدد 2.

3. بافتراض حجز مؤكد بلا رقم عميل، عند التأكيد، فإن سطراً بحالة «لم تُرسل — لا يوجد رقم» يظهر للرسالة N-01.

(Only actions #42 of BKG-07 belong to this story; the other action rows are omitted.)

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
| 42 | «عرض النص» على رسالة | الرسائل | SA، AD، EM | دائماً | يعرض نص الرسالة كما أُرسلت مع «إغلاق» | — | — | — | — |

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
- MSG-01 «سجل الرسائل»
  - Table columns: الوقت ▼ · المستلم · نوع المستلم · الرقم · نوع الرسالة · رقم الحجز · الحالة · سبب الفشل
  - Buttons: تصدير · مسح · فلترة · × · إعادة الإرسال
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

## US-061-a · Receive the morning summary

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
US-061-a · Receive the morning summary  
Epic: EP10 Messages, notifications and reviews · Priority: Should · Execution order: 82 of 99  
As a staff member (EM), I want to get a morning summary of my bookings and follow-ups for the day, so that I start the day knowing what I must do.  
Roles that use it: Staff member (EM), Manager (AD)

### ALREADY BUILT (prerequisites)
- US-010 Maintain general business settings
- US-037-a Assign, edit and remove team members
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): DSH-02 (referenced, no actions)  
Out of scope: event-day reminders (US-061-b)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a staff member with bookings today or follow-ups due, when the summary time in SET-07 arrives, then she receives N-13 by WhatsApp and in the app, with a link to DSH-02 (DSH-01 for AD). (BR-113)  
AC-2. Given a staff member with nothing today and nothing to follow up, when the summary time arrives, then no N-13 is sent to her. (BR-113)  
AC-3. Given the job already ran today, when it runs again, then nobody receives a second copy. (WF-97)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Run the job from the Laravel scheduler every minute. It sends when the current Asia/Amman time is at or after SET-07 morning_summary_time and nothing was sent today. This catches up after downtime and makes AC-3 hold. Store a dedupe key (user, N-13, date) under a MySQL unique index, so that two runs at the same time cannot both send. Test with $this->travelTo() and by calling the command directly.
- [تعديل مراجعة] Recipients: every active EM and every active AD (not SA, not WH). «Today's bookings» uses the «حجوزاتي» set of DSH-02: bookings she follows, created, or is assigned to in the team (A-59; read «مثبّتة» in DSH-02 as the creator, as A-59 says). «Needs follow-up» is the DSH-02 «تحتاج متابعة» card: no freelancer; unconfirmed within the SET-07 alert_hours; amount remaining for an event within 7 days; preparation readiness received. Reuse the US-063 query. Drafts and cancelled bookings are excluded.
- [تعديل مراجعة] The N-13 text for a manager is not defined in the FSD (gap log §1). The prototype uses «صباح الخير {الاسم}، لديكم اليوم {العدد} حجوزات و{عدد_المتابعة} تحتاج متابعة.» over all of today's bookings, and links to DSH-01. A manager's text needs its own approved template in SET-05. Ask the team to confirm the text and add the template before you build the AD part.
- [تعديل مراجعة] N-13 goes by WhatsApp through the US-090 service and also as an in-app notification. A user with no number gets the in-app notification and a «لم تُرسل — لا يوجد رقم» log line. Ask the team whether a switched-off N-13 template should also stop the in-app notification. Until they answer, send the in-app notification anyway and report this.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-113** ملخص صباحي لكل موظفة بحجوزات اليوم ومهامه

Workflow (Workflow Document v1.3): WF-97  
Data (ERD v0.1 tables): notifications, messages, settings  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- The prototype does not run scheduled jobs; these criteria are testable only in the built system.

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
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| settings | الإعدادات العامة والتقنية | key، value (القيم السرية مشفّرة)؛ منها points_earn_amount وpoints_min_redeem وpoints_per_jod | SET-06، SET-07، SET-11 |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
(Referenced: the actions of DSH-02 belong to other stories; the specification is given for context.)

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

## US-061-b · Send event-day reminders to customers and freelancers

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
US-061-b · Send event-day reminders to customers and freelancers  
Epic: EP10 Messages, notifications and reviews · Priority: Should · Execution order: 83 of 99  
As a staff member (EM), I want to customers and assigned freelancers to get a reminder on the morning of the event, so that nobody forgets the time, place, role or costume colour.  
Roles that use it: Staff member (EM), Manager (AD)

### ALREADY BUILT (prerequisites)
- US-010 Maintain general business settings
- US-037-a Assign, edit and remove team members
- US-090 Send WhatsApp messages through the provider with retries and logging

### SCOPE
Functional requirements (FSD screen and action numbers): none of its own; cross-cutting rules from the FSD sections named in the criteria  
Out of scope: morning summary (US-061-a)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed event today, when the reminder time in SET-07 arrives, then the customer receives N-08 and each assigned freelancer receives N-09 with role and costume colour. (BR-122, BR-126)  
AC-2. Given a template switched off in SET-05, when its time arrives, then nothing is sent and nothing is logged. (WF-77)  
AC-3. Given a recipient with no number, when the reminder is due, then the log shows «لم تُرسل — لا يوجد رقم». (A-86)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Run the job from the Laravel scheduler every minute. It sends when the current Asia/Amman time is at or after SET-07 event_reminder_time and the reminder was not sent yet today. Each (booking, recipient, code) is sent once (FSD §8: «once per event and recipient»). Enforce this with a MySQL unique key. Test with $this->travelTo().
- [تعديل مراجعة] N-08 goes only to customers of confirmed event bookings («حجز مناسبة»), not henna, rental or sale bookings. Exclude drafts, cancelled bookings and bookings postponed without a date. N-09 goes to every assigned freelancer (person_type = freelancer), confirmed or not. Internal users in the team do not receive N-09.
- [تعديل مراجعة] In N-09, if no costume colour is set, remove the «لون اللباس» line (FSD §8 empty-variable rule; US-090 service). Add a test for this case.
- [تعديل مراجعة] All sending goes through the US-090 service (template check, approved text, no-number line). Do not call the provider directly.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-122** رسائل واتساب تلقائية للعميل (إن وُجد رقمه): تأكيد الحجز، التذكير، رابط…
- **BR-126** تذكير تلقائي صباح يوم المناسبة للفري لانسرز المعيّنين على الحجز

Workflow (Workflow Document v1.3): WF-97  
Data (ERD v0.1 tables): messages, settings  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### OPEN DECISIONS AND KNOWN DIFFERENCES (report them, do not resolve them)
- The prototype does not run scheduled jobs; these criteria are testable only in the built system.

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-86 | المستلم بلا رقم يُسجَّل له سطر «لم تُرسل — لا يوجد رقم». |

### MESSAGES (FSD §13 — show these texts exactly)
- None.

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-08 | صباح يوم المناسبة (وقت SET-07) | عميل حجز المناسبة المؤكد | واتساب | «صباح الخير {اسم_العميل}، نذكّرك بمناسبتك اليوم الساعة {الوقت} في {المكان}. فريق دانيا بيبرس جاهز. للتواصل: {واتساب_الفرع}» | — | BR-122 |
| N-09 | صباح يوم المناسبة (وقت SET-07) | كل فري لانسر معيّن | واتساب | «تذكير: اليوم الساعة {الوقت} مناسبة في {المكان} {رابط_الخريطة}. دورك: {الدور}. لون اللباس: {اللون}.» | — | BR-126 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| messages | سجل رسائل واتساب | template_code، recipient_type، recipient_id، phone، body، booking_id، status، attempts، provider_message_id، failure_reason، sent_at | message_templates، bookings |
| settings | الإعدادات العامة والتقنية | key، value (القيم السرية مشفّرة)؛ منها points_earn_amount وpoints_min_redeem وpoints_per_jod | SET-06، SET-07، SET-11 |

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

## US-069 · Leave a rating after the event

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
US-069 · Leave a rating after the event  
Epic: EP10 Messages, notifications and reviews · Priority: Should · Execution order: 86 of 99  
As a customer (CUS), I want to rate my completed booking once with stars and a note, so that the business hears how the event went.

### ALREADY BUILT (prerequisites)
- US-042 Confirm booking completion and send the review link

### SCOPE
Functional requirements (FSD screen and action numbers): WEB-09 (all actions)  
Out of scope: staff review screens (US-070)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a review link not yet used, when the customer submits without stars, then E-740 shows and nothing is saved. (WEB-09, BR-131)  
AC-2. Given a submitted review, when the link is opened again, then W-740 shows and no form. (WEB-09, A-87)  
AC-3. Given 3 stars submitted, when staff open REV-01, then the review is listed and staff receive N-24. (WEB-09, BR-132)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] AC-3 needs REV-01, which is built in US-070. Test here that the review row is saved with the customer's stars, comment, name, phone and event type, and that N-24 reaches the follower and all managers. N-24 opens REV-02: show the «قيد البناء» placeholder until US-070. The REV-01 listing is tested in US-070.
- [تعديل مراجعة] Link rules (FSD 6.12, not in the prompt): use the random review_token created in US-042 (A-88). It does not expire until used. A wrong token shows E-741 with «زوروا موقعنا». Add a unique index on reviews.booking_id: two submits at the same moment save one review, and the second one shows W-740.
- [تعديل مراجعة] Rate limit (NFR-09): the FSD gives no number. Use the Laravel RateLimiter keyed by token and IP (for example 10 requests per minute). Report the number in the PR for approval.
- [تعديل مراجعة] WEB-09 uses the public website layout from US-071. It is not in any website menu or in sitemap.xml, and it has <meta name="robots" content="noindex">. «English»/«عربي» switches the language without losing input (keep the form state in Livewire/Alpine). This is a browser test.
- [تعديل مراجعة] Prefill name, phone and event type from the booking. Save what the customer submits in reviews.name, reviews.phone and reviews.event_type_id without changing the booking (US-070 AC-2 depends on this). Write an audit line with the actor «العميل عبر الرابط».

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-131** صفحة التقييم على الموقع: ملاحظات اختيارية، تقييم من 1 إلى 5 نجوم إلزامي، اسم…
- **BR-132** وحدة التقييمات في لوحة التحكم مع فلترة كاملة (التاريخ، النجوم، نوع المناسبة،…
- **BR-173** صفحة التقييم (M14) جزء من الموقع

Workflow (Workflow Document v1.3): WF-49, WF-82  
Data (ERD v0.1 tables): reviews, bookings, notifications  
Non-functional constraints (FSD §12):
- NFR-09 (Security): Sign-in, verification codes and the review page have the rate limits in §7.1 and WEB-09
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] WEB-09 #1 «إرسال التقييم»: S-740, E-740, E-741, W-740
- [ ] WEB-09 field 1 التقييم: E-740
- [ ] WEB-09 field 4 رقم الهاتف: E-002
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-87 | التقييمات للقراءة فقط في النظام. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-002 | رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +. |
| E-009 | النص أطول من المسموح ({الحد} حرفاً). |
| E-740 | اختر عدد النجوم. / Please choose a star rating. |
| E-741 | هذا الرابط غير صالح. / This link is not valid. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| S-740 | شكراً لك! وصلنا تقييمك. / Thank you! Your review has been received. |
| W-740 | وصلنا تقييمك لهذا الحجز مسبقاً، شكراً لك. / We already received your review. Thank you. |
| W-901 | لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-12 | تأكيد انتهاء الحجز مع تشغيل SET-07 الحقل 9 | العميل (إن وُجد رقمه) | واتساب | «شكراً لاختيارك دانيا بيبرس. يسعدنا تقييمك لمناسبتك: {رابط_التقييم}» | WEB-09 | BR-130 |
| N-24 | إرسال تقييم من WEB-09 | الموظفة المسؤولة وكل المديرات | تطبيق | «تقييم جديد: {النجوم} من 5 للحجز {رقم_الحجز}.» | REV-02 | BR-132 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| reviews | التقييمات | booking_id (فريد)، stars، comment، name، phone، event_type_id، submitted_at | bookings |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### WEB-09 · صفحة التقييم (الموقع)

**التعريف**

- المنصة: صفحة على الموقع، الهاتف أولاً، بالعربية مع زر «English».

- الأدوار: CUS عبر الرابط فقط: إرسال تقييم واحد. لا تظهر في قوائم الموقع ولا تُفهرس في محركات البحث.

- الغرض: جمع تقييم العميل لحجزه (BR-131).

- الدخول من: رابط رسالة N-12. الخروج إلى: WEB-01 بزر «زوروا موقعنا».

**التخطيط:** شعار دانيا بيبرس، «كيف كانت مناسبتك؟»، النجوم الخمس كبيرة، الملاحظات، ثم «بياناتك» معبأة مسبقاً، ثم زر «إرسال التقييم».

**الحقول**

| \# | الحقل | النوع | إلزامي | التحقق | رسالة الخطأ | الافتراضي | المصدر | يعدّله | ملاحظات |
|---|---|---|---|---|---|---|---|---|---|
| 1 | التقييم · stars | نجوم 1 إلى 5 | نعم | 1 إلى 5 | E-740 | لا شيء | — | CUS | BR-131 |
| 2 | ملاحظاتك · comment | نص (1000) | لا | — | E-009 | فارغ | — | CUS | — |
| 3 | الاسم · name | نص (100) | لا | — | E-009 | اسم العميل في الحجز | الحجز | CUS | — |
| 4 | رقم الهاتف · phone | CMP-08 | لا | صيغة CMP-08 | E-002 | رقم العميل في الحجز | الحجز | CUS | — |
| 5 | نوع المناسبة · event_type | قائمة منسدلة | لا | من القائمة | — | نوع مناسبة الحجز | SET-04 | CUS | BR-131 |

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «إرسال التقييم» | أسفل النموذج | CUS | اختير عدد النجوم | يحفظ التقييم مرة واحدة | — | S-740 وتتحول الصفحة إلى حالة الشكر | E-740، E-741، W-740، E-900 | تقييم جديد، N-24 للموظفة المسؤولة وللمديرات |
| 2 | «English» أو «عربي» | الترويسة | CUS | دائماً | يبدّل لغة الصفحة دون فقد المدخلات | — | — | — | — |
| 3 | «زوروا موقعنا» | حالة الشكر | CUS | بعد الإرسال | يفتح WEB-01 | — | — | — | تنقّل |

**الحالات:** التحميل: هيكل رمادي. رابط غير صالح: E-741 مع زر «زوروا موقعنا». تقييم مرسل مسبقاً: W-740 دون النموذج. بدون إنترنت: W-901 والإرسال معطل. خطأ: E-900.

**قواعد العمل:** BR-131، BR-173، A-88. الحماية من الإرسال الآلي بحد طلبات للرابط الواحد. **الإشعارات:** N-24. **سجل التدقيق:** إنشاء التقييم (المنفذ «العميل عبر الرابط»).

**معايير القبول**

1. بافتراض رابط حجز لم يُقيَّم، عند الإرسال دون نجوم، فإن E-740 يظهر ولا يُحفظ شيء.

2. بافتراض تقييم مرسل، عند فتح الرابط مرة أخرى، فإن W-740 يظهر دون نموذج.

3. بافتراض إرسال 3 نجوم، عند فتح REV-01، فإن التقييم يظهر ويصل N-24.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- WEB-09 «صفحة التقييم (الموقع)»
  - Buttons: English · زوروا موقعنا · لوحة المراجعة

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

## US-070 · Review customer ratings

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
US-070 · Review customer ratings  
Epic: EP10 Messages, notifications and reviews · Priority: Should · Execution order: 87 of 99  
As a staff member (EM), I want to read customer reviews with their average and distribution, so that we can see how customers rate us and follow up.  
Roles that use it: Staff member (EM), Manager (AD), System administrator (SA, Baianati support)

### ALREADY BUILT (prerequisites)
- US-069 Leave a rating after the event

### SCOPE
Functional requirements (FSD screen and action numbers): REV-01 (all actions); REV-02 (all actions)  
Out of scope: showing reviews on the website (later phase, BR-133)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given 4 reviews (5, 5, 4, 2), when REV-01 opens with no filters, then the average is 4.0 and the distribution is 5 stars 2, 4 stars 1, 2 stars 1. (REV-01, BR-132)  
AC-2. Given a customer changed her name on the review page, when REV-02 opens, then the name she entered shows next to her name on the booking. (REV-02)  
AC-3. Given any review, when staff open it, then it is read-only; it cannot be edited or deleted. (A-87)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Indicators (FSD §9 KPI-12): the average is the sum of stars ÷ count, rounded to one decimal place in PHP (not MySQL ROUND on floats), and «—» when there are no reviews. The distribution shows 5 to 1 stars with count and percentage. The average, count and distribution follow the list filters.
- [تعديل مراجعة] Review rate: KPI-13 says reviews ÷ N-12 messages sent successfully, with the same filters as the list. The prototype calculates it on every booking that received a link and ignores the filters (gap log §11). Follow the prototype (count N-12 messages with status «أُرسلت») and report the difference in the PR.
- [تعديل مراجعة] Also build: tapping a star bar adds that star filter; filters for period, stars (multiple), event type, branch and staff member; search on name, number, booking number and comment text; export with all columns and the full comment for SA, AD and EM (FSD REV-01 #2). Empty text: «لا توجد تقييمات بعد.». WH gets E-903.
- [تعديل مراجعة] AC-3: there are no edit or delete routes. Test that PUT, PATCH and DELETE on a review are refused for every role.
- [تعديل مراجعة] Replace the N-24 placeholder from US-069: N-24 now opens REV-02 for that review.

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-132** وحدة التقييمات في لوحة التحكم مع فلترة كاملة (التاريخ، النجوم، نوع المناسبة،…

Workflow (Workflow Document v1.3): WF-39  
Data (ERD v0.1 tables): reviews  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### BUSINESS RULES CHECKLIST (every rule message of the FSD actions in scope; QA tests each one)
- [ ] REV-01 #1 البحث والفلاتر والترتيب والترقيم: E-016
- [ ] REV-01 #2 «تصدير»: S-003, E-019, E-020
- [ ] Every field marked required shows E-001; every text longer than its limit shows E-009 (FSD §13).

### ASSUMPTIONS USED (FSD §14.1, verbatim)
| Code | Assumption |
|---|---|
| A-87 | التقييمات للقراءة فقط في النظام. |

### MESSAGES (FSD §13 — show these texts exactly)
| Code | Text |
|---|---|
| E-016 | تاريخ النهاية يجب أن يكون في تاريخ البداية أو بعده. |
| E-019 | لا يوجد ما يُصدَّر. |
| E-020 | عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى. |
| E-900 | حدث خطأ غير متوقع. حاول مرة أخرى. / Something went wrong. Please try again. |
| E-904 | هذا السجل غير موجود أو تم حذفه. |
| S-003 | تم تجهيز الملف. |

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-24 | إرسال تقييم من WEB-09 | الموظفة المسؤولة وكل المديرات | تطبيق | «تقييم جديد: {النجوم} من 5 للحجز {رقم_الحجز}.» | REV-02 | BR-132 |

### SHARED COMPONENTS (FSD §6.0, verbatim rows)
| Code | Component | Behaviour |
|---|---|---|
| CMP-02 | البحث والفلاتر | حقل بحث أعلى القائمة يبدأ بعد كتابة حرفين، بتأخير ثلث ثانية، في الحقول التي تحددها كل شاشة، ولا يفرّق بين الهمزات (أ، إ، آ، ا) ولا بين ة وه ولا بين ى وي. زر «فلترة» يفتح لوحة الفلاتر (درج من الأسفل على الهاتف، شريط جانبي على الحاسوب) وفيها زرا «تطبيق» و«مسح الكل». الفلاتر المطبقة تظهر شرائح فوق القائمة، ولكل شريحة «×» يزيلها. يظهر عدد النتائج «{العدد} نتيجة». تبقى الفلاتر محفوظة لكل شاشة طوال الجلسة \[ASSUMPTION A-21\] |
| CMP-03 | الترقيم | الحاسوب: 25 صفاً في الصفحة، أرقام الصفحات، واختيار 25 أو 50 أو 100. الهاتف: 25 بطاقة ثم زر «تحميل المزيد» يضيف 25 أخرى، ويختفي عند نهاية النتائج |
| CMP-04 | حالات الشاشة | التحميل: هياكل رمادية بشكل المحتوى والأزرار معطلة. الخطأ: E-900 «حدث خطأ غير متوقع. حاول مرة أخرى.» مع زر «إعادة المحاولة» يعيد التحميل. بدون صلاحية: E-903 «ليس لديك صلاحية لفتح هذه الصفحة.» مع زر «العودة للرئيسية». بدون إنترنت: شريط أعلى الشاشة W-901 «لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.»، وأزرار الحفظ والتأكيد معطلة، والمُدخل يبقى في النموذج؛ عند عودة الاتصال يختفي الشريط ويظهر S-901 «عاد الاتصال بالإنترنت.». سجل غير موجود: E-904 «هذا السجل غير موجود أو تم حذفه.» مع زر «رجوع». انتهاء الجلسة: E-902 «انتهت الجلسة. سجّل الدخول مرة أخرى.» ثم AUTH-01. فارغة: نص خاص بكل شاشة، مع زر الإنشاء إن كان للدور صلاحيته. بدون نتائج (مع بحث أو فلاتر): «لا توجد نتائج مطابقة.» مع زر «مسح البحث والفلاتر» |
| CMP-08 | رقم الهاتف | يقبل رقماً أردنياً متحركاً بأي صيغة من: 07XXXXXXXX أو 7XXXXXXXX أو +9627XXXXXXXX أو 009627XXXXXXXX، أو رقماً دولياً يبدأ بـ + من 8 إلى 15 رقماً \[ASSUMPTION A-19\]. يُخزَّن بالصيغة الدولية دون + (مثال 962791234567)، ويُعرض 079 123 4567. الخطأ E-002 «رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.». حيثما يُعرض رقم في النظام يظهر بجانبه زرا «اتصال» (يفتح الاتصال في الهاتف) و«واتساب» (يفتح محادثة واتساب مع الرقم) |
| CMP-11 | التصدير إلى إكسل | زر «تصدير» ينزّل ملف xlsx بكل الصفوف المطابقة للبحث والفلاتر الحالية (كل الصفحات)، بأعمدة القائمة الظاهرة وبالأعمدة الإضافية التي تحددها الشاشة. اسم الملف «{اسم القائمة}\_{yyyy-mm-dd}.xlsx»، ورقة واحدة من اليمين لليسار، والمبالغ أرقام بثلاث خانات. لا يُصدَّر ما لا يحق للدور رؤيته. الحد 10,000 صف. النجاح S-003 «تم تجهيز الملف.»، والأخطاء: E-019 «لا يوجد ما يُصدَّر.»، E-020 «عدد السجلات أكبر من 10,000. ضيّق الفلاتر ثم صدّر مرة أخرى.». يُسجَّل في سجل التدقيق «تصدير» مع اسم القائمة والفلاتر |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| reviews | التقييمات | booking_id (فريد)، stars، comment، name، phone، event_type_id، submitted_at | bookings |

### SCREEN SPECIFICATION (FSD v1.5, verbatim Arabic; the Arabic text governs)
#### REV-01 · التقييمات

**التعريف:** صفحة على الحاسوب والهاتف لـ SA وAD وEM: عرض وتصدير؛ WH لا وصول. الدخول من القائمة «التقييمات» ومن إشعار N-24 (يفتح REV-02). الخروج إلى REV-02 وBKG-07.

**التخطيط:** شريط مؤشرات للفترة المفلترة: متوسط التقييم (رقم بمنزلة عشرية واحدة ونجوم)، عدد التقييمات، توزيع النجوم من 5 إلى 1 (أشرطة بالعدد والنسبة)، ونسبة من قيّم من الحجوزات التي أُرسل لها رابط. تحته القائمة.

**القائمة**

- الأعمدة: التاريخ، اسم العميل (كما أدخله)، النجوم، نوع المناسبة، رقم الحجز، الفرع، الموظفة المسؤولة، مقتطف الملاحظات.

- الترتيب الافتراضي: التاريخ تنازلياً؛ القابلة للترتيب: التاريخ، النجوم.

- الفلاتر: الفترة، النجوم (متعدد)، نوع المناسبة، الفرع، الموظفة (BR-132).

- البحث في: الاسم، الرقم، رقم الحجز، نص الملاحظات.

- إجراءات الصف: النقر يفتح REV-02. لا إجراءات جماعية. التصدير CMP-11 بكل الأعمدة والنص الكامل. الترقيم CMP-03.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | البحث والفلاتر والترتيب والترقيم | أعلى القائمة | SA، AD، EM | دائماً | CMP-02، CMP-03، ويعيد حساب المؤشرات على النتائج | — | — | E-016، E-900 | — |
| 2 | «تصدير» | أعلى القائمة | SA، AD، EM | دائماً | CMP-11 | — | S-003 | E-019، E-020، E-900 | ملف وقيد سجل |
| 3 | شريط نجوم في التوزيع | شريط المؤشرات | SA، AD، EM | عدده أكبر من صفر | يضيف فلتر النجوم بقيمته | — | — | — | — |
| 4 | النقر على صف | القائمة | SA، AD، EM | دائماً | يفتح REV-02 | — | — | E-904 | — |

**الحالات:** CMP-04. فارغة: «لا توجد تقييمات بعد.». **قواعد العمل:** BR-132، A-87. **الإشعارات:** لا ترسل. **سجل التدقيق:** تصدير.

**معايير القبول:** بافتراض 4 تقييمات (5، 5، 4، 2)، عند فتح REV-01 دون فلاتر، فإن المتوسط 4.0 والتوزيع: 5 نجوم 2، 4 نجوم 1، نجمتان 1.

#### REV-02 · تفاصيل تقييم

**التعريف:** نافذة لـ SA وAD وEM. تعرض: النجوم، الملاحظات كاملة، الاسم والرقم ونوع المناسبة كما أدخلها العميل وبجانبها ما في الحجز إن اختلف، رقم الحجز وتاريخه وفرعه والموظفة المسؤولة، وقت الإرسال.

**الأزرار والإجراءات**

| \# | الزر | الموقع | يظهر لـ | مفعّل عندما | عند النقر | التأكيد | النجاح | الخطأ | النتيجة |
|---|---|---|---|---|---|---|---|---|---|
| 1 | «فتح الحجز» | أسفل النافذة | SA، AD، EM | دائماً | يفتح BKG-07 | — | — | E-904 | تنقّل |
| 2 | «اتصال» و«واتساب» | بجانب الرقم | SA، AD، EM | يوجد رقم | CMP-08 | — | — | — | — |
| 3 | «×» و«إغلاق» | النافذة | SA، AD، EM | دائماً | يغلق النافذة | — | — | — | — |

**الحالات:** CMP-04. **قواعد العمل:** BR-131، A-87. **الإشعارات:** لا ترسل. **سجل التدقيق:** لا يوجد.

**معايير القبول:** بافتراض عميل عدّل اسمه في صفحة التقييم، عند فتح REV-02، فإن الاسم المدخل يظهر ومعه اسمه في الحجز.

### PROTOTYPE REFERENCE (main source: «نظام_دانيا_بيبرس.html», same screen IDs; what the running prototype shows)
- REV-01 «التقييمات»
  - Table columns: التاريخ ▼ · اسم العميل · النجوم · نوع المناسبة · رقم الحجز · الفرع · الموظفة المسؤولة · الملاحظات
  - Buttons: تصدير · 5 نجوم 3 · 50% · 4 نجوم 2 · 33% · 3 نجوم 0 · 0% · 2 نجوم 1 · 17% · 1 نجوم 0 · 0% · مسح · فلترة
- REV-02 «تفاصيل تقييم» (window)
  - Buttons: إغلاق · اتصال · واتساب · فتح الحجز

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

## US-091 · Be alerted 48 hours before an event that has no team or an unconfirmed team member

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
US-091 · Be alerted 48 hours before an event that has no team or an unconfirmed team member  
Epic: EP10 Messages, notifications and reviews · Priority: Should · Execution order: 99 of 99  
As a staff member (EM), I want to an alert when an event close to its date has no freelancer or a freelancer who has not confirmed, so that I can fix the team in time.  
Roles that use it: Staff member (EM), Manager (AD)

### ALREADY BUILT (prerequisites)
- US-037-a Assign, edit and remove team members
- US-006 View in-app notifications
- US-010 Maintain general business settings

### SCOPE
Functional requirements (FSD screen and action numbers): none of its own; cross-cutting rules from the FSD sections named in the criteria  
Out of scope: supplier confirmation alert N-21 (US-028); dashboard cards (US-062)

### ACCEPTANCE CRITERIA (each one must pass as an automated test)
AC-1. Given a confirmed event that starts in 30 hours with no assignment, when the hourly check runs, then the follower and all managers receive N-19. (N-19, BR-045)  
AC-2. Given an assignment still «غير مؤكد» in an event that starts within the alert window, when the hourly check runs, then the follower receives N-20. (N-20, BR-055)  
AC-3. Given N-19 or N-20 was already sent for the same booking and person, when the next hourly check runs, then it is not sent again. (WF-97)  
AC-4. Given the alert window in SET-07 is changed from 48 to 24 hours, when the next check runs, then only events starting within 24 hours raise alerts. (SET-07, WF-97)

### REVIEW CHANGES [تعديل مراجعة] (approved 22-12-2026; these override the sections below where they differ)
- [تعديل مراجعة] Run the check hourly from the Laravel scheduler and use SET-07 alert_hours (1 to 168, default 48), never a fixed 48. Store a dedupe key (code, booking, recipient) under a MySQL unique index. Test with $this->travelTo() and by calling the command directly.
- [تعديل مراجعة] N-19 applies only to confirmed event bookings («حجز مناسبة») with no assignment at all, starting within the window. Exclude drafts, cancelled bookings and bookings postponed without a date. It goes to the follower and every active manager. N-20 goes to the follower only, once per unconfirmed assignment, and opens BKG-07 on the «الفريق» tab.
- [تعديل مراجعة] N-19 and N-20 are in-app notifications (NTF-01, with browser push if the user switched it on). They do not go through WhatsApp or the US-090 service.
- [تعديل مراجعة] {الساعات} in N-19 is the whole number of hours left until starts_at, rounded down (Asia/Amman).

### TRACEABILITY
Business requirements (BRD 4.4, subject as in FSD §15):
- **BR-045** وسم «بدون فري لانسر» في قائمة الحجوزات عند الحجز الذي لم يُعيَّن له أحد بعد
- **BR-055** حالة تأكيد لكل تعيين: أُرسلت الرسالة، مؤكد. تؤشر الموظفة «مؤكد» بعد ردّه أو…
- **BR-114** لوحة تحكم للمديرة: مناسبات اليوم والقادمة لكل فرع، الحجوزات بدون فري لانسر،…
- **BR-120** إشعارات داخل النظام: جاهزية التجهيز، تأكيد الإرجاع، استلام شحنة، حجوزات قريبة…

Workflow (Workflow Document v1.3): WF-97  
Data (ERD v0.1 tables): notifications, booking_assignments, bookings  
Non-functional constraints (FSD §12):
- NFR-11 (Audit): Every change is logged (§7.5 and SET-10); kept at least 2 years [A-93]
- NFR-12 (Compatibility): Last two versions of Chrome, Safari and Edge; iOS 15+; Android 9+; 360 px minimum width
- NFR-14 (Accessibility): WCAG 2.1 AA contrast; no meaning carried by colour alone
- NFR-15 (Localisation): Arabic right-to-left; dates, times and currency per §7.3 (JOD to 3 decimals)

### MESSAGES (FSD §13 — show these texts exactly)
- None.

### NOTIFICATIONS (FSD §8, verbatim rows: code | when | to | channel | text | opens | BR)
| Code | When | To | Channel | Text | Opens | BR |
|---|---|---|---|---|---|---|
| N-19 | حجز مناسبة مؤكد يبدأ خلال مهلة التنبيه (48 ساعة) وليس فيه أي تعيين (فحص كل ساعة) | الموظفة المسؤولة وكل المديرات | تطبيق | «الحجز {رقم_الحجز} يبدأ بعد {الساعات} ساعة وليس فيه أي فري لانسر.» | BKG-07 | BR-045، BR-120 |
| N-20 | تعيين «غير مؤكد» في حجز يبدأ خلال المهلة | الموظفة المسؤولة | تطبيق | «{الاسم} ({الدور}) لم يُؤكَّد حضوره في الحجز {رقم_الحجز} يوم {التاريخ}.» | BKG-07 تبويب «الفريق» | BR-055، BR-120 |

### DATA DICTIONARY (FSD §10, verbatim rows; ERD v0.1 has the full column list and the renamed tables)
| Table | Description | Main fields | Relations |
|---|---|---|---|
| notifications | إشعارات التطبيق | user_id، code، text، link، read_at | users |
| booking_assignments | الفريق | booking_id، person_type (freelancer، user)، freelancer_id، user_id، role_id، amount_fils، costume_color_id، group_no، confirmation_status، confirmed_by، confirmed_at، payable_id | bookings، freelancers، users |
| bookings | الحجوزات بأنواعها | number (DB-سنة-تسلسل)، type (event، rental، henna، sale)، status، branch_id، customer_id (اختياري)، event_type_id، starts_at، ends_at، venue، map_url، delivery_at، return_at، delivery_method، delivery_address، responsible_user_id، created_by، final_price_fils، notes، postponed_without_date، cancel_reason، cancelled_by، cancelled_at، completed_at، review_token، copied_from_id | كل كيانات booking\_\* |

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
