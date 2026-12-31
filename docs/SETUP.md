# تجهيز جهاز جديد للعمل على DaniaBaiberSystem

## الطريقة الأسهل: خلّي Claude يجهّز الجهاز

1. نزّلي المشروع، والتفاصيل تحت بـ "الخطوة 1".
2. افتحي مجلد المشروع بتطبيق Claude (تبويب Code).
3. اكتبيله: **"جهّز جهازي حسب docs/SETUP.md"**

Claude رح ينفّذ الخطوات وحدة وحدة، وبيحكيلك إمتى لازم تعملي إشي بإيدك: الموافقة على شباك ويندوز، أو تسجيل الدخول على GitHub. كلها تقريبًا 20 إلى 30 دقيقة، وأغلبها تنزيل.

> **إذا عندك Avast أو برنامج حماية ثاني:** ممكن يوقّف بعض الخطوات أو يحذف ملفات. إذا صار هيك، Claude بيحكيلك، وما بيحاول يلتفّ على برنامج الحماية.

## الخطوة 1: نزّلي المشروع

إذا Git مش منزّل، افتحي PowerShell واكتبي الأمر التالي، وبعدها سكّري PowerShell وافتحيه من جديد:

```powershell
winget install --id Git.Git -e --source winget
```

بعدين:

```powershell
cd $HOME\Documents
```

```powershell
git clone https://github.com/Zkzaina/DaniaBaiberSystem.git
```

## الخطوة 2: سجّلي دخول على GitHub

هاي لازم تعمليها إنتِ بإيدك. Claude ما بيدخل على حسابك.

```powershell
winget install --id GitHub.cli -e --source winget
```

```powershell
gh auth login --hostname github.com --git-protocol https --web
```

1. إذا سألك سؤال، اضغطي **Enter** على الخيار الأول.
2. رح يطلعلك كود من 8 خانات، وبينعمله نسخ تلقائي. اضغطي **Enter** كمان مرة.
3. المتصفح بيفتح على صفحة GitHub. حطّي الكود، واضغطي **Continue** وبعدها **Authorize**. إذا الزر رمادي، استني كم ثانية وحرّكي الماوس.
4. لما تشوفي `Logged in as` بالطرفية، بتكوني خلّصتي.

## الخطوة 3: الوثائق والبروتوتايب

الوثائق والبروتوتايب موجودين بالمستودع بمجلد `docs/sources`، فبينزلوا مع المشروع لحالهم. ما في داعي تاخديهم من حدا.

## الخطوة 4: شغّلي الموقع

بـ PowerShell **جديد** بمجلد المشروع:

```powershell
php artisan serve --host=127.0.0.1 --port=8123
```

وافتحي بالمتصفح الرابط `http://127.0.0.1:8123`.

---

## الخطوات التقنية (لـ Claude)

نفّذ كل خطوة لحال وتأكد من نتيجتها قبل اللي بعدها. شغّل الأوامر اللي بتعدّل ملفات تحت `%LOCALAPPDATA%`، أو بتحتاج صلاحيات مدير، بطرفية المستخدمة نفسها، مش بطرفية معزولة. السبب إنه تطبيق Claude على ويندوز ممكن يحوّل الكتابة بـ AppData لنسخة خاصة فيه. ما تنشئ سكربت واحد كبير بيجمع كل الخطوات، لأنه Avast حذف سكربت زي هيك على جهاز ثاني. إذا برنامج حماية منع خطوة، وقّف وخبّر المستخدمة، وما تحاول تلتفّ عليه.

1. **البرامج** (مصدر winget بس، لأنه مصدر msstore ممكن يفشل بخطأ شهادة):
   - `winget install --id PHP.PHP.NTS.8.5 -e --source winget`
   - `winget install --id Oracle.MySQL -e --version 8.4.9 --source winget`
   - `winget install --id GitHub.cli -e --source winget`
   - PHP بيتنزّل بـ `%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.5_*\`، وMySQL بـ `C:\Program Files\MySQL\MySQL Server 8.4\bin`.
2. **الشهادات:** PHP على ويندوز ما معه شهادات جذر، وبرامج الحماية متل Avast بتفحص HTTPS بشهادتها الخاصة. لهيك:
   - صدّر شهادات `Cert:\LocalMachine\Root` و`Cert:\CurrentUser\Root` و`Cert:\LocalMachine\CA`، بدون تكرار، كـ PEM لـ `%USERPROFILE%\tools\cacert.pem`.
   - شغّل `git config --global http.sslBackend schannel`.
3. **php.ini:** انسخ `php.ini-development` لـ `php.ini`، وبعدين:
   - فعّل `extension_dir = "ext"`.
   - فعّل الإضافات: curl وfileinfo وintl وmbstring وopenssl وpdo_mysql وpdo_sqlite وsqlite3 وsodium وzip وgd وexif.
   - اضبط `date.timezone = Asia/Amman` و`memory_limit = 512M`.
   - اضبط `upload_max_filesize = 12M` و`post_max_size = 16M`: ملف الاستيراد (US-015-a) لحد 10 ميغابايت، والقيم الافتراضية (2M و8M) بتمنعه. بعد التغيير أعد تشغيل `php artisan serve`.
   - اضبط `curl.cainfo` و`openssl.cafile` على ملف cacert.pem.
   - تحقق إنه `pdo_mysql` محمّل، وإنه `PASSWORD_ARGON2ID` معرّف.
4. **Composer:** مش موجود على winget.
   - نزّل `https://getcomposer.org/installer`، وطابق SHA384 تبعه مع `https://composer.github.io/installer.sig`.
   - ثبّته بـ `%USERPROFILE%\tools\composer\composer.phar`، واعمل `composer.bat` بيستدعيه بـ php.exe.
   - ضيف المجلد لـ PATH المستخدم.
   - انتبه: `composer.bat` بيمرّ عبر cmd، فالرمز `^` بقيود الإصدارات بيضيع. حط القيد بين علامتي تنصيص مزدوجة.
5. **MySQL:**
   - إذا في MySQL ثاني على المنفذ 3306، وقّف واسأل.
   - اعمل `%USERPROFILE%\mysql\my.ini` فيه `bind-address=127.0.0.1` و`port=3306` وutf8mb4 و`default-time-zone='+03:00'` و`log_bin_trust_function_creators=1`.
   - السطر الأخير لازم لـ US-017: بدونه MySQL ما بيسمح لمستخدم التطبيق يعمل الـ triggers اللي بتمنع تعديل سجل التدقيق أو حذفه، والـ migrate بيفشل بخطأ 1419. على جهاز موجود: ضيف السطر تحت `[mysqld]` بـ my.ini وأعد تشغيل خدمة MySQL84 (بصلاحيات مدير)، أو نفّذ `SET PERSIST log_bin_trust_function_creators = 1;` كـ root. ونفس الإشي على السيرفر.
   - شغّل `mysqld --initialize-insecure`.
   - سجّل الخدمة بأمر بصلاحيات مدير: `mysqld --install MySQL84 --defaults-file=...` ثم `Start-Service MySQL84`. المستخدمة رح توافق على UAC.
   - اعمل قاعدتين `dania_dev` و`dania_test` (utf8mb4_unicode_ci)، ومستخدم `dania`@`localhost` و`dania`@`127.0.0.1` بكلمة سر عشوائية من 24 خانة، إله صلاحيات على القاعدتين بس.
   - احفظ `DB_USERNAME` و`DB_PASSWORD` بـ `%USERPROFILE%\tools\mysql-dania.env`. لا تطبع كلمة السر بالمحادثة.
6. **المشروع:**
   - ضيف `/references/` و`/.claude/` لـ `.git/info/exclude`.
   - شغّل `composer install`.
   - انسخ `.env.example` لـ `.env`، وحط بيانات قاعدة البيانات من الملف، وشغّل `php artisan key:generate`.
   - شغّل `php artisan migrate` وبعده `php artisan test`. لازم كل الاختبارات تنجح.
7. **اختبارات المتصفح (Pest browser):**
   - فعّل `extension=sockets` بـ php.ini. السكربتات ممنوعة بـ PowerShell على هالأجهزة، فعدّل الملف بسكربت PHP صغير بيشتغل بـ php.exe، مش بسكربت `.ps1`.
   - `winget install --id OpenJS.NodeJS.LTS -e --source winget`. الطرفيات المفتوحة ما بتشوف node لحد ما تنفتح من جديد.
   - بمجلد المشروع: `npm install` وبعده `npx playwright install chromium`.
   - `npm install` بيكتب `node_modules\.bin\playwright.bat` (من `scripts/install-playwright-shim.cjs`). السبب: على ويندوز Pest بيشغّل خادم Playwright بمدخل مسكّر، فبيطفي الخادم حاله وبيطلع الخطأ "Playwright is not installed". الملف `scripts/playwright-keepalive.cjs` بيخلّي المدخل مفتوح.
8. **الطباعة وPDF (EN-01d):** ملفات PDF والصور بيعملها Chrome بدون واجهة (مكتبة chrome-php). النظام بيلاقي Chrome أو Edge أو Chromium لحاله بأماكنهم المعتادة، وإذا ما لقاه حطّ مساره في `.env` بـ `CHROME_PATH`. اختبارات `tests/Feature/EN-01/PrintTest.php` بتعمل ملفات حقيقية، فلازم Chrome أو Edge يكون مثبّت (أو Chromium من الخطوة 7).
   - **على الخادم (لاحقاً):** لازم خادم بيقدر يشغّل Chrome (VPS، مش استضافة مشتركة). على Linux: ثبّت `chromium` وخطوط عربية (`fonts-noto-core`) احتياطاً. الصفحة بتحمّل خطوط Aref Ruqaa وNoto Kufi Arabic من Google Fonts، فالخادم بيحتاج إنترنت وقت التوليد.
9. **النسخ الاحتياطي (US-013):** النسخة بيعملها `mysqldump`، وبتنحفظ مشفّرة بـ `storage/app/private/backups`.
   - حطّ مسار البرنامج بـ `.env`: `BACKUP_MYSQLDUMP="C:/Program Files/MySQL/MySQL Server 8.4/bin/mysqldump.exe"` (على Linux بيكفي `mysqldump`).
   - النسخة اليومية بتشتغل من مجدول Laravel كل دقيقة (`backups:daily`)، وهو بيبدأها مرة بالوقت المحفوظ بـ SET-11. على الخادم: cron بيشغّل `php artisan schedule:run` كل دقيقة (أو Task Scheduler على ويندوز). للتجربة على الجهاز: `php artisan schedule:work`.
   - الاستعادة من نسخة إجراء تقني برّا الواجهة: `php artisan backups:open "الملف.sql.enc" "نسخة.sql"` بيفك التشفير بمفتاح `APP_KEY` نفسه، وبعدين استورد ملف SQL ببرنامج `mysql` وامسحه بعدها (فيه بيانات عملاء). احتفظ بنسخة من `APP_KEY` بمكان آمن، بدونه النسخ ما بتنفتح.
10. **طابور المهام (US-015-a):** فحص ملف الاستيراد واستيراده بيشتغلوا بالخلفية (`QUEUE_CONNECTION=database` بـ `.env`). على الجهاز شغّل `php artisan queue:work` بطرفية لحالها جنب `php artisan serve`، وإلا بيضل شريط التقدم واقف. على الخادم: خلّي `queue:work` شغّال دايماً (Supervisor على Linux أو Task Scheduler على ويندوز). الاختبارات بتستعمل `sync` فما بتحتاجه.
11. **إشعارات المتصفح (US-003):** شغّل `php artisan push:keys` مرة وحدة على كل جهاز. بيعمل مفتاحين وبيحفظهم بـ `.env` (ما بينرفعوا ولا بينطبعوا). بدونهم مفتاح «إشعارات المتصفح» بصفحة «حسابي» بيضل مسكّر. لا تغيّرهم بعدين: كل الأجهزة المسجّلة بتوقف. بتشتغل على `localhost` أو `127.0.0.1` أو موقع HTTPS بس.
   - الإرسال مطفي (`PUSH_DRIVER=log`). لتشغيله حطّ بـ `.env`: `PUSH_DRIVER=browser`، وخلّي `php artisan queue:work` شغّال (الخطوة 10). نص الإشعار بيمرّ مشفّر عبر خدمة المتصفح (Google أو Mozilla أو Microsoft أو Apple). على الخادم لازم `APP_URL` يكون عنوان الموقع بـ https، أو حطّ `PUSH_SUBJECT=mailto:…`، لأن Apple بترفض غيره.
12. **البيانات التجريبية المشتركة:** `php artisan demo:load` بيعبّي `dania_dev` من `docs/demo-data/demo-data.xlsx` (عملاء وكتالوج و36 حجز من البروتوتايب)، عشان الجهازين يجرّبوا على نفس البيانات.
   - لازم يكون انعمل قبله `php artisan migrate` و`php artisan db:seed`، و`SEED_PASSWORD` بـ `.env`: المستخدمين التجريبيين بيدخلوا فيها.
   - التواريخ بتنحسب من يوم التعبئة. الموجود من قبل ما بيتغيّر ولا بينحذف، والتشغيل مرة تانية بيضيف الناقص بس.
   - النسخة المعتمدة هي ملف Google Sheet المشترك. إذا تعدّل: نزّله من File ثم Download ثم xlsx، وحطّه محل الملف، أو مرّر مساره: `php artisan demo:load "C:/.../file.xlsx"`. الحجز الموجود ما بيتحدّث من الملف.
   - الأرقام وهمية. قاعدة فيها هالبيانات ممنوع ينربط فيها واتساب حقيقي (US-090).
   - **تجريبي وحقيقي (قرار زينة، 31-12-2026):** على جهاز التطوير (`APP_ENV=local`) كل حجز وعميل وفري لانسر ومورد بينعلّم «تجريبي» لحاله، سواء انضاف من الملف أو باليد أو بالاستيراد، وبيطلع فوق الشاشات سطر «بيانات تجريبية». الكوشات والأغراض والمنتجات والخدمات والباقات بيانات حقيقية وما بتنعلّم. قاعدة فيها بيانات من قبل هالقرار: شغّل عليها `php artisan demo:mark` مرة وحدة، بيصحّح العلامات وما بيغيّر شي تاني. للسيرفر: `docs/DEPLOY.md`.
13. **الواتساب (US-090):** `WHATSAPP_DRIVER=log` بـ `.env` بيسجّل الرسالة وما بيبعتها، وهيك بيضل على أجهزة التطوير. للإرسال الحقيقي عن طريق Meta: `WHATSAPP_DRIVER=meta`، و`queue:work` والمجدول شغّالين (الخطوتين 9 و10)، والباقي بـ `docs/WHATSAPP-META.md`.
