<?php

/*
 * US-005 · SET-01 #5 «تعطيل» with the hand-over window (BR-005): open bookings move to another active
 * manager or staff member, the creator (commission owner) stays, sessions end, N-23 to the new follower.
 * E-803 (yourself), E-804 (last active manager), E-805 (no one chosen); «تفعيل» brings the account back.
 */

use App\Enums\PersonType;
use App\Enums\Role;
use App\Livewire\Settings\UsersPage;
use App\Messaging\Messenger;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Branch;
use App\Models\FreelancerRole;
use App\Models\Notification;
use App\Models\User;
use App\Support\SignIn;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->branch = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->manager = User::factory()->role(Role::AD)->create(['name' => 'دانيا', 'branch_id' => $this->branch->id]);
    $this->hiba = User::factory()->role(Role::EM)->create(['name' => 'هبة العمري', 'branch_id' => $this->branch->id, 'phone' => '962791110001']);
    $this->reem = User::factory()->role(Role::EM)->create(['name' => 'ريم', 'branch_id' => $this->branch->id]);
});

$toast = fn (string $code, array $vars = []) => fn (string $e, array $p) => $p['text'] === msg($code, $vars);

/** 12 open bookings that Hiba follows (all five open statuses), created by several people, plus closed ones. */
function twelveOpen(User $follower): void
{
    $creators = [$follower, User::factory()->role(Role::EM)->create(), test()->manager];
    foreach (range(0, 11) as $i) {
        Booking::factory()->status(Booking::OPEN[$i % 5])->create(['responsible_user_id' => $follower->id, 'created_by' => $creators[$i % 3]->id]);
    }
    Booking::factory()->status('completed')->create(['responsible_user_id' => $follower->id]);
    Booking::factory()->status('cancelled')->create(['responsible_user_id' => $follower->id]);
}

function usersAs(User $u)
{
    return Livewire::actingAs($u)->test(UsersPage::class);
}

/* ---------- AC-1 ---------- */

it('US-005 AC-1 the window shows «لديها 12 حجوزات مفتوحة» and «نقل المتابعة إلى» with active AD and EM only', function () {
    twelveOpen($this->hiba);
    User::factory()->role(Role::WH)->create(['name' => 'محمود المستودع']);
    User::factory()->role(Role::EM)->create(['name' => 'سجى المعطلة', 'is_active' => false]);
    User::factory()->role(Role::SA)->create(['name' => 'دعم بياناتي']);

    $page = usersAs($this->manager)->call('openDisable', $this->hiba->id)
        ->assertSet('disablingId', $this->hiba->id)
        ->assertSet('openCount', 12)
        ->assertSee('تعطيل هبة العمري؟ لن يستطيع تسجيل الدخول.')
        ->assertSee('لديها 12 حجوزات مفتوحة')
        ->assertSee('نقل المتابعة إلى')
        ->assertSee('تعطيل ونقل المتابعة')
        ->assertSee('تراجع');

    $expected = User::where('is_active', true)->whereIn('role', ['admin', 'employee'])->whereKeyNot($this->hiba->id)->pluck('name', 'id')->all();
    $offered = $page->instance()->handOverUsers();
    ksort($expected);
    ksort($offered);
    expect($offered)->toBe($expected)->toHaveKeys([$this->manager->id, $this->reem->id])
        ->not->toContain('محمود المستودع')->not->toContain('سجى المعطلة')->not->toContain('دعم بياناتي')->not->toContain('هبة العمري');
});

/* ---------- AC-2 ---------- */

it('US-005 AC-2 with no one chosen: E-805 and the account stays active', function () {
    twelveOpen($this->hiba);

    usersAs($this->manager)->call('openDisable', $this->hiba->id)->call('disable')
        ->assertHasErrors(['handTo'])->assertSee(msg('E-805'))
        ->assertSet('disablingId', $this->hiba->id);

    expect($this->hiba->fresh()->is_active)->toBeTrue()
        ->and(Booking::where('responsible_user_id', $this->hiba->id)->count())->toBe(14);
});

it('US-005 AC-2 someone who may not take the bookings over is refused with E-805', function () {
    twelveOpen($this->hiba);
    $wh = User::factory()->role(Role::WH)->create();
    $off = User::factory()->role(Role::EM)->create(['is_active' => false]);

    foreach ([$wh->id, $off->id, $this->hiba->id, 999999] as $id) {
        usersAs($this->manager)->call('openDisable', $this->hiba->id)->set('handTo', (string) $id)->call('disable')
            ->assertHasErrors(['handTo']);
    }
    expect($this->hiba->fresh()->is_active)->toBeTrue();
});

/* ---------- AC-3 and AC-4 ---------- */

it('US-005 AC-3 confirmed: S-803, disabled, sessions ended, the 12 bookings to Reem, and N-23 to Reem', function () use ($toast) {
    twelveOpen($this->hiba);
    $token = $this->hiba->getRememberToken();
    DB::table('sessions')->insert([
        ['id' => 'hiba-phone', 'user_id' => $this->hiba->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'hiba-laptop', 'user_id' => $this->hiba->id, 'payload' => '', 'last_activity' => time()],
    ]);

    usersAs($this->manager)->call('openDisable', $this->hiba->id)->set('handTo', (string) $this->reem->id)->call('disable')
        ->assertHasNoErrors()
        ->assertDispatched('dania-toast', $toast('S-803', ['العدد' => 12]))
        ->assertSet('disablingId', null);

    $hiba = $this->hiba->fresh();
    expect($hiba->is_active)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $hiba->id)->count())->toBe(0)
        ->and($hiba->getRememberToken())->not->toBe($token)
        ->and(Booking::open()->where('responsible_user_id', $this->reem->id)->count())->toBe(12)
        ->and(Booking::where('responsible_user_id', $hiba->id)->pluck('status')->map->value->sort()->values()->all())->toBe(['cancelled', 'completed']);

    $n = Notification::where('user_id', $this->reem->id)->sole();
    expect($n->code)->toBe('N-23')
        ->and($n->text)->toBe('أصبحتِ مسؤولة عن متابعة 12 حجوزات.')
        ->and($n->link)->toBe('/bookings?filter=mine');

    expect(AuditLog::where('action', 'disable')->where('entity_id', $hiba->id)->sole()->changes)
        ->toEqual([['field' => 'الحالة', 'from' => 'نشط', 'to' => 'معطّل — نُقلت 12 حجوزات إلى ريم']])
        ->and(AuditLog::where('action', 'handover')->count())->toBe(12);

    // she can no longer sign in (E-954)
    expect(SignIn::attempt('962791110001', UserFactory::PASSWORD, false))->toBe(['E-954', []]);
});

it('US-005 AC-4 the creator (commission owner) of every handed-over booking is unchanged', function () {
    twelveOpen($this->hiba);
    $creators = Booking::orderBy('id')->pluck('created_by', 'id')->all();

    usersAs($this->manager)->call('openDisable', $this->hiba->id)->set('handTo', (string) $this->reem->id)->call('disable');

    expect(Booking::orderBy('id')->pluck('created_by', 'id')->all())->toBe($creators)
        ->and(Booking::where('created_by', $this->hiba->id)->count())->toBe(4);
});

it('US-005 AC-3 with no open bookings: no hand-over field, S-803 with 0, and no N-23', function () use ($toast) {
    Booking::factory()->status('completed')->create(['responsible_user_id' => $this->hiba->id]);

    usersAs($this->manager)->call('openDisable', $this->hiba->id)
        ->assertSet('openCount', 0)
        ->assertDontSee('نقل المتابعة إلى')
        ->call('disable')
        ->assertDispatched('dania-toast', $toast('S-803', ['العدد' => 0]));

    expect($this->hiba->fresh()->is_active)->toBeFalse()
        ->and(Notification::count())->toBe(0)
        ->and(AuditLog::where('action', 'disable')->sole()->changes)->toEqual([['field' => 'الحالة', 'from' => 'نشط', 'to' => 'معطّل']]);
});

/* ---------- AC-5 ---------- */

it('US-005 AC-5 W-801 when she is in the internal team of upcoming bookings', function () {
    $role = FreelancerRole::create(['name' => 'منسقة', 'sort' => 1, 'is_active' => true]);
    foreach ([['confirmed', now()->addDays(3)], ['draft', now()->addDays(4)], ['confirmed', now()->subDays(3)], ['cancelled', now()->addDays(3)]] as [$status, $at]) {
        $b = Booking::factory()->create(['status' => $status, 'starts_at' => $at, 'event_date' => $at->toDateString()]);
        BookingAssignment::create(['booking_id' => $b->id, 'person_type' => PersonType::User, 'user_id' => $this->hiba->id, 'role_id' => $role->id, 'amount_fils' => 0]);
    }

    usersAs($this->manager)->call('openDisable', $this->hiba->id)
        ->assertSee(msg('W-801', ['الاسم' => $this->hiba->name, 'العدد' => 2]));
});

/* ---------- AC-6 ---------- */

it('US-005 AC-6 «تفعيل» after C-802: S-804 and she signs in with the same password', function () use ($toast) {
    usersAs($this->manager)->call('openDisable', $this->hiba->id)->call('disable');
    expect($this->hiba->fresh()->is_active)->toBeFalse();

    usersAs($this->manager)->call('activate', $this->hiba->id)->assertDispatched('dania-toast', $toast('S-804'));

    auth()->logout();
    expect(SignIn::attempt('962791110001', UserFactory::PASSWORD, false))->toBe([null, []]);
    $this->assertAuthenticatedAs($this->hiba->fresh());
});

/* ---------- E-803, E-804 and permissions ---------- */

it('US-005 E-803 a user cannot disable herself', function () use ($toast) {
    User::factory()->role(Role::AD)->create(); // not the last manager

    usersAs($this->manager)->call('openDisable', $this->manager->id)
        ->assertDispatched('dania-toast', $toast('E-803'))
        ->assertSet('disablingId', null);
    expect($this->manager->fresh()->is_active)->toBeTrue();
});

it('US-005 E-804 the last active manager cannot be disabled, even by SA', function () use ($toast) {
    $sa = User::factory()->role(Role::SA)->create();
    User::factory()->role(Role::AD)->create(['is_active' => false]);

    usersAs($sa)->call('openDisable', $this->manager->id)
        ->assertDispatched('dania-toast', $toast('E-804'))
        ->assertSet('disablingId', null);

    // with a second active manager it is allowed
    $second = User::factory()->role(Role::AD)->create();
    usersAs($sa)->call('openDisable', $this->manager->id)->assertSet('disablingId', $this->manager->id)
        ->call('disable')->assertDispatched('dania-toast', $toast('S-803', ['العدد' => 0]));
    expect($this->manager->fresh()->is_active)->toBeFalse();

    // and now the second one is the last
    usersAs($sa)->call('openDisable', $second->id)->assertDispatched('dania-toast', $toast('E-804'));
});

it('US-005 E-804 is checked again when confirming', function () use ($toast) {
    $sa = User::factory()->role(Role::SA)->create();
    $second = User::factory()->role(Role::AD)->create();

    $page = usersAs($sa)->call('openDisable', $this->manager->id);
    $second->update(['is_active' => false]); // disabled meanwhile from another device
    $page->call('disable')->assertDispatched('dania-toast', $toast('E-804'));

    expect($this->manager->fresh()->is_active)->toBeTrue();
});

it('US-005 the menu offers «تعطيل» for active users and «تفعيل» for disabled ones', function () {
    User::factory()->role(Role::EM)->create(['name' => 'سجى', 'is_active' => false]);

    $html = usersAs($this->manager)->call('removeFilter', 'st')->html();
    // every menu is drawn twice: the table row and the phone card
    expect(substr_count($html, 'data-disable '))->toBe(6)
        ->and(substr_count($html, 'data-activate'))->toBe(2);
});

it('US-005 staff and warehouse cannot disable anyone', function (Role $role) {
    $u = User::factory()->role($role)->create();

    Livewire::actingAs($u)->test(UsersPage::class)->assertForbidden();
    expect($this->hiba->fresh()->is_active)->toBeTrue();
})->with([Role::EM, Role::WH]);

it('US-005 messages and N-23 are the FSD texts', function () {
    expect(msg('E-803'))->toBe('لا يمكنك تعطيل حسابك.')
        ->and(msg('E-804'))->toBe('لا يمكن تعطيل آخر حساب مديرة نشط.')
        ->and(msg('E-805'))->toBe('اختر من ستنتقل إليها متابعة الحجوزات المفتوحة.')
        ->and(msg('S-803', ['العدد' => 5]))->toBe('تم تعطيل الحساب ونُقلت متابعة 5 حجوزات.')
        ->and(trans('notifications.N-23', [], 'ar'))->toBe('أصبحتِ مسؤولة عن متابعة {العدد} حجوزات{ منها رقم_الحجز}.{ ملاحظة: الملاحظة}')
        ->and(Messenger::text('N-23', ['العدد' => 1, 'رقم_الحجز' => 'DB-2026-0124']))->toBe('أصبحتِ مسؤولة عن متابعة 1 حجوزات منها DB-2026-0124.')
        ->and(Messenger::text('N-23', ['العدد' => 3]))->toBe('أصبحتِ مسؤولة عن متابعة 3 حجوزات.');
});
