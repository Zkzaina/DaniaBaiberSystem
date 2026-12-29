<?php

/*
 * US-090 · Send WhatsApp messages through the provider (Meta's Cloud API) with retries and logging.
 * Meta is Http::fake() here: no call leaves the machine. The tries run through the real database queue and
 * $this->travel(), as the review asks. «أُرسلت» means «accepted by Meta»: delivery receipts are out of scope.
 */

use App\Enums\Role;
use App\Jobs\SyncMetaTemplates;
use App\Livewire\Messages\MessagesPage;
use App\Livewire\Settings\TechnicalSettingsPage;
use App\Livewire\Settings\TemplatesPage;
use App\Messaging\Messenger;
use App\Messaging\MetaTemplates;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Notification;
use App\Models\User;
use App\Support\MessageTemplates;
use App\Support\Refusal;
use App\Support\Settings;
use App\Support\TemplateDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.whatsapp.driver' => 'meta', 'queue.default' => 'database']);
    Settings::forget();
    foreach (['wa_provider' => 'meta', 'wa_sender' => '962790000099', 'wa_halted' => '0', 'wa_account_id' => Crypt::encryptString('WABA'),
        'wa_api_key' => Crypt::encryptString('secret-token'), 'wa_phone_number_id' => Crypt::encryptString('PHONE')] as $k => $v) {
        Settings::put($k, $v);
    }
    $this->ad = User::factory()->role(Role::AD)->create(['phone' => '962790000011']);
    $this->em = User::factory()->role(Role::EM)->create(['phone' => '962790000022']);
    $this->sa = User::factory()->role(Role::SA)->create();
    Http::preventStrayRequests();
});

afterEach(fn () => Settings::forget());

const META_SENT = ['messages' => [['id' => 'wamid.1', 'message_status' => 'accepted']]];

function metaError(int $code, string $text = 'refused')
{
    return Http::response(['error' => ['code' => $code, 'message' => $text]], 400);
}

/** Meta holding these templates; every new one is answered with $status. */
function metaHolds(array $rows = [], string $status = 'PENDING'): void
{
    Http::fake(function (Request $r) use ($rows, $status) {
        return match (true) {
            str_contains($r->url(), '/phone_numbers') => Http::response(['data' => [['id' => 'PHONE', 'display_phone_number' => '+962 7 9000 0099', 'verified_name' => 'Dania']]]),
            $r->method() === 'POST' => Http::response(['id' => '9', 'status' => $status]),
            default => Http::response(['data' => $rows]),
        };
    });
}

/** The rows Meta would list when every text of SET-05 is there with one status. */
function metaRows(string $status = 'APPROVED'): array
{
    return MessageTemplate::all()->flatMap(fn ($t) => array_keys(MetaTemplates::plan($t->code, $t->body)))
        ->map(fn ($n) => ['id' => 'id-'.$n, 'name' => $n, 'status' => $status, 'language' => 'ar'])->all();
}

function row(string $code): MessageTemplate
{
    return MessageTemplate::where('code', $code)->firstOrFail();
}

function work(): void
{
    Artisan::call('queue:work', ['--once' => true, '--sleep' => 0]);
}

function n04(?string $phone = '962791234567'): ?Message
{
    return app(Messenger::class)->toRecipient('freelancer', 7, $phone, 'N-04', ['الاسم' => 'رنا', 'التاريخ' => '10/01/2027', 'الوقت' => '7:00 م']);
}

test('US-090 AC-1 an event queues one message, sends its approved template and logs the exact text «أُرسلت»', function () {
    Http::fake(['*' => Http::response(META_SENT)]);

    $m = n04();
    expect($m->status)->toBe(Message::QUEUED)->and(DB::table('jobs')->count())->toBe(1);
    Http::assertNothingSent();

    work();
    $m->refresh();
    expect($m->status)->toBe(Message::SENT)->and($m->provider_message_id)->toBe('wamid.1')->and($m->attempts)->toBe(1)
        ->and($m->sent_at)->not->toBeNull()
        ->and($m->body)->toBe('مرحباً رنا، تم إلغاء تعيينك في مناسبة يوم 10/01/2027 الساعة 7:00 م. شكراً لتفهمك.');

    Http::assertSentCount(1);
    Http::assertSent(function (Request $r) {
        $plan = MetaTemplates::plan('N-04', row('N-04')->approved_body);

        return $r->url() === 'https://graph.facebook.com/v27.0/PHONE/messages' && $r->hasHeader('Authorization', 'Bearer secret-token')
            && $r['to'] === '962791234567' && $r['type'] === 'template'
            && $r['template']['name'] === array_key_first($plan) && $r['template']['language'] === ['code' => 'ar']
            && array_column($r['template']['components'][0]['parameters'], 'text') === ['رنا', '10/01/2027', '7:00 م'];
    });
});

test('US-090 AC-2 three failed tries within 15 minutes: «فشلت», the reason, and N-22 to the managers', function () {
    Http::fake(['*' => metaError(131026)]);
    $start = now();
    $m = n04();

    work();
    expect($m->fresh()->status)->toBe(Message::QUEUED)->and($m->fresh()->attempts)->toBe(1);
    work();
    expect($m->fresh()->attempts)->toBe(1);   // not before its time

    $this->travelTo($start->copy()->addMinutes(5)->addSeconds(2));
    work();
    expect($m->fresh()->attempts)->toBe(2)->and(Notification::where('code', 'N-22')->count())->toBe(0);

    $this->travelTo($start->copy()->addMinutes(11));
    work();
    $m->refresh();
    expect($m->status)->toBe(Message::FAILED)->and($m->attempts)->toBe(3)
        ->and($m->failure_reason)->toBe('الرقم غير مسجّل في واتساب أو لا يستقبل الرسالة (131026)')
        ->and(DB::table('jobs')->count())->toBe(0);
    $n = Notification::where('code', 'N-22')->get();
    expect($n->pluck('user_id')->all())->toBe([$this->ad->id])->and($n[0]->link)->toBe(route('msg01', ['message' => $m->id]));
});

test('US-090 AC-2 no answer from Meta counts as a failed try, and a later try can succeed', function () {
    Http::fakeSequence()->pushFailedConnection()->push(META_SENT);
    $m = n04();
    work();
    expect($m->fresh()->status)->toBe(Message::QUEUED);
    $this->travel(6)->minutes();
    work();
    expect($m->fresh()->status)->toBe(Message::SENT)->and($m->fresh()->attempts)->toBe(2);
});

test('US-090 AC-3 a recipient with no number: a final line with the text, and no call', function () {
    Http::fake();
    $m = n04(null);
    expect($m->status)->toBe(Message::NO_NUMBER)->and($m->body)->toContain('مرحباً رنا')->and(DB::table('jobs')->count())->toBe(0);
    Http::assertNothingSent();
});

test('US-090 AC-4 a template switched off, rejected or never approved sends nothing and logs nothing', function () {
    row('N-04')->forceFill(['is_active' => false])->save();
    expect(n04())->toBeNull();
    row('N-04')->forceFill(['is_active' => true, 'approval_status' => MessageTemplate::REJECTED])->save();
    expect(n04())->toBeNull();
    row('N-04')->forceFill(['approval_status' => MessageTemplate::PENDING, 'approved_body' => ''])->save();
    expect(n04())->toBeNull()->and(Message::count())->toBe(0)->and(DB::table('jobs')->count())->toBe(0);
});

test('US-090 AC-5 a new text waits for Meta while the last approved one is sent; its approval switches to it', function () {
    $old = row('N-04')->approved_body;
    $new = 'مرحباً {الاسم}، أُلغي تعيينك يوم {التاريخ}. شكراً.';
    metaHolds($held = metaRows());
    Livewire::actingAs($this->ad)->test(TemplatesPage::class)->call('openTemplate', row('N-04')->id)->set('body', $new)->call('save', true);
    work();   // the new text goes to Meta

    $name = array_key_first(MetaTemplates::plan('N-04', $new));
    Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['name'] === $name && $r['category'] === 'UTILITY'
        && $r['components'][0]['text'] === 'مرحباً {{1}}، أُلغي تعيينك يوم {{2}}. شكراً.'
        && count($r['components'][0]['example']['body_text'][0]) === 2);
    expect(row('N-04')->approval_status)->toBe(MessageTemplate::PENDING)->and(row('N-04')->approved_body)->toBe($old)
        ->and(n04()->provider_template['name'])->toBe(array_key_first(MetaTemplates::plan('N-04', $old)));

    MetaTemplates::refresh(collect([...$held, ['name' => $name, 'status' => 'APPROVED']])->keyBy('name')->all());
    expect(row('N-04')->approved_body)->toBe($new)->and(n04()->body)->toBe('مرحباً رنا، أُلغي تعيينك يوم 10/01/2027. شكراً.');
});

test('US-090 «اختبار الاتصال» stops the texts Meta does not know, sends them for approval, and reads the approvals', function () {
    metaHolds();
    Livewire::actingAs($this->sa)->test(TechnicalSettingsPage::class)->call('testConnection')
        ->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-809'));
    expect(MessageTemplate::where('approval_status', MessageTemplate::PENDING)->where('approved_body', '')->count())->toBe(count(TemplateDefaults::ALL))
        ->and(n04())->toBeNull();

    work();
    $posts = Http::recorded(fn (Request $r) => $r->method() === 'POST')->map(fn ($p) => $p[0]['name'])->values()->all();
    expect($posts)->toEqualCanonicalizing(array_column(metaRows(), 'name'));

    MetaTemplates::refresh(collect(metaRows())->keyBy('name')->all());
    expect(MessageTemplate::where('approval_status', '!=', MessageTemplate::APPROVED)->count())->toBe(0)->and(n04())->not->toBeNull();
});

test('US-090 every text of SET-05 follows the rules of a Meta template', function () {
    foreach (MessageTemplate::where('code', '!=', 'N-31')->get() as $t) {
        foreach (MetaTemplates::plan($t->code, $t->body) as $name => $p) {
            $text = $p['components'][0]['text'];
            expect($name)->toMatch('/^[a-z0-9_]+$/')
                ->and($text)->not->toMatch('/^\{\{|\}\}$|\}\} *\{\{|«|»|(?<!\{)\{(?!\{)/u')   // no value first, last or beside another; one text only
                ->and(mb_strlen($text))->toBeLessThanOrEqual(1024);
            preg_match_all('/\{\{(\d+)\}\}/', $text, $m);
            expect($p['components'][0]['example']['body_text'][0])->toHaveCount(count($m[1]))->each->not->toBe('');
        }
    }
});

test('US-090 an empty «لون اللباس» takes its sentence with it, and an empty value is never sent', function () {
    $vars = ['الاسم' => 'رنا', 'الدور' => 'طبالة', 'اليوم' => 'الأحد', 'التاريخ' => '10/01/2027', 'الوقت' => '7:00 م', 'المكان' => 'قاعة',
        'رابط_الخريطة' => '', 'المبلغ' => '25', 'اسم_الموظفة' => 'ليلى', 'رقم_الموظفة' => '079 000 0022'];
    $send = fn (string $colour) => app(Messenger::class)->toRecipient('freelancer', 7, '962791234567', 'N-02', [...$vars, 'اللون' => $colour]);

    $with = $send('عنابي');
    $without = $send('');
    expect($with->body)->toBe('مرحباً رنا، تم تعيينك (طبالة) في مناسبة يوم الأحد 10/01/2027 الساعة 7:00 م في قاعة. لون اللباس: عنابي. الأجر: 25 د.أ. للتأكيد تواصل مع ليلى 079 000 0022.')
        ->and($without->body)->toBe(str_replace(' لون اللباس: عنابي.', '', $with->body))
        ->and(array_keys(MetaTemplates::plan('N-02', row('N-02')->body)))->toBe([$with->provider_template['name'], $without->provider_template['name']]);

    $n09 = fn (array $c) => MetaTemplates::message('N-09', null, row('N-09')->approved_body, ['الوقت' => '7:00 م', 'المكان' => 'قاعة', 'رابط_الخريطة' => '', 'الدور' => 'طبالة', ...$c]);
    expect($n09(['اللون' => 'عنابي.'])['text'])->toEndWith('دورك: طبالة. لون اللباس: عنابي.')
        ->and($n09([])['text'])->toEndWith('دورك: طبالة.')
        ->and($n09(['المكان' => ''])['params'])->toContain('—');
});

test('US-090 N-05 and N-06 have a template for each of their texts, and an edit in SET-05 reaches them', function () {
    expect(MessageTemplates::texts('N-05', TemplateDefaults::ALL['N-05']['body']))->toBe(['N-05' => trans('notifications.N-05'), 'N-05-team' => trans('notifications.N-05-team')])
        ->and(MessageTemplates::texts('N-06', TemplateDefaults::ALL['N-06']['body']))->toBe(['N-06-date' => trans('notifications.N-06-date'), 'N-06-none' => trans('notifications.N-06-none')])
        ->and(MessageTemplates::approved('N-11'))->toBe(trans('notifications.N-11'))
        ->and(MessageTemplates::approved('N-27'))->toBe(trans('notifications.N-27'));

    row('N-06')->forceFill(['approved_body' => 'صار الموعد {التاريخ_الجديد}.» أو بدون موعد: «تأجلت مناسبة {التاريخ_السابق}.'])->save();
    expect(MessageTemplates::approved('N-06', 'N-06-none'))->toBe('تأجلت مناسبة {التاريخ_السابق}.');
});

test('US-090 the code (N-31) goes in Meta\'s «authentication» template; the log and the queue never show a secret', function () {
    Http::fake(['*' => Http::response(META_SENT)]);
    app(Messenger::class)->toUser($this->em, 'N-31', ['الرمز' => '654321'], secret: ['الرمز']);
    app(Messenger::class)->toUser($this->em, 'N-30', ['الاسم' => 'ليلى', 'رابط_النظام' => 'https://x.test', 'الرقم' => '079', 'كلمة_المرور' => 'Pass8765'], secret: ['كلمة_المرور']);

    expect(DB::table('jobs')->pluck('payload')->implode(' '))->not->toContain('654321')->not->toContain('Pass8765')
        ->and(json_encode(Message::all(), JSON_UNESCAPED_UNICODE))->not->toContain('654321')->not->toContain('Pass8765');
    work();
    work();

    Http::assertSent(fn (Request $r) => $r['template']['name'] === 'dania_n_31_code' && $r['template']['components'] === [
        ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => '654321']]],
        ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => '654321']]],
    ]);
    Http::assertSent(fn (Request $r) => str_contains(json_encode($r->data()), 'Pass8765'));
});

test('US-090 «إعادة الإرسال» puts the same template back in the queue; a masked message is refused', function () {
    Http::fakeSequence()->push(['error' => ['code' => 190, 'message' => 'x']], 401)->whenEmpty(Http::response(META_SENT));
    $m = n04();
    $m->forceFill(['status' => Message::FAILED, 'failure_reason' => 'x', 'attempts' => 3])->save();
    DB::table('jobs')->delete();

    Livewire::actingAs($this->ad)->test(MessagesPage::class)->call('resendOne', $m->id)
        ->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-721'))->assertSee('قيد الإرسال');
    expect($m->fresh()->status)->toBe(Message::QUEUED);
    work();
    $this->travel(6)->minutes();
    work();
    expect($m->fresh()->status)->toBe(Message::SENT)->and($m->fresh()->attempts)->toBe(5);

    $code = Message::create(['template_code' => 'N-31', 'recipient_type' => 'user', 'recipient_id' => $this->em->id, 'phone' => $this->em->phone, 'body' => 'x', 'status' => Message::FAILED]);
    expect(fn () => app(Messenger::class)->resend($code))->toThrow(Refusal::class);
});

test('US-090 MSG-01 «أُرسلت» lists the messages of both drivers', function () {
    foreach ([Message::SENT, Message::LOGGED, Message::QUEUED] as $i => $status) {
        Message::create(['template_code' => 'N-04', 'recipient_type' => 'freelancer', 'phone' => '96279000003'.$i, 'body' => 'x', 'status' => $status]);
    }
    $rows = fn (string $s) => Livewire::actingAs($this->ad)->test(MessagesPage::class)->set('draft.status', $s)->call('applyFilters')->instance()->listRows->total();
    expect($rows(Message::SENT))->toBe(2)->and($rows(Message::QUEUED))->toBe(1);
});

test('US-090 «إرسال تجربة لرقمي» sends the template with sample data at once; a refusal shows E-122', function () {
    Http::fakeSequence()->push(META_SENT)->push(['error' => ['code' => 132001, 'message' => 'x']], 404);
    $page = Livewire::actingAs($this->ad)->test(TemplatesPage::class)->call('openTemplate', row('N-01')->id);
    $page->call('sendTest')->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-806'));
    expect(Message::sole()->status)->toBe(Message::SENT)->and(Message::sole()->body)->toContain('ريم العزام');
    $page->call('sendTest')->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-122'));
});

test('US-090 «اختبار الاتصال» says in Arabic what is wrong, and never shows the token', function () {
    $try = fn () => Livewire::actingAs($this->sa)->test(TechnicalSettingsPage::class)->call('testConnection');
    $said = fn (string $why) => fn ($e, $p) => $p['text'] === msg('E-814', ['السبب' => $why]);

    Http::fake(['*' => metaError(190, 'bad secret-token')]);
    $try()->assertDispatched('dania-toast', $said('رمز الوصول غير صالح أو انتهت صلاحيته'))->assertDontSee('secret-token');

    foreach ([['OTHER', '962790000099', 'Dania', 'معرّف رقم الهاتف غير تابع لحساب واتساب المدخل'], ['PHONE', '15550001111', 'Dania', 'رقم الإرسال لا يطابق الرقم المسجّل لدى Meta']] as [$id, $phone, $name, $why]) {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['data' => [['id' => $id, 'display_phone_number' => $phone, 'verified_name' => $name]]])]);
        $try()->assertDispatched('dania-toast', $said($why));
    }

    // Meta's free test number is American: any sender is accepted with it
    Http::swap(new Factory);
    Http::fake(['*phone_numbers*' => Http::response(['data' => [['id' => 'PHONE', 'display_phone_number' => '15550001111', 'verified_name' => 'Test Number']]]), '*' => Http::response(['data' => []])]);
    $try()->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-809'));
});

test('US-090 a text Meta refuses shows «مرفوض», and the others go on; the hourly run does not send it again', function () {
    Http::fake(fn (Request $r) => $r->method() === 'GET' ? Http::response(['data' => []])
        : (str_starts_with($r['name'], 'dania_n_01_') ? metaError(100, 'too many variables') : Http::response(['id' => '1', 'status' => 'APPROVED'])));

    $this->artisan('whatsapp:templates')->expectsOutputToContain('too many variables')->assertSuccessful();
    expect(row('N-01')->approval_status)->toBe(MessageTemplate::REJECTED)->and(row('N-04')->approval_status)->toBe(MessageTemplate::APPROVED);

    $before = Http::recorded(fn (Request $r) => $r->method() === 'POST' && str_starts_with($r['name'], 'dania_n_01_'))->count();
    (new SyncMetaTemplates)->handle();
    expect(Http::recorded(fn (Request $r) => $r->method() === 'POST' && str_starts_with($r['name'], 'dania_n_01_'))->count())->toBe($before)
        ->and(row('N-01')->approval_status)->toBe(MessageTemplate::REJECTED);
});

test('US-090 while sending is stopped (C-809) nothing reaches Meta, and the line says why', function () {
    Settings::put('wa_halted', '1');
    Http::fake();
    $m = n04();
    foreach ([0, 6, 6] as $minutes) {
        $this->travel($minutes)->minutes();
        work();
    }
    Http::assertNothingSent();
    expect($m->fresh()->status)->toBe(Message::FAILED)->and($m->fresh()->failure_reason)->toContain('متوقف');
});

test('US-090 the number is registered with a PIN of 6 digits', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    $ask = 'A new 6-digit PIN for the number (keep it: Meta asks for it to move the number)';
    $this->artisan('whatsapp:register')->expectsQuestion($ask, '12')->assertFailed();
    Http::assertNothingSent();
    $this->artisan('whatsapp:register')->expectsQuestion($ask, '123456')->assertSuccessful();
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/PHONE/register') && $r['pin'] === '123456');
});
