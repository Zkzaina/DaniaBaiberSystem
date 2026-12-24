<?php

/*
 * EN-01f: audit lines for every change (FSD §7.5, NFR-11) and the «السجل» tab (CMP-15).
 * The users model is followed here; later stories add the Audited trait to their own models.
 */

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use App\Support\Audit;
use App\Support\AuditHistory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages();
    $this->travelTo(now('Asia/Amman')->setDate(2026, 12, 22)->setTime(19, 30));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->mall = Branch::create(['name' => 'فرع المول', 'sort' => 2]);
    $this->manager = User::factory()->role(Role::AD)->create(['name' => 'دانيا']);
});

function linesFor(User $u)
{
    return AuditLog::where('entity_type', $u->getMorphClass())->where('entity_id', $u->id)->orderBy('id')->get();
}

/* ---------- writing ---------- */

it('EN-01f creating a record writes «إنشاء» with who did it, the time, the IP and the device', function () {
    $this->actingAs($this->manager);
    $u = User::factory()->role(Role::EM)->create(['name' => 'سارة']);

    $line = linesFor($u)->sole();
    expect($line->action)->toBe(Audit::CREATE)
        ->and($line->actor_type)->toBe('user')
        ->and($line->user_id)->toBe($this->manager->id)
        ->and($line->changes)->toEqual([['field' => '—', 'from' => '—', 'to' => 'سارة · الموظفة']])
        ->and($line->ip)->toBe('127.0.0.1')
        ->and($line->device)->not->toBeNull();
});

it('EN-01f an edit writes one row per changed field with the old and new value as the screen shows them', function () {
    $u = User::factory()->role(Role::EM)->create([
        'name' => 'سارة', 'phone' => '962791234567', 'branch_id' => $this->souq->id, 'base_salary_fils' => 300000,
    ]);
    $this->actingAs($this->manager);

    $u->update([
        'name' => 'سارة أحمد', 'phone' => '962781112222', 'role' => Role::WH,
        'branch_id' => $this->mall->id, 'base_salary_fils' => 350500,
    ]);

    $line = linesFor($u)->last();
    expect($line->action)->toBe(Audit::UPDATE)->and($line->changes)->toEqual([
        ['field' => 'الاسم', 'from' => 'سارة', 'to' => 'سارة أحمد'],
        ['field' => 'رقم الهاتف', 'from' => '079 123 4567', 'to' => '078 111 2222'],
        ['field' => 'الدور', 'from' => 'الموظفة', 'to' => 'موظف المستودع'],
        ['field' => 'الفرع التعريفي', 'from' => 'فرع السوق', 'to' => 'فرع المول'],
        ['field' => 'الراتب الأساسي', 'from' => '300 د.أ', 'to' => '350.500 د.أ'],
    ]);
});

it('EN-01f passwords and columns that are not followed are never written', function () {
    $u = User::factory()->create();
    $before = AuditLog::count();

    $u->update(['password' => 'NewPass2027', 'failed_attempts' => 3, 'remember_token' => 'abc']);

    expect(AuditLog::count())->toBe($before)
        ->and(AuditLog::pluck('changes')->toJson())->not->toContain('NewPass2027');
});

it('EN-01f a save that changes nothing writes nothing', function () {
    $u = User::factory()->create(['name' => 'سارة']);
    $before = AuditLog::count();

    $u->update(['name' => 'سارة']);
    $u->touch();

    expect(AuditLog::count())->toBe($before);
});

it('EN-01f a scheduled job or command with nobody signed in is written as «النظام»', function () {
    $u = User::factory()->create();

    expect(linesFor($u)->sole()->actor_type)->toBe('system');
});

it('EN-01f audit lines can never be changed or deleted', function () {
    $line = linesFor(User::factory()->create())->sole();

    expect(fn () => $line->update(['action' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $line->delete())->toThrow(LogicException::class);
});

/* ---------- the «السجل» tab (CMP-15) ---------- */

it('EN-01f the «السجل» tab lists the changes newest first with date and time, user, action, field and both values', function () {
    $sa = User::factory()->role(Role::SA)->create(['name' => 'حساب الدعم']);
    $u = User::factory()->role(Role::EM)->create(['name' => 'سارة']); // by the system

    $this->travel(1)->hours();
    $this->actingAs($this->manager);
    $u->update(['name' => 'سارة أحمد']);

    $this->travel(1)->hours();
    $this->actingAs($sa);
    $u->update(['branch_id' => $this->mall->id]);

    expect(AuditHistory::rows($u))->toBe([
        ['at' => '22/12/2026 9:30 م', 'user' => 'دعم بياناتي', 'action' => 'تعديل', 'field' => 'الفرع التعريفي', 'from' => '—', 'to' => 'فرع المول'],
        ['at' => '22/12/2026 8:30 م', 'user' => 'دانيا', 'action' => 'تعديل', 'field' => 'الاسم', 'from' => 'سارة', 'to' => 'سارة أحمد'],
        ['at' => '22/12/2026 7:30 م', 'user' => 'النظام', 'action' => 'إنشاء', 'field' => '—', 'from' => '—', 'to' => 'سارة · الموظفة'],
    ]);

    $this->actingAs($this->manager)->get("/_demo/history/{$u->id}")
        ->assertOk()
        ->assertSeeInOrder(['التاريخ والوقت', 'المستخدم', 'الإجراء', 'الحقل', 'القيمة السابقة', 'القيمة الجديدة'])
        ->assertSeeInOrder(['فرع المول', 'سارة أحمد', 'سارة · الموظفة']);
});

it('EN-01f a record with no changes shows «لا توجد تغييرات مسجلة.»', function () {
    $u = User::withoutEvents(fn () => User::factory()->create()); // a record from before the log existed (lines cannot be deleted, US-017)

    $this->actingAs($this->manager)->get("/_demo/history/{$u->id}")
        ->assertOk()->assertSee('لا توجد تغييرات مسجلة.')->assertDontSee('القيمة السابقة');
});

it('EN-01f the «السجل» tab is for SA and AD only, checked on the server', function (Role $role, bool $sees) {
    $u = User::factory()->create(['name' => 'سارة']);
    $viewer = User::factory()->role($role)->create();

    $res = $this->actingAs($viewer)->get("/_demo/history/{$u->id}")->assertOk();
    $sees ? $res->assertSee('سارة · الموظفة') : $res->assertDontSee('سارة · الموظفة')->assertDontSee('لا توجد تغييرات مسجلة.');

    if (! $sees) {
        expect(fn () => AuditHistory::rows($u))->toThrow(AuthorizationException::class);
    }
})->with([
    'SA' => [Role::SA, true],
    'AD' => [Role::AD, true],
    'EM' => [Role::EM, false],
    'WH' => [Role::WH, false],
]);

it('EN-01f lines written by other actions show their own name, or one row without a field', function () {
    $u = User::factory()->create();
    $this->actingAs($this->manager);
    Audit::log(Audit::LOGIN, $u);

    expect(AuditHistory::rows($u)[0])->toMatchArray(['action' => 'دخول', 'field' => '—', 'from' => '—', 'to' => '—']);
});
