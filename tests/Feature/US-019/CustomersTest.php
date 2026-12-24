<?php

/*
 * US-019 · CUS-02 نموذج عميل and CMP-10 اختيار العميل, tested as components (review change: US-020 links
 * CUS-02 to CUS-01 and CUS-03, US-030 places the picker in the booking form).
 */

use App\Enums\CustomerSource;
use App\Enums\Role;
use App\Livewire\Customers\CustomerForm;
use App\Livewire\Customers\CustomerPicker;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->em = User::factory()->role(Role::EM)->create();
});

function customerForm(?int $id = null, bool $short = false, string $text = '', ?string $picker = null)
{
    return Livewire::actingAs(test()->em)->test(CustomerForm::class)
        ->call('openForm', $id, $short, $text, $picker);
}

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/* ---------- AC-1 ---------- */

it('US-019 AC-1 a number of «أم أحمد» shows E-301 with her name when the field is left, and on save nothing is saved', function () {
    $um = Customer::factory()->create(['name' => 'أم أحمد', 'phone' => '962791234567']);

    $form = customerForm()->set('name', 'سارة')->set('phone', '0791234567')->call('checkPhone')
        ->assertHasErrors(['phone'])->assertSee(msg('E-301', ['الاسم' => 'أم أحمد']))
        ->assertSet('duplicateId', $um->id)->assertSee('فتح ملفه')
        ->assertSeeHtml(e(route('cus03', $um->id)));

    $form->call('save')->assertHasErrors(['phone'])->assertSee(msg('E-301', ['الاسم' => 'أم أحمد']));
    expect(Customer::count())->toBe(1);
});

it('US-019 AC-1 the same number in another form (+962, 00962, spaces) is the same customer', function () {
    Customer::factory()->create(['name' => 'أم أحمد', 'phone' => '962791234567']);

    foreach (['+962791234567', '00962791234567', '079 123 4567', '791234567'] as $typed) {
        customerForm()->set('phone', $typed)->call('save')->assertHasErrors(['phone']);
    }
    expect(Customer::count())->toBe(1);
});

it('US-019 a number of a customer in the trash can be used again', function () {
    Customer::factory()->create(['name' => 'قديمة', 'phone' => '962791234567'])->delete();

    customerForm()->set('name', 'جديدة')->set('phone', '0791234567')->call('checkPhone')->assertHasNoErrors()
        ->call('save')->assertHasNoErrors();
    expect(Customer::where('phone', '962791234567')->value('name'))->toBe('جديدة');
});

it('US-019 editing a customer keeps her own number without E-301', function () {
    $c = Customer::factory()->create(['name' => 'ريم', 'phone' => '962791234567']);

    customerForm($c->id)->call('checkPhone')->assertHasNoErrors()->set('name', 'ريم علي')->call('save')->assertHasNoErrors();
    expect($c->fresh()->name)->toBe('ريم علي');
});

/* ---------- AC-2 ---------- */

it('US-019 AC-2 neither name nor phone: E-302 and nothing saved', function () {
    customerForm()->set('name', '   ')->call('save')->assertHasErrors(['name'])->assertSee(msg('E-302'));
    expect(Customer::count())->toBe(0);
});

it('US-019 A-60 a name alone or a number alone is enough', function () use ($toast) {
    customerForm()->set('name', 'أم خالد')->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-301'));
    customerForm()->set('phone', '0781112233')->call('save')->assertHasNoErrors();

    expect(Customer::orderBy('id')->get()->map(fn ($c) => [$c->name, $c->phone])->all())
        ->toBe([['أم خالد', null], [null, '962781112233']])
        ->and(Customer::whereNull('name')->first()->displayName())->toBe('بدون اسم');
});

/* ---------- AC-3 ---------- */

it('US-019 AC-3 +962791234567 is stored 962791234567 and shown 079 123 4567', function () {
    customerForm()->set('name', 'هبة')->set('phone', '+962791234567')->call('save')->assertHasNoErrors();

    $c = Customer::sole();
    expect($c->phone)->toBe('962791234567');
    customerForm($c->id)->assertSet('phone', '079 123 4567')->assertSet('whatsapp', '079 123 4567');
});

it('US-019 E-002 for a wrong phone or WhatsApp number', function () {
    customerForm()->set('name', 'هبة')->set('phone', '12345')->call('checkPhone')->assertHasErrors(['phone'])->assertSee(msg('E-002'));
    customerForm()->set('name', 'هبة')->set('phone', '12345')->call('save')->assertHasErrors(['phone']);
    customerForm()->set('name', 'هبة')->set('whatsapp', '12')->call('save')->assertHasErrors(['whatsapp']);
    expect(Customer::count())->toBe(0);
});

it('US-019 E-009 for texts longer than their limit', function () {
    customerForm()->set('name', str_repeat('ا', 101))->set('area', str_repeat('ب', 101))->set('notes', str_repeat('ج', 1001))
        ->call('save')
        ->assertHasErrors(['name', 'area', 'notes'])
        ->assertSee(msg('E-009', ['الحد' => 100]))->assertSee(msg('E-009', ['الحد' => 1000]));
});

/* ---------- AC-5 ---------- */

it('US-019 AC-5 an empty WhatsApp field takes the phone number', function () {
    customerForm()->set('name', 'هبة')->set('phone', '0791234567')->set('whatsapp', '')->call('save');

    expect(Customer::sole()->whatsapp)->toBe('962791234567');
});

it('US-019 AC-5 a different WhatsApp number is kept', function () {
    customerForm()->set('name', 'هبة')->set('phone', '0791234567')->set('whatsapp', '0777000111')->call('save');

    expect(Customer::sole()->whatsapp)->toBe('962777000111');
});

it('US-019 on edit WhatsApp follows a new phone until it is edited', function () {
    $same = Customer::factory()->create(['name' => 'أ', 'phone' => '962791234567', 'whatsapp' => '962791234567']);
    $own = Customer::factory()->create(['name' => 'ب', 'phone' => '962791234568', 'whatsapp' => '962777000111']);

    customerForm($same->id)->set('phone', '0781112233')->call('save')->assertHasNoErrors();
    customerForm($own->id)->set('phone', '0781112244')->call('save')->assertHasNoErrors();

    expect($same->fresh()->whatsapp)->toBe('962781112233')
        ->and($own->fresh()->whatsapp)->toBe('962777000111');
});

/* ---------- fields, audit, E-905, E-904 ---------- */

it('US-019 every field is saved; the source is one of the five FSD values', function () {
    customerForm()->set('name', 'رهف')->set('phone', '0791234567')->set('area', 'الحصن')->set('source', 'instagram')->set('notes', 'عروس حزيران')
        ->call('save')->assertHasNoErrors();

    $c = Customer::sole();
    expect([$c->area, $c->source, $c->notes])->toBe(['الحصن', CustomerSource::Instagram, 'عروس حزيران'])
        ->and(CustomerSource::options())->toBe(['instagram' => 'إنستغرام', 'whatsapp' => 'واتساب', 'visit' => 'زيارة', 'referral' => 'توصية', 'website' => 'الموقع']);

    customerForm()->set('name', 'س')->set('source', 'tiktok')->call('save')->assertHasErrors(['source']);
});

it('US-019 the longest texts allowed are saved whole (name and area 100, notes 1000)', function () {
    customerForm()->set('name', str_repeat('ا', 100))->set('area', str_repeat('ب', 100))->set('notes', str_repeat('ج', 1000))
        ->call('save')->assertHasNoErrors();

    $c = Customer::sole();
    expect([mb_strlen($c->name), mb_strlen($c->area), mb_strlen($c->notes)])->toBe([100, 100, 1000]);
});

it('US-019 «المنطقة» suggests the areas already saved', function () {
    Customer::factory()->create(['area' => 'الحصن']);
    Customer::factory()->create(['area' => 'إربد']);
    Customer::factory()->create(['area' => 'الحصن']);

    expect(customerForm()->instance()->areas())->toBe(['إربد', 'الحصن']);
    customerForm()->assertSeeHtml('<option value="الحصن">');
});

it('US-019 an audit line for the new customer and for each changed field', function () {
    customerForm()->set('name', 'رهف')->set('phone', '0791234567')->call('save');
    $c = Customer::sole();

    customerForm($c->id)->set('name', 'رهف الشرع')->set('source', 'visit')->set('whatsapp', '0777000111')->call('save');

    $lines = AuditLog::where('entity_type', Customer::class)->where('entity_id', $c->id)->orderBy('id')->get();
    expect($lines->pluck('action')->all())->toBe(['create', 'update'])
        ->and($lines[1]->changes)->toEqual([
            ['field' => 'الاسم', 'from' => 'رهف', 'to' => 'رهف الشرع'],
            ['field' => 'رقم واتساب', 'from' => '079 123 4567', 'to' => '077 700 0111'],
            ['field' => 'مصدر العميل', 'from' => '—', 'to' => 'زيارة'],
        ]);
});

it('US-019 E-905 when someone else saved the customer after it was opened; the inputs stay', function () use ($toast) {
    $c = Customer::factory()->create(['name' => 'رهف']);
    $form = customerForm($c->id)->set('name', 'رهف أ');

    $c->update(['name' => 'رهف ب']);
    $form->call('save')->assertDispatched('dania-toast', $toast('E-905'))->assertSet('open', true)->assertSet('name', 'رهف أ');
    expect($c->fresh()->name)->toBe('رهف ب');
});

it('US-019 E-904 when the customer was deleted', function () use ($toast) {
    $c = Customer::factory()->create();
    $c->delete();

    customerForm($c->id)->assertDispatched('dania-toast', $toast('E-904'))->assertSet('open', false);
});

it('US-019 «إلغاء» closes without saving', function () {
    customerForm()->set('name', 'هبة')->call('closeForm')->assertSet('open', false);
    expect(Customer::count())->toBe(0);
});

/* ---------- short mode and the picker (CMP-10) ---------- */

it('US-019 the short mode shows the name and phone only, filled from the search text', function () {
    customerForm(null, true, 'أم سليم')->assertSet('name', 'أم سليم')->assertSet('phone', '')
        ->assertSee('الاسم')->assertDontSee('رقم واتساب')->assertDontSee('مصدر العميل')->assertDontSee('ملاحظات');
    customerForm(null, true, '0791234567')->assertSet('phone', '0791234567')->assertSet('name', '');
});

it('US-019 a customer saved from the picker comes back chosen', function () {
    $picker = Livewire::actingAs($this->em)->test(CustomerPicker::class)->set('q', 'أم سليم')->call('newCustomer')
        ->assertDispatched('open-customer-form', fn ($e, $p) => $p['short'] === true && $p['text'] === 'أم سليم');
    $id = $picker->id();

    customerForm(null, true, 'أم سليم', $id)->set('phone', '0791234567')->call('save')
        ->assertDispatched('customer-saved', fn ($e, $p) => $p['picker'] === $id);

    $c = Customer::sole();
    expect($c->whatsapp)->toBe('962791234567');
    $picker->call('saved', $c->id, $id)->assertSet('customerId', $c->id)->assertSee('أم سليم');
    $picker->call('saved', 999, 'another-picker')->assertSet('customerId', $c->id);
});

it('US-019 CMP-10 a number of another customer typed in the short mode offers to choose her (C-301)', function () {
    $um = Customer::factory()->create(['name' => 'أم أحمد', 'phone' => '962791234567']);

    customerForm(null, true, '', 'p1')->set('phone', '0791234567')->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('customer-exists', fn ($e, $p) => $p['id'] === $um->id && $p['name'] === 'أم أحمد' && $p['picker'] === 'p1')
        ->assertNotDispatched('customer-saved');
    expect(Customer::count())->toBe(1);
});

it('US-019 AC-4 typing a number that already exists offers that customer', function () {
    $um = Customer::factory()->create(['name' => 'أم أحمد', 'phone' => '962791234567']);
    Booking::factory()->count(2)->create(['customer_id' => $um->id]);
    Customer::factory()->create(['name' => 'سلمى', 'phone' => '962781111111']);

    $picker = Livewire::actingAs($this->em)->test(CustomerPicker::class)->set('q', '0791234567');
    expect($picker->instance()->results()->pluck('id')->all())->toBe([$um->id]);
    $picker->assertSee('أم أحمد')->assertSee('2 حجوزات')->assertSee('079 123 4567')
        ->call('choose', $um->id)->assertSet('customerId', $um->id)->assertSee('تغيير');
});

it('US-019 CMP-10 search starts at 2 characters, folds Arabic, and shows at most 10', function () {
    Customer::factory()->count(12)->sequence(fn ($s) => ['name' => 'فاطمة '.$s->index])->create();

    $picker = Livewire::actingAs($this->em)->test(CustomerPicker::class);
    expect($picker->set('q', 'ف')->instance()->results())->toHaveCount(0)
        ->and($picker->set('q', 'فاطمه')->instance()->results())->toHaveCount(10);
    $picker->assertSee('+ عميل جديد')->assertSee('بدون عميل');
});

it('US-019 CMP-10 «بدون عميل» empties the field; a deleted customer shows E-904', function () use ($toast) {
    $c = Customer::factory()->create(['name' => 'هبة']);
    $picker = Livewire::actingAs($this->em)->test(CustomerPicker::class)->call('choose', $c->id)->assertSet('customerId', $c->id);

    $picker->call('clear')->assertSet('customerId', null);
    $c->delete();
    $picker->call('choose', $c->id)->assertDispatched('dania-toast', $toast('E-904'))->assertSet('customerId', null);
});

it('US-019 CMP-10 a chosen customer without a number shows the warning', function () {
    $c = Customer::factory()->withoutPhone()->create(['name' => 'أم سليم']);

    Livewire::actingAs($this->em)->test(CustomerPicker::class)->call('choose', $c->id)
        ->assertSee('بدون رقم هاتف لن تصل العميل رسائل ولا رابط تقييم.');
});

/* ---------- permissions ---------- */

it('US-019 SA, AD and EM may add customers', function (Role $role) {
    Livewire::actingAs(User::factory()->role($role)->create())->test(CustomerForm::class)
        ->call('openForm')->set('name', 'هبة')->call('save')->assertHasNoErrors();
    expect(Customer::count())->toBe(1);
})->with([Role::SA, Role::AD, Role::EM]);

it('US-019 WH is refused on the server for CUS-02 and the CMP-10 search (BR-004)', function () {
    $wh = User::factory()->role(Role::WH)->create();

    Livewire::actingAs($wh)->test(CustomerForm::class)->assertForbidden();
    Livewire::actingAs($wh)->test(CustomerPicker::class)->assertForbidden();
});
