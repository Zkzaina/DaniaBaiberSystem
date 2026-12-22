<?php

/*
 * EN-01a browser tests: confirm window (AC-5), toasts and field errors (AC-6),
 * the C-001 guard, the W-901 bar and the 360 px layout.
 */

beforeEach(fn () => registerDemoPages());

const RED = 'rgb(160, 38, 47)';   // --err, the red of delete and cancel buttons
const WINE = 'rgb(119, 29, 54)';  // --wine, the system colour

it('EN-01 AC-5 delete confirm shows its text with a red confirm button', function () {
    $page = visit('/_demo/components');

    $page->click('#delete')
        ->assertVisible('[data-confirm]')
        ->assertSee('سيُنقل «سارة أحمد» إلى سلة المحذوفات، وتستطيع المديرة استعادته. هل تريد المتابعة؟')
        ->assertSee('حذف')
        ->assertSee('تراجع')
        ->assertScript("getComputedStyle(document.querySelector('[data-ok]')).backgroundColor", RED)
        ->assertNoJavaScriptErrors();
});

it('EN-01 AC-5 «تراجع» closes the confirm window without any effect', function () {
    $page = visit('/_demo/components');

    $page->click('#delete')
        ->click('[data-cancel]')
        ->assertMissing('[data-confirm]')
        ->assertScript('window.deleted ?? 0', 0);
});

it('EN-01 AC-5 the confirm button shows loading and blocks a double click', function () {
    $page = visit('/_demo/components');

    $page->click('#delete');
    $page->script("const b = document.querySelector('[data-ok]'); b.click(); b.click();");

    $page->assertAttributeContains('[data-ok]', 'class', 'is-busy')
        ->wait(0.8)
        ->assertMissing('[data-confirm]')
        ->assertScript('window.deleted', 1);
});

it('EN-01 AC-5 a confirm that needs a reason stays disabled until the reason is written', function () {
    $page = visit('/_demo/components');

    $page->click('#with-reason')
        ->assertButtonDisabled('[data-ok]')
        ->type('#cf-reason', 'العميلة طلبت الإلغاء')
        ->assertButtonEnabled('[data-ok]')
        ->click('[data-ok]')
        ->assertMissing('[data-confirm]')
        ->assertScript('window.reason', 'العميلة طلبت الإلغاء');
});

it('EN-01 AC-5 a confirm that is not a delete or cancel uses the system colour', function () {
    $page = visit('/_demo/components');

    $page->script("Dania.confirm({title: 'تأكيد', text: 'متابعة؟'})");

    $page->assertScript("getComputedStyle(document.querySelector('[data-ok]')).backgroundColor", WINE);
});

it('EN-01 AC-6 a success message disappears after 4 seconds', function () {
    $page = visit('/_demo/components');

    $page->type('#name', 'سارة')
        ->type('#note', 'ملاحظة')
        ->click('#save')
        ->assertSee('تم الحفظ.')
        ->assertScript("getComputedStyle(document.querySelector('.toast.s')).backgroundColor", 'rgb(47, 107, 47)')
        ->wait(3)
        ->assertSee('تم الحفظ.')
        ->wait(1.5)
        ->assertDontSee('تم الحفظ.');
});

it('EN-01 AC-6 field errors show under their field and the first red field gets the focus', function () {
    $page = visit('/_demo/components');

    $page->click('#save')
        ->assertSeeIn('#name-error', 'هذا الحقل مطلوب.')
        ->assertSeeIn('#note-error', 'هذا الحقل مطلوب.')
        ->assertAttributeContains('#name-error', 'class', 'ferr')
        ->assertScript("document.getElementById('name').closest('.f').classList.contains('bad')", true)
        ->assertScript("document.getElementById('name').compareDocumentPosition(document.getElementById('name-error')) & Node.DOCUMENT_POSITION_FOLLOWING ? true : false", true)
        ->assertSee('راجع الحقول المظللة بالأحمر.')
        ->assertScript('document.activeElement.id', 'name');
});

it('EN-01a a system error message stays until it is closed with «×»', function () {
    $page = visit('/_demo/components');

    $page->script("Dania.toast(Dania.msg('E-900'), 'e', true)");

    $page->wait(4.5)
        ->assertSee('حدث خطأ غير متوقع. حاول مرة أخرى.')
        ->click('.toast.e button')
        ->assertDontSee('حدث خطأ غير متوقع. حاول مرة أخرى.');
});

it('EN-01a leaving a form with unsaved changes asks C-001 first', function () {
    $page = visit('/_demo/components');

    $page->type('#name', 'سارة')
        ->click('#leave')
        ->assertSee('لديك تغييرات غير محفوظة. هل تريد الخروج دون حفظ؟')
        ->click('متابعة التعديل')
        ->assertPathIs('/_demo/components')
        ->assertValue('#name', 'سارة')
        ->click('#leave')
        ->click('الخروج دون حفظ')
        ->assertPathIs('/_demo/other');
});

it('EN-01a leaving a form after saving it asks nothing', function () {
    $page = visit('/_demo/components');

    $page->type('#name', 'سارة')
        ->type('#note', 'ملاحظة')
        ->click('#save')
        ->assertSee('تم الحفظ.')
        ->click('#leave')
        ->assertPathIs('/_demo/other');
});

it('EN-01a without a connection the W-901 bar shows and saving is disabled', function () {
    $page = visit('/_demo/components');

    $page->assertMissing('#netbar:not([hidden])');

    $page->script('Dania.setOffline(true)');
    $page->assertVisible('#netbar')
        ->assertSee('لا يوجد اتصال بالإنترنت. لن تُحفظ التغييرات حتى يعود الاتصال.')
        ->assertButtonDisabled('#save');

    $page->script('Dania.setOffline(false)');
    $page->assertMissing('#netbar:not([hidden])')
        ->assertSee('عاد الاتصال بالإنترنت.')
        ->assertButtonEnabled('#save');
});

it('EN-01a the page is right to left and fits a 360 px phone', function () {
    $page = visit('/_demo/components');

    $page->resize(360, 740)
        ->assertScript('document.documentElement.dir', 'rtl')
        ->assertScript('document.documentElement.lang', 'ar')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});
