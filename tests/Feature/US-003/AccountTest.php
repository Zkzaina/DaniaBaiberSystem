<?php

/*
 * US-003 · AUTH-04 «حسابي» on the server: the page for every role, «تغيير كلمة المرور» (AUTH-03 in its change
 * mode, with the current password), the profile photo saved at once (CMP-06, one photo), and «تسجيل الخروج من
 * كل الأجهزة» after C-950. AC-4 (browser notifications) and AC-5 (install the app) are manual QA (review change).
 */

use App\Enums\Role;
use App\Livewire\Account\AccountPage;
use App\Livewire\Auth\NewPasswordPage;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Media;
use App\Models\User;
use App\Support\SignIn;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->user = User::factory()->role(Role::EM)->create([
        'name' => 'سارة', 'phone' => '962791234567', 'branch_id' => $this->souq->id,
    ]);
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function accountSession(User $user, string $id): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
}

function changePassword(User $user)
{
    return Livewire::actingAs($user)->test(NewPasswordPage::class, ['mode' => NewPasswordPage::CHANGE]);
}

/* ---------- AUTH-04 for every role ---------- */

it('US-003 AUTH-04 opens for every role and shows the name, phone, role and branch to read only', function (Role $role) {
    $u = User::factory()->role($role)->create(['name' => 'ريم', 'phone' => '962781112233', 'branch_id' => $this->souq->id]);

    $this->actingAs($u)->get('/account')->assertOk()
        ->assertSee('ريم')
        ->assertSee('078 111 2233')
        ->assertSee($role->label())
        ->assertSee('فرع السوق')
        ->assertSee('تعديل هذه البيانات من «المستخدمون» لدى المديرة.')
        ->assertSee('الصورة الشخصية')
        ->assertSee('تغيير كلمة المرور')
        ->assertSee('تسجيل الخروج من كل الأجهزة')
        ->assertDontSee('wire:model="name"', false); // nothing to edit but the photo
})->with([Role::SA, Role::AD, Role::EM, Role::WH]);

it('US-003 AUTH-04 needs a session', function () {
    $this->get('/account')->assertRedirect(route('login'));
});

/* ---------- AC-1 ---------- */

it('US-003 AC-1 «تغيير كلمة المرور» opens AUTH-03 with the current password and «إلغاء» back to AUTH-04', function () {
    $this->actingAs($this->user)->get('/account')
        ->assertSee('href="'.route('auth03change').'"', false);

    $this->actingAs($this->user)->get(route('auth03change'))->assertOk()
        ->assertSee('<h2>تغيير كلمة المرور</h2>', false)
        ->assertSee('كلمة المرور الحالية')
        ->assertSee('كلمة المرور الجديدة')
        ->assertSee('تأكيد كلمة المرور')
        ->assertSee('href="'.route('auth04').'"', false)
        ->assertSee('إلغاء')
        ->assertDontSee('data-logout', false);
});

it('US-003 AC-1 the new password must be 8 characters with a letter and a digit, or E-953', function () {
    foreach (['Ab1', 'abcdefgh', '12345678', UserFactory::PASSWORD] as $weak) {
        changePassword($this->user)
            ->set('current_password', UserFactory::PASSWORD)
            ->set('password', $weak)->set('password_confirmation', $weak)
            ->call('save')
            ->assertHasErrors(['password'])->assertSee(msg('E-953'));
    }

    expect(Hash::check(UserFactory::PASSWORD, $this->user->fresh()->password))->toBeTrue();
});

it('US-003 AC-1 a good new password is saved: S-952, other sessions end, an audit line, the role\'s home', function () {
    accountSession($this->user, 'laptop');

    changePassword($this->user)
        ->set('current_password', UserFactory::PASSWORD)
        ->set('password', 'Salma2027')->set('password_confirmation', 'Salma2027')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('dsh02'));

    expect(Hash::check('Salma2027', $this->user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'laptop')->exists())->toBeFalse()
        ->and(session('toast'))->toBe(['text' => msg('S-952'), 'kind' => 's'])
        ->and(AuditLog::where('action', 'password')->where('entity_id', $this->user->id)->exists())->toBeTrue();
});

it('US-003 AC-1 a wrong current password shows E-958 and nothing changes', function () {
    changePassword($this->user)
        ->set('current_password', 'Wrong2027')
        ->set('password', 'Salma2027')->set('password_confirmation', 'Salma2027')
        ->call('save')
        ->assertHasErrors(['current_password'])->assertSee(msg('E-958'));

    expect(Hash::check(UserFactory::PASSWORD, $this->user->fresh()->password))->toBeTrue();
});

it('US-003 AC-1 every field is required (E-001) and the two new passwords must match (E-959)', function () {
    changePassword($this->user)->call('save')
        ->assertHasErrors(['current_password', 'password', 'password_confirmation'])->assertSee(msg('E-001'));

    changePassword($this->user)
        ->set('current_password', UserFactory::PASSWORD)
        ->set('password', 'Salma2027')->set('password_confirmation', 'Salma2028')
        ->call('save')
        ->assertHasErrors(['password_confirmation'])->assertSee(msg('E-959'));
});

it('US-003 AC-1 with a temporary password the forced AUTH-03 opens instead, without the current password', function () {
    $this->user->update(['must_change_password' => true]);

    $this->actingAs($this->user)->get(route('auth03change'))->assertRedirect(route('auth03'));
    $this->actingAs($this->user)->get(route('auth03'))->assertOk()
        ->assertDontSee('كلمة المرور الحالية')
        ->assertSee('data-logout', false);
});

/* ---------- AC-2 ---------- */

it('US-003 AC-2 «تسجيل الخروج من كل الأجهزة» ends every session; the computer\'s next request shows E-902 and AUTH-01', function () {
    accountSession($this->user, 'phone');
    accountSession($this->user, 'computer');
    $other = User::factory()->role(Role::AD)->create();
    accountSession($other, 'manager');
    $oldToken = $this->user->getRememberToken();
    $oldRecaller = $this->user->id.'|'.$oldToken.'|'.Auth::guard('web')->hashPasswordForCookie($this->user->password);

    // on the phone, after C-950
    Livewire::actingAs($this->user)->test(AccountPage::class)
        ->call('signOutEverywhere')
        ->assertRedirect(route('login'));

    expect(auth()->check())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $this->user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1)
        ->and($this->user->fresh()->getRememberToken())->not->toBe($oldToken)
        ->and(AuditLog::where('action', 'logout_all')->where('entity_id', $this->user->id)->exists())->toBeTrue();

    // the computer: its session is gone and its «تذكرني» cookie no longer signs it in
    $this->flushSession();
    $this->withCookie(SignIn::WAS_SIGNED_IN_COOKIE, '1')
        ->withCookie(Auth::guard('web')->getRecallerName(), $oldRecaller)
        ->get('/today')
        ->assertRedirect(route('login'))
        ->assertSessionHas('toast', ['text' => msg('E-902'), 'kind' => 'e']);
    expect(auth()->check())->toBeFalse();
});

it('US-003 AC-2 C-950 has its own text and buttons', function () {
    expect(msg('C-950'))->toBe('تسجيل الخروج من كل الأجهزة؟')
        ->and(__('messages.buttons.C-950'))->toBe(['خروج من الكل', 'تراجع']);

    $this->actingAs($this->user)->get('/account')->assertSee("code: 'C-950'", false);
});

/* ---------- AC-3 ---------- */

it('US-003 AC-3 a photo of the wrong type shows E-010 and the old photo stays', function () use ($toast) {
    $page = Livewire::actingAs($this->user)->test(AccountPage::class)
        ->set('photoUpload', UploadedFile::fake()->image('old.jpg'))->call('addPhoto', 'avatar', 1);
    $old = Media::sole();

    $page->set('photoUpload', UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'))->call('addPhoto', 'avatar', 1)
        ->assertDispatched('dania-toast', $toast('E-010'));

    expect(Media::sole()->id)->toBe($old->id);
    Storage::disk('media')->assertExists($old->path);
});

it('US-003 AC-3 a photo over 10 MB shows E-011 and nothing is saved', function () use ($toast) {
    Livewire::actingAs($this->user)->test(AccountPage::class)
        ->set('photoUpload', UploadedFile::fake()->image('big.jpg')->size(11 * 1024))->call('addPhoto', 'avatar', 1)
        ->assertDispatched('dania-toast', $toast('E-011'));

    expect(Media::count())->toBe(0);
});

it('US-003 AC-3 a second photo is refused with E-012 while one is there', function () {
    Livewire::actingAs($this->user)->test(AccountPage::class)
        ->set('photoUpload', UploadedFile::fake()->image('a.jpg'))->call('addPhoto', 'avatar', 1)
        ->set('photoUpload', UploadedFile::fake()->image('b.jpg'))->call('addPhoto', 'avatar', 5)
        ->assertDispatched('dania-toast', fn (string $e, array $p) => $p['text'] === msg('E-012', ['الحد' => 1]));

    expect(Media::count())->toBe(1);
});

it('US-003 AC-3 a lost upload shows E-013', function () use ($toast) {
    Livewire::actingAs($this->user)->test(AccountPage::class)
        ->call('addPhoto', 'avatar', 1)
        ->assertDispatched('dania-toast', $toast('E-013'));

    expect(Media::count())->toBe(0);
});

it('US-003 AC-3 a valid photo is saved at once with S-001, shows in the header, and writes an audit line', function () use ($toast) {
    Livewire::actingAs($this->user)->test(AccountPage::class)
        ->set('photoUpload', UploadedFile::fake()->image('me.jpg', 800, 800))->call('addPhoto', 'avatar', 1)
        ->assertDispatched('dania-toast', $toast('S-001'))
        ->assertDispatched('dania-avatar');

    $media = Media::sole();
    expect($media->owner_id)->toBe($this->user->id)
        ->and($media->collection)->toBe(User::AVATAR)
        ->and($media->uploaded_by)->toBe($this->user->id)
        ->and(AuditLog::where('action', 'avatar')->where('entity_id', $this->user->id)->sole()->changes)
        ->toEqual([['field' => 'الصورة الشخصية', 'from' => '—', 'to' => 'صورة جديدة']]);
    Storage::disk('media')->assertExists($media->path);

    $this->actingAs($this->user)->get('/today')->assertSee('<img src="'.$media->url().'" alt="">', false);
});

it('US-003 AC-3 «×» after C-003 deletes the photo at once and the first letter shows again', function () use ($toast) {
    $page = Livewire::actingAs($this->user)->test(AccountPage::class)
        ->set('photoUpload', UploadedFile::fake()->image('me.jpg'))->call('addPhoto', 'avatar', 1);
    $path = Media::sole()->path;

    $page->call('removePhoto', 'avatar', 0)->assertDispatched('dania-toast', $toast('S-001'));

    expect(Media::count())->toBe(0)
        ->and(AuditLog::where('action', 'avatar')->latest('id')->first()->changes)
        ->toEqual([['field' => 'الصورة الشخصية', 'from' => 'صورة', 'to' => '—']]);
    Storage::disk('media')->assertMissing($path);

    $this->actingAs($this->user)->get('/today')->assertSee('<span class="av" data-av>س</span>', false);
});

it('US-003 AC-3 the photo belongs to the signed-in user only', function () {
    $other = User::factory()->role(Role::EM)->create();
    Livewire::actingAs($this->user)->test(AccountPage::class)
        ->set('photoUpload', UploadedFile::fake()->image('me.jpg'))->call('addPhoto', 'avatar', 1);

    expect($other->avatarUrl())->toBeNull()
        ->and($this->user->avatarUrl())->not->toBeNull();
});
