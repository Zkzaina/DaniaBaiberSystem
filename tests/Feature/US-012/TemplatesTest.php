<?php

/*
 * US-012 · SET-05 قوالب الرسائل. Review changes: AC-1 and AC-4 test the one resolver every sender uses
 * (MessageTemplates::approved(), used by Messenger); the end-to-end checks move to US-090. AC-3 hides the switch for
 * N-30 and N-31. AC-5 tests the messages row, not MSG-01 (US-060). Team choice (24-12-2026): templates are seeded
 * «معتمد», and the log driver approves texts waiting for approval when «اختبار الاتصال» runs.
 */

use App\Contracts\WhatsApp;
use App\Enums\Role;
use App\Livewire\Settings\TechnicalSettingsPage;
use App\Livewire\Settings\TemplatesPage;
use App\Messaging\LogWhatsApp;
use App\Messaging\Messenger;
use App\Models\AuditLog;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Support\MessageTemplates;
use App\Support\Navigation;
use App\Support\Settings;
use App\Support\TemplateDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->wa = FakeWhatsApp::install();
    $this->manager = User::factory()->role(Role::AD)->create(['phone' => '962790000011']);
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

function tpl(string $code): MessageTemplate
{
    return MessageTemplate::where('code', $code)->firstOrFail();
}

function templatesPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->test(TemplatesPage::class)->call('clearSearchAndFilters');
}

/** The window of a template, open. */
function openTpl(string $code, ?User $as = null)
{
    return templatesPage($as)->call('openTemplate', tpl($code)->id);
}

test('US-012 one template per WhatsApp notice of FSD §8, approved and switched on, with the variables of its text', function () {
    expect(MessageTemplate::orderBy('code')->pluck('code')->all())->toBe(array_keys(TemplateDefaults::ALL))
        ->and(MessageTemplate::where('approval_status', '!=', MessageTemplate::APPROVED)->count())->toBe(0)
        ->and(MessageTemplate::where('is_active', false)->count())->toBe(0)
        ->and(tpl('N-31')->variables)->toBe(['{الرمز}'])
        ->and(tpl('N-01')->variables)->toContain('{اسم_العميل}', '{رقم_الحجز}', '{واتساب_الفرع}');

    templatesPage()->assertSee('قوالب الرسائل')->assertSee('تأكيد الحجز')->assertSee('رمز التحقق')
        ->assertSeeHtmlInOrder(['data-row="N-01"', 'data-row="N-02"', 'data-row="N-31"']);
});

test('US-012 AC-1 an edited approved text waits for approval while the approved text is still the one sent', function () use ($toast) {
    $old = tpl('N-01')->approved_body;
    $new = 'أهلاً {اسم_العميل}، حجزك {رقم_الحجز} مؤكد.';

    openTpl('N-01')->set('body', $new)->call('save')->assertDispatched('ask-template-text');
    expect(tpl('N-01')->body)->toBe($old);   // C-804 not answered yet

    openTpl('N-01')->set('body', $new)->call('save', true)->assertDispatched('dania-toast', $toast('S-805'));

    $t = tpl('N-01');
    expect($t->approval_status)->toBe(MessageTemplate::PENDING)->and($t->body)->toBe($new)->and($t->approved_body)->toBe($old)
        ->and(MessageTemplates::approved('N-01'))->toBe($old);

    templatesPage()->assertSee('بانتظار الاعتماد');
    openTpl('N-01')->assertSee('يُستخدم النص المعتمد السابق حتى يُعتمد الجديد.');

    // back to the approved text: «معتمد» again, S-001
    openTpl('N-01')->set('body', $old)->call('save', true)->assertDispatched('dania-toast', $toast('S-001'));
    expect(tpl('N-01')->approval_status)->toBe(MessageTemplate::APPROVED);
});

test('US-012 AC-1 the sender uses the approved text: N-31 edited and pending still sends the approved code text', function () {
    $user = User::factory()->role(Role::EM)->create(['phone' => '962790000022']);
    openTpl('N-31')->set('body', 'رمزك: {الرمز}')->call('save', true);

    app(Messenger::class)->toUser($user, 'N-31', ['الرمز' => '654321'], secret: ['الرمز']);
    expect($this->wa->sent[0]['text'])->toBe('رمز التحقق لنظام دانيا بيبرس: 654321. صالح 10 دقائق. لا تشاركه مع أحد.');

    // «اختبار الاتصال» with the log driver approves the waiting text (team choice)
    app()->forgetInstance(WhatsApp::class);
    app()->bind(WhatsApp::class, LogWhatsApp::class);
    $sa = User::factory()->role(Role::SA)->create();
    foreach (['wa_provider' => 'meta', 'wa_sender' => '962790000099', 'wa_account_id' => Crypt::encryptString('a'), 'wa_api_key' => Crypt::encryptString('b'), 'wa_phone_number_id' => Crypt::encryptString('c')] as $k => $v) {
        Settings::put($k, $v);
    }
    Livewire::actingAs($sa)->test(TechnicalSettingsPage::class)->call('testConnection');

    expect(tpl('N-31')->approval_status)->toBe(MessageTemplate::APPROVED)->and(MessageTemplates::approved('N-31'))->toBe('رمزك: {الرمز}');
});

test('US-012 AC-2 a variable that is not in the template list shows E-808 and nothing is saved', function () {
    openTpl('N-01')->set('body', 'أهلاً {اسم_العميل}، كودك {الرمز}')->call('save', true)
        ->assertHasErrors(['body'])->assertSee(msg('E-808', ['المتغير' => '{الرمز}']));

    expect(tpl('N-01')->body)->toBe(TemplateDefaults::ALL['N-01']['body']);

    openTpl('N-01')->set('body', '')->call('save', true)->assertHasErrors(['body'])->assertSee(msg('E-001'));
    openTpl('N-01')->set('body', str_repeat('ا', 1001))->call('save', true)->assertSee(msg('E-009', ['الحد' => 1000]));
});

test('US-012 AC-3 N-30 and N-31 have no on/off switch, in the window and in the list («دائماً»)', function () {
    openTpl('N-30')->assertDontSeeHtml('id="is_active"');
    openTpl('N-31')->assertDontSeeHtml('id="is_active"');
    openTpl('N-01')->assertSeeHtml('id="is_active"');

    templatesPage()->assertDontSeeHtml('data-tog="N-30"')->assertDontSeeHtml('data-tog="N-31"')
        ->assertSeeHtml('data-tog="N-01"')->assertSee('دائماً');

    templatesPage()->call('setActive', tpl('N-30')->id, false);
    expect(tpl('N-30')->is_active)->toBeTrue();   // refused on the server too
});

test('US-012 AC-4 a rejected or switched-off template gives no text: nothing is sent and nothing is logged', function () use ($toast) {
    $user = User::factory()->role(Role::EM)->create(['phone' => '962790000033']);

    tpl('N-27')->forceFill(['approval_status' => MessageTemplate::REJECTED])->save();
    expect(MessageTemplates::approved('N-27'))->toBeNull()
        ->and(app(Messenger::class)->toUser($user, 'N-27', ['الدور' => 'منسقة']))->toBeNull();

    templatesPage()->call('setActive', tpl('N-13')->id, false)->assertDispatched('dania-toast', $toast('S-001'));
    expect(MessageTemplates::approved('N-13'))->toBeNull()
        ->and(app(Messenger::class)->toUser($user, 'N-13', ['الاسم' => 'رنا']))->toBeNull()
        ->and($this->wa->sent)->toBe([])->and(Message::count())->toBe(0);

    templatesPage()->assertSee('مرفوض');
});

test('US-012 AC-5 «إرسال تجربة لرقمي» sends the approved text with sample data to my number and logs it', function () use ($toast) {
    openTpl('N-01')->call('sendTest')->assertDispatched('dania-toast', $toast('S-806'));

    expect($this->wa->sent)->toHaveCount(1)
        ->and($this->wa->sent[0]['phone'])->toBe('962790000011')
        ->and($this->wa->sent[0]['text'])->toStartWith('أهلاً ريم العزام، تم تأكيد حجزك لدى دانيا بيبرس. رقم الحجز: DB-2026-0101');

    $m = Message::sole();
    expect($m->template_code)->toBe('N-01')->and($m->recipient_type)->toBe('user')->and($m->recipient_id)->toBe($this->manager->id)
        ->and(AuditLog::where('entity_type', MessageTemplate::class)->where('action', 'test_send')->exists())->toBeTrue();
});

test('US-012 AC-5 E-809 for a template that is not approved, E-722 when the user has no number', function () use ($toast) {
    tpl('N-02')->forceFill(['approval_status' => MessageTemplate::PENDING])->save();
    openTpl('N-02')->assertSeeHtml('data-test disabled')->call('sendTest')->assertDispatched('dania-toast', $toast('E-809'));

    $noPhone = User::factory()->role(Role::SA)->create();
    $noPhone->phone = '';   // every account has a number; E-722 guards a missing one
    openTpl('N-01', $noPhone)->call('sendTest')->assertDispatched('dania-toast', $toast('E-722'));

    expect($this->wa->sent)->toBe([])->and(Message::count())->toBe(0);
});

test('US-012 AC-6 SET-05 is for SA and AD; EM and WH do not get it, in the menu or on the server', function () {
    $ids = fn (Role $r) => collect(Navigation::menu($r))->flatMap(fn ($g) => array_column($g[1], 0))->all();
    expect($ids(Role::AD))->toContain('SET-05')->and($ids(Role::SA))->toContain('SET-05')
        ->and($ids(Role::EM))->not->toContain('SET-05')->and($ids(Role::WH))->not->toContain('SET-05');

    $url = url(Navigation::SCREENS['SET-05'][1]);
    $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('قوالب الرسائل');
    $this->actingAs(User::factory()->role(Role::SA)->create())->get($url)->assertOk();
    foreach ([Role::EM, Role::WH] as $role) {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get($url)->assertForbidden();
        Livewire::actingAs($user)->test(TemplatesPage::class)->assertForbidden();
    }
});

test('US-012 «معاينة» shows sample data; «استعادة النص الأصلي» puts the §8 text back without saving', function () {
    $page = openTpl('N-31')->call('showPreview')->assertSeeHtml('data-preview')->assertSee('رمز التحقق لنظام دانيا بيبرس: 123456.');
    $page->assertSeeHtml('data-orig disabled');   // the text is the original

    $page->set('body', 'رمزك {الرمز}')->assertDontSeeHtml('data-orig disabled')
        ->call('restoreOriginal')->assertSet('body', TemplateDefaults::ALL['N-31']['body']);
    expect(tpl('N-31')->body)->toBe(TemplateDefaults::ALL['N-31']['body']);   // not saved
});

test('US-012 switching off asks C-805 in the page; on, off and text changes write audit lines', function () {
    templatesPage()->assertSeeHtml("code: 'C-805'");

    templatesPage()->call('setActive', tpl('N-05')->id, false);
    openTpl('N-05')->set('isActive', true)->call('save');
    openTpl('N-06')->set('body', 'تأجيل: '.implode(' ', tpl('N-06')->variables))->call('save', true);

    $fields = AuditLog::where('entity_type', MessageTemplate::class)->where('action', 'update')->get()
        ->flatMap(fn ($l) => $l->changes)->pluck('field')->all();
    expect(array_count_values($fields))->toMatchArray(['مفعّل' => 2, 'نص الرسالة' => 1])
        ->and(tpl('N-05')->is_active)->toBeTrue();
});

test('US-012 the list searches by name; E-905 when someone else saved the template after it was opened', function () use ($toast) {
    templatesPage()->set('search', 'رمز التحقق')->assertSeeHtml('data-row="N-31"')->assertDontSeeHtml('data-row="N-01"');

    $page = openTpl('N-04')->set('body', 'تم إلغاء تعيينك.');
    openTpl('N-04', User::factory()->role(Role::SA)->create())->set('isActive', false)->call('save');
    $page->call('save', true)->assertDispatched('dania-toast', $toast('E-905'));
    expect(tpl('N-04')->body)->toBe(TemplateDefaults::ALL['N-04']['body']);
});
