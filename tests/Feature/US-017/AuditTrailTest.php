<?php

/*
 * US-017 · SET-10 سجل التدقيق: the list (today by default, newest first), filters, search on the reference,
 * the details panel, the reference link, «تصدير» (the only line this screen writes), lines that MySQL itself
 * refuses to change or delete, and SA/AD only (EM, WH and the export refused on the server).
 */

use App\Enums\BookingStatus;
use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Livewire\Settings\AuditLogPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Payable;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Audit;
use App\Support\AuditTrail;
use App\Support\Navigation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-11-01 09:00:00');   // set-up lines fall outside «today»
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->manager = User::factory()->role(Role::AD)->create(['name' => 'دانيا', 'branch_id' => $this->souq->id]);
    Carbon::setTestNow('2026-12-23 18:00:00');
});

afterEach(fn () => Carbon::setTestNow());

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function auditPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->test(AuditLogPage::class);
}

/** The texts appear in this order in the component's HTML (Livewire has no assertSeeInOrder of its own). */
function seeInOrder($component, array $texts): void
{
    $html = $component->html();
    $at = 0;
    foreach ($texts as $t) {
        $pos = mb_strpos($html, e($t), $at);
        expect($pos)->not->toBeFalse("«{$t}» not found in order");
        $at = $pos + mb_strlen(e($t));
    }
}

/** A line written by $by at a given Amman time. */
function lineAt(string $at, string $action, $entity = null, ?array $changes = null, ?User $by = null): AuditLog
{
    Carbon::setTestNow($at);
    test()->actingAs($by ?? test()->manager);
    $line = Audit::log($action, $entity, $changes);
    Carbon::setTestNow('2026-12-23 18:00:00');

    return $line;
}

/* ---------- AC-1 ---------- */

it('US-017 AC-1 a booking price change shows «السعر النهائي: 500 ← 450» with the user and the time', function () {
    $booking = Booking::factory()->create(['number' => 'DB-2026-0042', 'branch_id' => $this->souq->id, 'status' => BookingStatus::Confirmed]);
    $line = lineAt('2026-12-23 16:05:00', Audit::UPDATE, $booking, [Audit::row('السعر النهائي', '500', '450')]);

    $page = auditPage();
    seeInOrder($page, ['23/12/2026 4:05 م', 'دانيا', 'تعديل', 'حجز', 'DB-2026-0042', 'السعر النهائي: 500 ← 450']);

    $page->call('openLine', $line->id)->assertSet('lineId', $line->id)->assertSeeHtml('data-line-panel');
    seeInOrder($page, ['تعديل · حجز', 'الوقت', '23/12/2026 4:05 م', 'المستخدم', 'دانيا', 'المرجع', 'DB-2026-0042',
        'ما تغيّر', 'الحقل', 'القيمة القديمة', 'القيمة الجديدة', 'السعر النهائي', '500', '450', 'الجهاز']);
    $page->call('closeLine')->assertSet('lineId', null)->assertDontSeeHtml('data-line-panel');
});

it('US-017 AC-1 the user column: «النظام», «دعم بياناتي» for SA, «العميل عبر الرابط», otherwise the name', function () {
    $sa = User::factory()->role(Role::SA)->create(['name' => 'دعم']);
    lineAt('2026-12-23 09:00:00', 'login', $sa, null, $sa);
    AuditLog::create(['actor_type' => 'system', 'action' => 'update', 'changes' => [Audit::row('الحالة', 'مؤكد', 'منفذ')]]);
    AuditLog::create(['actor_type' => 'customer', 'action' => 'update', 'changes' => [Audit::row('الملاحظة', null, 'شكراً')]]);

    auditPage()->assertSee('دعم بياناتي')->assertSee('النظام')->assertSee('العميل عبر الرابط');
});

it('US-017 AC-1 the details show every changed field, and the device address and type', function () {
    $u = User::factory()->create(['name' => 'سارة']);
    $line = AuditLog::create([
        'actor_type' => 'user', 'user_id' => $this->manager->id, 'action' => 'update',
        'entity_type' => $u->getMorphClass(), 'entity_id' => $u->id,
        'changes' => [Audit::row('الاسم', 'سارة', 'سارة أحمد'), Audit::row('الدور', 'الموظفة', 'المديرة')],
        'ip' => '10.0.0.7', 'device' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131.0.6778.81 Mobile Safari/537.36',
    ]);

    $page = auditPage()->assertSee('الاسم: سارة ← سارة أحمد')->assertSee('الدور: الموظفة ← المديرة')->call('openLine', $line->id);
    seeInOrder($page, ['ما تغيّر', 'الاسم', 'سارة', 'سارة أحمد', 'الدور', 'الموظفة', 'المديرة']);
    $page->assertSee('10.0.0.7 · هاتف · Chrome/131.0.6778.81');
});

/* ---------- AC-2 ---------- */

it('US-017 AC-2 the screen has no action that changes or deletes a line', function () {
    $line = lineAt('2026-12-23 10:00:00', Audit::LOGIN, $this->manager);

    $html = auditPage()->call('openLine', $line->id)->html();
    foreach (['حذف', 'تعديل السجل', 'wire:click="delete', 'wire:click="save', 'wire:click="update'] as $text) {
        expect($html)->not->toContain($text);
    }

    $methods = array_map(fn ($m) => $m->name, (new ReflectionClass(AuditLogPage::class))->getMethods(ReflectionMethod::IS_PUBLIC));
    expect(array_intersect($methods, ['delete', 'save', 'update', 'edit', 'remove', 'destroy']))->toBe([]);
});

it('US-017 AC-2 MySQL refuses to change or delete a line, through the model or directly', function () {
    $line = lineAt('2026-12-23 10:00:00', Audit::LOGIN, $this->manager);
    $count = AuditLog::count();

    expect(fn () => $line->update(['action' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => AuditLog::whereKey($line->id)->update(['action' => 'x']))->toThrow(QueryException::class, '45000')
        ->and(fn () => DB::table('audit_logs')->where('id', $line->id)->delete())->toThrow(QueryException::class, 'cannot be deleted')
        ->and(fn () => DB::statement('DELETE FROM audit_logs'))->toThrow(QueryException::class, '45000');

    expect($line->fresh()->action)->toBe(Audit::LOGIN)->and(AuditLog::count())->toBe($count);
});

it('US-017 AC-2 lines are kept: two-year-old lines stay and no scheduled job prunes them', function () {
    $old = lineAt('2024-12-20 10:00:00', Audit::LOGIN, $this->manager);

    Artisan::call('schedule:list');
    expect(strtolower(Artisan::output()))->not->toContain('prune')->not->toContain('audit');

    expect(AuditLog::find($old->id))->not->toBeNull();
    auditPage()->set('draft', ['created_at' => ['from' => '20/12/2024', 'to' => '20/12/2024']])->call('applyFilters')
        ->assertSee('20/12/2024 10:00 ص');
});

/* ---------- AC-3 ---------- */

it('US-017 AC-3 staff and warehouse: no menu link, no screen, no export (checked on the server)', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $this->souq->id]);

    expect(Navigation::rolesFor('SET-10'))->not->toContain($role->value);
    $this->actingAs($u)->get('/settings/audit')->assertForbidden();
    Livewire::actingAs($u)->test(AuditLogPage::class)->assertForbidden();

    // a request made by hand to the screen's export action is refused as well
    $snapshot = Livewire::actingAs($this->manager)->test(AuditLogPage::class)->snapshot;
    $this->actingAs($u)->withHeaders(['X-Livewire' => 'true'])->postJson(app('livewire')->getUpdateUri(), [
        'components' => [['snapshot' => json_encode($snapshot), 'updates' => [], 'calls' => [['path' => '', 'method' => 'export', 'params' => []]]]],
    ])->assertForbidden();
    expect(AuditLog::where('action', Audit::EXPORT)->exists())->toBeFalse();
})->with([Role::EM, Role::WH]);

it('US-017 AC-3 SA and AD open SET-10', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $role === Role::SA ? null : $this->souq->id]);

    $this->actingAs($u)->get('/settings/audit')->assertOk()->assertSee('سجل التدقيق')->assertSee('تصدير');
})->with([Role::SA, Role::AD]);

/* ---------- SET-10 #1: period, filters, search, order ---------- */

it('US-017 the list shows today by default, newest first, with «لا توجد سجلات في هذه الفترة.» when empty', function () {
    auditPage()->assertSee('لا توجد سجلات في هذه الفترة.')->assertSee('الفترة: 23/12/2026 – 23/12/2026');

    lineAt('2026-12-22 23:50:00', Audit::LOGIN, $this->manager);   // yesterday
    lineAt('2026-12-23 08:00:00', 'logout', $this->manager);
    lineAt('2026-12-23 12:00:00', Audit::LOGIN, $this->manager);

    seeInOrder(auditPage(), ['23/12/2026 12:00 م', '23/12/2026 8:00 ص']);
    auditPage()->assertDontSee('22/12/2026 11:50 م')->assertSee('2 نتيجة');
});

it('US-017 the period: E-016 when the end is before the start, E-760 when longer than a year', function () {
    auditPage()->set('draft', ['created_at' => ['from' => '10/12/2026', 'to' => '01/12/2026']])->call('applyFilters')
        ->assertHasErrors(['draft.created_at.to' => msg('E-016')]);

    auditPage()->set('draft', ['created_at' => ['from' => '01/12/2025', 'to' => '02/12/2026']])->call('applyFilters')
        ->assertHasErrors(['draft.created_at.to' => msg('E-760')]);

    auditPage()->set('draft', ['created_at' => ['from' => '02/12/2025', 'to' => '02/12/2026']])->call('applyFilters')
        ->assertHasNoErrors()->assertSee('الفترة: 02/12/2025 – 02/12/2026');
});

it('US-017 filters by user, action and record type', function () {
    $rana = User::factory()->create(['name' => 'رنا']);
    $branch = Branch::create(['name' => 'فرع المول', 'sort' => 2]);   // a create line by دانيا, today
    lineAt('2026-12-23 11:00:00', Audit::LOGIN, $rana, null, $rana);
    $all = ['created_at' => ['from' => '23/12/2026', 'to' => '23/12/2026']];

    auditPage()->set('draft', $all + ['user_id' => [(string) $rana->id]])->call('applyFilters')
        ->assertSee('رنا')->assertDontSee('فرع المول')->assertSee('المستخدم: رنا');

    auditPage()->set('draft', $all + ['action' => ['create']])->call('applyFilters')
        ->assertSee('فرع المول')->assertSee('الإجراء: إنشاء');

    auditPage()->set('draft', $all + ['entity_type' => [Branch::class]])->call('applyFilters')
        ->assertSee('فرع المول')->assertSee('نوع السجل: فرع')->assertSee('1 نتيجة');
});

it('US-017 the search looks in the reference, without minding hamza forms', function () {
    $type = EventType::create(['name' => 'إشهار', 'sort' => 1]);
    $booking = Booking::factory()->create(['number' => 'DB-2026-0077', 'branch_id' => $this->souq->id]);
    lineAt('2026-12-23 10:00:00', Audit::UPDATE, $booking, [Audit::row('السعر النهائي', '500', '450')]);

    auditPage()->set('search', 'اشهار')->assertSee('أنواع المناسبات')->assertDontSee('DB-2026-0077')->assertSee('1 نتيجة')
        ->set('search', '0077')->assertSee('DB-2026-0077')->assertDontSee('أنواع المناسبات');
});

/* ---------- SET-10 #2, #3: row and reference ---------- */

it('US-017 the reference opens the record screen; a deleted record shows E-904', function () use ($toast) {
    $type = EventType::create(['name' => 'عرس', 'sort' => 1]);
    $line = AuditLog::where('entity_type', EventType::class)->first();

    auditPage()->assertSeeHtml('data-ref')->call('openRef', $line->id)->assertRedirect(url('/settings/lists').'?tab=event-types');

    $type->delete();   // to the recycle bin
    auditPage()->call('openRef', $line->id)->assertDispatched('dania-toast', $toast('E-904'))->assertNoRedirect();
    auditPage()->call('openLine', 99999)->assertDispatched('dania-toast', $toast('E-904'))->assertSet('lineId', null);
});

/* ---------- SET-10 #4: export ---------- */

it('US-017 «تصدير» downloads the list with S-003 and is the only line this screen writes', function () use ($toast) {
    lineAt('2026-12-23 10:00:00', Audit::LOGIN, $this->manager);
    $before = AuditLog::count();

    $page = auditPage()->call('openLine', AuditLog::first()->id)->call('closeLine')->set('search', 'دا');
    expect(AuditLog::count())->toBe($before);   // opening, closing and searching write nothing

    $page->call('export')->assertDispatched('dania-toast', $toast('S-003'))->assertFileDownloaded('سجل التدقيق_2026-12-23.xlsx');

    $line = AuditLog::latest('id')->first();
    expect(AuditLog::count())->toBe($before + 1)->and($line->action)->toBe(Audit::EXPORT)
        ->and($line->changes['list'])->toBe('سجل التدقيق')->and($line->changes['filters'])->toBe(['الفترة: 23/12/2026 – 23/12/2026']);

    auditPage()->call('clearSearch')->assertSee('القائمة: — ← سجل التدقيق');   // the search stays for the session (A-21)
});

it('US-017 «تصدير» with nothing to export shows E-019', function () use ($toast) {
    auditPage()->set('draft', ['created_at' => ['from' => '01/01/2026', 'to' => '02/01/2026']])->call('applyFilters')
        ->call('export')->assertDispatched('dania-toast', $toast('E-019'))->assertNoFileDownloaded();
});

/* ---------- system check of 28-12-2026 ---------- */

it('US-017 every action the code writes has an Arabic name', function () {
    $keys = array_values((new ReflectionClass(Audit::class))->getConstants());
    foreach (File::allFiles(app_path()) as $file) {
        preg_match_all("/Audit::log\\(\\s*'([a-z_]+)'/", $file->getContents(), $m);
        $keys = [...$keys, ...$m[1]];
        if (preg_match("/function docAudit\\(\\).*?return \\['([a-z_]+)'/s", $file->getContents(), $m)) {
            $keys = [...$keys, 'print_'.$m[1], 'download_'.$m[1]];
        }
    }

    $keys = array_unique(array_filter($keys, fn ($k) => is_string($k) && $k !== Audit::NONE));
    expect(array_values(array_diff($keys, array_keys(__('audit.actions')))))->toBe([])
        ->and($keys)->toContain('complete', 'print_salary', 'login_failed');
});

it('US-017 a customer, a payable, a commission, a sale product and a message have their type, name and screen', function () {
    $booking = Booking::factory()->create(['branch_id' => $this->souq->id]);
    $noName = Customer::factory()->create(['name' => null, 'phone' => '962791112233']);
    $payable = Payable::factory()->create(['description' => 'أجرة توصيل']);
    $item = BookingItem::factory()->create(['booking_id' => $booking->id, 'name_snapshot' => 'شمع معطّر']);
    $commission = Commission::create(['user_id' => $this->manager->id, 'month' => '2026-12', 'kind' => CommissionKind::Henna, 'source_date' => '2026-12-23', 'base_fils' => 40_000, 'rate' => 3000, 'amount_fils' => 12_000]);
    $supplier = Supplier::factory()->create(['name' => 'أضواء إربد']);

    $seen = fn ($record) => (function (AuditLog $l) {
        $ref = DB::table('audit_logs')->where('id', $l->id)->selectRaw(AuditTrail::refSql().' AS r')->value('r');

        return [AuditTrail::typeLabel($l->entity_type), $ref, AuditTrail::url($l)];
    })(lineAt('2026-12-23 12:00:00', 'update', $record));

    expect($seen($noName))->toBe(['عميل', '962791112233', route('cus03', $noName->id)])
        ->and($seen($payable))->toBe(['مستحق', 'أجرة توصيل', url('/finance/payments')])
        ->and($seen($item))->toBe(['بند حجز', 'شمع معطّر', route('bkg07', $booking->id)])
        ->and($seen($commission))->toBe(['عمولة', null, url('/commissions')])
        ->and($seen($supplier))->toBe(['مورد', 'أضواء إربد', route('sup03', $supplier->id)])
        ->and(AuditTrail::typeLabel(Message::class))->toBe('رسالة');
});
