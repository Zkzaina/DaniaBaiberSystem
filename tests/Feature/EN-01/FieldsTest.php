<?php

/*
 * EN-01b: amount (CMP-07), phone (CMP-08), date and time (CMP-09) on the server.
 * AC-2 and AC-3 are also checked in the browser (tests/Browser/EN-01/FieldsTest.php).
 */

use App\Casts\Fils;
use App\Rules\Amount;
use App\Rules\DateField;
use App\Rules\PhoneNumber;
use App\Rules\TimeField;
use App\Support\AmmanTime;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;

/* ---------- CMP-07 amount ---------- */

it('EN-01 AC-2 the amount 1500.5 is stored as 1500500 fils and shown as 1,500.500 د.أ', function () {
    expect(Money::parse('1500.5'))->toBe(1_500_500)
        ->and(Money::format(1_500_500))->toBe('1,500.500 د.أ')
        ->and(money(Money::parse('1500.5')))->toBe('1,500.500 د.أ');
});

it('EN-01b amounts show three decimals only when there are fils (FSD §7.3)', function (int $fils, string $shown) {
    expect(Money::format($fils))->toBe($shown);
})->with([
    [150_000, '150 د.أ'],
    [12_500, '12.500 د.أ'],
    [1_250_500, '1,250.500 د.أ'],
    [5, '0.005 د.أ'],
    [0, '0 د.أ'],
    [1_234_567_890, '1,234,567.890 د.أ'],
    [-2_500, '−2.500 د.أ'],
]);

it('EN-01b an amount field reads what the user may type', function (string $typed, ?int $fils) {
    expect(Money::parse($typed))->toBe($fils);
})->with([
    ['1500', 1_500_000],
    ['1,500.500', 1_500_500],
    [' 0.25 ', 250],
    ['١٥٠٠٫٥', 1_500_500],
    ['0', 0],
    ['1500.5005', null],
    ['-5', null],
    ['12a', null],
    ['', null],
    ['.5', null],
]);

it('EN-01b the amount goes back into its field for editing without trailing zeros', function () {
    expect(Money::forInput(1_500_500))->toBe('1500.5')
        ->and(Money::forInput(150_000))->toBe('150')
        ->and(Money::forInput(5))->toBe('0.005')
        ->and(Money::forInput(null))->toBe('');
});

it('EN-01b payment fields refuse zero with E-003 and price fields accept it, else E-004', function () {
    $check = fn ($value, $rule) => Validator::make(['a' => $value], ['a' => [$rule]])->errors()->first('a');

    expect($check('0', Amount::positive()))->toBe('أدخل مبلغاً صحيحاً أكبر من صفر بثلاث خانات عشرية كحد أقصى.')
        ->and($check('0', Amount::zeroOrMore()))->toBe('')
        ->and($check('1.2345', Amount::zeroOrMore()))->toBe('أدخل مبلغاً صحيحاً (صفر أو أكثر) بثلاث خانات عشرية كحد أقصى.')
        ->and($check('10.5', Amount::positive()))->toBe('');
});

it('EN-01b the Fils cast stores whole fils and refuses floats', function () {
    $model = new class extends Model
    {
        protected function casts(): array
        {
            return ['price_fils' => Fils::class];
        }
    };

    $model->price_fils = '1500.5';
    expect($model->getAttributes()['price_fils'])->toBe(1_500_500)
        ->and($model->price_fils)->toBe(1_500_500);

    $model->price_fils = 250;
    expect($model->price_fils)->toBe(250);

    expect(fn () => $model->price_fils = 1.5)->toThrow(InvalidArgumentException::class);
    expect(fn () => $model->price_fils = 'abc')->toThrow(InvalidArgumentException::class);
});

/* ---------- CMP-08 phone ---------- */

it('EN-01 AC-3 every accepted way of typing a Jordanian mobile gives the same number', function (string $typed) {
    expect(Phone::parse($typed))->toBe('962791234567')
        ->and(Phone::format(Phone::parse($typed)))->toBe('079 123 4567');
})->with(['0791234567', '791234567', '+962791234567', '00962791234567', '079 123 4567', '079-123-4567', '٠٧٩١٢٣٤٥٦٧']);

it('EN-01 AC-3 an international number with + (8 to 15 digits) is accepted', function () {
    expect(Phone::parse('+447911123456'))->toBe('447911123456')
        ->and(Phone::format('447911123456'))->toBe('+447911123456')
        ->and(Phone::parse('+12345678'))->toBe('12345678')
        ->and(Phone::parse('+1234567'))->toBeNull()
        ->and(Phone::parse('+1234567890123456'))->toBeNull();
});

it('EN-01 AC-3 a wrong number shows E-002', function (string $typed) {
    expect(Phone::parse($typed))->toBeNull()
        ->and(Validator::make(['p' => $typed], ['p' => [new PhoneNumber]])->errors()->first('p'))
        ->toBe('رقم الهاتف غير صحيح. أدخل رقماً أردنياً مثل 0791234567 أو رقماً دولياً يبدأ بـ +.');
})->with(['0691234567', '079123456', '07912345678', '962791234567', 'abc']);

it('EN-01b a shown number has «اتصال» and «واتساب» next to it', function () {
    $html = Blade::render('<x-phone-links number="962791234567" />');

    expect($html)->toContain('079 123 4567')
        ->toContain('href="tel:+962791234567"')
        ->toContain('href="https://wa.me/962791234567"')
        ->toContain('اتصال')
        ->toContain('واتساب');
});

/* ---------- CMP-09 date and time ---------- */

it('EN-01b dates are read and shown as dd/mm/yyyy in Amman time', function () {
    $d = AmmanTime::parseDate('26/12/2026');

    expect($d->toDateString())->toBe('2026-12-26')
        ->and($d->timezoneName)->toBe('Asia/Amman')
        ->and(AmmanTime::date($d))->toBe('26/12/2026')
        ->and(AmmanTime::dayLabel($d))->toBe('السبت 26/12/2026')
        ->and(AmmanTime::monthTitle($d))->toBe('كانون الأول 2026')
        ->and(AmmanTime::parseDate('1/2/2027')->toDateString())->toBe('2027-02-01');
});

it('EN-01b a date that does not exist shows E-005', function (string $typed) {
    expect(AmmanTime::parseDate($typed))->toBeNull()
        ->and(Validator::make(['d' => $typed], ['d' => [new DateField]])->errors()->first('d'))->toBe('التاريخ غير صحيح.');
})->with(['31/02/2027', '2026-12-26', '32/01/2027', '26/13/2026', 'غداً']);

it('EN-01b the calendar uses the month names of Jordan and starts the week on Saturday', function () {
    expect(AmmanTime::MONTHS[0])->toBe('كانون الثاني')
        ->and(AmmanTime::MONTHS[11])->toBe('كانون الأول')
        ->and(AmmanTime::WEEK[0])->toBe('السبت')
        ->and(AmmanTime::WEEK[6])->toBe('الجمعة');
});

it('EN-01b times are 12-hour (ص/م) and may be typed directly', function (string $typed, string $stored, string $shown) {
    expect(AmmanTime::parseTime($typed))->toBe($stored)
        ->and(AmmanTime::time($stored))->toBe($shown);
})->with([
    ['7:30 م', '19:30', '7:30 م'],
    ['7 م', '19:00', '7:00 م'],
    ['7:30م', '19:30', '7:30 م'],
    ['19:30', '19:30', '7:30 م'],
    ['12:00 ص', '00:00', '12:00 ص'],
    ['12:15 م', '12:15', '12:15 م'],
    ['9:05 ص', '09:05', '9:05 ص'],
]);

it('EN-01b a wrong time shows E-006', function (string $typed) {
    expect(AmmanTime::parseTime($typed))->toBeNull()
        ->and(Validator::make(['t' => $typed], ['t' => [new TimeField]])->errors()->first('t'))->toBe('الوقت غير صحيح.');
})->with(['13:00 م', '24:00', '7:60 م', 'سبعة']);

it('EN-01b the time list goes in 15-minute steps over the whole day', function () {
    $steps = AmmanTime::timeSteps();

    expect($steps)->toHaveCount(96)
        ->and($steps[0])->toBe('12:00 ص')
        ->and($steps[1])->toBe('12:15 ص')
        ->and($steps[95])->toBe('11:45 م');
});

it('EN-01b an end time not after the start asks C-004, and without «نعم» it is E-007', function () {
    expect(AmmanTime::asksNextDay('19:00', '23:00'))->toBeFalse()
        ->and(AmmanTime::asksNextDay('19:00', '01:00'))->toBeTrue()
        ->and(AmmanTime::checkEnd('19:00', '23:00'))->toBeNull()
        ->and(AmmanTime::checkEnd('19:00', '01:00'))->toBe('E-007')
        ->and(AmmanTime::checkEnd('19:00', '01:00', endsNextDay: true))->toBeNull()
        ->and(AmmanTime::checkEnd('19:00', '19:00'))->toBe('E-007')
        ->and(msg('C-004'))->toBe('هل تنتهي المناسبة بعد منتصف الليل؟')
        ->and(msg('E-007'))->toBe('وقت النهاية يجب أن يكون بعد وقت البداية.');
});

it('EN-01b the field components render with their label, error box and keypad', function () {
    view()->share('errors', new ViewErrorBag); // as the 'web' middleware does on a real page

    $html = Blade::render(<<<'BLADE'
        <x-amount name="price" label="السعر" required zero />
        <x-phone name="phone" label="رقم الهاتف" />
        <x-date name="d" label="التاريخ" />
        <x-time name="t" label="الوقت" />
    BLADE);

    expect($html)->toContain('for="price"')
        ->toContain('inputmode="decimal"')
        ->toContain('data-amount="zero"')
        ->toContain('د.أ')
        ->toContain('id="price-error"')
        ->toContain('inputmode="tel"')
        ->toContain('placeholder="dd/mm/yyyy"')
        ->toContain('data-dpick="d"')
        ->toContain('<option value="7:30 م">');
});
