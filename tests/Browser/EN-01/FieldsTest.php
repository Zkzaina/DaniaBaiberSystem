<?php

/*
 * EN-01b browser tests: amount (AC-2), phone (AC-3), date and time fields, end to end with the server.
 */

beforeEach(fn () => registerDemoPages());

it('EN-01 AC-2 typing 1500.5 in an amount field shows 1,500.500 د.أ', function () {
    $page = visit('/_demo/fields');

    $page->type('#payment', '1500.5')
        ->keys('#payment', 'Tab')
        ->assertSeeIn('#payment-fmt', '1,500.500 د.أ')
        ->assertMissing('.f.bad')
        ->assertNoJavaScriptErrors();
});

it('EN-01 AC-2 the amount reaches the server as whole fils', function () {
    $page = visit('/_demo/fields');

    $page->type('#payment', '1,500.5')
        ->type('#price', '0')
        ->type('#phone', '0791234567')
        ->type('#event_date', '26/12/2026')
        ->type('#start', '7 م')
        ->type('#end', '11 م')
        ->click('#save')
        ->assertSee('تم الحفظ.')
        ->assertSeeIn('#stored', '"payment_fils":1500500')
        ->assertSeeIn('#stored', '"price_fils":0')
        ->assertSeeIn('#shown', '1,500.500 د.أ');
});

it('EN-01b a payment of zero shows E-003 under the field', function () {
    $page = visit('/_demo/fields');

    $page->type('#payment', '0')
        ->keys('#payment', 'Tab')
        ->assertSeeIn('#payment-error', 'أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.')
        ->type('#price', '1.2345')
        ->keys('#price', 'Tab')
        ->assertSeeIn('#price-error', 'أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.');
});

it('EN-01 AC-3 each way of typing a Jordanian mobile is accepted as the same number', function () {
    $page = visit('/_demo/fields');

    foreach (['0791234567', '791234567', '+962791234567', '00962791234567'] as $typed) {
        $page->fill('#phone', $typed)
            ->keys('#phone', 'Tab')
            ->assertValue('#phone', '079 123 4567')
            ->assertMissing('.f.bad');
    }

    $page->assertScript("Dania.parsePhone('+447911123456')", '447911123456');
});

it('EN-01 AC-3 the phone is stored as 962… and shown with «اتصال» and «واتساب»', function () {
    $page = visit('/_demo/fields');

    $page->type('#payment', '10')
        ->type('#price', '10')
        ->type('#phone', '+962791234567')
        ->type('#event_date', '26/12/2026')
        ->type('#start', '7 م')
        ->type('#end', '11 م')
        ->click('#save')
        ->assertSeeIn('#stored', '"phone":"962791234567"')
        ->assertSeeIn('#links', '079 123 4567')
        ->assertAttribute('#links a[href^="tel:"]', 'href', 'tel:+962791234567')
        ->assertAttribute('#links a[href*="wa.me"]', 'href', 'https://wa.me/962791234567');
});

it('EN-01 AC-3 a wrong phone number shows E-002', function () {
    $page = visit('/_demo/fields');

    $page->type('#phone', '0691234567')
        ->keys('#phone', 'Tab')
        ->assertSeeIn('#phone-error', 'رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.');
});

it('EN-01b the calendar shows Jordan\'s month names, starts on Saturday and fills the date', function () {
    $page = visit('/_demo/fields');

    $page->type('#event_date', '10/03/2027')
        ->click('[data-dpick="event_date"]')
        ->assertSeeIn('[data-month]', 'آذار 2027')
        ->assertScript("document.querySelector('.cal .wd').textContent", 'الس')
        ->click('[data-m="1"]')
        ->assertSeeIn('[data-month]', 'نيسان 2027')
        ->click('.cal [data-d="15"]')
        ->assertValue('#event_date', '15/04/2027')
        ->assertMissing('.dpop');
});

it('EN-01b a date that does not exist shows E-005', function () {
    $page = visit('/_demo/fields');

    $page->type('#event_date', '31/02/2027')
        ->keys('#event_date', 'Tab')
        ->assertSeeIn('#event_date-error', 'التاريخ غير صحيح.');
});

it('EN-01b a typed time is shown in 12-hour form, and a wrong one shows E-006', function () {
    $page = visit('/_demo/fields');

    $page->type('#start', '19:30')
        ->keys('#start', 'Tab')
        ->assertValue('#start', '7:30 م')
        ->type('#end', '25:00')
        ->keys('#end', 'Tab')
        ->assertSeeIn('#end-error', 'الوقت غير صحيح.');
});

it('EN-01b an end before the start asks C-004; «نعم، في اليوم التالي» saves it, «تعديل الوقت» shows E-007', function () {
    $page = visit('/_demo/fields');

    $page->type('#payment', '10')
        ->type('#price', '10')
        ->type('#phone', '0791234567')
        ->type('#event_date', '26/12/2026')
        ->type('#start', '9 م')
        ->type('#end', '1 ص')
        ->keys('#end', 'Tab')
        ->assertSee('هل تنتهي المناسبة بعد منتصف الليل؟')
        ->click('تعديل الوقت')
        ->assertSeeIn('#end-error', 'وقت النهاية يجب أن يكون بعد وقت البداية.')
        ->click('#save')
        ->assertSeeIn('#end-error', 'وقت النهاية يجب أن يكون بعد وقت البداية.')
        ->assertMissing('#stored');

    $page->fill('#end', '1:30 ص')
        ->keys('#end', 'Tab')
        ->click('نعم، في اليوم التالي')
        ->click('#save')
        ->assertSee('تم الحفظ.')
        ->assertSeeIn('#stored', '"end":"01:30"');
});

it('EN-01b the fields fit a 360 px phone', function () {
    $page = visit('/_demo/fields');

    $page->resize(360, 740)
        ->click('[data-dpick="event_date"]')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();
});
