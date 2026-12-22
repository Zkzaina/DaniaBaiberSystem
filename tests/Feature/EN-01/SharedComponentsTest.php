<?php

use App\Support\Msg;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/*
 * EN-01a server-side tests: messages (FSD §13), status badges (CMP-13),
 * screen states and error pages (CMP-04), field errors (CMP-14) and the RTL layout.
 */

it('EN-01a messages are the exact FSD §13 texts', function () {
    expect(msg('E-001'))->toBe('هذا الحقل مطلوب.')
        ->and(msg('S-001'))->toBe('تم الحفظ.')
        ->and(msg('E-021'))->toBe('راجع الحقول المظللة بالأحمر.')
        ->and(msg('W-901'))->toBe('لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.')
        ->and(msg('E-010'))->toBe('صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP.')
        ->and(msg('C-002', ['الاسم' => 'سارة']))
        ->toBe('سيُنقل «سارة» إلى سلة المحذوفات، وتستطيع المديرة استعادته. هل تريد المتابعة؟')
        ->and(msg('E-009', ['الحد' => 100]))->toBe('النص أطول من المسموح (100 حرفاً).')
        ->and(Msg::buttons('C-001'))->toBe(['الخروج دون حفظ', 'متابعة التعديل']);
});

it('EN-01a every shared component message is present', function () {
    $codes = ['C-001', 'C-002', 'C-003', 'C-004', 'S-001', 'S-002', 'S-003', 'S-901', 'W-901',
        'E-001', 'E-002', 'E-003', 'E-004', 'E-005', 'E-006', 'E-007', 'E-008', 'E-009', 'E-010', 'E-011',
        'E-012', 'E-013', 'E-014', 'E-016', 'E-017', 'E-018', 'E-019', 'E-020', 'E-021',
        'E-900', 'E-902', 'E-903', 'E-904', 'E-905', 'E-906'];

    foreach ($codes as $code) {
        expect(msg($code))->not->toBe('')->not->toBe($code);
    }
});

it('EN-01a an unknown message code is refused', function () {
    msg('E-999');
})->throws(InvalidArgumentException::class);

it('EN-01a booking status badges show their text and colour class', function (string $status, string $text) {
    $html = Blade::render('<x-badge :status="$s" />', ['s' => $status]);

    expect($html)->toContain($text)->toContain('bd st-'.$status);
})->with([
    ['draft', 'مسودة'], ['confirmed', 'مؤكد'], ['postponed', 'مؤجل'], ['delivered', 'مُسلَّم'],
    ['returned', 'مُرجَع'], ['completed', 'منتهٍ'], ['cancelled', 'ملغى'],
]);

it('EN-01a money and tag badges follow CMP-13', function (string $group, string $status, string $text, string $class) {
    $html = Blade::render('<x-badge :group="$g" :status="$s" />', ['g' => $group, 's' => $status]);

    expect($html)->toContain($text)->toContain($class);
})->with([
    ['revenue', 'pending', 'بانتظار التأكيد', 'st-pending'],
    ['revenue', 'confirmed', 'مؤكد', 'st-ok'],
    ['revenue', 'cancelled', 'ملغى', 'st-void'],
    ['payable', 'due', 'مستحق', 'st-pending'],
    ['payable', 'paid', 'مدفوع', 'st-ok'],
    ['payable', 'cancelled', 'ملغى', 'st-void'],
    ['tag', 'nofl', 'بدون فري لانسر', 'tg-nofl'],
    ['tag', 'edit', 'معدّلة', 'tg-edit'],
    ['tag', 'unconf', 'غير مؤكد', 'tg-unconf'],
]);

it('EN-01a a field shows its error under it and turns red', function () {
    $errors = (new ViewErrorBag)->put('default', new MessageBag(['name' => msg('E-001')]));
    view()->share('errors', $errors);

    $html = Blade::render('<x-field name="name" label="الاسم" required><input id="name" class="in"></x-field>');

    expect($html)->toContain('class="f bad"')
        ->toContain('class="req"')
        ->toMatch('/<input id="name"[^>]*>\s*<div class="ferr" id="name-error" role="alert">هذا الحقل مطلوب.<\/div>/u');
});

it('EN-01a screen states show their FSD message and button', function (int $status, string $text, string $button) {
    Route::middleware('web')->get('/_demo/abort', fn () => abort($status));

    $this->get('/_demo/abort')
        ->assertStatus($status)
        ->assertSee($text)
        ->assertSee($button);
})->with([
    'no permission' => [403, 'ليس لديك صلاحية لفتح هذه الصفحة.', 'العودة للرئيسية'],
    'not found' => [404, 'هذا السجل غير موجود أو تم حذفه.', 'رجوع'],
    'session ended' => [419, 'انتهت الجلسة. سجّل الدخول مرة أخرى.', 'انتهت الجلسة'],
    'error' => [500, 'حدث خطأ غير متوقع. حاول مرة أخرى.', 'إعادة المحاولة'],
]);

it('EN-01a the empty and no-results states follow CMP-04', function () {
    $empty = Blade::render('<x-state kind="empty" title="لا توجد حجوزات" text="ابدئي بحجز جديد."><a class="btn" href="#">حجز جديد</a></x-state>');
    $none = Blade::render('<x-state kind="noresults" />');
    $loading = Blade::render('<x-skeleton rows="3" />');

    expect($empty)->toContain('لا توجد حجوزات')->toContain('ابدئي بحجز جديد.')->toContain('حجز جديد')
        ->and($none)->toContain('لا توجد نتائج مطابقة.')
        ->and(substr_count($loading, 'class="skel"'))->toBe(3);
});

it('EN-01a the layout is Arabic right to left with the W-901 bar hidden', function () {
    Route::middleware('web')->get('/_demo/layout', fn () => Blade::render('<x-layouts.app title="تجربة">محتوى</x-layouts.app>'));

    $this->get('/_demo/layout')
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('id="netbar" role="alert" hidden', false)
        ->assertSee(msg('W-901'))
        ->assertSee('Noto+Kufi+Arabic', false)
        ->assertSee('window.DaniaMsg', false)
        ->assertSee('css/dania.css', false)
        ->assertSee('js/dania.js', false);
});

it('EN-01a time zone is Amman and the language is Arabic', function () {
    expect(config('app.timezone'))->toBe('Asia/Amman')
        ->and(app()->getLocale())->toBe('ar');
});
