<?php

/*
 * US-004 on the server: SET-01 (list and row actions), SET-02 (create and edit), N-30 through the
 * WhatsApp interface, sessions ended on a role change, AUTH-03 forced after a temporary password,
 * and SA/AD only. AC-4 and AC-5 (disabling) moved to US-005 (review change).
 */

use App\Enums\Role;
use App\Livewire\Auth\NewPasswordPage;
use App\Livewire\Auth\SignInPage;
use App\Livewire\Settings\UsersPage;
use App\Messaging\Messenger;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Support\Msg;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->manager = User::factory()->role(Role::AD)->create(['name' => 'دانيا', 'branch_id' => $this->souq->id]);
    $this->whatsapp = FakeWhatsApp::install();
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

function usersPage(?User $as = null)
{
    test()->actingAs($as ?? test()->manager);

    return Livewire::test(UsersPage::class);
}

function addSession(User $user, string $id): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
}

/* ---------- AC-1 ---------- */

it('US-004 AC-1 a new staff account: «must change password», and N-30 to the phone number', function () {
    $page = usersPage()->call('openForm')
        ->assertSet('role', 'employee')
        ->assertSet('branch_id', (string) $this->souq->id) // the manager's branch
        ->set('name', 'رنا الخطيب')
        ->set('phone', '0791112233')
        ->set('salary', '250')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('formOpen', false);

    // WhatsApp is not connected here (the «log» driver): the details show once in a window instead of S-801
    $page->assertNotDispatched('dania-toast')
        ->assertSeeHtml('data-issued-window')
        ->assertSee('لم تُرسل رسالة واتساب إلى رنا الخطيب')
        ->assertSee('079 111 2233');
    expect($page->get('issued')['password'])->toBe($this->whatsapp->lastPassword());
    $page->assertSee($this->whatsapp->lastPassword());

    $page->call('closeIssued')->assertSet('issued', null)
        ->assertDontSeeHtml('data-issued-window')
        ->assertDontSee($this->whatsapp->lastPassword());

    $user = User::where('phone', '962791112233')->firstOrFail();
    expect($user->name)->toBe('رنا الخطيب')
        ->and($user->role)->toBe(Role::EM)
        ->and($user->branch_id)->toBe($this->souq->id)
        ->and($user->base_salary_fils)->toBe(250000)
        ->and($user->is_active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue();

    // N-30 reaches the number with the temporary password, which signs in
    expect($this->whatsapp->sent)->toHaveCount(1)
        ->and($this->whatsapp->sent[0]['phone'])->toBe('962791112233');
    $password = $this->whatsapp->lastPassword();
    expect($password)->toMatch('/^[A-Za-z0-9]{8}$/')
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and($this->whatsapp->sent[0]['text'])->toBe(Messenger::text('N-30', [
            'الاسم' => 'رنا الخطيب', 'رابط_النظام' => route('login'), 'الرقم' => '079 111 2233', 'كلمة_المرور' => $password,
        ]));   // the link is the sign-in screen: the address by itself opens the customers' website

    // the message log never keeps the password (UC-12)
    $logged = Message::sole();
    expect($logged->template_code)->toBe('N-30')
        ->and($logged->recipient_id)->toBe($user->id)
        ->and($logged->status)->toBe(Message::LOGGED)
        ->and($logged->body)->toContain('كلمة المرور المؤقتة: ••••••••.')->not->toContain($password);

    expect(AuditLog::where('action', 'create')->where('entity_id', $user->id)->exists())->toBeTrue();
});

it('US-004 AC-1 the N-30 text is the FSD text', function () {
    expect(trans('notifications.N-30', [], 'ar'))->toBe('أهلاً {الاسم}، حسابك في نظام دانيا بيبرس جاهز. الدخول: {رابط_النظام} · الرقم: {الرقم} · كلمة المرور المؤقتة: {كلمة_المرور}. ستُطلب منك كلمة مرور جديدة عند الدخول.');
});

/* ---------- AC-2 ---------- */

it('US-004 AC-2 a phone number used by another user: E-801 under the phone field and nothing saved', function () {
    User::factory()->create(['phone' => '962791112233']);
    $before = User::count();

    usersPage()->call('openForm')
        ->set('name', 'سارة')->set('phone', '+962 79 111 2233')->set('branch_id', (string) $this->mall->id)
        ->call('save')
        ->assertHasErrors(['phone'])
        ->assertSee(msg('E-801'))
        ->assertSet('formOpen', true);

    expect(User::count())->toBe($before)->and($this->whatsapp->sent)->toBe([]);
});

it('US-004 AC-2 editing a user may keep their own number', function () use ($toast) {
    $u = User::factory()->role(Role::EM)->create(['phone' => '962791112233', 'name' => 'سارة', 'branch_id' => $this->souq->id]);

    usersPage()->call('openForm', $u->id)
        ->assertSet('phone', '079 111 2233')
        ->set('name', 'سارة المومني')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('dania-toast', $toast('S-001'));

    expect($u->fresh()->name)->toBe('سارة المومني');
});

/* ---------- AC-3 ---------- */

it('US-004 AC-3 a role change from staff to warehouse ends the user\'s sessions at once', function () use ($toast) {
    $u = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    $token = $u->getRememberToken();
    addSession($u, 'phone-session');
    addSession($u, 'laptop-session');
    addSession($this->manager, 'manager-session');

    usersPage()->call('openForm', $u->id)->set('role', 'warehouse')->call('save')
        ->assertDispatched('dania-toast', $toast('S-001'));

    expect($u->fresh()->role)->toBe(Role::WH)
        ->and(DB::table('sessions')->where('user_id', $u->id)->count())->toBe(0)
        ->and($u->fresh()->getRememberToken())->not->toBe($token)  // «تذكرني» cannot bring it back
        ->and(DB::table('sessions')->where('user_id', $this->manager->id)->count())->toBe(1);
});

it('US-004 AC-3 at the next sign-in the warehouse menu applies', function () {
    $u = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'phone' => '962790000123']);
    usersPage()->call('openForm', $u->id)->set('role', 'warehouse')->call('save');

    auth()->logout();
    Livewire::test(SignInPage::class)
        ->set('phone', '0790000123')->set('password', UserFactory::PASSWORD)->call('login')
        ->assertRedirect(route('wh01'));

    $this->get('/warehouse')->assertOk()->assertSee('أغراض المستودع');
    $this->get('/today')->assertForbidden();
});

it('US-004 AC-3 a change that is not the role keeps the sessions', function () {
    $u = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    addSession($u, 's1');

    usersPage()->call('openForm', $u->id)->set('name', 'اسم جديد')->call('save');

    expect(DB::table('sessions')->where('user_id', $u->id)->count())->toBe(1);
});

/* ---------- AC-6 ---------- */

it('US-004 AC-6 a staff member gets no settings menu and a direct link is refused', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $this->souq->id]);

    $this->actingAs($u)->get('/settings/users')->assertForbidden();
    $html = $this->actingAs($u)->get(route($u->homeRoute()))->getContent();
    expect($html)->not->toContain('data-go="SET-01"')->not->toContain('المستخدمون');

    // the screen's own requests are refused too (NFR-08)
    Livewire::actingAs($u)->test(UsersPage::class)->assertForbidden();
})->with([Role::EM, Role::WH]);

it('US-004 AC-6 SA and AD open SET-01', function (Role $role) {
    $u = User::factory()->role($role)->create();

    $this->actingAs($u)->get('/settings/users')->assertOk()->assertSee('مستخدم')->assertSee('دانيا');
})->with([Role::SA, Role::AD]);

/* ---------- SET-01 list ---------- */

it('US-004 SET-01 hides SA accounts, lists everyone else without pages, and starts at «نشط»', function () {
    User::factory()->role(Role::SA)->create(['name' => 'دعم بياناتي']);
    User::factory()->role(Role::EM)->count(30)->create(['branch_id' => $this->mall->id]);
    User::factory()->role(Role::WH)->create(['name' => 'موظف معطّل', 'is_active' => false, 'branch_id' => $this->souq->id]);

    $page = usersPage()->assertSet('filters', ['st' => ['on']]);
    $html = $page->html();

    expect(substr_count($html, 'data-row='))->toBe(31) // the manager and the 30 staff
        ->and($html)->not->toContain('دعم بياناتي')
        ->and($html)->not->toContain('موظف معطّل')
        ->and($html)->not->toContain('data-size')
        ->and($html)->not->toContain('aria-label="صفحة 2"')
        ->and($html)->toContain('31 نتيجة');

    $page->call('removeFilter', 'st');
    expect($page->html())->toContain('موظف معطّل')->not->toContain('دعم بياناتي');
});

it('US-004 SET-01 searches by name or number and filters by role and branch', function () {
    User::factory()->role(Role::EM)->create(['name' => 'رنا الخطيب', 'phone' => '962795556677', 'branch_id' => $this->mall->id]);
    User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي', 'branch_id' => $this->souq->id]);

    expect(usersPage()->set('search', 'رنا')->html())->toContain('رنا الخطيب')->not->toContain('محمود الزعبي');
    expect(usersPage()->set('search', '0795556677')->html())->toContain('رنا الخطيب');
    // the search stays for the session (A-21), so clear it first
    expect(usersPage()->set('search', '')->set('draft.role', ['warehouse'])->call('applyFilters')->html())->toContain('محمود الزعبي')->not->toContain('رنا الخطيب');
});

it('US-004 SET-01 an SA account cannot be opened or changed from this screen: E-904', function () use ($toast) {
    $sa = User::factory()->role(Role::SA)->create();

    usersPage()->call('openForm', $sa->id)->assertDispatched('dania-toast', $toast('E-904'))->assertSet('formOpen', false);
    usersPage()->call('resend', $sa->id)->assertDispatched('dania-toast', $toast('E-904'));
    expect($this->whatsapp->sent)->toBe([]);
});

/* ---------- SET-02 field rules ---------- */

it('US-004 SET-02 required fields show E-001 and a long name shows E-009', function () {
    usersPage()->call('openForm')->set('branch_id', '')->call('save')
        ->assertHasErrors(['name', 'phone', 'branch_id'])
        ->assertSee(msg('E-001'));

    usersPage()->call('openForm')->set('name', str_repeat('ا', 101))->set('phone', '0791112233')->call('save')
        ->assertHasErrors(['name'])->assertSee(msg('E-009', ['الحد' => 100]));
});

it('US-004 SET-02 a wrong number shows E-002', function () {
    usersPage()->call('openForm')->set('name', 'سارة')->set('phone', '12345')->call('save')
        ->assertHasErrors(['phone'])->assertSee(msg('E-002'));
});

it('US-004 SET-02 the branch is required for staff and warehouse, not for a manager', function () {
    usersPage()->call('openForm')->set('name', 'مديرة ثانية')->set('phone', '0791112244')->set('role', 'admin')->set('branch_id', '')
        ->call('save')->assertHasNoErrors()->assertSet('formOpen', false)->assertSet('issued.name', 'مديرة ثانية');

    usersPage()->call('openForm')->set('name', 'مستودع')->set('phone', '0791112255')->set('role', 'warehouse')->set('branch_id', '')
        ->call('save')->assertHasErrors(['branch_id']);
});

it('US-004 SET-02 the base salary shows for staff only and refuses a wrong amount with E-004', function () {
    $page = usersPage()->call('openForm');
    expect($page->html())->toContain('الراتب الأساسي');
    expect($page->set('role', 'warehouse')->html())->not->toContain('الراتب الأساسي');

    usersPage()->call('openForm')->set('name', 'سارة')->set('phone', '0791112233')->set('salary', '-5')->call('save')
        ->assertHasErrors(['salary'])->assertSee(msg('E-004'));

    // a warehouse keeper keeps a zero salary whatever the hidden field held
    usersPage()->call('openForm')->set('name', 'محمود')->set('phone', '0791112266')->set('role', 'warehouse')->set('salary', '-5')
        ->call('save')->assertHasNoErrors();
    expect(User::where('phone', '962791112266')->value('base_salary_fils'))->toBe(0);
});

it('US-004 SET-02 the role list offers مديرة، موظفة، موظف مستودع, never SA', function () {
    usersPage()->call('openForm')->set('name', 'س')->set('phone', '0791112233')->set('role', 'sa')->call('save')
        ->assertHasErrors(['role']);

    expect(UsersPage::ROLES)->toBe(['admin' => 'مديرة', 'employee' => 'موظفة', 'warehouse' => 'موظف مستودع']);
});

it('US-004 SET-02 «حفظ» with nothing changed closes the window without saving', function () {
    $u = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);

    usersPage()->call('openForm', $u->id)->call('save')->assertSet('formOpen', false)->assertNotDispatched('dania-toast');
    expect($u->fresh()->version)->toBe(1);
});

it('US-004 SET-02 a user changed by someone else after opening: E-905 and nothing saved (US-089)', function () use ($toast) {
    $u = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'branch_id' => $this->souq->id]);

    $page = usersPage()->call('openForm', $u->id);
    User::find($u->id)->update(['name' => 'سارة م.']);

    $page->set('name', 'سارة المومني')->call('save')
        ->assertDispatched('dania-toast', $toast('E-905'))
        ->assertSet('formOpen', true)
        ->assertSet('name', 'سارة المومني');
    expect($u->fresh()->name)->toBe('سارة م.');
});

it('US-004 SET-02 every changed field writes an audit line', function () {
    $u = User::factory()->role(Role::EM)->create(['name' => 'سارة', 'branch_id' => $this->souq->id]);

    usersPage()->call('openForm', $u->id)->set('name', 'سارة المومني')->set('branch_id', (string) $this->mall->id)->call('save');

    $fields = collect(AuditLog::where('entity_id', $u->id)->where('action', 'update')->get()->pluck('changes')->flatten(1))->pluck('field');
    expect($fields->all())->toContain('الاسم', 'الفرع التعريفي');
});

/* ---------- SET-01 #4 and #6 ---------- */

it('US-004 with WhatsApp connected the temporary password goes by N-30 only: S-801 and S-802, and never on the screen', function () use ($toast) {
    config(['services.whatsapp.driver' => 'meta', 'queue.default' => 'database']);

    usersPage()->call('openForm')->set('name', 'رنا الخطيب')->set('phone', '0791112233')->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('dania-toast', $toast('S-801'))
        ->assertSet('issued', null)
        ->assertDontSeeHtml('data-issued-window');

    $u = User::where('phone', '962791112233')->firstOrFail();
    usersPage()->call('resend', $u->id)
        ->assertDispatched('dania-toast', $toast('S-802'))
        ->assertSet('issued', null)
        ->assertDontSeeHtml('data-issued-window');

    expect(Message::where('template_code', 'N-30')->pluck('status')->all())->toBe([Message::QUEUED, Message::QUEUED]);
});

it('US-004 a temporary password that no message carries is shown once, also when N-30 itself is refused by the provider', function () {
    config(['services.whatsapp.driver' => 'meta', 'queue.default' => 'database']);
    MessageTemplate::where('code', 'N-30')->update(['approval_status' => MessageTemplate::REJECTED]);
    $u = User::factory()->role(Role::EM)->create(['name' => 'هبة العمري', 'branch_id' => $this->souq->id]);

    $page = usersPage()->call('resend', $u->id)->assertNotDispatched('dania-toast')->assertSet('issued.name', 'هبة العمري');

    expect(Hash::check($page->get('issued')['password'], $u->fresh()->password))->toBeTrue()
        ->and(Message::count())->toBe(0);
});

it('US-004 the temporary password shown to the manager is kept nowhere: not in the message, the audit log or the page after «تم»', function () {
    $u = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);

    $page = usersPage()->call('resend', $u->id);
    $password = $page->get('issued')['password'];
    $page->call('closeIssued');

    expect(Message::sole()->body)->not->toContain($password)
        ->and(json_encode(AuditLog::query()->get()->toArray(), JSON_UNESCAPED_UNICODE))->not->toContain($password)
        ->and($page->html())->not->toContain($password)
        ->and(json_encode($page->snapshot))->not->toContain($password);
});

it('US-004 SET-01 «إعادة إرسال بيانات الدخول»: a new temporary password with N-30, sessions ended', function () {
    $u = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id]);
    addSession($u, 'old');

    // WhatsApp is not connected here: the new password shows once in the window instead of S-802
    $page = usersPage()->call('resend', $u->id)->assertNotDispatched('dania-toast')->assertSeeHtml('data-issued-window');
    expect($page->get('issued')['password'])->toBe($this->whatsapp->lastPassword());

    $u->refresh();
    expect($u->must_change_password)->toBeTrue()
        ->and(Hash::check(UserFactory::PASSWORD, $u->password))->toBeFalse()
        ->and(Hash::check($this->whatsapp->lastPassword(), $u->password))->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $u->id)->count())->toBe(0)
        ->and(Message::sole()->body)->not->toContain($this->whatsapp->lastPassword())
        ->and(AuditLog::where('action', 'resend_login')->where('entity_id', $u->id)->sole()->changes)
        ->toEqual([['field' => 'كلمة المرور', 'from' => '—', 'to' => 'مؤقتة جديدة']]);
});

it('US-004 SET-01 a disabled user gets no new login details', function () {
    $u = User::factory()->role(Role::EM)->create(['is_active' => false]);

    usersPage()->call('resend', $u->id)->assertNotDispatched('dania-toast');
    expect($this->whatsapp->sent)->toBe([]);
});

it('US-004 SET-01 «تفعيل» brings a disabled user back with the same password: S-804 and an audit line', function () use ($toast) {
    $u = User::factory()->role(Role::EM)->create(['is_active' => false]);

    usersPage()->call('activate', $u->id)->assertDispatched('dania-toast', $toast('S-804'));

    expect($u->fresh()->is_active)->toBeTrue()
        ->and(Hash::check(UserFactory::PASSWORD, $u->fresh()->password))->toBeTrue()
        ->and(AuditLog::where('action', 'activate')->where('entity_id', $u->id)->sole()->changes)
        ->toEqual([['field' => 'الحالة', 'from' => 'معطّل', 'to' => 'نشط']]);
});

it('US-004 SET-01 the confirm messages and buttons are the FSD texts', function () {
    expect(msg('C-801', ['الاسم' => 'سارة']))->toBe('إرسال كلمة مرور مؤقتة جديدة إلى سارة؟ ستُنهى جلساته المفتوحة.')
        ->and(Msg::buttons('C-801'))->toBe(['إرسال', 'تراجع'])
        ->and(msg('C-802', ['الاسم' => 'سارة']))->toBe('تفعيل حساب سارة؟')
        ->and(Msg::buttons('C-802'))->toBe(['تفعيل', 'تراجع']);
});

/* ---------- AUTH-03 ---------- */

it('US-004 AUTH-03 a user with a temporary password reaches no other screen', function () {
    $u = User::factory()->role(Role::EM)->create(['must_change_password' => true, 'branch_id' => $this->souq->id]);

    foreach (['/today', '/customers', '/', '/notifications'] as $path) {
        $this->actingAs($u)->get($path)->assertRedirect(route('auth03'));
    }
    $this->actingAs($u)->get('/password/new')->assertOk()->assertSee('تعيين كلمة مرور جديدة')->assertSee('تسجيل الخروج');
    $this->actingAs($u)->post('/logout')->assertRedirect(route('login'));
});

it('US-004 AUTH-03 refuses a weak password (E-953), the temporary one (E-953) and a different confirmation (E-959)', function () {
    $u = User::factory()->role(Role::EM)->create(['must_change_password' => true]);
    $page = fn () => Livewire::actingAs($u)->test(NewPasswordPage::class);

    $page()->set('password', 'abcdefgh')->set('password_confirmation', 'abcdefgh')->call('save')
        ->assertHasErrors(['password'])->assertSee(msg('E-953'));
    $page()->set('password', UserFactory::PASSWORD)->set('password_confirmation', UserFactory::PASSWORD)->call('save')
        ->assertHasErrors(['password'])->assertSee(msg('E-953'));
    $page()->set('password', 'Salma2027x')->set('password_confirmation', 'Salma2027y')->call('save')
        ->assertHasErrors(['password_confirmation'])->assertSee(msg('E-959'));
    $page()->call('save')->assertHasErrors(['password', 'password_confirmation'])->assertSee(msg('E-001'));

    expect($u->fresh()->must_change_password)->toBeTrue();
});

it('US-004 AUTH-03 a good password is saved, other sessions end, and the role\'s home opens with S-952', function () {
    $u = User::factory()->role(Role::EM)->create(['must_change_password' => true]);
    addSession($u, 'other-device');

    Livewire::actingAs($u)->test(NewPasswordPage::class)
        ->set('password', 'Salma2027')->set('password_confirmation', 'Salma2027')->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('dsh02'));

    $u->refresh();
    expect($u->must_change_password)->toBeFalse()
        ->and(Hash::check('Salma2027', $u->password))->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'other-device')->exists())->toBeFalse()
        ->and(session('toast'))->toBe(['text' => msg('S-952'), 'kind' => 's'])
        ->and(AuditLog::where('action', 'password')->where('entity_id', $u->id)->exists())->toBeTrue();

    $this->actingAs($u)->get('/today')->assertOk();
});

it('US-004 AUTH-03 a user without a temporary password is sent to their home page', function () {
    $u = User::factory()->role(Role::WH)->create();

    Livewire::actingAs($u)->test(NewPasswordPage::class)->assertRedirect(route('wh01'));
});

it('US-004 AUTH-03 messages are the FSD texts', function () {
    expect(msg('E-953'))->toBe('كلمة المرور يجب أن تكون 8 خانات على الأقل وفيها حرف ورقم.')
        ->and(msg('E-959'))->toBe('كلمتا المرور غير متطابقتين.')
        ->and(msg('S-952'))->toBe('تم حفظ كلمة المرور الجديدة.');
});
