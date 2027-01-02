# DaniaBaiberSystem

نظام إدارة المناسبات والأعراس لدانيا بيبرس، بفرعين في إربد (السوق والمول). يعمل عليه شخصان من جهازين مختلفين، وكل واحدة معها Claude خاص بجهازها. هذا الملف هو الذاكرة المشتركة بينهما: أي قرار جديد يخص المشروع كله يُضاف هنا ويُرفع مع الكود.

المستخدمتان تتواصلان بالعربية (لهجة شامية) وليستا متخصصتين تقنيًا. اشرح الخطوات ببساطة وواحدة واحدة، وتجنّب المصطلحات بدون شرح.

## التقنيات

- Laravel 12 على PHP 8.5 (نسخة NTS من winget)، وComposer 2.
- MySQL 8.4 على 127.0.0.1:3306. قاعدة `dania_dev` للتطوير، وقاعدة `dania_test` للاختبارات فقط (يضبطها `phpunit.xml`). لا تشغّل الاختبارات أو البذور على `dania_dev`.
- الواجهة: Blade وHTML وCSS وJavaScript عادي.
- جهاز التطوير ويندوز. تجهيز جهاز جديد خطوة خطوة في `docs/SETUP.md` (القسم التقني موجّه لـ Claude).

## مصادر المتطلبات

- الوثائق كلها في `docs/sources/`: BRD 4.4 وFSD 1.5 وWorkflow 1.3 وBrand Kit 1.0 والبروتوتايب وسجلّاته.
- **المرجع الأساسي هو البروتوتايب** (`docs/sources/04e Prototype - Dania Baibars System.html`): الشاشات وترتيبها والتنقل والشكل والألوان والخطوط والشعار وما تفعله كل شاشة.
- FSD وBRD وWorkflow وERD مراجع ثانوية، فقط لما لا يظهر في البروتوتايب: قواعد العمل، الصلاحيات، نصوص الرسائل، نموذج البيانات.
- عند التعارض اتبع البروتوتايب، لكن اعرض النصين المتعارضين واسأل قبل حسم أي تعارض جوهري.
- لا تضف شاشات أو حقول أو رسائل غير موجودة في البروتوتايب دون سؤال.
- مسودة ERD v0.1 (59 جدولًا) موجودة كـ artifact على حساب Claude: https://claude.ai/artifact/6nsyqZG43HUkKUp62cMBJk

## ممنوع رفعه إلى GitHub

المستودع **خاص** منذ 22-12-2026، والوثائق مرفوعة في `docs/sources/`. ومع ذلك:
- مجلد `references/` لم يعد مستخدمًا، ويبقى مستثنى بسطر `/references/` في `.git/info/exclude` حتى لا يُرفع منه شيء بالخطأ.
- `.env` وأي كلمة سر أو مفتاح أو بيانات عملاء حقيقية لا تُرفع. كلمة سر مستخدم MySQL المحلي محفوظة في `%USERPROFILE%\tools\mysql-dania.env` على كل جهاز.
- لا تطبع كلمات السر أو رموز التحقق في المحادثة.

## قواعد العمل الثابتة

- عربي RTL، الهاتف أولًا من عرض 360px، ثم سطح المكتب. اختبر لوحة المفاتيح والتباين.
- التوقيت `Asia/Amman`. العملة دينار أردني (د.أ) بثلاث منازل عشرية، وتُخزن عددًا صحيحًا بالفلس.
- الأدوار: AD المديرة، EM الموظفة، WH المستودع، SA مدير النظام. تحقق من الدور على الخادم في كل طلب. المستودع لا يستلم بيانات العملاء ولا الأسعار ولا المبالغ في الاستجابة نفسها، وإخفاؤها في الواجهة لا يكفي.
- نفّذ قصة مستخدم واحدة في كل مرة. اربط كل شرط قبول (AC) باختبار آلي، وشغّل الاختبارات كلها قبل الرفع. لا تعتبر الشاشة الفارغة أو الرابط دليلًا على اكتمال الوظيفة.

## العمل المشترك

- لا تعمل مباشرة على `main`. لكل Epic فرع واحد يبقى طول الـ Epic، مثل `zeina/ep02-customers`. كل قصة فيه لها Pull Request خاص بها، وتراجعه الأخرى قبل الدمج (قرار المدير، 23-12-2026).
- قبل بدء أي قصة: `git pull` على `main`، ثم ادمج `main` في فرع الـ Epic (أو افتح الفرع من `main` في أول قصة).
- قسّمي الشغل بحيث لا تعدّلان نفس الملفات في نفس الوقت. عند التعارض اشرحه بالعربي واسأل قبل حسم أي اختيار.

## أوامر

```powershell
php artisan serve --host=127.0.0.1 --port=8123   # تشغيل الموقع
php artisan migrate                               # تحديث جداول dania_dev
php artisan test                                  # الاختبارات (على dania_test)
```

## ملاحظات بيئة ويندوز

- PHP وGit لا يعرفان شهادات ويندوز افتراضيًا، وبرنامج Avast يفحص HTTPS بشهادته الخاصة، فيفشل HTTPS بخطأ `certificate verify failed`. الحل: صدّر شهادات ويندوز إلى `%USERPROFILE%\tools\cacert.pem`، واضبط `curl.cainfo` و`openssl.cafile` في php.ini، واضبط Git على `http.sslBackend schannel`.
- Avast حذف سكربت تنزيل كبير يطلب صلاحيات مدير ومنع إعادة إنشائه. نفّذ خطوات التجهيز منفصلة، ولا تحاول الالتفاف على برنامج الحماية.
- في PHP 8.5 استخدم `Pdo\Mysql::ATTR_SSL_CA` بدل `PDO::MYSQL_ATTR_SSL_CA` المهمل.
- `composer.bat` يمرّ عبر cmd، فالرمز `^` في قيود الإصدارات يضيع، حتى لو كان بين علامتي تنصيص. شغّل `php %USERPROFILE%\tools\composer\composer.phar ...` مباشرة.
- اختبارات المتصفح تحتاج `extension=sockets` في php.ini، وNode.js، و`npm install` ثم `npx playwright install chromium`. التفاصيل وسبب ملف `playwright.bat` في `docs/SETUP.md`، الخطوة 7.
- تشغيل سكربتات `.ps1` ممنوع على هذه الأجهزة. لا تغيّر سياسة التشغيل؛ استعمل PHP أو node لتنفيذ السكربت.

## Build decisions (approved by Zeina, 22-12-2026)

Plan and sources
- The build plan is User Stories v1.2 (98 stories + EN-01) in its execution order. Developer prompts: docs/prompts/Developer-Prompts-EP01..EP13.md (the repository is private since 22-12-2026, so the prompts live in the repo; since 22-12-2026 the source documents live in docs/sources/).
- Source priority: prototype (primary), then FSD v1.5, BRD 4.4, Workflow 1.3, ERD v0.1.
- Exception: where an acceptance criterion already picks the FSD over the prototype (e.g. US-006: hide notices older than 90 days, refresh the counter every 60 s), follow the criterion.
- Never copy Arabic text from the PDF versions: it extracts garbled. Use the .md sources.
- Ignore prototype-only review tools («لوحة المراجعة», screen-ID labels) and its sample names.

Stack
- Laravel 12, PHP 8.5, MySQL 8.4 (dania_dev, dania_test). The ERD v0.1 was written for PostgreSQL: translate to MySQL and list every deviation (partial unique indexes, jsonb, enums, citext) in the PR.
- Frontend: Livewire 3 + Alpine.js, Blade views, RTL, mobile-first from 360 px.
- Print, PDF and PNG (CMP-12): headless Chrome through chrome-php/chrome, from the same A4 page the preview shows (approved by Zeina, 22-12-2026). The server needs Chrome; see docs/SETUP.md step 8.
- Tests: Pest. Browser-only criteria use the Pest browser plugin. Criteria that cannot be automated (browser push permission, app install) are marked "manual QA" in the PR.
- Test names follow the criterion: "<STORY> AC-n <short title>", in tests/Feature/<STORY>/ (or tests/Browser/<STORY>/).

Conventions
- Money: integer fils (1 JOD = 1000) through one shared cast/helper; display per FSD §7.3 and CMP-07.
- Time: APP_TIMEZONE=Asia/Amman; locale ar.
- Messages: every user-facing text comes from lang/ar/messages.php keyed by FSD code (E-951, S-801, ...), copied from the FSD .md §13.
- Auth: phone-number login, no email. Session driver: database (needed to end a user's sessions server-side). Remember-me lasts 30 days; idle session 12 h.
- WhatsApp, web push and other providers sit behind an interface. Until US-090 is built, the "log" driver records the message and sends nothing; tests always use a fake.
- Screens owned by later stories open a simple «قيد البناء» placeholder page; do not build them early.
- Seed data: one SA, one AD and the two branches (فرع السوق، فرع المول) from database/seeders, with no real phone numbers.

EN-01 is split into six PRs
1. EN-01a: RTL layout base, toasts and field errors (CMP-14), screen states (CMP-04), confirm window (CMP-05), badges (CMP-13).
2. EN-01b: amount (CMP-07, fils), phone (CMP-08), date and time (CMP-09) fields.
3. EN-01c: photo upload (CMP-06) and the media table.
4. EN-01d: print, PDF and PNG (CMP-12), with an Arabic-capable PDF engine.
5. EN-01e: lists, search and filters, paging, export (CMP-02, CMP-03, CMP-11). After US-001.
6. EN-01f: audit_logs and the «السجل» tab (CMP-15). After US-001.

Way of working
- One branch per epic, one PR per story (manager's decision, 23-12-2026; replaces "one story per branch"):
  - Branch: <name>/ep<NN>-<slug> (e.g. zeina/ep02-customers), opened from main for the epic's first story and kept for the whole epic.
  - Before each story: git pull on main, then merge main into the epic branch (merge, never rebase or force-push).
  - Each story: its own commit(s) named "<STORY>: ...", all tests green, then its own PR from the epic branch to main, titled with the story. Zeina merges it with a merge commit (not squash), then the next story continues on the same branch.
  - Never start the next story's commits before the current story's PR is merged: one open PR per epic branch at a time.
  - One person per epic at a time, so two people never work on the same epic branch.
  - Never commit to main.
- Never commit: references/, .env, passwords, keys, real customer data.
- Ask before any important decision; add no screens, fields, buttons or messages. If sources conflict, stop and report.

## Team decisions on open items (approved by Zeina, 22-12-2026)
These settle the open decisions referenced in the developer prompts ("follow the team's decision").
1. Commission owner (US-081): the staff member who CREATED the booking (BRD, KPI-04, prototype), not the one who confirmed it.
2. Contract terms (US-052): store a snapshot of the SET-06 terms on the booking when it is confirmed; every later print uses the snapshot. Drafts print with the current terms.
3. Customer-credit payment (UC-02, US-035): created «بانتظار التأكيد» (Pending), as the FSD says.
4. Security on a draft (UC-07, US-038): kept on the draft unrecorded; recorded only on «حفظ وتأكيد», as the prototype does.
5. Fine taken from the security (UC-10, US-039): may be cancelled with a reason; its confirmed entry is cancelled and the amount returns to the available security.
6. Preparation task due date (UC-11, US-054): the day before the event (or before the rental hand-over), computed in one place. The return task stays as specified.
7. N-01 on saving a henna or sale booking (UC-09): sent when the customer has a number, as the prototype does.
8. Role, colour or fee change on an assignment (UC-08): saved without a message, as the prototype does.
9. Non-refundable security (OQ-01): outside profit, inside cash received.
10. Pending points and credit entries (C-22, US-068): they block the day close (A-17) but are not counted in the box summary.
11. WhatsApp provider (US-090): Meta directly (Leen, 29-12-2026). Development machines keep the «log» driver.
12. Texts not yet approved (default contract terms, the manager's N-13 text, a «zero or more» quantity message to replace E-008, import row errors): seed contract terms empty; use the prototype's temporary texts for the rest and list them in the PR.
13. N-26 overdue return: sent once, not every morning.
14. Organisation parties (C-33, US-050): one party per booking.
15. Website (UC-05, UC-06, US-071): build only what the FSD lists; WEB-04 shows koshas only; no V16 extra sections. English website texts use the prototype's translations until approved.
16. Imported bookings (US-015-b): no N-17 in-app notice for their warehouse tasks.
17. Points deduction after a settings change (US-086-a): use the value stored on the ledger line when the points were earned.
18. N-13 template switched off (US-061-a): the in-app notification is still sent.

## Build order changes (approved 22-12-2026)
- US-089 right after US-088, before US-004 (Zeina, 23-12-2026; this replaces "US-089 right after US-004"). It was tested on a demo form; US-004's staff form (SET-02) must use the same version check (WithVersion) and keep its inputs (data-dirty-guard).
- US-048 (booking details) and US-049 (booking list) right after US-030, before US-034-a.
- US-027 before US-025.
- US-033 before US-032.
- US-005 built early, before the booking stories (Zeina, 23-12-2026). It created the `bookings` table with only: number, type, status, branch_id, starts_at, responsible_user_id, created_by, version, timestamps, deleted_at (plus App\Models\Booking and its factory). US-030 and later add the other columns with new `add_..._to_bookings` migrations; do not create the table again. US-005's W-801 test waits for US-037-a (booking teams).

## Shared booking data (FOUNDATION, 23-12-2026; in force once Zeina and Mo'men approve its PR)
- The tables customers, bookings, booking_items, booking_payments, transactions, payables, booking_assignments and booking_number_counters are created by the FOUNDATION PR (bookings was started by US-005; FOUNDATION adds its shared columns). Stories that use them do not create them again.
- Never edit a merged migration. A new column goes in a new migration inside the story that needs it. The PR lists the columns left for later stories ("left for US-xxx").
- Models of these tables hold relations and casts only. Rules, validation and status transitions belong to each story.
- Type, status, kind and method columns read as PHP enums (App\Enums: BookingStatus, BookingType, LineType, PaymentKind, PaymentMethod, TransactionStatus, PayableType, PayableStatus …). Compare with the enum (`$booking->status === BookingStatus::Draft`), never with a string. transactions.kind stays plain text: the FSD lists no values.
- Deferred foreign keys: event_type_id, booking_assignments.role_id and costume_color_id (US-009), freelancer_id (US-021), supplier_id (US-031), purchase_id (US-033) are indexed columns with no constraint yet; the story that creates the target table adds the constraint in its own migration. booking_items.ref_id points to the catalogue row of its line_type and never gets a constraint.
- Booking numbers: US-030 writes the generator on booking_number_counters (SELECT … FOR UPDATE). Factories use fake numbers (DB-2026-9…, TX-9…) and never touch the counter.
- Stories that change the same screen go to the same developer, so we don't merge the same file twice.

## Reference lists (US-009, 23-12-2026)
- The six SET-04 lists (event_types, organization_categories, costume_colors, contract_elements, freelancer_roles, violation_types) share App\Models\Concerns\ReferenceItem. US-009 added the foreign keys bookings.event_type_id, booking_assignments.role_id and booking_assignments.costume_color_id.
- Every pick list of a later story uses `Model::choices($currentId)`: active items in «الترتيب» order, plus the value the record already holds even if it was disabled since (A-58). Do not filter the lists by is_active yourself.
- A story that creates a table pointing at a list adds its [table, column] pair to that model's USED_IN, so «حذف» refuses a used item with E-807.
- Drag to reorder (works with a finger on phones): public/js/dania-sortable.js, `x-data="daniaSortable(ids => $wire.reorder(ids))"`.

## Branches (US-008, 23-12-2026)
- Branch pick lists and branch price columns use `Branch::choices($currentId)`: active branches in «الترتيب» order, plus the branch an existing record already has. A disabled branch stays on older records.
- E-806 (disabling a busy branch) lives in App\Support\BranchDeactivationGuard. Stories that add other "busy" records (for example revenue entries) extend it there.
- Every branch has its own stock location (stock_locations.branch_id), created with the branch. The warehouse location «المستودع» and the price table (ERD price_entries) come with the stock and catalogue stories, together with W-802.

## Audit trail (US-017, 23-12-2026)
- audit_logs lines cannot be changed or deleted, in MySQL too: triggers raise SQLSTATE 45000 on UPDATE and DELETE. Never write a prune job or a test that deletes lines (create the record with `Model::withoutEvents()` instead).
- The triggers need `log_bin_trust_function_creators=1` on every MySQL server (each machine and the test server); see docs/SETUP.md step 5. Without it `php artisan migrate` fails with error 1419.
- SET-10 names records through App\Support\AuditTrail::types() (record type, the column that names it, the screen that opens it). A story that audits a new kind of record adds it there («a|b» names the record by b when a is empty), and names a new action in lang/ar/audit.php: tests/Feature/US-017 fails for a literal Audit::log key or a docAudit() with no Arabic name.

## Contract terms (US-014, 24-12-2026)
- The five SET-06 terms and the footer note are settings (terms_cancellation, terms_deposit, terms_security, terms_fines, terms_other, footer_note), seeded empty until the team approves a starting text.
- Every contract shows them through `<x-contract-terms />`: with no attribute it reads the terms saved now; `:terms="..."` shows other text. US-052 passes the booking's snapshot there (team decision 2) and keeps the same block.
- Term HTML keeps only b/strong, ul, ol, li, p and br: always pass it through App\Support\ContractTerms::clean() before saving or showing it. Limits count visible characters (ContractTerms::length).

## Recycle bin (US-016, 24-12-2026)
- SET-09 lists the soft-deleted tables in App\Support\RecycleBin::SOURCES (one UNION ALL query). Built with what exists on 24-12-2026: draft bookings, customers and the six reference lists (Zeina's decision). The freelancer, supplier, item, product, service, kosha and package stories add their model to SOURCES and their duplicate check (E-813) to RecycleBin::clash().
- «حذفه» is read from the record's last «حذف» line in audit_logs: every delete from the interface must write it (Audited does; a booking delete in US-044-b must log it too).
- Deleting a draft (US-044-b) soft-deletes its lines with the same deleted_at as the booking: restore brings back only the lines with that exact time.
- No permanent delete, no Prunable, no scheduled cleanup (A-92).

## Website content (US-018, 24-12-2026)
- SET-12 is stored in website_content, one row per tab (home, about, contact, seo) with JSON fields; each text is {ar, en}. Public pages read it through App\Support\WebsiteContent: text() gives the Arabic text when the English field is empty (A-94); featured() gives the chosen items still visible on the website; whatsappBranch() always returns an active branch; preview($token) gives the unsaved content of «معاينة الموقع».
- Featured items come from App\Support\WebsiteCatalogue::$sources, empty until the catalogue exists (Zeina's decision: build US-018 before US-023). US-023 (services), US-024 (koshas), US-025 (packages) and US-027 (products) each add kind => [label, model]; the model needs 
ame (and 
ame_en) and scopeOnWebsite() (active, shown on the website, not deleted).
- Website photos (US-018 part 2) are media rows owned by a website_content row (hero on «home», photo on «about», gallery on «gallery»), stored on the «website» disk and served to everyone by route('website.photo'); no storage:link. Media::diskFor() picks the disk, so internal photos (bookings, warehouse) never land there (§7.2). Gallery category and caption live in gallery_images (ERD). Public pages read WebsiteContent::photos() and ::gallery().
- WithPhotos allows 10 photos per field unless the screen overrides photoLimit(); <x-photos :taken="n"> counts photos shown outside the field (the gallery list).

## Catalogue (US-023, 24-12-2026)
- Branch prices live in price_entries (priceable_type, priceable_id, branch_id, price_fils) through App\Models\Concerns\HasBranchPrices: savePrices() writes only the branches given (a disabled branch keeps its price) and returns one audit row «السعر في {الفرع}» per change. A form passes those rows to the record's one «تعديل» line with withAuditRows() (AuditsExtraRows), which also bumps the version.
- One price field and one list column per ACTIVE branch. W-802 (App\Support\BranchPrices) shows on every catalogue and stock list while an active row lacks a price for an active branch: US-024 to US-027 add their model to BranchPrices::MODELS.
- Website settings (FSD 6.7) are the columns show_on_website, price_display (price, from, hide; default from) and display_price_fils, read through HasWebsiteSettings (scopeOnWebsite: switch on and active). With the switch on, the English name (E-001) and one photo (E-506) are required; «السعر المعروض» starts at the lowest branch price.
- The list pages share App\Livewire\Catalogue\Concerns\WithCatalogueList (thumbnail, price columns, status filter «نشط» by default, «تعطيل» C-504, «حذف» E-651) and the row menu partial livewire/catalogue/partials/row-menu. Each model has isUsed() for E-651: US-025 adds package_items to Service::isUsed().
- «نسخ» opens the form at /…/new?copy={id}; the photos become new files (Photos::copy) when the copy is saved.
- WebsiteCatalogue::$sources holds 'service' since US-023; tests/Support/FakeCatalogueItem puts the real sources back after each test.
- Stock «الموقع» (US-026, A-70) is a stock_locations row: each branch's own (US-008) or «المستودع» (branch_id NULL, StockLocation::warehouse()). Pick lists use StockLocation::choices($currentId): active branches in «الترتيب» order, then «المستودع». Items (US-026), products (US-027) and koshas (US-024) store location_id.
- A stock quantity changes only with a line in inventory_movements (A-69): «opening» when made, «manual» from the form (with its own audit line «تعديل كمية», action adjust_qty), later sale, cancel and receipt. Stock lists say S-504 after «تعطيل»/«تفعيل» and E-501 for a used row (activeMessage(), usedMessage() of WithCatalogueList); their «⋮» has no «تعديل» or «نسخ».

## Import (US-015-a, 24-12-2026)
- SET-08 offers only the kinds in App\Support\Imports\Imports::KINDS (customers, freelancers, items, products and upcoming bookings). Items and products extend StockImport: one price column «السعر — {الفرع}» per active branch, so a template downloaded before a branch was added or disabled no longer matches (E-812). A kind extends ImportKind: columns(), help(), check(row, seen) and commit(row). Freelancer roles are matched by folded name; a new name is added to SET-04 (as FRL-02 does), a disabled one is not given.
- The check and the import are queued jobs (CheckImport, RunImport) writing progress to import_jobs; run `php artisan queue:work` beside `artisan serve` (docs/SETUP.md step 10). Tests use the sync queue.
- php.ini needs upload_max_filesize 12M and post_max_size 16M on every machine (docs/SETUP.md step 3).

## Event booking form (US-030, 25-12-2026)
- Booking numbers come only from App\Support\BookingNumbers::next() (counter row locked FOR UPDATE, creation year in Amman), called inside the save transaction. Factories keep fake numbers.
- BKG-03 is App\Livewire\Bookings\EventBookingForm, at /bookings/new/event (create) and /bookings/{id}/edit (draft edit). US-034-a…d (lines, price), US-037-a (team), US-036 (deposit, «حفظ وتأكيد») and US-038 (security) add their parts to this form and its steps; do not build a second form. Editing confirmed and postponed bookings is US-087.
- bookings.event_date holds the date (a draft may have no time); starts_at/ends_at are full date-times, ends_at on the next day after midnight (A-22).
- Booking is Audited: «إنشاء» lists every value (Audited::auditCreateRows()), «تعديل» one row per field; rows for data kept elsewhere go through withAuditRows().
- «عناصر الحفل» are booking_contract_elements (element_id, value). BKG-02 passes ?date= and ?customer= to the forms; BKG-04…06 stay «قيد البناء» until US-045…047.

## Bookings list (US-049, 26-12-2026)
- BKG-01 is App\Livewire\Bookings\BookingsPage (WithList). Quick chips, tags and the red remaining follow the prototype; the chosen chip is kept for the session with the filters.
- bookings.paid_fils is what the customer paid: US-035 (payments), US-039 (fines) and US-041 (cancellation) must keep it up to date. remaining_fils (GREATEST(final_price_fils - paid_fils, 0)) and list_at (COALESCE(starts_at, delivery_at, event_date)) are stored generated columns used for sorting and the chips; never write them. US-039 adds fines to the remaining_fils expression in its own migration.
- Row «⋮» items and buttons of later stories open «قيد البناء» routes: org01 (US-050), doc01 (US-052), bkg17 (US-044-a), rpt02 (US-077), rpt03 (US-078). The story that builds the screen replaces its route.
## Suppliers (US-031, 24-12-2026)
- Every supplier pick list (BKG-08 in US-034-c, SUP-05 in US-033) uses `Supplier::active()`: a disabled supplier keeps his balance, history, booking lines and orders, and is only left out of new selections (C-603).
- «حذف» is refused with E-601 when `Supplier::hasMovements()` is true: booking lines and payables today; US-033 adds purchase orders there.
- The balance (SUP-01 «المتبقي المستحق له», «له متبقٍ», the export totals, SUP-03) reads `Supplier::withBalance()` / `balance()`: non-cancelled payables of type external stock and purchase, minus paid_fils.
- SUP-02 is App\Livewire\Suppliers\SupplierForm, opened with the browser event «open-supplier-form» {id?, short?, picker?}; the short mode (name and phone) answers «supplier-saved» {id, picker} with the new supplier.
- A screen can add a totals row to its export by overriding WithList::listExportRows().

## Customer payments (US-035, 27-12-2026)
- Every customer payment goes through App\Support\PaymentRecorder::record(): booking row locked FOR UPDATE, remaining checked (E-102), the revenue entry (transactions, «بانتظار التأكيد», number from App\Support\TransactionNumbers: RV-YYYY-NNNNN), the booking_payments row, a credit «out» line for «رصيد العميل», bookings.paid_fils refreshed, and «إنشاء دفعة» (Audit::PAYMENT) on the booking.
- Money of a booking: App\Support\BookingBalance (due = final price + active fines; paid = payments whose entry is not cancelled; remaining). Anything that cancels a payment or entry (US-065, US-041) calls BookingBalance::refresh(); US-039 fills activeFines().
- A draft is confirmed only through App\Support\BookingConfirmation (missing() names the E-124 fields; confirm() sets «مؤكد»). US-036 adds the confirmation effects inside confirm() and uses the same missing().
- Closed box days: cash_closings (ERD); CashClosing::isClosed(branch, day) gives E-401. US-068 writes and reopens the rows.
- Only cash, CliQ and bank move a box (PaymentMethod::movesBox()). A «رصيد العميل» payment stores the booking's branch but is outside the boxes.
- BKG-10 opens from route bkg10 until BKG-07 (US-048) shows it as a window; DOC-02 (doc02, US-053) is «قيد البناء».

## Products (US-027, 24-12-2026)
- Product::kind is App\Enums\ProductKind (ready, made_to_order). One quantity per product whatever the branch; the location is for display, the filter and WH-06. «حسب الطلب» keeps the old quantity, unused.
- The average cost has one formula: App\Support\AverageCost::after() (integer fils, rounded half up), called through Product::receive(qty, unitCostFils, userId, reference), which also writes the «receipt» movement and last_purchase_cost_fils. US-059 (WH-05) receives through it; nothing else changes avg_cost_fils. The opening cost is typed at creation only and starts the average (A-71).
- INV-03 «+ أمر شراء» opens route('sup05.new', ['product' => id]), «قيد البناء» until US-033. The shared row menu shows it when given $purchase.
- Product::isUsed() checks booking lines; US-033 adds purchase lines and US-025 package lines there.

## Save and confirm (US-036a, 24-12-2026)
- BKG-03 «حفظ وتأكيد» (#27): checkConfirm() checks every confirmation field (BKG-03 rule 1) plus E-101, E-102, E-103 and E-401 and returns the deposit for C-103; saveConfirm() saves the booking (new or the draft) and calls PaymentRecorder::record() in the same transaction, so the deposit, its pending revenue entry and the confirmation (BookingConfirmation::confirm) roll back together.
- «السعر النهائي» (field 15) is a plain amount field in step 2 until US-034-a adds the lines and the suggested price; it is saved with drafts too. The deposit fields (22–25) are not saved with a draft.
- US-036b puts the confirmation effects (N-01, N-10, N-17 and warehouse tasks, supplier and external payables, the commission line, ready products out of stock) inside BookingConfirmation::confirm(), so both «حفظ وتأكيد» and a draft's first payment in BKG-10 get them; messages are queued after commit.

## Koshas (US-024, 24-12-2026)
- A kosha's option groups and options are kosha_option_groups and kosha_option_values, each with «sort». Kosha::saveGroups() replaces them on every save (they are never soft-deleted) and returns the audit rows (Kosha::groupRows: one row per group added, removed or changed, and «ترتيب المجموعات»).
- BKG-03 (US-034-a) builds a kosha line's option lists from Kosha::optionLists() (group name => options, in order) and saves each choice as text with its group name, so later edits never change old bookings.
- A kosha's location is location_id on stock_locations, like items and products (A-68, A-70); US-054 puts the «المستودع» koshas in the prep tasks.
- Kosha::isUsed() checks booking lines; US-025 adds package lines there (E-651).
- public/js/dania-sortable.js works for a list inside a row of another list: each list moves only its own direct [data-row] children.

## Confirmation effects (US-036b, 24-12-2026)
- BookingConfirmation::confirm() runs App\Support\ConfirmationEffects::apply() in the same transaction: warehouse tasks (warehouse_tasks, warehouse_task_items) for lines located in «المستودع» with N-17 to every WH user; ready products of an event booking out of stock («sale» movement, «تعديل كمية» audit); an external_stock payable per supplier line with a cost (booking_items.payable_id); one commissions row for an EM creator of an event booking at Settings::valueAt('commission_rate', now). N-01 and N-10 are sent with DB::afterCommit, so a rollback sends nothing.
- Due dates live in ConfirmationEffects::prepDueAt() (day before the start or hand-over, team decision 6) and returnDueAt() (event end or rental return). Task numbers are «T-{id}».
- Messages to customers, freelancers and suppliers go through Messenger::toRecipient(); with no number the line is stored with status Message::NO_NUMBER («لم تُرسل — لا يوجد رقم», A-86) and never resent.
- Later stories add their part inside ConfirmationEffects: US-037-a (N-02 and freelancer payables), US-034-d (external payment payables), US-024 (koshas in the warehouse tasks). US-040/041/042/046 update the tasks; US-081 reads the commissions.

## Purchase orders (US-033, 29-12-2026)
- A purchase order and its shipment are one row of `purchases` (A-80), with the same number PO-YYYY-NNNN from App\Support\PurchaseNumbers::next() (counter row locked FOR UPDATE). Status is App\Enums\PurchaseStatus: awaiting («منتظر الاستلام» / shipment «منتظرة»), received, cancelled. US-059 (WH-04, WH-05) reads awaiting orders as shipments, writes received_at, received_by, wh_note and the receipt photos, and calls Product::receive() for each line; nothing else changes the average cost.
- Each order has one payable (type purchase, purchase_id, due on expected_date, A-78) through App\Support\PurchaseOrders (createPayable, updatePayable, cancel). FIN-02 payments (US-066) on it keep paid_fils, which blocks «إلغاء الأمر» (E-602) and a lower total (E-603).
- Warehouse notices: N-25 on a new order, N-18 when the supplier, date or lines change and on a cancellation, to every active WH user, linking to route('wh05') («قيد البناء» until US-059). N-18 has one text per event in lang/ar/notifications.php ('N-18' => [variant => text]); pass the variant to Notices::send(…, variant:). US-054 adds the task texts there.
- Supplier::hasMovements() and Product::isUsed() count purchase orders.

## Shipments: WH-04 and WH-05 (US-059, 26-12-2026)
- WH-04 is App\Livewire\Warehouse\ShipmentsPage (route wh04, /warehouse/shipments): «منتظرة» by expected date, and «مستلمة» for the last 30 days. A cancelled order is in neither tab. A card reads only the number, the supplier's name, the line count, the expected date, the status and the tag «متأخرة» (BR-004, A-77).
- WH-05 is App\Livewire\Warehouse\ShipmentPage (route wh05). Its photos, note and confirmation come from ConfirmsWithPhotos, with the purchase as the record: photos in Purchase::PHOTOS, the note in purchases.wh_note. «تأكيد الاستلام» shows only after the first photo (BR-065). The keeper may open shipment photos (MediaController::WAREHOUSE lists Purchase).
- App\Support\ShipmentReceipt::receive() is the one place that receives. Inside the screen's transaction: each line goes through Product::receive() in product order (one «receipt» movement, the average cost, last_purchase_cost_fils), with one «stock_movement» audit line per product; the shipment becomes «مستلمة» (received_at, received_by) with a «confirm_receipt» audit line. N-16 goes after the commit to every active manager and to whoever recorded the order, once each, with the warehouse note as «— ملاحظة: …».
- US-059 review change: a current quantity below 0 counts as 0 in the average cost (Product::receive).
- Texts: C-502 and S-503 in messages.php, N-16 in notifications.php. The audit label «تأكيد استلام» (confirm_receipt) is ours until the team approves it. E-504 is used for a cancelled shipment as the spec writes it (its wording is for tasks; gap logged).
- Tests: tests/Feature/US-059 (AC-1 to AC-3, the no-price check, the version and double-receipt checks, the permissions).

## Imported bookings (US-015-b, 24-12-2026)
- SET-08 «الحجوزات القادمة» uses the prototype's 13 columns (agreed by Zeina). Each row, in one transaction: the customer (by phone, or new), a «مؤكد» booking with bookings.is_imported = true, its lines priced from the branch prices (BookingsImport::CATALOGUE; US-025 adds packages), and ConfirmationEffects::apply().
- The paid amount is a confirmed «رصيد افتتاحي» payment: PaymentKind::Opening and PaymentMethod::Opening, on the booking's branch but outside every box. Box screens (FIN-04, US-068) read Transaction::movesBox(); US-083 gives no points to PaymentKind::Opening (A-108, AC-3 moved there); US-081 leaves is_imported bookings out of COM-01.
- ConfirmationEffects skips for an imported booking: messages, N-17 (team decision 16), ready products out of stock (the prototype) and the commission. Warehouse tasks and payables are made as usual.
- Import kinds get the importing user in ImportKind::$user (the import runs in a queued job with no signed-in user).

## Booking details (US-048a and US-048b, 24-12-2026)
- BKG-07 is App\Livewire\Bookings\BookingPage at route bkg07; ?tab= opens a tab (summary, lines, team, payments, security, warehouse, messages, log). BookingPage::tabsFor() applies the type and role rules; US-048b fills every tab except «الملخص».
- What a status allows (FSD 6.1.1) is BookingPage::can($b, action); «المزيد» is BookingPage::moreItems(). Actions of later stories open «قيد البناء» routes bkg13 (US-040), bkg14 (US-041), bkg15 (US-042), bkg16 (US-043), bkg.deliver and bkg.collect (US-046), bkg.delete (US-044-b): the story that builds one replaces its route, and keeps can() as the single rule.
- A booking's profit (BR-084, #22) comes only from App\Support\BookingProfit::of(); US-034-b/d refine its product and external lines there.
- Banners use the classes banner e, banner w and banner info. Never use banner i: «i» is also the icon class and shrinks the banner.
- US-048b: each tab is a partial livewire/bookings/partials/{tab}-tab (lines, team, payments, security, warehouse, messages; «السجل» is `<x-history :for="$b" />`), and render() reads only the open tab's data (NFR-01) through BookingPage::linesData/teamData/paymentsData/warehouseData/messagesData. A story that fills a tab (US-034 lines, US-037 team, US-038/039 security and fines, US-046 hand-over, US-054/055 task photos) edits that partial and its data method; the FSD empty texts stay in the partials.
- BKG-10 is a window over BKG-07: BookingPage embeds PaymentForm with `embedded` and listens for «payment-closed»; `pay()` opens it and route bkg10 opens the page with the window open (mount $pay). Never link to a payment page: use `wire:click="pay"` or route('bkg10'). BKG-09, BKG-11 and BKG-12 are «قيد البناء» routes bkg09, bkg11, bkg12 until US-037-a, US-038 and US-039 build them.
- Message states shown on the page come from BookingPage::MESSAGE_STATUS (messages.status; «logged» shows as «أُرسلت» while the log driver sends nothing) and the external stock line status from BookingPage::EXTERNAL_STATUS (supplier_return_status: ordered, received, returned; US-034-c writes it).

## Packages (US-025, 30-12-2026)
- A package's content is package_items (item_type = the LineType value: service, kosha, inventory_item, product; item_id, polymorphic with no foreign key; qty; sort). Package::ITEM_TYPES maps each type to its label and model. A package never holds another package.
- US-034-a (BKG-03) copies a package through Package::itemList() in its order. It adds the package line at the branch price and the lines under it «ضمن الباقة», and leaves out inactive lines (Package::inactiveNames(), W-651). booking_note is appended to the booking notes.
- Service, Kosha, InventoryItem and Product::isUsed() count package lines (PackageItem::holds): E-651 in the catalogue, E-501 in the stock lists. Package::isUsed() checks booking lines only.
- The form offers active items only, plus the inactive ones the package already held (keptItems). Those show faded, with W-651.
- The `.pline` line row and the `.tg-price` ⚠ badge are shared in dania.css. SUP-05 (US-033) uses `.pline` too.

## Revenue review (US-065, 24-12-2026)
- FIN-01 «تأكيد» and «إلغاء» go only through App\Support\RevenueEntries (confirm, confirmMany, cancel): one DB transaction that locks the entry and its branch-day closing row with CashClosing::lockDay(branch, box_date) (SELECT … FOR UPDATE). US-068 closes a day through the same row, so a close waits for a running confirm or cancel. The day is the entry's own box_date; entries outside the boxes («رصيد العميل», «رصيد افتتاحي») never meet E-401.
- A cancelled entry stays listed «ملغى» with cancelled_by, cancelled_at and cancel_reason, and is never deleted. RevenueEntries::cancelled() is the one place for a cancellation's effects: today BookingBalance::refresh() and, for a «رصيد العميل» payment, a credit «in» line «إعادة بعد إلغاء دفعة». US-086-a (points, W-127), US-038 (security) and US-039 (fines «من التأمين») add their part there; US-083 adds points on confirmation in RevenueEntries::confirmed().
- FIN-04 (US-068) opens FIN-01 with ?from=&to=&branch=&status= (Y-m-d dates, branch id, status value); those replace the remembered filters and pick the «الكل» chip.
- FIN-03 (fin03, US-067) and RPT-04 (rpt04, US-079) are «قيد البناء» routes until those stories.

## Booking team (US-037-a, 31-12-2026)
- App\Support\BookingTeam is the one place for team rules: check() (person, role, amount, colour, note; E-113 on the same person and role, E-123 when a paid amount changes), save(), remove(), syncDraft() (the BKG-03 rows, saved with the booking in one transaction), announceAll() (N-02 and N-27 on confirmation, through ConfirmationEffects) and rowsOf().
- BKG-09 is App\Livewire\Bookings\TeamAssignment (bkg09, route /bookings/{booking}/assign). Over BKG-07 it saves at once; over BKG-03 (EventBookingForm step 3) it hands the row back, and the form saves the team with the booking.
- booking_assignments.team_key is a generated column (booking, kind, person, role; NULL when removed) with a unique index: the database keeps E-113 too, and a removed row does not block a new one. Never write it.
- A role typed in BKG-09 is matched by folded name and created in SET-04 when new (BR-054); the freelancer's usual fee for the role is added with syncWithoutDetaching.
- Messages: N-02 (freelancer) and N-27 (internal user) go out on a new assignment of a confirmed or postponed booking, and on confirmation of a draft (after commit, never for imported bookings). Editing an assignment sends nothing (team decision 8). Removing an assignment sends N-04 only when its N-02 was sent. The texts are the SET-05 templates (their placeholders); N-02's note line is not in the template yet.
- Payables: a freelancer assignment makes a Freelancer payable due on the event day (A-18), only above 0 (A-39). An internal user has amount 0 and no payable. Removing cancels an unpaid payable; a partly paid one is kept, as decided by Zeina (24-12-2026): the paid money is never cancelled silently.
- The migration 2026_12_31_100001 is listed in tests/Feature/FOUNDATION/MigrationsTest.php, so the round trip covers it.
## Warehouse items list (US-058, 24-12-2026)
- WH-06 reads App\Support\WarehouseStock::query(): one UNION ALL over inventory_items, products and koshas that are active, not deleted and located in «المستودع», selecting only the photo, the name, the type and the quantity (never a price or a cost, BR-004). App\Models\WarehouseStockRow is its read-only model (like TrashEntry). A story that stores a new kind of thing in the warehouse adds it to WarehouseStock::TYPES.
- A made-to-order product has no quantity (null, shown «—»); a kosha is 1. The thumbnail opens large through Dania.zoomPhoto(url) (public/js/dania-photos.js); the `.zoomb` button style is shared in dania.css.
- WH-06 has no export, no bulk action and no audit line: WithList::canExport() returns false, so the server refuses «تصدير» too.

## Booking lines (US-034-a, 31-12-2026)
- BKG-03 step 2 keeps its lines in the form (`EventBookingForm::$lines`) and saves them with the booking through App\Support\BookingLines::syncDraft() (saved lines keep their id; removed ones are soft-deleted with their contents; package lines are written first). A row: uid, id, type, ref_id, name, qty, unit (fils), edited, options, note, parent (uid of the package line). `BookingLines::rowsOf()` loads them back.
- A package line is one line at its branch price; its contents are rows with parent set at price 0 (inactive contents are left out, W-651). Adding a package over existing lines asks C-101 (JS, the form keeps the lines). Removing a package asks C-104 and takes its contents; a content line is removed alone.
- BKG-08 is App\Livewire\Bookings\LineEditor (service and kosha only; fields 8–9 come with US-034-b, 10–14 with US-034-c, 16–17 with US-034-d). It saves nothing itself: it dispatches `line-saved`, and the form saves the row with the booking.
- A kosha is always quantity 1. Its options come from its own option groups, stored as text «الثيمة: زفاف، الورد: أحمر» (group name first).
- Suggested price (field 14) = every line, content lines included (BR-034, A-36). BKG-07 (BookingPage) uses the same sum now. Final price (field 15) follows the suggested price until typed by hand; bookings.final_price_edited keeps that flag. «اعتماد السعر المقترح» resets it. The difference texts are messages PRICE-LOW and PRICE-HIGH (not FSD codes).
- Changing the branch asks C-117 (JS, the select is reset until the user confirms), then BookingLines::reprice() re-prices service and kosha lines and drops «سعر معدّل»; package lines keep their price (A-45).
- W-101 is App\Support\BookingConflicts::find(): confirmed and postponed bookings only (never drafts, A-24), overlapping times, never blocks. Built for kosha now; US-034-b, US-040 and US-046 reuse it with their own capacity.
- A saved line's price is a snapshot (unit_price_fils). Changes to a saved booking's lines are audited on save as «سعر «الاسم»», «كمية «الاسم»», «إضافة بند», «حذف بند»; a new booking lists its lines in «إنشاء».
## Receipts and document pages (US-053, 24-12-2026)
- DOC-02 is App\Livewire\Documents\ReceiptPage at route doc02 ({payment} is the booking_payments id): half an A4 sheet, numbered as the payment's revenue entry, with the booking's branch (the prototype). A missing payment, a deleted booking and an outgoing entry say E-904. The security («تأمين») is not a booking payment, so its receipt waits for US-038.
- «المدفوع حتى هذه الدفعة» is BookingBalance::paidUpTo(): the payments not cancelled, ordered by paid_at then id, the same order as «المتبقي بعدها» in BKG-07.
- The amount in words is App\Support\MoneyWords::of($fils), ported from the prototype (millions added). Do not write another one.
- A document with a page of its own (DOC-02 now, DOC-01 in US-052) uses the trait WithDocPage and `<x-doc-page>`: «طباعة», «تنزيل PDF» (the share menu on a phone), S-003, E-701 and the audit actions print_{name} and download_{name} of docAudit(). `letterhead: false` on PrintDocument prints the html as the whole sheet (print/sheet.blade.php), with no shared header, page number or issue time.

## Daily page (US-063, 24-12-2026)
- DSH-02 is App\Livewire\Dashboards\TodayPage. App\Support\BookingAgenda is the one place for its sets: counted() (the bookings that count, group ح of FSD §9: no draft, no cancelled, none postponed without a date), mine() («حجوزاتي»: she follows it, created it or is in its team, A-59), between() on bookings.list_at, and followUps() («تحتاج متابعة»: her own bookings from today on, one line per booking with its reasons). The morning summary (US-061-a), DSH-01 (US-062) and the calendar (US-064) read their sets from there; do not write these conditions again.
- The booking card is `<x-booking-card :b="$b" />`. Read its bookings with BookingAgenda::withCard(), so a list costs the same number of queries whatever its length. Its tags are BookingsPage::tags(), the same as BKG-01.
- «إنجازي هذا الشهر» (EM only) is BookingAgenda::monthOf(): the number and the final prices of the counted bookings she created that are dated this month. US-081 adds «العمولة حتى اليوم» as the third figure of the `.mine` card and tests that part of AC-4.
- The open tab and «حجوزاتي / الكل» are kept for the session; a new day starts on «اليوم».
## Stock lines (US-034-b, 31-12-2026)
- BKG-08 (LineEditor) is one window for four line types: service, kosha, stock item («غرض من المخزون», inventory_item) and product. BKG-03 #11 «+ غرض من المخزون» and #13 «+ منتج» open it; the titles and the field-2 label come from LineEditor::TITLES and ITEM_LABELS.
- Field 9 (delivery date, booking_items.delivery_due_at, row key `due`) is required for a made-to-order product (E-001, E-005). It starts at today plus lead_days (BookingLines::defaultDue, A-72), else at the booking date. A package's made-to-order content gets the same default.
- E-109 blocks a ready product above its stock, minus what the other lines of the same form already hold (BookingLines::heldElsewhere). Products are checked only at the time the line is added; the sale is taken at confirmation (ConfirmationEffects, A-51).
- W-101 for a stock item or a kosha comes from one place, BookingConflicts::warning(): a stock item's capacity is its quantity less what the other lines of the form hold. It never blocks, and products are not checked (BR-036 names items and koshas).
- Inactive items and products are not offered (selectable()); a line already saved keeps its name.
- C-117 (branch change) re-prices stock items and products as well as services and koshas (BookingLines::reprice); package lines keep their price.

## Management dashboard (US-062, 24-12-2026)
- DSH-01 is App\Livewire\Dashboards\ManagementPage (route dsh01, `/dashboard`), for AD and SA only (EM and WH get E-903 from the role middleware and from boot()). The branch filter («الكل» or a branch) and «تحديث» reload every card: the page bumps `version`, which is part of each card's wire:key.
- Each card is App\Livewire\Dashboards\ManagementCard, placed with the `lazy` attribute on its tag (not #[Lazy] on the class, which Livewire's test helper cannot render). A card that fails shows its own E-900 with «إعادة المحاولة» and the others keep loading.
- The figures of all ten cards are in App\Support\ManagementCards::for($key, $branchId): one method per card, with the FSD §9 rules (KPI-05 to KPI-08 count a movement on its box day and leave out the movements outside the boxes; KPI-14 is bookings.remaining_fils; KPI-19 is the counted bookings from tomorrow to 7 days on). Add a card here, not in the view.
- The cards' «عرض الكل» links open BKG-01 with its chip and filters in the address (?quick=, ?flags[]=, ?type[]=, ?branch=): BookingsPage::mount() reads them, as FIN-04 does for FIN-01.
- Card 3 and the event rule use BookingsPage::whereNoFreelancer() (the same rule as the «بدون فري لانسر» tag). Card 4 uses SET-07 alert_hours from Settings::int('alert_hours'), never a fixed 48.
- Message::FAILED is the status «فشلت». Nothing writes it until the provider exists (US-090), so card 8 is empty in practice until then.
- Card 9 shows each box's status from CashClosing::isClosed(). US-068 (open and close the day) is not built yet, so the status is read only; closing and reopening come with US-068.
- Still placeholders until their stories: FIN-04 (US-068), INV-06 (US-054), MSG-01 (US-060). The cards link to them anyway, as the spec says.

## Calendar (US-064, 25-12-2026)
- CAL-01 is App\Livewire\Calendar\CalendarPage (route cal01, /calendar). CAL-02 «لوحة اليوم» is its day panel (openDay / closeDay), not a route of its own.
- The week starts on Saturday (review change). Staff counts come from BookingAgenda::counted() + between(), grouped by DATE(bookings.list_at) in Amman time. The filters (mine, branch, event type, booking type) are kept in the session under cal01.
- Warehouse (WH) sees only its tasks, read on the server: a preparation task counts on its booking's date, a return task on its due date; cancelled tasks are left out. No filters, customer, price or booking number reach WH (BR-004); the test asserts it on the HTTP response.
- Index bookings_calendar_index on (list_at, branch_id, status) (migration 2026_12_31_100003). It groups by list_at, not starts_at: a rental or sale can have no starts_at, and it must still show on its day.
- The day panel shows the day's counted bookings with <x-booking-card>. «إصدار التنظيمات» is enabled when the day has a confirmed or completed event booking (any branch). The keeper's task rows open WH-02 and WH-03 (US-056).
- The red dot is BookingsPage::whereNoFreelancer() for the day (from today on), the same rule as the tag.

## Payables (US-066, 25-12-2026)
- FIN-02 is App\Livewire\Finance\PayablesPage (route fin02). The «تسجيل الدفع» window and «دفع المحدد» are inside it; every write goes through App\Support\PayablePayments.
- A payment locks the payable row (FOR UPDATE), checks amount ≤ remaining (E-403), not in the future (E-116), the box's day (CashClosing::lockDay, E-401), and that the payable has not changed since the window opened (version, E-905). Bulk payment checks every row before it writes any: one refusal pays nothing.
- An outgoing payment is a transactions row: direction out, kind «payable», status confirmed at once, box = the chosen branch, box_date = the payment day (Amman), payable_id and booking_id. created_by = the user who recorded it; confirmed_by = the payer (no payer column exists on transactions).
- Its number is OUT-YYYY-NNNNN: TransactionNumbers::next($at, 'OUT') shares the revenue counter, so numbers never repeat.
- «إلغاء الدفع» cancels the latest payment still standing and gives the amount back to the remaining. «إلغاء المستحق» only for a due payable with no payment, and never for a purchase payable (its order cancels it, US-033).
- payables.paid_directly (UC-21 open) switches the row's label to «إلغاء الحركة»; nothing sets it yet (US-038, US-067).
- Profit (BookingProfit) already ignores cancelled payables, so «إلغاء المستحق» reduces a booking's costs with no extra step.
- The branch filter reads the booking's branch; a standalone payable has none.

## Standalone entries (US-067, 25-12-2026)
- FIN-03 «حركة مستقلة» is App\Livewire\Finance\StandaloneEntryForm at route fin03 (a page, not a popup: it opens from FIN-01 «+ إيراد مستقل» with ?dir=in and from FIN-02 «+ مصروف مستقل» with ?dir=out, and «إلغاء» goes back there). Every write goes through App\Support\StandaloneEntries::save(), inside one transaction; a refusal throws App\Support\Refusal and rolls back.
- An income is a transactions row, direction in, kind «standalone» (StandaloneEntries::KIND; FIN-01 shows its label), status pending («بانتظار التأكيد»), confirmed in FIN-01. Its booking link does not change the booking's remaining: BookingBalance reads booking payments only.
- An expense is a payable. «مدفوع الآن» goes through PayablePayments::recordMany (same box, day, E-116 and E-403 rules as FIN-02) and is marked paid_directly, so «إلغاء الحركة» cancels it as a whole: the payable becomes «ملغى» and its transaction is cancelled. «مستحق» is a due payable with no transaction. An expense linked to a booking is type external payment (A-67), so it counts in the booking's costs; a standalone one is type standalone.
- Payer of a paid-now expense: the user who saves it, SA, AD or EM (PayablePayments now accepts SA as payer).
- The description and the note are stored in one text (`description — note`), since neither transactions nor payables has a note column. The combined text is limited to 255 characters (E-009 on the note field).
- AmmanTime::parseMoment() reads the typed date (dd/mm/yyyy) and time (12-hour or 24-hour) of CMP-09 fields; FIN-02 and FIN-03 both use it.

## Contract (US-052, 25-12-2026)
- DOC-01 is App\Livewire\Documents\ContractPage (route doc01), for every booking type and status. App\Support\BookingContract is the only place its data is read: find() names every column it takes, and nothing there reads a cost, a supplier, a payable, the team, a commission or a profit (BR-071; a test checks the queries). It shows one line per active fine beside «السعر النهائي» (they add up to BookingBalance::due()) and the security deposit with its amount, type and state.
- The terms are kept on the booking when it is confirmed (team decision 2): ContractTerms::keep(), called by ConfirmationEffects::apply(), imports included, writes bookings.contract_terms_snapshot. Every print reads ContractTerms::of($booking): the kept terms; the terms saved now for a draft, and for a booking confirmed before any term was written.
- A document that can run past one page goes inside `<x-print-pages :watermark="…">` (a head slot; blocks kept whole; data-split="rows" for a table; data-split="text" for long text). It deals itself out to A4 pages in the browser, so the preview, the paper and the PDF have the same pages, page numbers and watermark. `<x-doc-page>` and Printer wait for window.sheetReady. ORG-02 can use it; do not write another page engine.

## Cash box (US-068, 25-12-2026)
- FIN-04 is App\Livewire\Finance\CashBoxPage (route fin04, `/finance/cash-box`): two tabs, «اليوم» (summary, movements, closing) and «سجل التسكير» (closed days, filters). WH is refused in boot(); «إعادة فتح اليوم» is SA and AD only (EM never sees it).
- The summary and the closing rules are in App\Support\CashBox: summary() per box method (cash, CliQ, bank; Transaction::movesBox), pendingCount() for E-402, close() and reopen(). Both write in one DB transaction and lock the day's cash_closings row (FOR UPDATE), the same lock RevenueEntries and PayablePayments take.
- E-402 counts every pending revenue entry of the branch and day, including credit and points entries (team review). The summary's «بانتظار التأكيد» column counts box methods only, so E-402's number can be larger than that column.
- Migration 2026_12_31_100005 adds cash_closings.reclosed_by and reclosed_at. This is a schema addition not listed in the story: reopening keeps the first closing and the reopening history, and a re-closing sets reclosed_* after the reopening. A day is closed when it was never reopened, or when it was re-closed at or after its reopening (CashClosing::isClosedDay(), scope closed()).
- E-405 refuses a future day. A day with no entries closes with zero totals. Totals are saved per method, with the user and time of each closing.
- «طباعة الملخص» uses WithDocPage and the view print/cash-summary.blade.php (audit actions print_cashbox and download_cashbox).
- Audit: a closing writes a «close» line and a reopening a «reopen» line on the cash_closings row; CashClosing is listed in AuditTrail::types().

## Warehouse tasks (US-054, 25-12-2026)
- INV-06 is App\Livewire\Warehouse\TasksPage (route inv06): read only, for SA, AD and EM; WH is refused on every request, «تصدير» included. The keeper confirms from WH-02 and WH-03 (US-056, US-057). DSH-01 card 6 opens it with ?late=1.
- App\Support\WarehouseTasks is the one place for the task rules: isOpen() («جديدة», «بانتظار الإرجاع»), «متأخرة» (isLate() for a task, late() for a query: a prep task from its due day, a return task from the day after, whole days in Amman), tags() and due(). WH-01 to WH-03 (US-055 to US-057) read them there; do not write these conditions again.
- A task's photos are media rows of the task in the collection WarehouseTask::PHOTOS, read through `$task->photos`; US-056 and US-057 upload there. Saved photos to look at are shown with `<x-photo-strip :photos="..." />` (a tap opens the photo large).
- warehouse_tasks.due_at may be empty: a held task of a booking postponed with no new date (US-040) says «بلا موعد» and comes after every date.
- Koshas located in «المستودع» are in the prep and return tasks like stock items and products (US-024 AC-4, A-68), in ConfirmationEffects::warehouseLines().
- The N-18 task texts are the variants task_changed, task_cancelled and task_suspended in lang/ar/notifications.php; the stories that change a task send them (US-040, US-041, US-087).

## The keeper's tasks (US-055, 25-12-2026)
- WH-01 is App\Livewire\Warehouse\MyTasksPage (route wh01): the home page of WH, open to SA too; AD and EM are refused (INV-06 is theirs). «اليوم» holds every open task due before tomorrow (due today or late, the late first), «القادمة» the later ones and the held ones whatever their date, «المنجزة» the last 30 days by confirmation. A cancelled task is in no tab. The open tab is kept for the session; a new day starts on «اليوم».
- What WH receives about a task is read from warehouse_tasks only: the component names its columns and never loads the booking (BR-004, A-75). WH-02 and WH-03 do the same, and the story that builds one adds it to «US-055 AC-2», which searches the whole page, the snapshot and every Livewire answer for the booking's customer, phones, number, venue and prices.
- wh02 (/warehouse/prep/{task}) is US-056; wh03 (/warehouse/return/{task}) is US-057. A task that is missing or of the other type says E-904; a cancelled one opens, for its N-18. N-17 opens wh02.
- A prep task is due the day before the event (team decision 6), so the task of a booking tomorrow shows under «اليوم» (Leen, 25-12-2026; AC-1 was written before that decision).
- Pull to refresh is public/js/dania-pull.js, `x-data="daniaPull(() => $wire.refresh())"` on the root of the screen, with «تحديث» on a computer; WH-04 (US-059) uses it too. `<x-list :tools="false">` leaves out the search, the filters and the count.

## Supplier items (US-034-c, 25-12-2026)
- BKG-03 #12 «+ غرض من مورد» opens BKG-08 (LineEditor, kind external_item) for fields 10–14 and the customer price (field 5). A supplier item has no catalogue row: ref_id stays null, and its name is typed (field 11, suggestions from the supplier's earlier items).
- The supplier is booking_items.supplier_id; cost_fils is the cost to the supplier (never in the suggested price or a customer total, BR-071). supplier_receive_at and supplier_return_at hold the pickup and return (E-106 when the return is before the pickup).
- A new line starts with supplier_return_status 'ordered' («مطلوب») and supplier_confirmed_at null («غير مؤكد»). Saved lines keep both. BKG-07 reads the same status (BookingPage::EXTERNAL_STATUS).
- The supplier list is Supplier::active(). A saved line keeps its own supplier even when it is disabled now (A-58).
- «+ مورد جديد» in BKG-08 opens SUP-02 in its short form (picker 'line'), which is embedded in the booking form. It returns with the new supplier chosen.
- Review change: a draft sends no message and creates no payable (A-25). The confirmed-booking part (N-10 and the supplier payable) belongs to US-036 and US-087.
- Changes to a saved supplier item (supplier, cost, pickup, return) are audited with the same rows as the other line changes.
- E-106 added to lang/ar/messages.php.

## Other requests and external payments (US-034-d, 25-12-2026)
- BKG-03 #14 «+ طلب آخر» and #15 «+ مدفوع خارجي» open BKG-08 (LineEditor, kinds other_request and external_payment): name (field 15), amount (16), payee (17, external payments only). No quantity, no note.
- An other request is a booking_items line (line_type other_request, ref_id null, qty 1) and counts in the suggested price (BR-085). Amount 0 is allowed (E-004).
- An external payment is a row of booking_external_payments (ERD table; payee added, FSD field 17). It is a cost: it never enters the suggested price (BR-083). The form's kind is BookingLines::EXTERNAL_PAYMENT; it is not a LineType, so booking_items never gets it. Amount must be above 0 (E-003).
- BookingProfit counts an external payment with no payable yet (a draft, or a saved line not yet confirmed). Once the booking is confirmed, US-036 sets its payable_id and the payable is counted instead, so nothing counts twice. A cancelled payable drops out in both cases.
- A draft creates no payable (A-25, review change of AC-3): payables come on confirmation (US-036).
- Audit lines written by BookingLines::syncPayments: «إضافة مدفوع خارجي», «حذف مدفوع خارجي», «اسم مدفوع خارجي», «مبلغ «…»». These labels are ours (not from the FSD text) until the team approves them.
- Not yet shown: BKG-07 (BookingPage) lists booking_items and payables only, so a draft's external payment is visible only in the form until US-036.
- Follow-up done: ConfirmationEffects::externalPayables() makes one payable «مدفوع خارجي» per external payment on confirmation (due on the event day, like the prototype's makePayables), and sets the row's payable_id, so BookingProfit counts it once. Tests: tests/Feature/US-036/ExternalPaymentPayableTest.php.

## Public website (US-071, 25-12-2026)
- The website is Blade drawn on the server at /ar/… (default) and /en/…, with no Livewire component: App\Http\Controllers\WebsiteController, routes web01 to web08 and sitemap. Its routes are `withoutMiddleware('web')`: no session, no cookie and no route-model binding (look rows up by id). Alpine runs only the phone menu, the photos of WEB-01, the photos, the branch buttons and «نسخ الرابط» of WEB-06, and the enlarged photos of WEB-07 (public/js/dania-site.js).
- Every view gets `$page`, an App\Support\WebsitePage: t() a fixed text (lang/ar/website.php and lang/en/website.php, the same keys), text(), name(), description() and branch() with the Arabic text when the English is empty (A-94), price() by «طريقة عرض السعر», whatsapp() with the ready message, url(), itemUrl() and inOtherLanguage(), title(), metaDescription() and image() for search engines. Do not write these rules in a view.
- The frame is `<x-layouts.site :page="$page">` (`float` adds «اطلب عبر واتساب» on a phone); the pieces are `<x-site.card>` (`wide` for the package card), `<x-site.branch>`, `<x-site.photo>`, `<x-site.whatsapp>`, `<x-site.heading>` and `<x-site.empty>` (W-880 with the WhatsApp button). Styles: public/css/dania-site.css only; the website does not load dania.css.
- Items come from WebsiteCatalogue::query($kind): visible only, by name, with photo_id and, for a package, items_count. A new kind needs a line in WebsitePage::KINDS too.
- Photos: App\Support\WebsitePhotos::isOpen() decides who may open one without signing in: SET-12's, the logo, and an item's while it shows on the website. route('website.photo') sends smaller WEBP copies (160, 480, 960) made on the first visit and kept beside the photo; Photos::delete() deletes them too. The server of the browser tests trims the end of every answer, which breaks a WEBP copy: use photos no wider than the copy asked for there.
- «معاينة الموقع» opens the same pages with the unsaved content (WebsitePage::$preview); its menu stays in the preview.
- No page of the website is «قيد البناء» any more (US-073 removed the view site.soon). E-900 in the website's frame is the view site.error.
- WEB-10 (US-075) is the view site.not-found. errors/404 draws it, with HTTP 404 and noindex, for every address under /ar or /en that opens nothing, so a plain abort(404) in a website route is enough (US-072: an item that is missing, hidden or switched off). Every other address keeps the internal page (E-904). A page that is neither in WebsitePage::MENU nor an item's needs its own case in WebsitePage::address(): the language button uses it.
- WEB-06 (US-072, 26-12-2026) is the view site.item, from WebsiteController::item(). Its orders use `$page->order($branch)`: the wa.me link with the fixed text of FSD 6.16 (`ask_item`: the item's name and this page's link), with no SET-05 template and no US-090 service. The branch buttons show when more than one active branch has a WhatsApp number (chatBranches()); the first choice is chatBranch(), SET-12's. Every link with `data-order` follows the chosen branch, so a new order button on this page only needs that attribute.
- Its photos are `<x-site.photos>`, and the enlarged view is `<x-site.enlarged :photos="[[address, caption], …]">`, opened with `$dispatch('enlarge', index)`; both run on daniaPhotos. WEB-07 uses the same enlarged view. It asks for one copy (`width` of `<x-site.photo>`), so a small photo opens at its own size.
- «تشمل» lists what a booking takes from the package: disabled and deleted contents are left out (W-651), a quantity shows only above 1, and no price. A kosha's options have no English text in the data, so /en shows them in Arabic.
- WEB-08 (US-074, 26-12-2026) is the view site.branches: `<x-site.branch>` for every active branch, the same card as on WEB-01, then the accounts of WebsitePage::social(). A button shows only when SET-03 has its value, and «واتساب» opens that branch's own number, never SET-12's. No contact form (A-95).
- WEB-07 (US-073, 26-12-2026) is the view site.gallery, from WebsiteController::gallery(). A tab is a link (?cat=kosha) kept in WebsitePage::$query, so «عرض المزيد», the language button and the preview keep it; «الكل» has no query. The names and the order of the tabs are WebsiteContent::GALLERY_CATEGORIES. A category with no photo has no tab, and a link to it, or to anything unknown, opens «الكل». The enlarged view holds every photo of the tab, also those «عرض المزيد» has not shown yet.

## Team confirmation and resend (US-037-b, 25-12-2026)
- BKG-07 #30 «تأشير كمؤكد» (team row) calls BookingTeam::confirm(): stores confirmed_by and confirmed_at, writes the audit line «تأكيد حضور», and does nothing when the assignment is already confirmed. The row shows who and when (S-119). N-20 stays with US-091.
- BKG-07 #31 «إعادة الإرسال» (team row and messages tab) calls BookingPage::resendMessage() → Messenger::resend(): only a failed message with a phone can be sent again; the same text goes to the same number. A success adds a new line to the log and keeps the failed one (S-124). A refusal by the provider (App\Messaging\WhatsAppSendFailed) shows E-122 and adds no line.
- The log driver never fails, so «فشلت» appears only in tests until US-090 makes the provider throw WhatsAppSendFailed. Tests simulate the refusal with FakeWhatsApp::$refuse.
- Both actions follow BookingPage::can($b, 'team'): not on completed or cancelled bookings.

## Transport and costume colours (US-037-c, 25-12-2026)
- The transport is two columns on bookings: transport_type (App\Enums\TransportType: none, driver, app) and driver_assignment_id (the team row of the driver, nullOnDelete). Migration 2026_12_31_100008 adds them; the FOUNDATION round-trip test lists it.
- A driver is one ordinary team assignment with the role «سائق». App\Support\BookingTransport::set() is the one place that changes the transport: it links or unlinks the driver row, and it logs «تعديل المواصلات». Removing or replacing a driver goes through BookingTeam::remove(), so N-04, the payable cancellation and the audit line apply as for any row. BookingTransport::text() gives the label on BKG-07 (summary and team tab).
- A driver key is 'freelancer:{id}' or 'user:{id}' (BookingTransport::options(), parseKey()). A freelancer driver must already be on the team: TransportWindow (BKG-07 #34) opens BKG-09 with the role locked to «سائق» for him. An AD or staff driver is created with amount 0 and no payable; N-27 is sent when the booking is confirmed.
- The same driver can serve two bookings at the same time; no conflict check (AC-4).
- «لون اللباس للمجموعة» (BKG-07 #33, and BKG-03 step 3): BookingTeam::setGroupColour() sets costume_color_id for the checked members, needs at least two assignments, writes one «تعديل تعيين» audit line per member and sends no message. The form's colour is applied in the form and saved with the booking.
- BKG-03 fields 18–19: the driver is chosen in the form; E-001 under the driver field when no driver is chosen (checkTransport()). The form's transport is saved with the booking through BookingTransport::set().
- TransportWindow and GroupColour refuse the warehouse role on every request (boot()), and a completed or cancelled booking takes no change (BookingPage::can($b, 'team')).

## Postponing a booking (US-040, 26-12-2026)
- BKG-13 is App\Livewire\Bookings\PostponeWindow, a window over BKG-07 at route bkg13 (BookingPage with `postpone`, `postponing`). The action is «المزيد» #11, and BookingPage::can($b, 'postpone') is the one rule: event or rental, confirmed or postponed. Henna and sale have no postpone action (A-44).
- App\Support\BookingPostponement::postpone() is the one place that writes it (one transaction, row lock, E-905 on a version change). Rules (prototype): a confirmed booking with a new date stays confirmed; with no date it becomes postponed (postponed_without_date = true, its date moves to postponed_from, the open warehouse tasks are held with no date); a postponed booking gets a date and is confirmed again. E-119 when the new time is the current one, checked before C-106.
- Bookings got postponed_from, postponed_at and postpone_reason (migration 2026_12_31_100010). The event date was already nullable. The summary shows «أُجّل» with the previous date and the reason.
- The window's fields: 'date', 'start', 'end' for an event; 'date', 'start', 'returnDate', 'returnTime' for a rental (tested in US-046, not here). Saving asks C-106 through the browser (`confirm-postpone`), and the answer calls confirmAnswer().
- N-06 goes to the customer (only with a number), every assigned freelancer and every supplier of the booking. The text comes from lang/ar/notifications.php: N-06-date or N-06-none, passed to Messenger::toRecipient() by key, so the approved on/off switch of N-06 still applies. N-18 goes to the warehouse users per task: task_suspended (held) or task_changed (re-dated, tag «معدّلة»). The reason is never in a message.
- Payables that are still due move to the new day when a date is set; with no date they stay as they are.
- Audit: the date, the status and the reason are written as «تعديل» rows (fields «الموعد», «الحالة», «سبب التأجيل»), with the previous and new values, not as a «تأجيل» action name.

## Cancelling a booking (US-041, 26-12-2026)
- BKG-14 is App\Livewire\Bookings\CancelWindow, a window over BKG-07 at route bkg14 (BookingPage with `cancel`, `cancelling`). The action is «المزيد» #12; BookingPage::can($b, 'cancel') is the one rule (confirmed or postponed). «إلغاء الحجز» stays disabled until a reason is typed; C-107 asks in the browser, and the answer calls confirmAnswer().
- App\Support\BookingCancellation::cancel() is the one place that cancels (one transaction, row lock, E-905 on a version change). It writes the status, the reason, the audit line («cancel» with every financial effect as its own row), then after the commit N-05 and N-18.
- Money: the booking's paid amount becomes a customer_credit_ledger line «+» (booking_id set, note «إلغاء الحجز {رقم}») in the same transaction (BR-080). With no customer the paid money stays as revenue (A-13), and no line is written. The revenue entries are not changed.
- Commissions: each counted line gets a negative adjustment line in the current month at its original rate (BR-150).
- Payables: unpaid ones (status due, paid 0) become cancelled; a partly paid one stays (A-29). Open warehouse tasks become cancelled with N-18 «task_cancelled».
- N-05 texts: the customer's text is key `N-05`, the freelancers' and suppliers' is `N-05-team` (no reason in either). Sent through Messenger::toRecipient()'s $textKey, the same way as N-06.
- Not here: the sale's products back to stock (US-047, A-33), points (US-086), the security and its W-103 (US-038), fines (US-039).
- A cancelled booking shows no «المتبقي» (Zeina, 01-01-2027; not in the prototype, which keeps printing the old amount): nothing is owed on it once its paid money is credit or revenue. App\Support\BookingBalance::showsRemaining() is the one rule and remainingText() is what a screen prints: «—» in BKG-01 (the phone card leaves the figure out), in BKG-07 (the strip, «المبالغ», the totals of «الدفعات» and «المتبقي بعدها»), in CUS-03 and on the contract, and an empty cell in the Excel file of BKG-01. The stored remaining_fils is not changed (the cancel changes neither the price nor the paid amount, and BKG-01 still sorts by it), so whatever counts or adds up remaining leaves cancelled bookings out, as the «عليه مبلغ متبقٍ» filter, KPI-14 and CustomerStats already do. A receipt keeps its «المتبقي بعدها»: it is the record of that payment. Tested: tests/Feature/US-041/CancelledFiguresTest.php.
- A cancelled booking shows no «الربح» either (Zeina, 01-01-2027; not in the prototype, which keeps printing it): it did not take place, and the reports never counted it (BookingAgenda::counted). App\Support\BookingProfit::shown() is the one rule and text() is what a screen prints: «—» in BKG-07 («الملخص», with no «التفاصيل» window, and «البنود والأسعار»), and an empty cell in the Excel file of BKG-01. The formula (BookingProfit::of) is not changed. Tested in the same file.

## Completing a booking and the review link (US-042, 26-12-2026)
- BKG-15 is App\Livewire\Bookings\CompletionWindow, a window over BKG-07 at route bkg15 (BookingPage with `complete`, `completing`). The action bar's «تأكيد الانتهاء» (BookingPage::showsComplete) and «المزيد» #13 both open it; BookingPage::can($b, 'complete') is the one rule.
- App\Support\BookingCompletion::status() holds the checks: the remaining is 0 (E-107, blocks), the day has come for an event or a henna (E-108, blocks), every made-to-order product of a sale is delivered (E-126, blocks), and W-102 for return tasks not confirmed and supplier items not returned to the supplier (never blocks). The window shows ✓/✗ per check; «إنهاء الحجز» is disabled while one blocks.
- BookingCompletion::complete() is the one place that completes: one transaction under a row lock, E-905 on a version change, a Refusal (E-107, E-108 or E-126) when a check blocks. It sets the status «منتهٍ», completed_at, and the review token, then an audit line «complete» with the warnings that were shown.
- Review token: a random 40-character string in bookings.review_token (unique), made only when the customer has a number (her WhatsApp, else her phone) and SET-07 «إرسال رابط التقييم تلقائياً» is on (A-88, BR-130). With no number there is no token and no message (BR-031). The link is the public route review.show (/review/{token}): it stays valid until used, and opens the «قيد البناء» placeholder until WEB-09 (US-069).
- N-12 (lang key `N-12`) is sent after the commit to the customer only.
- Sale products (E-126): the delivery state of a product line is not stored yet; BookingCompletion::undeliveredProducts() returns 0 until US-047 adds it.
- Not here: the points (US-086), the security refund W-103 (US-038), and the review page (US-069). A completed booking is not editable (BookingPage::EDITABLE); payments, fines and the security refund stay open (A-27).

## Henna booking (US-045, 25-12-2026)
- BKG-04 is App\Livewire\Bookings\HennaBookingForm: create at route bkg04.new (/bookings/new/henna, with ?date= and ?branch= from BKG-02 and «حفظ وإضافة آخر») and edit at route bkg04 (/bookings/{booking}/henna). The edit route is tested directly; BKG-07 «تعديل» is US-087.
- A henna booking is saved Confirmed at once: no draft, no postponement (A-44). It has no team, lines or extras (BR-022); the loyalty-points method waits for US-084.
- «إنهاء الحجز الآن» (field 11) is shown only when the paid amount equals the price and the date is today or earlier (A-32). It runs BookingCompletion::complete() in the same transaction as the save.
- The henna share lives in App\Support\HennaShare: total(userId, day) counts the creator's henna bookings of that event date that are not cancelled; share() is 0 below SET-07 henna_threshold (31000 fils, at or above counts) and otherwise henna_rate of the whole total (3000 = 30.00%, rounded to the fil). refresh() keeps one commissions row per staff member per day (kind henna, booking_id null) and writes an audit line «نسبة الحنة» when it changes. It runs on every henna save, edit and cancellation: no scheduled job (review change).
- BookingCancellation::cancel() calls HennaShare::refresh() for a henna booking (US-045 AC-4).
- Revenue: the payment kind is «رسم حنة» (PaymentKind::Henna, via PaymentRecorder::kindFor) and the entry waits «بانتظار التأكيد» (FIN-01 confirms it).
- Messages: N-01 on save when the customer has a number (team decision 7, 22-12-2026, as the prototype). N-12 on completion (BookingCompletion). Texts added: S-103, S-125.
- Open: C-03 (which day the threshold reads) is not decided: we use the creator's total on the event date, as BR-151 says; C-06 (a henna confirmed without a deposit) is accepted as Confirmed with paid 0. Not built here: the henna statement (US-081), the 2% commission (none for henna, BR-150).
- US-030's test now checks the real BKG-04 form instead of the «قيد البناء» placeholder (the story replaces its route).

## Equipment rental (US-046, 25-12-2026)
- BKG-05 is App\Livewire\Bookings\RentalBookingForm: create at bkg05.new (/bookings/new/rental, ?date= is the pickup day, ?customer=), draft edit at bkg05 (/bookings/{booking}/rental). A confirmed, delivered or returned rental is changed from BKG-07 (US-087): its edit route redirects to bkg07; a cancelled or completed one says E-118.
- Pickup and return are kept in delivery_at and return_at, and mirrored in starts_at and ends_at, because BookingConflicts (W-101) reads starts_at and ends_at. «حفظ كمسودة» checks the branch and the pickup only (A-35); «حفظ وتأكيد» checks E-104 (no item), E-106 under the return field, the address for a delivery (A-38), the price, then BookingConfirmation::confirm() (N-01, N-10, N-17, the warehouse tasks).
- BKG-07 #14 and #15 are App\Livewire\Bookings\HandoverWindow (routes bkg.deliver and bkg.collect open BookingPage with `handover` set). deliver needs a confirmed rental (C-115, S-120); collect needs a delivered one (C-116, S-121). The status change is saved with saveAtVersion, so E-905 covers a change made meanwhile, and the audit row names the user and the time.
- Rental postponement (US-040) is tested in tests/Feature/US-046: the pickup and return move, E-106 under the return field, E-119 at the current time.
- Not built here: the deposit and payment fields (22–25) and the security (US-038, fields 26–28), transport and photos sections, the suggested price (field 14), the other item kinds (services, koshas, supplier items, other requests) in this form, and changing a confirmed rental (US-087). The warehouse screens WH-02 and WH-03 are US-055 to US-057.
- Tested: no commission on a rental (BR-150); the preparation task is due the day before the pickup (team decision 6).

## Product sale (US-047, 25-12-2026)
- BKG-06 is App\Livewire\Bookings\SaleBookingForm at bkg06.new (/bookings/new/sale), create only. A sale is saved Confirmed at once (no draft), through the same sequence as the henna form: the booking and its rows, then PaymentRecorder for the paid amount, then ConfirmationEffects::apply(), then BookingCompletion::complete() when «إنهاء البيع الآن» is ticked. One transaction: any refusal rolls the whole sale back.
- Only products are built on BKG-06. «+ طلب آخر», «+ مدفوع خارجي» (field 13 groups) and the suggested price (field 14) are not in the form yet.
- Stock: ConfirmationEffects::takeReadyProducts() takes ready products for events and sales, under a row lock, with one conditional update (quantity ≥ qty). A shortage throws E-109. A sale writes its stock lines with the audit action stock_movement («حركة مخزون»); an event keeps «تعديل كمية».
- Made-to-order lines of a sale start as «مطلوب»: App\Enums\ProductStatus (ordered, in_preparation, ready, delivered), in booking_items.product_status (migration 2026_12_31_100011). BKG-07 #24 is BookingPage::advanceProduct(), and canAdvanceProduct() is its one rule (a sale, confirmed, with a next state). Made-to-order products of events have no state yet.
- E-126 (BKG-15): BookingCompletion::undeliveredProducts() counts the sale's lines that are not delivered.
- Cancelling a sale returns its ready products to stock (BookingCancellation::returnReadyProducts, reason cancel; A-33).
- A sale line's cost_fils is the average cost at the time of the sale × qty (BR-161). No commission (BR-150).
- Ready products of a sale that sit in «المستودع» produce the same preparation task as an event's (ConfirmationEffects::warehouseLines). The story does not say this; check with the team.
- Open: this form checks the final price with E-004 (CMP-07: prices accept zero); the rental form (US-046) checks it with E-003. Decide and align both.
- Tested: tests/Feature/US-047/SaleBookingTest.php (AC-1 to AC-4, and the stock, cancellation, payment and warehouse rules).

## Transfer follow-up (US-043, 26-12-2026)
- BKG-16 is App\Livewire\Bookings\FollowUpWindow, a window over BKG-07 at route bkg16 (BookingPage with `transfer`, `transferring`). The action is «المزيد» #17; BookingPage::can($b, 'transfer') is the one rule (not completed or cancelled).
- App\Support\BookingFollowUp is the one place that moves the follower (bookings.responsible_user_id): transfer() locks the booking, checks E-118 and the candidate, saves at the opened version (E-905), writes the audit line «نقل متابعة» and sends N-23 after the commit. The creator and the commission (BR-039) do not change. US-005 reuses transfer() for a bulk hand-over.
- Candidates are active AD and EM users except the current follower (candidates()). The note is not stored; it only appears in N-23.
- BookingPage::mount() takes `transfer` after `cancel`. Laravel fills mount arguments from route defaults by position, so keep the order: a flag placed after `complete` made route bkg16 fail with a TypeError.

## Edit a confirmed or postponed event (US-087a, 25-12-2026)
- BKG-03 (EventBookingForm) opens a confirmed or postponed event in edit mode (`editing`). Steps 1 and 2 are editable (the lines since 29-12-2026, see «Lines of a confirmed booking»); step 3 team and transport are read only (team decision, 25-12-2026), with the link «إدارة الفريق من صفحة الحجز» to BKG-07's team tab.
- «حفظ التعديلات» (#29) calls saveChanges(): checkChanges() (the confirmation fields, E-021), then update(), which checks the version (E-905) and that the status is confirmed or postponed, and saves only the basics, elements, photos and final price. Status, team, lines and transport are not touched. Drafts still save through saveDraft()/saveConfirm(), which refuse in edit mode.
- Step 4 in edit mode shows the change rows (Booking::previewChanges() plus elements and photos) and hides the payment fields.
- The audit trail writes each changed field as one «تعديل» row with the user and the time (Audited on the booking, as in US-030).
- The «تعديل» entry (BookingsPage::editUrl): event draft, confirmed and postponed → BKG-03; henna → BKG-04. Rental → BKG-05 and sale → BKG-06 since 28-12-2026 (see «QA fixes»). A postponed event with no date has no entry: its date is set in BKG-13 first (US-040).
- Not in US-087a, for US-087b: change messages (C-113, N-03, N-07, N-11), warehouse task updates with «معدّلة» and N-18, commission recalculation for a changed final price (A-37), supplier item changes (N-10, N-11). A saved change on a confirmed event therefore sends no message and updates no task yet.
- Tested: tests/Feature/US-087/EditBookingTest.php (AC-3, AC-4 and the edge cases).

## Change messages of a confirmed or postponed event (US-087b, 25-12-2026)
- App\Support\BookingChanges is the one place for what a saved change sends and moves. plan() compares the saved booking with the form's values before saving (inside the transaction); apply() writes the commission and the warehouse tasks after the save; notify() sends the messages after the commit, so a failed save sends nothing.
- BKG-03 «حفظ التعديلات»: the JS asks checkChanges() for the names first. With names, C-113 lists them and the answer calls saveChanges(); with none, it saves at once (AC-2).
- Date, time, venue, map link or address: N-07 to the customer (with a number), N-03 to every assigned freelancer (with its roles). An event-type change adds N-11 to the booking's suppliers (FSD BKG-03 rule 4). The text of the change is in «ملخص_التغيير».
- Final price alone: no message (AC-2). The booking's commission line takes the new base and amount in place (A-37, the same rounding as ConfirmationEffects), with an audit row «العمولة». Open: A-37 says the difference goes to the current month when that month's statement is paid. No statement exists yet (COM-01 is US-081), so the line is updated in place until US-081 adds the paid flag.
- A date or time change moves the open warehouse tasks: due day again (ConfirmationEffects::prepDueAt/returnDueAt), «معدّلة» with «الموعد تغيّر», N-18 task_changed to the warehouse. Suspended and finished tasks are left alone.
- Role, colour and fee changes send no message (review change, AC-2). The team is not edited in BKG-03 here (US-087a).
- Texts: C-113 in messages.php; N-03, N-07 and N-11 in notifications.php (the same as TemplateDefaults; N-11 only the update text, the cancellation text waits for the supplier-item story).
- AC-5, the supplier items and the warehouse items: see «Lines of a confirmed booking (US-087, 29-12-2026)».
- Tests: tests/Feature/US-087/ChangeMessagesTest.php (AC-1, AC-2, venue, event type, warehouse tasks, E-905).

## Security deposit (US-038, 26-12-2026)
- booking_security: one row per deposit. live_booking_id is a stored generated column (NULL once cancelled_at is set) with a unique index, so one live deposit per booking (A-56). A cancelled revenue entry frees it (A-53, via RevenueEntries::cancelled → SecurityDeposits::entryCancelled).
- App\Support\SecurityDeposits is the one place for the rules: keepDraft() (a draft keeps its amount unrecorded, team decision 4), record() (revenue entry kind security «تأمين», pending, outside BookingBalance and BookingProfit), edit() (type and note only; the amount is fixed once recorded), refund() (a payable of type security_refund paid at once through PayablePayments on the chosen box; available() = amount − deducted(), and deducted() is 0 until US-039 records fines), warning() (W-103 on BKG-14 and in BookingCompletion::status).
- BKG-11 is App\Livewire\Bookings\SecurityWindow in three modes (add, edit, refund). BookingPage::openSecurity() opens it from the security tab; route bkg11 opens it on mount through request()->routeIs('bkg11'). Do not add a mount argument for it: a new trailing argument breaks the positional route defaults (see bkg16).
- BKG-03 fields 26–28 (securityOpen, security, security_type, security_method): E-120 when an amount has no type; a draft keeps the deposit (keepDraft), «حفظ وتأكيد» records it in the same transaction as the booking and its «عربون» (a Refusal rolls both back).
- Enums added: PaymentKind::Security and PayableType::SecurityRefund (the FOUNDATION enum test expects them). Migration 2026_12_31_100012 is in the MigrationsTest round trip.
- Open: AC-2's fine deduction is skipped until US-039. E-905 is reused for «a deposit is already recorded» and «nothing left to refund»: no FSD code exists for either. The refund date label «تاريخ ووقت الرد» and the status words of the tab are not in the prototype yet.

## Fines (US-039, 26-12-2026)
- booking_fines holds one row per fine; a fine is never edited (A-55): cancel it with a reason and add it again. Enums: App\Enums\FineCollection (now, from_security, later) and FineStatus (active, cancelled). bookings.fines_fils is the active fines, kept by BookingBalance::refresh(); remaining_fils = GREATEST(final + fines − paid, 0) (migration 2026_12_31_100014).
- App\Support\BookingFines is the one place that adds and cancels: add() (E-118 on a draft or cancelled booking, E-003, E-114 for a deduction above the deposit left, the payment through PaymentRecorder with kind Fine) and cancel() (E-121 when the entry is confirmed; a pending entry is cancelled with the fine, A-50). cancellable() is the list's rule; unpaid() is the fines no «غرامة» payment covers yet.
- BKG-12 is App\Livewire\Bookings\FineWindow (route bkg12, a window over BKG-07 behind `$fining`); the C-111 cancel step is App\Livewire\Bookings\FineCancelWindow (behind `$cancellingFine`). BKG-07's security tab lists the fines.
- PaymentRecorder::kindFor names a payment «غرامة» when it settles the fines still owed (A-34, extended); a caller can pass `kind` to override it.
- SecurityDeposits::deducted() sums the active fines collected from the security; the refund is the deposit less that.
- Team choices for this story: a fine taken from the security is confirmed at once with no box (team review 22-12-2026, UC-10 open: a confirmed one cannot be cancelled, E-121); a fine with a pending entry can be cancelled with its reason; a fine is allowed after completion (A-27) but not on a draft or a cancelled booking.

## Copy a booking (US-044-a, 26-12-2026)
- App\Support\BookingCopy::create() is the one place that copies: an event or a rental becomes a new draft (new number, bookings.copied_from_id, audit «إنشاء حجز بالنسخ» with «نُسخ من»). Its creator and follower are the user who copies (commission follows them).
- Copied: customer, branch, venue, map link, address, delivery, notes, final price, the lines (with their prices, packages and external payments) and, for an event, the team, the transport and the contract elements. Not copied: payments, security, fines, status, messages, warehouse tasks, review link, history.
- Dates move by the same days: an event's lines and supplier dates, a rental's pickup and return. A supplier line starts «مطلوب» and unconfirmed.
- CopyWindow is BKG-17 at route bkg17 (a page of its own, opened from BKG-07 #16 and the BKG-01 row menu). A henna or a sale does not open it: bkg04.new and bkg06.new take ?copy={id} and pre-fill everything but the date.
- An event copy opens its form at step 4 (?step=4 on bkg03, review change 22-12-2026); a rental copy opens bkg05.

## Delete a draft (US-044-b, 26-12-2026)
- App\Support\BookingDeletion is the one place that deletes a draft: canDelete() is the rule (a draft with no payment), delete() locks the booking, checks E-905 (version) and E-118, soft-deletes the booking and then its items, team rows and external payments with the same deleted_at, so RecycleBin::restore() brings back exactly those rows. BookingPage::can($b, 'delete') uses canDelete().
- «حذف المسودة» (BKG-07 #18) opens DeleteDraftWindow at route bkg.delete (BookingPage with `deleting`). C-002 asks in the browser; «حذف» goes to BKG-01 with S-002, «تراجع» goes back to the booking.
- The number stays used: bookings.number has a plain unique index, so soft-deleted drafts keep their numbers.
- A draft with a payment cannot be made in the interface (a draft's first payment confirms it): AC-2 makes one with the factory.
- Restore now also brings back the draft's external payments (RecycleBin::restore, booking source).

## Loyalty points earned on payments (US-083, 25-12-2026)
- customer_points_ledger (migration 2026_12_31_100016, App\Models\PointsEntry, App\Enums\PointsKind) is the points book. A row is never edited; the balance is the sum of its points. Each row snapshots the earn amount and points per dinar (earn_amount_fils, points_per_jod). kind is text (ERD values), not a MySQL enum. The FOUNDATION round-trip test lists the migration.
- App\Support\LoyaltyPoints::confirmed() is the one place that earns. RevenueEntries::confirm() calls it for every confirmed entry, so FIN-01 #5 and #7 both earn; its audit rows (نقاط الولاء +N) join the «تأكيد» audit line.
- A booking's points = floor(its confirmed qualifying payments in fils ÷ points_earn_amount). Each confirmation adds only the positive difference from the points the booking already earned, by any customer (A-103, A-109). The difference goes to the booking's current customer (A-107).
- Qualifying: kind deposit, payment or completion (عربون، دفعة، تكملة), method cash, CliQ or bank, on a booking with a customer (BR-190). Credit, points, security, fines, opening balances and standalone entries never earn (BR-191, BR-194, A-108).
- The booking row and the customer row are locked (FOR UPDATE) during the recalculation, after the revenue entry's own lock.
- A cancelled payment gives no points back here: reversals are US-086-a. A decrease in the total is ignored (the difference is never negative).
- The ledger line note is «مكتسبة من الحجز {الرقم}» (lang/ar/loyalty.php).
- CUS-03 shows the balance and the history only with US-085. Until then the tests read the ledger, not the screen.
- Open (team): henna and sale payments do not earn, because their kinds (henna, sale) are not in the review's list of deposit, payment and top-up. Confirm with the team whether they should.

## Pay part of a booking with loyalty points (US-084, 25-12-2026)
- «نقاط الولاء» is a payment method wherever «رصيد العميل» is offered: BKG-10 (PaymentForm), BKG-03 field 23 (EventBookingForm), BKG-04 (HennaBookingForm), BKG-06 (SaleBookingForm) and BKG-12 (FineWindow). Each form's option list calls LoyaltyPoints::offered() and methodLabel(), so the label reads «نقاط الولاء (52 نقطة = 5.200 د.أ)». BKG-05 (rental) does not offer customer credit today, so it does not offer points either.
- The method is shown only for a booking with a customer whose balance reaches SET-07 points_min_redeem (A-106).
- App\Support\LoyaltyPoints::problem() is the one place for the rules: E-129 when fils × points per JOD is not a multiple of 1000 (whole points only, no floats), E-127 below the minimum, E-128 above the balance. It returns the field, the code and its values, so a form can show the message on the right field.
- App\Support\PaymentRecorder::record() takes the points. The customer row is locked FOR UPDATE, the rules run against the balance read under that lock, then the points leave the customer's book in the same transaction (kind redeemed, negative points, note «استخدام في الحجز {الرقم}»). Two payments cannot spend the same points.
- booking_payments.points_used and points_per_jod (migration 2026_12_31_100017) are kept on the payment. Points per JOD is kept with the payment, as the team decided.
- A points payment is a revenue entry «بانتظار التأكيد» with no box: method loyalty_points is outside Transaction box totals (movesBox false), the booking's branch is stored, and the box field is hidden. It counts as paid in the booking's remaining amount (BookingBalance), so KPI-14 sees it.
- The payment's audit line adds «النقاط المستخدمة» (our label, like the other payment rows; the FSD gives no row for it).
- A points payment earns no points when it is confirmed (LoyaltyPoints::EARNING_METHODS leaves it out, BR-194).
- Messages E-127, E-128 and E-129 are in lang/ar/messages.php, copied from the FSD. Their points value is shown like other amounts: whole dinars without decimals, three decimals only with fils («3», «0.100»).
- Not built here: cancelling a points payment gives the points back (US-086-a); the points balance and history screen (CUS-03, US-085); points in the profit and the boxes' report (US-086-b, BR-198). DOC-02 shows the method name only, never the balance (BR-195).
- Open: the sale form and the fine window rely on the recorder's own errors for points, as they already do for customer credit (the field names of those errors are not mapped on every form).

## A customer's points balance and history (US-085, 25-12-2026)
- CUS-03 has the figure «نقاط الولاء» («{ن} نقطة = {ق} د.أ», red with a real minus sign when negative: CustomerStats::for()['points']) and the tab «سجل النقاط» (App\Livewire\Customers\CustomerPage, pointLines()): newest first, the balance after each line, the booking (opens BKG-07) and the user who made it. Read only, no adjustment action (AC-3). Empty text «لا توجد حركات نقاط.».
- LoyaltyPoints::signedBalanceOf() keeps the sign (BR-197: a cancelled payment can take more than the customer has); balanceOf() still never goes below 0 and is what the rules and the payment choices use. LoyaltyPoints::figure() and signedNumber() are the one place for the text.
- CMP-10 (CustomerPicker): each result shows «{ن} نقطة» and the credit when they exist; the chosen customer gets «رصيد {س} د.أ · نقاط الولاء {ن} نقطة = {ق} د.أ», only the parts that exist (balanceLine()).
- CUS-01 shows no balance, on purpose (BR-195): US-020 AC-6 now checks the CUS-01 side only.
- PointsKind::label() names a movement that has no note.
- Tests: tests/Feature/US-085. AC-1 writes the ledger rows directly (the cancel flow is US-086-a). AC-4 tests only that each tab shows her own lines (the earning rule is US-083). The imported customer with no points shows 0 (moved from US-015-a AC-4).
- Not done here: the reversal line «خصم بعد إلغاء دفعة» written by a cancellation (US-086-a); the points in the profit and reports (US-086-b).

## Reversing points on a cancellation (US-086-a, 26-12-2026)
- App\Support\LoyaltyReversals is the one place for what a cancellation does to points: deduction() (a cancelled qualifying payment takes back earned − floor(remaining confirmed qualifying fils ÷ earn amount), team review), returnOf() (a cancelled points payment gives back exactly booking_payments.points_used, team review, A-105), warning() (W-127 for the C-403 window) and cancelled() (writes the lines and returns their audit rows).
- The earn amount of the deduction is the snapshot on the booking's latest earned line, until the team answers (team review). The deduction goes to that line's customer.
- RevenueEntries::cancel() writes the points lines inside its transaction (customer row locked) and adds their audit rows to the «إلغاء» line. The FIN-01 row menu asks RevenuePage::cancelText() for the C-403 text, which adds W-127 when points are taken back (AC-1).
- BookingCancellation: a points payment's points come back as points, «إعادة من إلغاء الحجز {الرقم}» (kind returned_booking). The credit is the paid money less the points payments (AC-3, A-105). Earned points stay.
- A points payment given back by the booking cancellation is not given back again when its entry is cancelled later (returnOf() checks the returned_booking line first).
- BKG-14 says nothing about the points (UC-29, team review): its window is unchanged.
- Tests: tests/Feature/US-086-a. Settings::forget() before and after each test: the settings cache is static and leaks across tests.
- Not done here: the points in the profit and the reports (US-086-b).
- Pre-existing, not changed here: a «رصيد العميل» payment cancelled after the booking was cancelled gives its credit back twice (the booking cancellation already returns the paid money to credit).

## Revenue and payments report (US-079, 26-12-2026)
- RPT-04 is App\Livewire\Reports\RevenueReportPage (route rpt04, `/reports/revenue`, from FIN-01 «تقرير الفترة» with ?from=&to=&branch=). SA, AD and EM; WH refused. The period defaults to the first of this month to today.
- Every number is App\Support\Reports\RevenueReport::build(): the cards follow FSD §9 (KPI-05 received and KPI-07 paid count the box methods only; KPI-06 pending; KPI-08 net = KPI-05 − KPI-07; KPI-09 booking profit from BookingProfit::of over BookingAgenda::counted()/between(); KPI-10 open payables: due, amount less paid, due by the period's end). The workbook and the print use the same array (RevenueReport::sheets()).
- «مؤكد فقط» is the default; «يشمل بانتظار التأكيد» adds pending entries to section 2 only. W-760 shows the pending count when the filter is «مؤكد فقط».
- A «تكملة» payment counts under «دفعة»; the fee of an assigned internal user counts under «فري لانسرز» (team review).
- Section 6 shows the points discount (BookingProfit's pts), so its columns add up to the profit. Section 4 lists «نقاط الولاء» outside the boxes (BR-198, team review).
- The Excel file has one sheet per section (App\Support\Xlsx::writeSheets). Print and PDF use WithDocPage with view print/report (A4 landscape, x-print-pages); audit lines print_report and download_report, export for «تصدير إكسل».
- Known gap: the cells of sections 2–5 link to FIN-01 (period, branch, and «مؤكد فقط» or «ملغى» status); the method and kind of a cell are not URL filters yet, and FIN-02 does not read the period from the address.
- Tests: tests/Feature/US-079 (AC-1 to AC-3, period messages, warehouse refusal, print preview, one sheet per section). Manual QA: the 360 px phone layout, the PDF from Chrome, and the Excel file opened in Excel.

## Points outside the boxes and as a cost in profit (US-086-b, 26-12-2026)
- Points payments, customer credit, security-fine and opening receipts are outside the boxes: Transaction::scopeMovesBox() and PaymentMethod::movesBox() list only cash, CliQ and bank. CashBox::summary() and close() use that scope, so FIN-04 and the daily close leave them out (AC-2, review change).
- BookingProfit::of() subtracts the points used by non-cancelled points payments (key `pts`), shown in BKG-07 as «− خصم نقاط الولاء» (review change, BR-198). Tests: tests/Feature/US-086-b.
- Commission (ConfirmationEffects, BookingChanges) and the henna share (HennaShare) use bookings.final_price_fils, so a points payment does not lower them (AC-3, review change).
- The RPT-04 part of AC-1 (section 4 «نقاط الولاء» outside the box, section 6 points discount) is built in US-079 (RevenueReport) and tested in tests/Feature/US-086-b. COM-01 (US-081) is not built yet, so its review check waits for US-081.

## Commission on a cancelled booking (US-081, 27-12-2026; approved by Zeina)
- A cancelled booking does not make its commission line 0. Each commission line stays as it was written, and a negative line is written in the current month for it (BR-150, as US-041 does). The total of the booking is 0, and the history stays visible on COM-01 with the «تسوية» tag.
- Because of this, a cancellation reverses every commission line of the booking (commission and adjustment lines), not only the positive ones, so the total is 0 whatever the lines were.

## Freelancer file (US-022, 26-12-2026)
- FRL-03 is App\Livewire\Freelancers\FreelancerPage (route frl03). A line of «الكشف» is a freelancer payable (an assignment with no fee has none), shown on the booking's own day (bookings.list_at, else the payable's due date), because a change of the booking's date does not move the payable's due date. The period starts at the current month, and each freelancer's statement keeps its own filters for the session.
- The payment window of FIN-02 is shared: the trait App\Livewire\Finance\Concerns\PaysPayables and the view livewire/finance/pay-window. A screen that pays chosen payables uses both; do not write another payment window. «تسجيل دفعة للمورد» of SUP-03 (US-032) reuses the same fields and rules, but it spreads one amount over the oldest dues (A-79) with C-602 and S-604, so it saves in its own way.
- «تعطيل», «تفعيل» and «حذف» of a freelancer are in App\Livewire\Freelancers\Concerns\ManagesFreelancers, used by FRL-01 and FRL-03. Freelancer::withAssignmentCounts() reads month_count (FRL-01 «تعيينات هذا الشهر») and upcoming_count (C-351) with the list's query.
- BookingTeam::confirm() is the one action of «تأشير كمؤكد» (BKG-07 and FRL-03): it writes a line on the booking and, for a freelancer, «تأشير مؤكد» on the freelancer.
- The printed statement and its export never hold the customer's name or phone (A-63).

## Prepare items with photos (US-056, 26-12-2026)
- WH-02 is App\Livewire\Warehouse\PrepPage (route wh02; SA and WH, checked on every request). It reads warehouse_tasks by named columns. Only App\Support\WarehouseConfirmations::ready() reads the booking, for N-14 and the audit line, and nothing of it goes back to the keeper (BR-004): «US-055 AC-2» searches this page and all of its answers too.
- The photos, the note and the confirmation are one component for WH-02, WH-03 (US-057) and WH-05 (US-059): the trait App\Livewire\Warehouse\Concerns\ConfirmsWithPhotos and the view livewire/warehouse/partials/proof. A photo is saved as soon as it is uploaded and the note when he leaves the field; every write locks the row and looks at it again (E-504, E-905); confirm() also wants one photo (E-502). A screen gives lockedRecord(), closed(), logPhoto(), confirmed() (a check of its own, like E-503, throws its Refusal there) and leave(). US-057 adds what its confirmation writes to WarehouseConfirmations.
- What a change of a booking does to its tasks is in App\Support\WarehouseTaskChanges only: moved(), held() and itemsChanged() inside the save's transaction, then notify() after the commit. BKG-03 and BKG-13 call it. A changed prep task goes back to «جديدة», even when it was «جاهزة» (A-74; US-087b used to leave it ready), and its confirmer is cleared. Its photos and note stay, and so does «جُهّز» on the items that did not change.
- BookingChanges::apply() calls itemsChanged() after the lines of a confirmed booking are saved, in the same transaction.
- change_summary keeps every change since he last confirmed, with « · » between them; each N-18 says only its own.
- WarehouseTasks::url() is the keeper's screen of a task (N-17, N-18, CAL-02) and WarehouseTasks::closed() says why he cannot work on it any more.
- The keeper may open the photos of tasks, stock items, products, koshas and users only (MediaController::WAREHOUSE); a booking's photo answers 403. A story that shows him photos of another kind (the shipment in US-059) adds its model there.
- `<x-photos live heading>`: `live` is for photos saved on the spot, so adding and deleting stop with no connection; `heading` makes the label the title of its section.

## Return items with photos (US-057, 26-12-2026)
- WH-03 is App\Livewire\Warehouse\ReturnPage (route wh03). It and WH-02 (PrepPage) extend TaskPage and share the view livewire/warehouse/task, as the prototype's taskPage: a screen sets its TYPE, SCREEN and SAVED message, and confirmed() says what its confirmation checks and writes. The return has no «جُهّز», and no damage or quantity is stored (BR-063): the photos are the reference.
- A return can be confirmed from the booking's own day (A-76): WarehouseTasks::opensOn() gives that day until it comes, from bookings.list_at (the event's day, or the hand-over day of a rental), and this is all the screen reads of the booking. Before it he can add photos and a note; «تأكيد الإرجاع» is disabled, and the server answers E-503.
- WarehouseConfirmations::returned() writes «تم الإرجاع», «تأكيد إرجاع» in the booking's «السجل», and N-15 to the follower and every manager. BKG-15 reads the task's status, so W-102 goes with it (US-042).
- N-26 is App\Support\ReturnReminders (command reminders:returns, every minute, from SET-07 morning_summary_time), to every active warehouse user. A return brings one reminder, not one every morning (team decision 13), and the number in it counts every return still awaiting from before today. The day of a return is the event's own day, also when the event ends after midnight, and the return day of a rental. One row a day for each user in morning_summaries (code N-26) keeps it from going out twice, and a morning the server was down is caught up on the next one.
- partials/proof takes `photosHint` (a line under the photos) and `wait` (why it cannot be confirmed yet: the bar says it and the button is disabled). WH-05 (US-059) can use both.

## Supplier items (US-028, 26-12-2026)
- INV-05 is App\Livewire\Suppliers\ExternalStockPage (route inv05; SA, AD and EM). App\Support\SupplierItems is the one place for the state of a supplier item and the confirmation of its supplier: query() (the items of every booking that is neither a draft nor cancelled), move() («مطلوب» → «مستلم من المورد» → «مُرجَع للمورد», one step at a time), confirm(), canMove(), canConfirm(), and «متأخر» (isLate() for an item, late() for a query: whole days in Amman). Do not write these conditions again.
- A screen gets both actions from the trait App\Livewire\Concerns\TracksSupplierItems (moveSupplierItem, confirmSupplier) and gives its own message after a change of state in supplierItemMoved(): S-505 in INV-05, S-001 in BKG-07 #25. «تأشير مؤكد» of SUP-03 (US-032) uses confirmSupplier too.
- The confirmation is per booking and supplier: every item he brings to the booking takes supplier_confirmed_at and supplier_confirmed_by, and the booking's open N-21 notices are read. A draft's line given to another supplier loses it (BookingLines).
- booking_items.received_from_supplier_at and returned_to_supplier_at are the times it really happened; supplier_receive_at and supplier_return_at stay the agreed ones.
- N-21 is App\Support\SupplierAlerts (command alerts:suppliers, every hour, SET-07 alert_hours), to the follower only, once for each booking and supplier, whoever follows it later: the key is «N-21|booking:{id}|supplier:{id}» in notifications.alert_key.
- A notice may keep a full link made with route(): Notification::target() keeps the path of an address of this site, and any other address opens the home page.
- A wide table whose last title is hidden (`.sr`) goes in a box with `position:relative`, or that title widens the whole page on a computer.
- Open: removing a supplier item from a confirmed booking (AC-6: N-11, and its payable cancelled) waits until US-087 opens the lines of a confirmed booking. ConfirmationEffects::supplierPayables() (US-036) writes the cost of one piece, not of the quantity. Both tests are written and skipped in tests/Feature/US-028/SupplierMessagesTest.php.

## Browser notifications and the installed app (US-003, 28-12-2026)
- App\Support\PushDevices is the one place for «إشعارات المتصفح» (AUTH-04, A-97): one push_subscriptions row per browser, known by the cookie dania_device. It ends with the switch, a sign-out, Accounts::endSessions(), or another user signing in on the same browser.
- Notices::send() hands every new notice to App\Contracts\WebPush for the user's registered browsers. PUSH_DRIVER=log (the default) sends nothing; PUSH_DRIVER=browser queues App\Jobs\SendPush after the commit, so it needs `php artisan queue:work` (docs/SETUP.md step 11). App\Support\PushCrypto holds the encryption (RFC 8291) and the signature (VAPID), with no extra package. A browser the push service no longer knows is deleted, and nothing goes to an address outside SendPush::SERVICES.
- public/sw.js shows the notice, opens its screen on a tap, and tells the open pages, so the bell counts it at once.
- The keys come from `php artisan push:keys`, once on every machine (docs/SETUP.md step 11), and stay in .env. Never replace them: every registered device would stop.
- public/manifest.webmanifest and public/sw.js belong to the internal system; the public website does not load them. public/js/dania-account.js runs the switch and the install button.
- Never use the class .hdr inside a page: it is the sticky bar at the top (dania.css).

## Paid above the new price (Leen's decision, 28-12-2026; the sources have no rule for it)
- When a confirmed or postponed booking's price goes down below what was paid, the difference becomes the customer's credit: 600 paid, new price 62, credit 538 (BR-080). App\Support\BookingDifference is the one place that moves it, called by BKG-03 «حفظ التعديلات», BKG-04 edit and a cancelled fine. A story that lowers a total some other way calls move() in its transaction.
- The payments, their entries and the boxes stay as they are. The line in customer_credit_ledger has is_difference = true, and BookingBalance::paid() takes it off, so a later cancellation never gives the same money twice. Never add up booking_payments by hand: read BookingBalance.
- With no customer the money stays as revenue (A-13); money paid with points never becomes credit. A price that goes up again takes nothing from the credit: she pays the remaining. Cancelling the payment itself in FIN-01 takes its money out of the credit.

## The prototype's look (28-12-2026)
- Choices in a form are pills: `<div class="segw" role="radiogroup">` with `<label><input type="radio" …> النص</label>`. `.seg` is only for a switch above a list (DSH-02, CAL-01, NTF-01).
- FIN-03, BKG-17 and ORG-01 keep a page address of their own and are drawn as windows (`.ov.sheet` with `.mdl`). The buttons of a window stand in `.mdl-f`, outside its form: `<button type="submit" form="…">`.
- Shared classes, next to the COM-01 block of dania.css: `.ftop` (filter row), `.pickl` (pick list), `.chk` (✓/✗ checks), `.warnbox` and `.errbox` (with the alert icon), `details.bsec` (folding section), `.org-team`. BKG-15 takes its checks from CompletionWindow::checks().
- A table whose last title is hidden (`.sr`) needs `position:relative` on its scroll box, or the page is wider than a phone.

## WhatsApp through Meta (US-090, 29-12-2026)
- WHATSAPP_DRIVER in .env decides: «log» records and sends nothing (development, tests), «meta» sends through the Cloud API with the credentials of SET-11. Never connect a real number to a database with the demo data. Leen's steps at Meta: docs/WHATSAPP-META.md.
- Every sender still calls Messenger::toRecipient() or toUser(). With «meta» the line is «قيد الإرسال» and App\Jobs\SendWhatsApp sends it: three tries (0, 5, 10 minutes; a code: 30 seconds apart), then recordFailure() (N-22). «أُرسلت» means accepted by Meta. Count sent messages with both Message::SENT and Message::LOGGED.
- Meta takes only approved templates, never free text. App\Messaging\MetaTemplates turns a SET-05 text into its templates: plan() for the approval, message() for one message. The name carries a mark of the text, so a new text is a new template and the approved one keeps being sent. A new optional value of a text belongs in MessageTemplates::withoutEmpty(), and plan() needs the text without it.
- A code with several texts (N-05, N-06, N-11, N-27) is read through MessageTemplates::texts(); pass the key to toRecipient() as $textKey. An edit in SET-05 now reaches them.
- approved_body = '' means Meta never approved a text: nothing is sent and nothing is logged. SyncMetaTemplates (after «اختبار الاتصال», after a new text, hourly) sends new texts and reads the approvals; `php artisan whatsapp:templates` does it now and shows why one was refused.
- messages.provider_template keeps the template and its values for «إعادة الإرسال»; it stays empty for N-30 and N-31, whose secrets live only in the encrypted job. Those two cannot be resent (E-122).

## Four decisions (Leen, 29-12-2026; Zeina confirms by merging)
- An entry cancelled in FIN-01 after its booking was cancelled takes its money out of the customer's credit again (BookingCancellation::paymentCancelled); a «رصيد العميل» payment never comes back twice. In customer_credit_ledger the cancellation's own lines are the only «in» lines with no payment_id and is_difference false: a new kind of line with that shape would break it.
- A paid fine stays with the business when the booking is cancelled, as in the prototype: not in the credit, and points used for it do not come back. BookingCancellation::creditOf() is the one amount, for BKG-14 too.
- The final price is above zero in every booking (E-003): the sale (BKG-06) and the bookings import too. A line may still be 0.
- N-05 and N-06 go to the users on the booking's team too, by WhatsApp and in the app, as in the prototype (BookingPostponement::parties and tell). They get no message for other changes of the booking (N-03 has no text for them).

## Lines of a confirmed booking (US-087, 29-12-2026; Leen's decision, Zeina confirms by merging)
- BKG-03, BKG-05 and BKG-06 change the lines of a confirmed or postponed booking (and of a rental that was handed over), as the prototype. The team and the transport stay in BKG-07.
- App\Support\BookingLineChanges is the one place for what that moves; only BookingChanges calls it, and the forms call reserve() before they save. A new form that edits lines gives its rows to BookingChanges::plan().
- Suppliers: N-10 for a new item, N-11 for a new quantity, name or time, N-11 with the cancellation text (text key «N-11-removed») for a removed one. An item given to another supplier is both. A new cost alone sends nothing (prototype). C-113 lists each name once.
- Payables of supplier items and external payments follow their line. What was paid is never cancelled: the payable never drops below it, and stays when the line goes. One cancelled by hand in FIN-02 stays cancelled. A new date moves the due day of the payables with nothing paid (prototype).
- Stock: ready products move by the difference; E-109 counts what the booking already holds as available (BookingLineChanges::held). An imported booking moves no stock. A sale and a rental keep at least one product or stock item (E-105, E-104).
- The final price follows the lines unless it was typed by hand or already differs from them.
- BookingLines::changes() gives the audit rows of the lines, for the «تعديل» line and for «مراجعة التغييرات». Our labels, until the team approves them: «اسم بند», «خيارات «…»», «ملاحظة «…»», «الجهة المستفيدة «…»».

## Shared demo data (28-12-2026)
- `php artisan demo:load` (App\Support\DemoData) fills an empty development database from docs/demo-data/demo-data.xlsx, the export of the team's shared Google Sheet. It runs only with APP_ENV local or testing and the «log» WhatsApp driver. It adds what is missing, by phone, name or booking number, and never changes or deletes a row.
- The bookings go through the same classes as the screens (ConfirmationEffects, PaymentRecorder, RevenueEntries, BookingTeam …) with the clock set to each day. A story that changes one of them runs tests/Feature/DemoData too.
- A new column or sheet is added in both places: the Google Sheet and the file. Never put a password or a real customer in them.

## Demo and real data (Zeina, 31-12-2026)
- Her decision: everything a development machine holds in bookings, customers, freelancers and suppliers, with its money, is demo data. The catalogue and the stock (stock items, products, services, koshas, packages) are real from the start. The real server starts empty and takes the real lists alone, so its accounts and reports only ever see what is entered on it. No figure leaves demo rows out: they are simply never there.
- The two lists are DemoData::DEMO and DemoData::REAL, and DemoData::marks() is the one rule MarksDemo asks: a row the loader makes, and every row of a DEMO list made with APP_ENV=local (by hand or by SET-08); never a REAL row, nothing on the real server, and a user only from the loader. Tests run with APP_ENV=testing, so a factory row is flagged only when the test says so. A new list takes its place in one of the two constants.
- `php artisan demo:mark` applies the rule to what a database already holds: it flags the DEMO lists, clears the REAL ones and touches no other field (it takes no workbook any more). Run it once on a database filled before this decision.
- The line «بيانات تجريبية» (the demo-bar component, in x-shell) is on top of every inner screen while DemoData::present() finds a demo booking (one indexed query). It is not in the prototype: Zeina asked for it. On the real server it shows only if demo bookings got in by mistake, or APP_ENV is not production.
- The real lists reach the server through SET-08, with no new command: «تصدير» of the five kinds on the development machine, «استيراد» on the server, packages last (their content is the other four). It carries what the database holds, hand edits included; a test moves the workbook's five lists this way and compares every field. Photos and «يظهر على الموقع» do not travel, and demo sales lower the products' quantities on a development machine, so the quantities are checked in the file first. The steps are in docs/DEPLOY.md.

## Going live without WhatsApp (Zeina, 31-12-2026)
- Her decision: the system goes into use before Meta is connected. While WHATSAPP_DRIVER is «log» nothing reaches anyone, although each message is recorded and shows «أُرسلت». Three things stand in, and each steps back by itself once the driver is «meta». The steps for the server are in docs/DEPLOY.md.
- The line «واتساب غير مربوط» (the wa-bar component, in x-shell, under «بيانات تجريبية») is on top of every inner screen while MetaTemplates::notice() is true. It is not in the prototype: Zeina asked for it. The tests run with WHATSAPP_NOTICE=false (phpunit.xml), as the line would stand on every screen they open; a test of the line turns it on with config(['services.whatsapp.notice' => true]).
- A temporary password that no message carries is shown once to whoever issued it. Accounts::issueTemporaryPassword() returns it when N-30 did not go to WhatsApp («log», or the template is switched off or refused), and null when it did. SET-01 shows it in the window «بيانات الدخول» in place of S-801 or S-802 (not in the prototype: Zeina asked for it); the window closes only with «تم» or «×», and the password is kept nowhere readable. A new place that issues one shows it the same way.
- «نسيت كلمة المرور» reaches no one with «log»: the staff member goes back to a manager, who presses «إعادة إرسال بيانات الدخول». The system manager, whom SET-01 never lists, gets back in with `php artisan account:password <phone>` on the server: the same steps, and the password printed once there.
- The address by itself opens the customers' website (/ar) for a visitor. A session still goes to the role's home page, and a device whose session ended to AUTH-01 with E-902. A browser that carries none of the system's cookies is sent on by the WebsiteForVisitors middleware before a session is started, so that visit sets no cookie and writes nothing to the database, as on the website itself. The staff's way in is /login: the installed app starts there (start_url in public/manifest.webmanifest; its id stays «/», so an app already installed is not taken for a new one) and N-30 carries route('login').
- The first accounts of the real server: with APP_ENV=production the seeder takes each number from SEED_PHONE_SA (required), SEED_PHONE_AD and SEED_PHONE_WH, makes no account whose number is left empty, and each account chooses a password at its first sign-in. The made-up numbers stay on development machines. The SA's number cannot be changed inside the system.
- A stored upload is sent as what its first bytes say, not as its name says (Photos::response): a picture inline with its own type, anything else as a file to save. An upload is a photo only when its content is one of the five formats (Photos::rules). A new route that sends a stored upload goes through Photos::response.
- N-12 reaches no customer with «log», so BKG-07 has «نسخ رابط التقييم» in its action bar, before «المزيد» (not in the prototype: Zeina asked for it): the staff send the review link themselves. Reviews::linkFor() is the one rule: the booking has a link and no review yet. No link (a customer with no number, or SET-07 switched off) means no button, and it stays when the driver is «meta».
- Dania.copy() in dania.js is the one way to copy a text in the system's screens («نسخ كلمة المرور», «نسخ رابط التقييم»): a button says «تم النسخ» only when it resolves true, and what cannot be copied stays readable on the screen. The customers' website does not load dania.js and keeps its own copying (dania-site.js, dania-landing.js).

## QA fixes (28-12-2026)
- BKG-03, BKG-05 and BKG-06 share the trait App\Livewire\Bookings\Concerns\WithBookingParts (lines, prices, transport and driver, deposit, security) and the partials deposit-fields, transport-fields and map-field. A form says which kinds of line it takes in lineKinds(). These rules replace the «Not built here» lines of US-046 and US-047.
- BKG-05 confirms with a deposit (E-101) through PaymentRecorder, as BKG-03. The return starts one day after the pickup, at the same time.
- A confirmed, postponed, delivered or returned rental opens in BKG-05, and a confirmed sale in BKG-06 (route bkg06), in edit mode: the trait ChangesConfirmedBooking (C-113, E-905, BookingChanges, BookingDifference, S-103). The transport and the payments stay read only. A rental's new date reaches its suppliers too (N-11); once it is handed over, only its return task moves.
- Hand-over: bookings.delivered_at/delivered_by and collected_at/collected_by.
- Products are sold: they are in no warehouse task, in the prep or the return. A cancelled event gives its ready products back to stock. A product line's cost_fils is the average cost at the confirmation, and BookingProfit reads it; a list of bookings reads BookingProfit::forMany().
- LoyaltyPoints::heldBy() is the points a booking earned and still holds; Commissions::openMonth() is the month a correction goes to when its own month is already paid (A-90).
- The reminders N-08 and N-09 are kept once for each booking, recipient and event day (messages.event_day), so a moved event is reminded again.
- The global search groups for stock, catalogue and other named records extend App\Support\Search\NamedGroup.
- The receipt of a security deposit is route doc02.security (SecurityReceiptPage, DOC-02).
- A save that changes the page shows its message with session()->flash('toast', …), not a browser event.
- `.scroll` and `.tabs` are position:relative in dania.css, so a hidden title (`.sr`) no longer widens a page.


## Programs started from a request (29-12-2026)
- Under `php artisan serve` a child program gets only the values of .env, so Chrome (PDF, PNG) and mysqldump (backups) cannot start on Windows. Every program we start gets App\Support\SystemEnvironment::variables() in its environment: Printer and MysqlDump do, and so does any new one.
- BookingDifference::paymentCancelled(): when the booking had more than one customer, each gives back only what she got from it.

## Two users at the same moment (29-12-2026)
- MySQL runs at READ COMMITTED (config/database.php). With its default (REPEATABLE READ) a transaction that waited for a lock still read the old figures, and two users spent the same credit or points twice or refunded a deposit twice. Never remove `isolation_level`.
- Lock order: the booking, then its entry (transactions), then the customer; lock first, read the figures after. RevenueEntries::confirm() and cancel() follow it.
- A yearly number comes only from App\Support\YearCounter::next(): never insertOrIgnore a row before locking it (deadlock).
- HennaShare::lock($creator) is the first statement of a transaction that saves or cancels a henna booking.
- Text goes into an Excel file through App\Support\Xlsx::cell(): Cell::fromValue() makes a formula of a text that starts with «=».

## Typed numbers, link dates and closed bookings (29-12-2026)
- A quantity field is read with App\Support\Digits::quantity() (Arabic digits too, 1 to 999999, else E-008); a whole number that may be 0 goes through Digits::latin() before its rule. Never use type="number": it drops Arabic digits.
- A date in a page address is read with App\Support\AmmanTime::ymd(): an impossible day falls back to the page's default.
- BookingTeam and BookingTransport lock the booking and refuse a completed or cancelled one with a Refusal (E-118), also when the window was opened before. A screen that calls them catches it.

## Import and export together (Leen, 30-12-2026; Zeina confirms by merging)
- Every list SET-08 can import shows «استيراد» beside «تصدير»: `<x-list.import kind="items" />` after `<x-list.export />`. It opens SET-08 with the kind chosen (?type=) and shows only to the roles of SET-08 (SA, AD). A new import kind adds it to its list. Neither button is in the prototype on these screens.
- SET-08 has «تصدير» too: the records of the chosen kind in the template's columns (ImportKind::rows(), written by ImportFile::template()), so the file can be uploaded again. A new kind writes rows() in the order of columns().
- After an import, step 5 has a button to the kind's list (ImportKind::screen()), and for bookings a table with a link to each one made (import_jobs.record_ids, filled from ImportKind::$created).
- The import reads what people really type (Leen, 30-12-2026): «السوق» for «فرع السوق», «800دينار», «لا يوجد» for an empty cell, and the booking type and event type written in each other's column (BookingsImport::tidy()). A wrong value of a fixed list says which values fit (IMP-ONEOF, our text until approved). A new kind uses ImportKind::byName(), amount() and notOneOf().
- Every list whose records a person types has its kind (Leen, 30-12-2026): suppliers, services, koshas, packages, purchases, income (FIN-01), expenses (FIN-02) and lists (the six SET-04 lists in one file; SET-04 got «تصدير» too). A list the system fills by itself has none, because importing would invent history: messages, reviews, the audit trail, the recycle bin, warehouse tasks and shipments, external stock, commissions and the statements. Users have none either (roles and passwords).
- Money in a file: `income` makes standalone entries «بانتظار التأكيد» through StandaloneEntries (E-401 on a closed day); `expenses` makes only «مستحق» ones, so a file never takes money out of a box. The payments of bookings, freelancers and suppliers are never imported.
- An imported purchase order is «منتظر الاستلام» with its payable; stock changes only at WH-05, and no N-25 goes out (like team decision 16). Its lines are «المنتج × الكمية × سعر الحبة», separated by «؛».
- The same purchase order, income or expense again is «مكرر» (IMP-DUP). Services, koshas and packages come off the website. A service that refuses a row while it is written throws Refusal, and Importer shows it beside the row.
- «رجوع» of an import opened from a list goes back to that list, with its tab and page (ImportPage::backLeaves(), listUrl); opened from the menu it goes back to step 1.
- Texts to be approved: IMP-ONEOF, IMP-POLINE, IMP-GROUP.

## Landing page front of WEB-01 (30-12-2026; asked by Zeina)
- WEB-01 has two fronts. The classic one of the FSD stays the default. SET-12 «صفحة الهبوط» switches on Zeina's «Cinematic» landing page in its place (website_content section `landing`, field `enabled`). For this front only, it replaces «no V16 extra sections» of team decision 15. WEB-02 to WEB-10 keep their frame.
- App\Support\WebsiteLanding is the one place for what it draws: for() gives the view site.landing its data, isOn() and previews() choose the front in WebsiteController::home() and preview(). The view is a page of its own, outside `<x-layouts.site>`: public/css/dania-landing.css and public/js/dania-landing.js, with no Alpine and no Livewire. Both fronts share the head lines (site.head) and the preview bar (site.preview-bar). Its menu holds its own parts, then the website's other pages that no part stands for (the line «The menu» below); its foot links every other page (WEB-02 to WEB-08).
- Texts: the title and its sentence are those of «الرئيسية»; every other text, the switch of each part (`show`, WebsiteLanding::PARTS) and the switch of «لون الديكور» (`tones`) are in the section `landing`. The fields of the tab are WebsiteContentPage::LANDING: a new text is a line there, a default in WebsiteDefaults and a line in the view. A part that is off or has nothing to show is not drawn, and neither is its entry in the menu.
- «مشاهد الحكاية» (section `story`, up to 8) and «أفكار الديكور» (section `ideas`, up to 20) are lists of photos drawn in SET-12 as «المعرض» is: media rows of their section, and `items` in the section's JSON keeps each photo's caption and size, in the photos' order (WebsiteContent::items()). They need no migration: a section is a row of website_content, made on its first read.
- Starter photos: public/landing holds the photos delivered with the page. An item with `file` is one of them: the website shows the file, and SET-12 shows it as a row of the list. The first «حفظ ونشر» of that tab stores the ones she kept as photos of her own (WebsiteContentPage::adopted()); after that the files are not read, and an emptied list stays empty. A visit to the website never stores them. The film (public/landing/film.mp4) is not changed from SET-12. It is a lighter copy of the film Zeina handed over, made at her request (2026-12-31: «صغر ملف الفيديو»): the same picture size (720 × 1280), length and sound, about 9 MB instead of 15 (H.264 at about 0.9 Mbit/s with AAC, and its index in front of its data, so it starts playing at once). The film as she handed it over is in the history, in commit 60403af. A film that replaces it should be made the same way. Beside each delivered photo lie its lighter copies, public/landing/<width>/<name>.webp, for the widths of WebsiteContent::STARTER_WIDTHS that are narrower than the photo, made as the website makes the copies of a stored photo (GD, WEBP, quality 80). WebsiteContent::lighter() hands them to the page as the photo's srcset; the enlarged view shows the photo itself. A delivered photo that is replaced needs its copies made again.
- Packages are WebsiteCatalogue::query('package'), six at most, then «عرض الكل» opens WEB-03. «ماذا تشمل الباقة؟» is WebsiteCatalogue::contents(), the same rule as «تشمل» of WEB-06. «إضافات» are the visible services. A featured package («عناصر مميزة») is always among the six: one the six would leave out takes the place of the last of them that is not featured. The page opens on the first featured package in the manager's order.
- The request sends nothing to the server (A-95): its form has no address and its fields no names. The script writes a WhatsApp message for the chosen branch (BR-172); a branch with no number uses the public WhatsApp branch, and with no number at all the message is only made ready to copy. The fixed texts of the script are lang website.landing.js, and what it reads from the page is the JSON `#landing-data`.
- «لون الديكور» recolours only the wine red of the photos, in the browser, and the colours are approximate. The first tone and «كما في الصور» show the photo as it is.
- The game of the landing page is a page of its own under public/game. public/game/index.html is Zeina's own henna studio file (Dania-Henna-Studio-Olive.html, «الاستوديو التراثي لدانيا بيبرس»), copied byte for byte as she handed it over (her decision, 2026-12-30: «ضيفه هو ع لاندنغ بيج»). Do not edit it; replace it only with a file she hands over. An earlier reworked build of that game was stopped at her request: it is not in the repository and must never be shown on the landing page, not even as a stand-in. Its part is drawn only while public/game/index.html is there (tests point WebsiteLanding::$studioFile at a file of their own). The game is shown inside the landing page itself, in a frame in its own part (Zeina's decision, 2026-12-30: the visitor does not go to the game, it is there in the page; no window over the page, no other page). The page tells it `studio:pause` when it leaves the screen or the tab goes behind another and `studio:resume` when it is seen again, and goes to the request on `studio:book`, by postMessage on the same origin. Her file knows none of these, so the script also sends the word it does listen for, `s3d-pause` (it stops its music). A game that stays out of sight for 1.2 s is closed (see «The game is opened by its button» below). The page's waiting mark goes as soon as the game's page shows something of its own: her file has its own start screen, which says that it is loading.
- The page opens light (Zeina, 2026-12-30: «اجعل ال لاندنغ بيج سريعه»): nothing heavy is asked for with the page. The film has preload="none" and no autoplay attribute: its first picture is preloaded, and the script starts the film when the page is all there, plays it only while it is on the screen and the tab is in front, and leaves it to a visitor who stopped it or turned its sound on. The game (its page weighs about 25 MB) is asked for only by the button in its box («افتحي استوديو الحناء»); its address carries the version of its file (`?v=`, then `&lang=`), as the film's does. A visitor who asks for less motion, saves data or is on a slow connection (navigator.connection: saveData, 2g, 3g) starts the film herself. Never bring back the autoplay attribute, and never load the game with the page. Compression and long caching of the delivered files are set on the server (docs/DEPLOY.md, «سرعة الموقع»).
- The menu (Zeina, 01-01-2027: the pages the foot links show in the menu at the top; not in her design, so it is flagged for Leen and Mo'men). After the parts of the page and before «الفروع والتواصل», the menu holds the website's other pages that no drawn part stands for: WebsiteLanding::menuPages() with PART_OF («الخدمات» is the part `services`, «الباقات» is `packages`, «الفروع وتواصل معنا» is `contact`). So a name is in the menu once: while its part is drawn the entry goes to the part, and the page itself is linked from the foot only; without the part the entry is the page. «الكوشات والديكور», «المنتجات» and «المعرض» are always pages. Under «القائمة» they are entries like the others. In the row they open under «المزيد» (a button, lang website.landing.more; the script's opens() runs it and «القائمة»), because a row with every entry has no room in English and is crowded in Arabic. The menu folds under «القائمة» up to 1100 px (it was 960 px), so that the row has room for «المزيد»; from 961 px the folded menu is in four columns. In English the row keeps its smaller size up to 1300 px. In css/dania-landing.css the row is the rule and the folded menu overrides it in `max-width` blocks only, so no width falls between the two. The wrapper's class is `others`: `.more` is the «التفاصيل» button of a package.
- The game is opened by its button and closed when left (Leen, 2027-01-01: «ال landing page كتير بطيء وفيه تعليق»; Zeina confirms by merging. It replaces «asked for when the visitor stops at its part» of 30-12-2026). The game draws in the page's own thread, so while it is open the whole page waits for it: measured in the test browser, the page alone draws a picture every 17 ms, and with the game open it stood still for seconds at a time, also after the game had left the screen and its frames were kept back (23 s of stops in one pass over the page, the longest 9 s). So stopping at its part and the links to it load nothing; the film rests while the game is open; and 1.2 s after its box has left the screen the frame is taken out of the page and an empty one put in its place (a new frame, so «back» gets no step), and the box offers the game again. A game opened again starts anew. A game that fills the screen is never closed. After this the same pass has one stop of 0.1 s. Her file is still not edited: making the game itself lighter, or changing its look or its play, needs a file from Zeina.
- The game's box (Leen, 2027-01-02). Until the game is asked for, its box is a short invitation (330 px at most) and not an empty stage; it takes the game's size when she opens it, the page goes to it, and a closed game gives the height back (on a browser with no scroll anchoring the script moves the page by what the box gave back). On a phone the open box takes the whole width of the screen. The game lays itself out for the screen it is given, and in a box narrower than a phone its tools covered the model and its lists were cut (Leen: «مش مبين كل الاشياء، كتير كبار ال icons»): the script gives it a screen at least 430 px wide and shows it smaller by the same measure (`--fit` on `.studio-stage`, never under 0.78; `#studioFrame` is scaled). This is done from the page: nothing in her file is changed. A change of the model's face or of the game's own look still needs a file from Zeina.
- The shape of the open box (Zeina, 2027-01-01: in the page the cards of the game's models showed their hair only, «العارضات مش طالعات»). Her game arranges itself by the frame it is in. Up to 980 px wide it is one column (the model, the tabs, then the panel of cards with what is left of the height), and its cards grow with the width: so a wide, short box left the panel too little height for them (measured on 2027-01-02 before this change: on screens from 600 to 1024 px wide 17 to 42% of the first card's picture showed; after it, all of it). Wider, it is three columns, whose labels overlap under 1040 px. So css/dania-landing.css gives the open box one of these shapes, with nothing in her file changed: the whole width of the screen on a phone, as above (a screen up to 480 px wide, or a low one up to 780 px wide: a phone lying on its side, for which the game has an arrangement of its own); upright, like a phone held upright, on a taller screen from 481 px (`--tall`: the screen under the header, never under 640 px, and half as wide; where that is narrower than the game is at ease in, `--fit` shows it smaller, as on a phone); and wide once the part has room for it (`@container studio (min-width:938px)`: at least 1042 px, reaching over the part's side space when the text column is narrower). The upright and the wide box are no taller than the room under the header, except where the screen is too low for the game (640 px, and 460 px for the wide one). Never make the box wide and short again, and never style the inside of the game from the page.
- «خدماتنا» (Leen, 2027-01-02): every tile still leads to the packages, which are the same for every occasion (a package has no occasion). Sending each tile to a part of its own was tried the same day and taken back at her word («رجعه متل قبل»): do not bring it back unasked. The request remembers the tile she came through: the line beside the request names it and the WhatsApp message has «المناسبة: …» (lang website.landing.js.msg_occasion, a new text to be approved). Nothing is stored and nothing is sent to the system.
- The packages of the landing page (Zeina, 2027-01-02, when she saw the part in the preview; not as the catalogue orders them, so it is flagged for Leen and Mo'men). They are drawn from the lightest shown price to the heaviest, as her page shows them («الفضي», «الذهبي», «الماسي»): WebsiteLanding::byPrice(), a hidden price after those that show one, and one price in the order of the names. The other lists of the website keep their order by name (A-95), and which six are drawn is still decided in that order. The names of the packages (`.tabs`, `[data-plan]`) stand above their cards in the part `packages`, not above the details («هدول المفروض يكونوا فوق الباقات مش بالنص»): a press on one chooses that package and goes to its details, as the button of its card does. The part shows only packages that show on the website, and an imported package starts off the website (it needs a photo and an English name first). So on a new server the part appears once the manager has switched «يظهر على الموقع» on for each package and given it its photos; nothing in the code delivers those photos (docs/DEPLOY.md).
- The film of the front has a switch of its own (Zeina, 2027-01-02: a choice to show or hide the game or the film, with all that belongs to them; flagged for Leen and Mo'men): «إظهار الفيديو» in SET-12 «صفحة الهبوط», card «الواجهة» (`landing.film`, on by default). Off: the front is drawn without the film's frame, the line under it and its preloaded picture (the design's `solo` front), also when «صور الواجهة» has photos. The game needs no new switch: the switch of its part («استوديو الحناء», `show.studio`) takes its part, its entry in the menu and its link on the front away.
- Tests: tests/Feature/Landing, and tests/Browser/Landing for the game inside the page (it runs with the delivered game) and the shapes of its open box, for the names of the packages above their cards, for the occasion in the request, and for the menu («القائمة» on a phone, «المزيد» and the room of the row in both languages). The look, the film and what else the script does in the browser are manual QA.
