<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SignOutController;
use App\Http\Controllers\WebsiteController;
use App\Http\Middleware\WebsiteForVisitors;
use App\Livewire\Account\AccountPage;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\NewPasswordPage;
use App\Livewire\Auth\SignInPage;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\BookingsPage;
use App\Livewire\Bookings\CopyWindow;
use App\Livewire\Bookings\EventBookingForm;
use App\Livewire\Bookings\HennaBookingForm;
use App\Livewire\Bookings\OrganisationWindow;
use App\Livewire\Bookings\RentalBookingForm;
use App\Livewire\Bookings\SaleBookingForm;
use App\Livewire\Calendar\CalendarPage;
use App\Livewire\Catalogue\ItemForm;
use App\Livewire\Catalogue\ItemsPage;
use App\Livewire\Catalogue\KoshaForm;
use App\Livewire\Catalogue\KoshasPage;
use App\Livewire\Catalogue\PackageForm;
use App\Livewire\Catalogue\PackagesPage;
use App\Livewire\Catalogue\ProductForm;
use App\Livewire\Catalogue\ProductsPage;
use App\Livewire\Catalogue\ServiceForm;
use App\Livewire\Catalogue\ServicesPage;
use App\Livewire\Commissions\CommissionsPage;
use App\Livewire\Commissions\SalaryPage;
use App\Livewire\Customers\CustomerPage;
use App\Livewire\Customers\CustomersPage;
use App\Livewire\Dashboards\ManagementPage;
use App\Livewire\Dashboards\TodayPage;
use App\Livewire\Documents\ContractPage;
use App\Livewire\Documents\ReceiptPage;
use App\Livewire\Documents\SecurityReceiptPage;
use App\Livewire\Finance\CashBoxPage;
use App\Livewire\Finance\PayablesPage;
use App\Livewire\Finance\RevenuePage;
use App\Livewire\Finance\StandaloneEntryForm;
use App\Livewire\Freelancers\FreelancerPage;
use App\Livewire\Freelancers\FreelancersPage;
use App\Livewire\Messages\MessagesPage;
use App\Livewire\Notifications\NotificationsPage;
use App\Livewire\Organisation\OrganisationReportPage;
use App\Livewire\Purchases\PurchaseForm;
use App\Livewire\Purchases\PurchasesPage;
use App\Livewire\Reports\DayReportPage;
use App\Livewire\Reports\PeriodReportPage;
use App\Livewire\Reports\ReportCenterPage;
use App\Livewire\Reports\RevenueReportPage;
use App\Livewire\Reports\WeeklySummaryPage;
use App\Livewire\Reviews\ReviewsPage;
use App\Livewire\Settings\AuditLogPage;
use App\Livewire\Settings\BranchesPage;
use App\Livewire\Settings\ContractSettingsPage;
use App\Livewire\Settings\GeneralSettingsPage;
use App\Livewire\Settings\ImportPage;
use App\Livewire\Settings\RecycleBinPage;
use App\Livewire\Settings\ReferenceListsPage;
use App\Livewire\Settings\TechnicalSettingsPage;
use App\Livewire\Settings\TemplatesPage;
use App\Livewire\Settings\UsersPage;
use App\Livewire\Settings\WebsiteContentPage;
use App\Livewire\Suppliers\ExternalStockPage;
use App\Livewire\Suppliers\SuppliersPage;
use App\Livewire\Suppliers\SupplierStatementPage;
use App\Livewire\Warehouse\MyTasksPage;
use App\Livewire\Warehouse\PrepPage;
use App\Livewire\Warehouse\ReturnPage;
use App\Livewire\Warehouse\ShipmentPage;
use App\Livewire\Warehouse\ShipmentsPage;
use App\Livewire\Warehouse\TasksPage;
use App\Livewire\Warehouse\WarehouseItemsPage;
use App\Models\Backup;
use App\Models\ImportJob;
use App\Support\Audit;
use App\Support\Backups\BackupRunner;
use App\Support\Imports\ImportFile;
use App\Support\Imports\Imports;
use App\Support\Navigation;
use App\Support\SignIn;
use App\Support\WebsitePage;
use App\Support\WebsitePhotos;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// The address by itself (Zeina, 31-12-2026). With a session: the role's home page. On a device whose session ended: AUTH-01
// with E-902, as on every inner screen. For everyone else, who is a visitor: the customers' website (US-071). The staff's
// installed app starts at AUTH-01 (public/manifest.webmanifest), and N-30 carries that link.
// A browser with none of the system's cookies never gets here: WebsiteForVisitors sends it on before a session is started.
Route::get('/', function (Request $request) {
    if ($user = $request->user()) {
        return redirect()->route($user->homeRoute());
    }
    throw_if($request->hasCookie(SignIn::WAS_SIGNED_IN_COOKIE), AuthenticationException::class);

    return WebsiteForVisitors::toWebsite();
});

// AUTH-01 · تسجيل الدخول (US-001)
Route::get('/login', SignInPage::class)->middleware('guest')->name('login');

// «تسجيل الخروج» from the avatar menu and «المزيد» (US-088)
Route::post('/logout', SignOutController::class)->middleware('auth')->name('logout');

// Screens of later stories: «قيد البناء» (team decision, 22-12-2026)
$soon = fn (string $title, ?string $screen = null) => fn () => view('placeholder', ['title' => $title, 'screen' => $screen]);

// AUTH-02 · نسيت كلمة المرور (US-002)
Route::get('/password/forgot', ForgotPasswordPage::class)->middleware('guest')->name('auth02');
Route::middleware('auth')->group(function () use ($soon) {
    // AUTH-03 · تعيين كلمة مرور جديدة, forced after a temporary password (US-004)
    Route::get('/password/new', NewPasswordPage::class)->name('auth03');
    // AUTH-03 opened from AUTH-04 «تغيير كلمة المرور»: asks for the current password (US-003)
    Route::get('/account/password', NewPasswordPage::class)->defaults('mode', 'change')->name('auth03change');

    // Every screen of the bar, the menu and the header (US-088). Only the roles whose menu has the screen
    // may open it (NFR-08). A story that builds a screen adds its page to $built; the rest show «قيد البناء».
    $built = [
        'SET-01' => UsersPage::class,   // US-004
        'NTF-01' => NotificationsPage::class,   // US-006
        'AUTH-04' => AccountPage::class,   // US-003
        'SET-04' => ReferenceListsPage::class,   // US-009
        'SET-03' => BranchesPage::class,   // US-008
        'SET-07' => GeneralSettingsPage::class,   // US-010
        'SET-11' => TechnicalSettingsPage::class,   // US-013
        'SET-05' => TemplatesPage::class,   // US-012
        'SET-09' => RecycleBinPage::class,   // US-016
        'SET-12' => WebsiteContentPage::class,   // US-018
        'SET-08' => ImportPage::class,   // US-015-a
        'SET-06' => ContractSettingsPage::class,   // US-014
        'SET-10' => AuditLogPage::class,   // US-017
        'GEN-01' => fn () => view('search'),   // US-007: the page opens the search window
        'CUS-01' => CustomersPage::class,   // US-020
        'FRL-01' => FreelancersPage::class,   // US-021
        'SUP-01' => SuppliersPage::class,   // US-031
        'SUP-04' => PurchasesPage::class,   // US-033
        'CAT-01' => ServicesPage::class,   // US-023
        'BKG-02' => fn () => view('bookings.type-picker'),   // US-030
        'BKG-01' => BookingsPage::class,   // US-049
        'INV-01' => ItemsPage::class,   // US-026
        'INV-03' => ProductsPage::class,   // US-027
        'CAT-03' => KoshasPage::class,   // US-024
        'CAT-05' => PackagesPage::class,   // US-025
        'FIN-01' => RevenuePage::class,   // US-065
        'FIN-02' => PayablesPage::class,   // US-066
        'FIN-04' => CashBoxPage::class,   // US-068
        'WH-06' => WarehouseItemsPage::class,   // US-058
        'INV-05' => ExternalStockPage::class,   // US-028
        'INV-06' => TasksPage::class,   // US-054
        'WH-01' => MyTasksPage::class,   // US-055
        'DSH-01' => ManagementPage::class,   // US-062
        'CAL-01' => CalendarPage::class,   // US-064
        'COM-01' => CommissionsPage::class,   // US-081
        'DSH-02' => TodayPage::class,   // US-063
        'MSG-01' => MessagesPage::class,   // US-060
        'ORG-02' => OrganisationReportPage::class,   // US-051
        'RPT-01' => ReportCenterPage::class,   // US-077
    ];

    foreach (Navigation::SCREENS as $id => [$title, $path]) {
        Route::get($path, $built[$id] ?? $soon($title, $id))
            ->middleware('role:'.implode(',', Navigation::rolesFor($id)))
            ->name(Navigation::routeName($id));
    }

    // COM-02 · كشف الراتب الشهري (US-082): SA, AD read and edit; EM reads her own; WH is refused in the page too.
    Route::get('/commissions/{user}', SalaryPage::class)
        ->whereNumber('user')
        ->middleware('role:sa,admin,employee')
        ->name('com02');

    // BKG-03 · نموذج حجز مناسبة (US-030): new (?date= from BKG-02) and «تعديل مسودة». BKG-04, BKG-05 and BKG-06 are built
    // in US-045, US-046 and US-047: «قيد البناء» until then.
    Route::get('/bookings/new/event', EventBookingForm::class)->middleware('role:sa,admin,employee')->name('bkg03.new');
    Route::get('/bookings/{booking}/edit', EventBookingForm::class)->middleware('role:sa,admin,employee')->whereNumber('booking')->name('bkg03');
    Route::get('/bookings/new/rental', RentalBookingForm::class)->middleware('role:sa,admin,employee')->name('bkg05.new');   // US-046
    Route::get('/bookings/{booking}/rental', RentalBookingForm::class)->middleware('role:sa,admin,employee')->whereNumber('booking')->name('bkg05');   // US-046
    Route::get('/bookings/new/henna', HennaBookingForm::class)->middleware('role:sa,admin,employee')->name('bkg04.new');
    Route::get('/bookings/{booking}/henna', HennaBookingForm::class)->middleware('role:sa,admin,employee')->whereNumber('booking')->name('bkg04');
    Route::get('/bookings/new/sale', SaleBookingForm::class)->middleware('role:sa,admin,employee')->name('bkg06.new');   // US-047
    Route::get('/bookings/{booking}/sale', SaleBookingForm::class)->middleware('role:sa,admin,employee')->whereNumber('booking')->name('bkg06');   // US-087

    // BKG-07 · تفاصيل الحجز (US-048a): header, financial strip, actions, tabs and «الملخص»; ?tab= opens a tab
    // (N-14 opens «المستودع», US-006).
    Route::get('/bookings/{booking}', BookingPage::class)->middleware('role:sa,admin,employee')->whereNumber('booking')->name('bkg07');

    // BKG-01 row «⋮» and buttons owned by later stories (US-049 review): «قيد البناء» until they are built.
    Route::middleware('role:sa,admin,employee')->group(function () {
        Route::get('/bookings/{booking}/organisation', OrganisationWindow::class)->whereNumber('booking')->name('org01');   // US-050: ORG-01
        Route::get('/bookings/{booking}/contract', ContractPage::class)->whereNumber('booking')->name('doc01');   // US-052
        Route::get('/bookings/{booking}/copy', CopyWindow::class)->whereNumber('booking')->name('bkg17');   // US-044-a: BKG-17
        // BKG-07 «المزيد» (US-048a review): actions of later stories open «قيد البناء» until they are built.
        Route::get('/bookings/{booking}/postpone', BookingPage::class)->whereNumber('booking')->defaults('postpone', true)->name('bkg13');   // US-040: BKG-13 over BKG-07
        Route::get('/bookings/{booking}/cancel', BookingPage::class)->whereNumber('booking')->defaults('cancel', true)->name('bkg14');   // US-041: BKG-14 over BKG-07
        Route::get('/bookings/{booking}/complete', BookingPage::class)->whereNumber('booking')->defaults('complete', true)->name('bkg15');   // US-042: BKG-15 over BKG-07
        Route::get('/bookings/{booking}/transfer', BookingPage::class)->whereNumber('booking')->defaults('transfer', true)->name('bkg16');   // US-043: BKG-16 over BKG-07
        Route::get('/bookings/{booking}/deliver', BookingPage::class)->whereNumber('booking')->name('bkg.deliver');   // US-046: BKG-07 #14
        Route::get('/bookings/{booking}/collect', BookingPage::class)->whereNumber('booking')->name('bkg.collect');   // US-046: BKG-07 #15
        Route::get('/bookings/{booking}/delete', BookingPage::class)->whereNumber('booking')->name('bkg.delete');   // US-044-b: BKG-07 #18
        Route::get('/reports/day', DayReportPage::class)->name('rpt02');   // US-077: RPT-02, from BKG-01, DSH-02 and RPT-01
        // BKG-07 tabs (US-048b): windows of later stories open «قيد البناء» until they are built.
        Route::get('/bookings/{booking}/assign', BookingPage::class)->whereNumber('booking')->defaults('assign', true)->name('bkg09');   // US-037-a: BKG-09 over BKG-07
        Route::get('/bookings/{booking}/security', BookingPage::class)->whereNumber('booking')->name('bkg11');   // US-038: BKG-11 over BKG-07
        Route::get('/bookings/{booking}/fine', BookingPage::class)->whereNumber('booking')->name('bkg12');   // US-039: BKG-12 over BKG-07
        // BKG-10 · تسجيل دفعة (US-035): since US-048b a window over BKG-07; this route opens the page with the window open
        // (BKG-01 and the other screens that record a payment). DOC-02 «إيصال» is US-053.
        Route::get('/bookings/{booking}/payment', BookingPage::class)->whereNumber('booking')->defaults('pay', true)->name('bkg10');
        Route::get('/payments/{payment}/receipt', ReceiptPage::class)->whereNumber('payment')->name('doc02');
        // the receipt of a security deposit: {payment} is its booking_security id
        Route::get('/security/{payment}/receipt', SecurityReceiptPage::class)->whereNumber('payment')->name('doc02.security');
        Route::get('/reports/period', PeriodReportPage::class)->name('rpt03');   // US-078: RPT-03, from BKG-01 and RPT-01
    });
    // CUS-03 · ملف العميل (US-020), from CUS-01 and from a customer result of the general search (US-007).
    Route::get('/customers/{customer}', CustomerPage::class)
        ->middleware('role:sa,admin,employee')->whereNumber('customer')->name('cus03');

    // FRL-03 · ملف الفري لانسر وكشفه (US-022), from a FRL-01 row, a name in BKG-07, a payee in FIN-02 and the general search
    Route::get('/freelancers/{freelancer}', FreelancerPage::class)
        ->middleware('role:sa,admin,employee')->whereNumber('freelancer')->name('frl03');

    // SUP-03 · كشف المورد (US-032), from a SUP-01 row and a supplier result of the general search.
    Route::get('/suppliers/{supplier}', SupplierStatementPage::class)
        ->middleware('role:sa,admin,employee')->whereNumber('supplier')->name('sup03');

    // CAT-02 · نموذج خدمة (US-023): new (?copy= for «نسخ») and edit, from CAT-01.
    Route::get('/catalogue/services/new', ServiceForm::class)->middleware('role:sa,admin,employee')->name('cat02.new');
    Route::get('/catalogue/services/{service}', ServiceForm::class)
        ->middleware('role:sa,admin,employee')->whereNumber('service')->name('cat02');

    // INV-02 · نموذج غرض (US-026): new and edit, from INV-01; WH has no access.
    Route::get('/stock/items/new', ItemForm::class)->middleware('role:sa,admin,employee')->name('inv02.new');
    Route::get('/stock/items/{item}', ItemForm::class)
        ->middleware('role:sa,admin,employee')->whereNumber('item')->name('inv02');

    // INV-04 · نموذج منتج (US-027): new and edit, from INV-03; WH has no access.
    Route::get('/stock/products/new', ProductForm::class)->middleware('role:sa,admin,employee')->name('inv04.new');
    Route::get('/stock/products/{product}', ProductForm::class)
        ->middleware('role:sa,admin,employee')->whereNumber('product')->name('inv04');

    // CAT-04 · نموذج كوشة وخياراتها (US-024): new (?copy= for «نسخ») and edit, from CAT-03.
    Route::get('/catalogue/koshas/new', KoshaForm::class)->middleware('role:sa,admin,employee')->name('cat04.new');
    Route::get('/catalogue/koshas/{kosha}', KoshaForm::class)
        ->middleware('role:sa,admin,employee')->whereNumber('kosha')->name('cat04');

    // CAT-06 · نموذج باقة (US-025): new (?copy= for «نسخ») and edit, from CAT-05.
    Route::get('/catalogue/packages/new', PackageForm::class)->middleware('role:sa,admin,employee')->name('cat06.new');
    Route::get('/catalogue/packages/{package}', PackageForm::class)
        ->middleware('role:sa,admin,employee')->whereNumber('package')->name('cat06');

    // FIN-03 · حركة مستقلة (US-067) from FIN-01 «+ إيراد مستقل» and FIN-02 «+ مصروف مستقل».
    Route::get('/finance/entries/new', StandaloneEntryForm::class)
        ->middleware('role:sa,admin,employee')->name('fin03');
    // RPT-04 · تقرير الإيرادات والمدفوعات (US-079) from FIN-01 «تقرير الفترة».
    Route::get('/reports/revenue', RevenueReportPage::class)
        ->middleware('role:sa,admin,employee')->name('rpt04');
    // RPT-05 · الملخص الأسبوعي والشهري (US-080): ?type=week|month&date=Y-m-d&branch=id
    Route::get('/reports/summary', WeeklySummaryPage::class)
        ->middleware('role:sa,admin,employee')->name('rpt05');

    // SUP-05 · نموذج أمر شراء (US-033), from INV-03 «+ أمر شراء» with ?product=: «قيد البناء» until then.
    Route::get('/purchases/new', fn () => view('placeholder', ['title' => 'أمر شراء جديد', 'screen' => 'SUP-05']))
        ->middleware('role:sa,admin,employee')->name('sup05.new');
    // SUP-05 · نموذج أمر شراء (US-033): new (from SUP-04, INV-03 «+ أمر شراء» ?product=, SUP-03 ?supplier=) and open/edit.
    Route::get('/purchases/new', PurchaseForm::class)->middleware('role:sa,admin,employee')->name('sup05.new');
    Route::get('/purchases/{purchase}', PurchaseForm::class)
        ->middleware('role:sa,admin,employee')->whereNumber('purchase')->name('sup05');

    // WH-04 · الشحنات الواردة (US-059), from the warehouse menu: the shipments waiting for the keeper.
    Route::get('/warehouse/shipments', ShipmentsPage::class)->middleware('role:sa,warehouse')->name('wh04');

    // WH-05 · استلام شحنة (US-059), from WH-04 and N-25 / N-18 / N-16 links.
    Route::get('/warehouse/shipments/{purchase}', ShipmentPage::class)->middleware('role:sa,warehouse')->whereNumber('purchase')->name('wh05');

    // WH-02 · تنفيذ التجهيز (US-056), from a WH-01 card, CAL-02, N-17 and N-18.
    Route::get('/warehouse/prep/{task}', PrepPage::class)->middleware('role:sa,warehouse')->where('task', '\d{1,18}')->name('wh02');
    // WH-03 · تنفيذ الإرجاع (US-057), from a WH-01 card, CAL-02 and N-18.
    Route::get('/warehouse/return/{task}', ReturnPage::class)->middleware('role:sa,warehouse')->where('task', '\d{1,18}')->name('wh03');

    // SET-11 «تنزيل» (US-013): the encrypted file of a finished backup, SA only, with an audit line.
    Route::get('/settings/technical/backups/{backup}', function (Backup $backup) {
        abort_unless($backup->status === Backup::DONE && $backup->path, 404);
        Audit::log('download', $backup, [Audit::row('نسخة احتياطية', null, $backup->path)]);

        return Storage::disk(BackupRunner::DISK)->download($backup->path, null, ['Content-Type' => 'application/octet-stream']);
    })->middleware('role:sa')->whereNumber('backup')->name('set11download');

    // SET-08 (US-015-a): «تنزيل القالب» of a kind, and «تنزيل الأخطاء» of one's own import.
    Route::get('/settings/import/template/{type}', function (string $type) {
        abort_unless(Imports::has($type), 404);
        $kind = Imports::make($type);
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        ImportFile::template($kind, $path);

        return response()->download($path, 'قالب_'.$kind->label().'.xlsx')->deleteFileAfterSend();
    })->middleware('role:'.implode(',', Navigation::rolesFor('SET-08')))->name('set08template');

    Route::get('/settings/import/{importJob}/errors', function (ImportJob $importJob) {
        abort_unless($importJob->user_id === auth()->id() && Imports::has($importJob->type) && $importJob->errors, 404);
        $path = tempnam(sys_get_temp_dir(), 'err');
        ImportFile::errors(Imports::make($importJob->type), $importJob->errors, $path);

        return response()->download($path, 'أخطاء_الاستيراد.xlsx')->deleteFileAfterSend();
    })->middleware('role:'.implode(',', Navigation::rolesFor('SET-08')))->whereNumber('importJob')->name('set08errors');

    // SET-12 «معاينة الموقع» (US-018): the unsaved content kept under a short token, in the public page of the open tab
    // (WEB-01, WEB-07 for the gallery tab, or WEB-08 for the contact tab).
    Route::get('/settings/website/preview/{token}', [WebsiteController::class, 'preview'])
        ->middleware('role:'.implode(',', Navigation::rolesFor('SET-12')))->where('token', '[A-Za-z0-9]{32}')->name('set12preview');
});

// The public website (US-071), in both languages: /ar/… and /en/…, for everyone. «withoutMiddleware('web')»: no session, no
// cookie, so a visit writes nothing to the database.
Route::withoutMiddleware('web')->group(function () {
    Route::prefix('{lang}')->whereIn('lang', WebsitePage::LANGUAGES)->group(function () {
        Route::get('/', [WebsiteController::class, 'home'])->name('web01');
        foreach (WebsitePage::KINDS as [$screen, $section]) {
            Route::get('/'.$section, [WebsiteController::class, 'items'])->defaults('section', $section)->name(WebsitePage::MENU[$screen]);
        }
        Route::get('/{section}/{item}', [WebsiteController::class, 'item'])
            ->whereIn('section', array_column(WebsitePage::KINDS, 1))->where('item', '\d{1,18}')->name('web06');   // US-072
        Route::get('/gallery', [WebsiteController::class, 'gallery'])->name('web07');   // US-073
        Route::get('/branches', [WebsiteController::class, 'branches'])->name('web08');   // US-074
    });
    Route::get('/sitemap.xml', [WebsiteController::class, 'sitemap'])->name('sitemap');

    // Its photos (FSD §7.2 «صور الموقع عامة»): SET-12's (US-018), the logo, and those of an item while it shows on the website.
    Route::get('/site-photos/{media}/{width?}', [WebsiteController::class, 'photo'])
        ->where('media', '\d{1,18}')->whereIn('width', WebsitePhotos::WIDTHS)->name('website.photo');
});

// Photos of the internal system open only with a valid session (FSD §7.2).
Route::get('/media/{media}', MediaController::class)->middleware('auth')->name('media.show');

// US-042 / US-069: the customer's review link (N-12). Public, valid until used (A-88); WEB-09 (ReviewController). The
// token is checked in the controller, so a wrong one shows E-741 instead of a plain 404.
Route::get('/review/{token}', [ReviewController::class, 'show'])->where('token', '[A-Za-z0-9]{1,64}')->name('review.show');
Route::post('/review/{token}', [ReviewController::class, 'store'])->where('token', '[A-Za-z0-9]{1,64}')->name('review.store');

// US-070 · REV-01 «التقييمات» and REV-02 «تفاصيل تقييم» (a window over REV-01; N-24 opens it). SA, AD and EM only.
Route::get('/reviews', ReviewsPage::class)->middleware(['auth', 'role:sa,admin,employee'])->name('rev01');
Route::get('/reviews/{review}', ReviewsPage::class)->middleware(['auth', 'role:sa,admin,employee'])->whereNumber('review')->name('rev02');
