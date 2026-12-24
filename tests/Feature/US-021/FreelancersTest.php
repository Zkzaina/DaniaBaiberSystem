<?php

/*
 * US-021 · FRL-01 الفري لانسرز and FRL-02 نموذج فري لانسر.
 * AC-2 and AC-6 were moved to US-037-a by the review because booking_assignments did not exist yet; the FOUNDATION
 * PR has since created it, so they are tested here too, on assignment rows made by the factory.
 */

use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Livewire\Freelancers\FreelancerForm;
use App\Livewire\Freelancers\FreelancersPage;
use App\Livewire\Settings\RecycleBinPage;
use App\Models\AuditLog;
use App\Models\BookingAssignment;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Payable;
use App\Models\User;
use App\Support\ArabicText;
use App\Support\Audit;
use App\Support\Search\FreelancerGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->em = User::factory()->role(Role::EM)->create();
    $this->ad = User::factory()->role(Role::AD)->create();
    $this->tabla = FreelancerRole::factory()->create(['name' => 'طبالة', 'sort' => 1]);
    $this->henna = FreelancerRole::factory()->create(['name' => 'رسامة حنة', 'sort' => 2]);
});

function frlList(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->em)->test(FreelancersPage::class);
}

function frlForm(?User $as = null, array $open = [])
{
    return Livewire::actingAs($as ?? test()->em)->test(FreelancerForm::class)->call('openForm', ...$open);
}

function frlIds($lw): array
{
    return $lw->instance()->listRows->pluck('id')->all();
}

function frlXlsx($lw): array
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
    file_put_contents($path, base64_decode(data_get($lw->effects, 'download.content')));
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    unlink($path);

    return $rows;
}

function frlAssign(Freelancer $f, FreelancerRole $role, int $fils): BookingAssignment
{
    return BookingAssignment::factory()->create([
        'person_type' => PersonType::Freelancer, 'user_id' => null, 'freelancer_id' => $f->id, 'role_id' => $role->id, 'amount_fils' => $fils,
    ]);
}

$toast = fn (string $code, array $vars = []) => fn ($e, $p) => $p['text'] === msg($code, $vars);

/* ---------- FRL-01 ---------- */

it('US-021 AC-1 the role filter «طبالة» lists only freelancers who have the role «طبالة»', function () {
    $a = Freelancer::factory()->withRole($this->tabla)->create(['name' => 'أبو علي']);
    $b = Freelancer::factory()->withRole($this->tabla)->withRole($this->henna)->create(['name' => 'بيان']);
    Freelancer::factory()->withRole($this->henna)->create(['name' => 'دعاء']);

    $lw = frlList()->call('clearFilters')->call('openFilters')->set('draft.role', [(string) $this->tabla->id])->call('applyFilters');

    expect(frlIds($lw))->toBe([$a->id, $b->id])
        ->and($lw->instance()->listChips())->toContain(['key' => 'role', 'value' => (string) $this->tabla->id, 'text' => 'الدور: طبالة']);
});

it('US-021 AC-2 a freelancer with an earlier assignment cannot be deleted: E-351', function () use ($toast) {
    $f = Freelancer::factory()->withRole($this->tabla)->create();
    frlAssign($f, $this->tabla, 20_000);

    frlList()->call('canDelete', $f->id)->assertReturned(false)->assertDispatched('dania-toast', $toast('E-351'));
    frlList()->call('delete', $f->id)->assertDispatched('dania-toast', $toast('E-351'));

    expect($f->fresh()->trashed())->toBeFalse();
});

it('US-021 an assignment in a deleted booking, or a payable alone, also blocks the delete (gap log)', function (string $kind) use ($toast) {
    $f = Freelancer::factory()->withRole($this->tabla)->create();
    if ($kind === 'deleted assignment') {
        frlAssign($f, $this->tabla, 0)->delete();
    } else {
        Payable::factory()->create(['type' => PayableType::Freelancer, 'freelancer_id' => $f->id, 'user_id' => null]);
    }

    frlList()->call('delete', $f->id)->assertDispatched('dania-toast', $toast('E-351'));
    expect($f->fresh()->trashed())->toBeFalse();
})->with(['deleted assignment', 'payable']);

it('US-021 «حذف» of a freelancer with no assignments moves him to the trash with S-002 and one audit line', function () use ($toast) {
    $f = Freelancer::factory()->withRole($this->tabla)->create(['name' => 'عمر الجراح']);

    frlList()->call('canDelete', $f->id)->assertReturned(true);
    frlList()->call('delete', $f->id)->assertDispatched('dania-toast', $toast('S-002'));

    expect($f->fresh()->trashed())->toBeTrue()
        ->and(AuditLog::where('action', Audit::DELETE)->where('entity_id', $f->id)->sole()->changes)
        ->toEqual([Audit::row(Audit::NONE, 'عمر الجراح', 'سلة المحذوفات')]);
});

it('US-021 AC-3 the shared «assignable freelancers» query returns active freelancers not in the trash only', function () {
    $on = Freelancer::factory()->create(['name' => 'أم خالد']);
    $off = Freelancer::factory()->inactive()->create(['name' => 'آية']);
    $gone = Freelancer::factory()->create(['name' => 'ريم']);
    $gone->delete();

    expect(Freelancer::assignable()->pluck('id')->all())->toBe([$on->id]);

    frlList()->call('setActive', $on->id, false);
    expect(Freelancer::assignable()->pluck('id')->all())->toBe([]);
});

it('US-021 «تعطيل» (after C-351) and «تفعيل»: S-352, S-353 and an audit line each', function () use ($toast) {
    $f = Freelancer::factory()->create(['name' => 'لمى']);

    frlList()->call('setActive', $f->id, false)->assertDispatched('dania-toast', $toast('S-352', ['الاسم' => 'لمى']));
    expect($f->fresh()->is_active)->toBeFalse()->and($f->fresh()->version)->toBe(2);

    frlList()->call('setActive', $f->id, true)->assertDispatched('dania-toast', $toast('S-353', ['الاسم' => 'لمى']));
    expect($f->fresh()->is_active)->toBeTrue();

    expect(AuditLog::where('entity_id', $f->id)->whereIn('action', ['disable', 'activate'])->orderBy('id')->get()->map(fn ($l) => [$l->action, $l->changes])->all())
        ->toEqual([
            ['disable', [Audit::row('الحالة', 'نشط', 'غير نشط')]],
            ['activate', [Audit::row('الحالة', 'غير نشط', 'نشط')]],
        ]);
});

it('US-021 the menu asks C-351 with the name and 0 upcoming assignments until US-037-a', function () {
    $f = Freelancer::factory()->create(['name' => 'سوار']);

    frlList()->assertSeeHtml('code: \'C-351\'')->assertSeeHtml('\'العدد\': 0');
    expect(msg('C-351', ['الاسم' => 'سوار', 'العدد' => 0]))->toBe('تعطيل سوار؟ لن يظهر عند التعيين، وتبقى تعييناته الحالية (0 قادمة).')
        ->and($f->upcomingCount())->toBe(0);
});

it('US-021 the status filter starts at «نشط», and «غير نشط» lists the others', function () {
    $on = Freelancer::factory()->create(['name' => 'أ']);
    $off = Freelancer::factory()->inactive()->create(['name' => 'ب']);

    $lw = frlList();
    expect(frlIds($lw))->toBe([$on->id])
        ->and($lw->instance()->listChips())->toHaveCount(1)->and($lw->instance()->listChips()[0]['text'])->toBe('الحالة: نشط');

    $lw->call('openFilters')->set('draft.st', '0')->call('applyFilters');
    expect(frlIds($lw))->toBe([$off->id]);
});

it('US-021 search by name (any hamza) and by number, sorted by name', function () {
    $a = Freelancer::factory()->create(['name' => 'إسراء الطويسي', 'whatsapp' => '962791234567']);
    $b = Freelancer::factory()->create(['name' => 'اسراء محمد']);
    Freelancer::factory()->create(['name' => 'هيفاء']);

    expect(frlIds(frlList()->call('clearFilters')->set('search', 'أسراء')))->toEqualCanonicalizing([$a->id, $b->id])
        ->and(frlIds(frlList()->set('search', '0791234567')))->toBe([$a->id]);
});

it('US-021 the columns: roles as chips, status, 0 assignments this month, and the unpaid dues from payables', function () {
    $f = Freelancer::factory()->withRole($this->tabla, 20_000)->create(['name' => 'فرقة النشامى']);
    Payable::factory()->create(['type' => PayableType::Freelancer, 'freelancer_id' => $f->id, 'user_id' => null, 'amount_fils' => 50_000, 'paid_fils' => 10_000, 'status' => PayableStatus::Due]);

    frlList()->assertSee('فرقة النشامى')->assertSee('طبالة')->assertSee('نشط')->assertSee(money(40_000));

    $lw = frlList()->call('openFilters')->set('draft.dues', true)->call('applyFilters');
    expect(frlIds($lw))->toBe([$f->id]);
});

it('US-021 the empty list says «لا يوجد فري لانسرز بعد.» with «+ فري لانسر»', function () {
    frlList()->assertSee('لا يوجد فري لانسرز بعد.')->assertDontSee('لا توجد نتائج مطابقة.')->assertSeeHtml('open-freelancer-form');   // with the default «نشط» filter on
    Freelancer::factory()->inactive()->create();
    frlList()->assertSee('لا توجد نتائج مطابقة.');
});

it('US-021 export «الفري لانسرز» adds the usual fees, the total paid and the notes, with an audit line', function () use ($toast) {
    $f = Freelancer::factory()->withRole($this->tabla, 20_000)->withRole($this->henna)->create(['name' => 'أم خالد', 'whatsapp' => '962791234567', 'notes' => 'مساءً فقط']);
    Payable::factory()->create(['type' => PayableType::Freelancer, 'freelancer_id' => $f->id, 'user_id' => null, 'amount_fils' => 25_000, 'paid_fils' => 25_000, 'status' => PayableStatus::Paid]);

    $lw = frlList()->call('export')->assertDispatched('dania-toast', $toast('S-003'));
    $rows = frlXlsx($lw);

    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toBe(['الاسم', 'رقم واتساب', 'الأدوار', 'الأجور المعتادة', 'الحالة', 'تعيينات هذا الشهر', 'المستحق غير المدفوع', 'إجمالي المدفوع', 'الملاحظات'])
        ->and($rows[1])->toBe(['أم خالد', '079 123 4567', 'طبالة، رسامة حنة', 'طبالة '.money(20_000).'، رسامة حنة —', 'نشط', 0, 0, 25, 'مساءً فقط']);
    expect(AuditLog::where('action', Audit::EXPORT)->sole()->changes)->toMatchArray(['list' => 'الفري لانسرز', 'rows' => 1]);
});

it('US-021 export with nothing matching: E-019', function () use ($toast) {
    frlList()->call('export')->assertDispatched('dania-toast', $toast('E-019'));
});

it('US-021 WH is refused FRL-01 and FRL-02 on the server; SA, AD and EM open them', function () {
    $wh = User::factory()->role(Role::WH)->create();

    $this->actingAs($wh)->get(route('frl01'))->assertForbidden();
    Livewire::actingAs($wh)->test(FreelancersPage::class)->assertForbidden();
    Livewire::actingAs($wh)->test(FreelancerForm::class)->assertForbidden();

    foreach ([Role::SA, Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('frl01'))->assertOk()->assertSee('الفري لانسرز');
    }
});

it('US-021 a row opens FRL-03, «قيد البناء» until US-022', function () {
    $f = Freelancer::factory()->create();

    frlList()->assertSeeHtml('/freelancers\\/'.$f->id);
    $this->actingAs($this->em)->get(route('frl03', $f))->assertOk()->assertSee('قيد البناء');
});

/* ---------- FRL-02 ---------- */

it('US-021 AC-4 a role that does not exist: not offered to EM in the full form, offered in the short form', function () {
    $full = frlForm()->set('newRole', 'دبكة');
    expect($full->instance()->canAddRole())->toBeFalse()
        ->and($full->instance()->newRoleOffer())->toBeNull();
    $full->assertDontSee('إضافة «دبكة» كدور جديد');

    $short = frlForm(null, [null, true])->set('newRole', 'دبكة');
    expect($short->instance()->newRoleOffer())->toBe('إضافة «دبكة» كدور جديد');
    $short->assertSee('إضافة «دبكة» كدور جديد');

    $short->call('addNewRole')->set('name', 'سائد')->set('whatsapp', '0791112223')->call('save')->assertHasNoErrors();
    $role = FreelancerRole::where('name', 'دبكة')->sole();
    expect(Freelancer::where('name', 'سائد')->sole()->roles->pluck('id')->all())->toBe([$role->id])
        ->and(AuditLog::where('action', 'add_role')->sole()->changes)->toEqual([Audit::row('الدور', null, 'دبكة')]);
});

it('US-021 AC-4 the server refuses a new role from EM in the full form', function () {
    frlForm()->call('addNewRole')->assertForbidden();

    frlForm()->set('newRoles', ['n1' => 'دبكة'])->set('picked', ['n1'])
        ->set('name', 'سائد')->set('whatsapp', '0791112223')->call('save')->assertForbidden();
    expect(FreelancerRole::where('name', 'دبكة')->exists())->toBeFalse();
});

it('US-021 AD adds a new role in the full form; it is made in SET-04 only on «حفظ»', function () {
    $form = frlForm($this->ad)->set('newRole', 'منظمة');
    expect($form->instance()->newRoleOffer())->toBe('إضافة «منظمة» كدور جديد');

    $form->call('addNewRole');
    expect(FreelancerRole::where('name', 'منظمة')->exists())->toBeFalse();

    $form->set('name', 'ريم')->set('whatsapp', '0791112224')->set('fees.n1', '15')->call('save')->assertHasNoErrors();
    $role = FreelancerRole::where('name', 'منظمة')->sole();
    expect($role->is_active)->toBeTrue()
        ->and(Freelancer::where('name', 'ريم')->sole()->feeMap())->toBe([$role->id => 15_000]);
});

it('US-021 a typed role that already exists is not offered as new (any hamza)', function () {
    expect(frlForm($this->ad)->set('newRole', 'طباله')->instance()->newRoleOffer())->toBeNull();
});

it('US-021 AC-5 a WhatsApp number used by another freelancer: E-352 with his name', function () {
    Freelancer::factory()->create(['name' => 'أبو علي', 'whatsapp' => '962791234567']);

    $form = frlForm()->set('name', 'جديد')->set('whatsapp', '+962 79 123 4567')->call('toggleRole', $this->tabla->id)->call('save');
    expect($form->errors()->first('whatsapp'))->toBe(msg('E-352', ['الاسم' => 'أبو علي']))
        ->and(Freelancer::count())->toBe(1);
});

it('US-021 a number of a freelancer in the trash can be used again', function () {
    Freelancer::factory()->create(['whatsapp' => '962791234567'])->delete();

    frlForm()->set('name', 'جديد')->set('whatsapp', '0791234567')->call('toggleRole', $this->tabla->id)->call('save')->assertHasNoErrors();
    expect(Freelancer::where('name', 'جديد')->sole()->whatsapp)->toBe('962791234567');
});

it('US-021 AC-6 a usual fee changed from 20 to 25 leaves earlier assignments at 20', function () {
    $f = Freelancer::factory()->withRole($this->henna, 20_000)->create(['name' => 'أم خالد']);
    $earlier = frlAssign($f, $this->henna, 20_000);

    frlForm(null, [$f->id])->assertSet('fees', [(string) $this->henna->id => '20'])
        ->set('fees.'.$this->henna->id, '25')->call('save')->assertHasNoErrors();

    expect($f->fresh()->feeMap())->toBe([$this->henna->id => 25_000])
        ->and($earlier->fresh()->amount_fils)->toBe(20_000);
    expect(AuditLog::where('action', Audit::UPDATE)->where('entity_id', $f->id)->sole()->changes)
        ->toEqual([Audit::row('الأدوار والأجور', 'رسامة حنة '.money(20_000), 'رسامة حنة '.money(25_000))]);
});

it('US-021 «حفظ» checks every field: E-001, E-002, E-353, E-004, E-009', function () {
    $form = frlForm()->call('save');
    expect($form->errors()->first('name'))->toBe(msg('E-001'))
        ->and($form->errors()->first('whatsapp'))->toBe(msg('E-001'))
        ->and($form->errors()->first('picked'))->toBe(msg('E-353'));

    $form = frlForm()->set('name', str_repeat('ا', 101))->set('whatsapp', '12345')->call('toggleRole', $this->tabla->id)
        ->set('fees.'.$this->tabla->id, '-1')->set('notes', str_repeat('ا', 1001))->call('save');
    expect($form->errors()->first('name'))->toBe(msg('E-009', ['الحد' => 100]))
        ->and($form->errors()->first('whatsapp'))->toBe(msg('E-002'))
        ->and($form->errors()->first('fees.'.$this->tabla->id))->toBe(msg('E-004'))
        ->and($form->errors()->first('notes'))->toBe(msg('E-009', ['الحد' => 1000]))
        ->and(Freelancer::count())->toBe(0);
});

it('US-021 a new freelancer is saved with S-351, his roles and fees, and a «إنشاء» line', function () use ($toast) {
    frlForm()->set('name', 'هيفاء عبد الله')->set('whatsapp', '0791234567')
        ->call('toggleRole', $this->tabla->id)->call('toggleRole', $this->henna->id)
        ->set('fees.'.$this->tabla->id, '20')->set('notes', 'تحب المواعيد المبكرة')
        ->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-351'))->assertDispatched('freelancer-saved');

    $f = Freelancer::sole();
    expect($f->only('name', 'whatsapp', 'notes', 'is_active'))->toBe(['name' => 'هيفاء عبد الله', 'whatsapp' => '962791234567', 'notes' => 'تحب المواعيد المبكرة', 'is_active' => true])
        ->and($f->feeMap())->toBe([$this->tabla->id => 20_000, $this->henna->id => null])
        ->and(AuditLog::where('action', Audit::CREATE)->where('entity_id', $f->id)->sole()->changes)->toEqual([Audit::row(Audit::NONE, null, 'هيفاء عبد الله')]);
});

it('US-021 the short form has name, number and one role only', function () {
    $form = frlForm(null, [null, true, 'طبالة'])->assertSet('picked', [(string) $this->tabla->id])
        ->assertDontSee('الأجر المعتاد لكل دور')->assertDontSee('ملاحظات');

    $form->call('toggleRole', $this->henna->id)->assertSet('picked', [(string) $this->henna->id]);
});

it('US-021 an edit writes one line per changed field, with the roles and fees', function () {
    $f = Freelancer::factory()->withRole($this->tabla, 20_000)->create(['name' => 'عمر', 'whatsapp' => '962791234567']);

    frlForm($this->ad, [$f->id])->set('name', 'عمر الجراح')->set('whatsapp', '0781234567')->call('toggleRole', $this->henna->id)
        ->set('is_active', false)->call('save')->assertHasNoErrors();

    expect(AuditLog::where('action', Audit::UPDATE)->where('entity_id', $f->id)->sole()->changes)->toEqual([
        Audit::row('الاسم', 'عمر', 'عمر الجراح'),
        Audit::row('رقم واتساب', '079 123 4567', '078 123 4567'),
        Audit::row('الحالة', 'نشط', 'غير نشط'),
        Audit::row('الأدوار والأجور', 'طبالة '.money(20_000), 'طبالة '.money(20_000).'، رسامة حنة'),
    ]);
});

it('US-021 nothing changed: no audit line and the version stays', function () {
    $f = Freelancer::factory()->withRole($this->tabla, 20_000)->create();

    frlForm(null, [$f->id])->call('save')->assertHasNoErrors();
    expect($f->fresh()->version)->toBe(1)->and(AuditLog::where('action', Audit::UPDATE)->count())->toBe(0);
});

it('US-021 E-905 when someone else saved first: the inputs stay and no new role is made', function () use ($toast) {
    $f = Freelancer::factory()->withRole($this->tabla)->create(['name' => 'قديم']);
    $form = frlForm($this->ad, [$f->id]);
    $f->update(['notes' => 'غيّرها غيري']);

    $form->set('name', 'جديد')->set('newRole', 'سائق')->call('addNewRole')->call('save')
        ->assertDispatched('dania-toast', $toast('E-905'))->assertSet('open', true)->assertSet('name', 'جديد');
    expect($f->fresh()->name)->toBe('قديم')->and(FreelancerRole::where('name', 'سائق')->exists())->toBeFalse();
});

it('US-021 a role in use by a freelancer cannot be deleted from SET-04 (E-807)', function () {
    Freelancer::factory()->withRole($this->tabla)->create();
    expect($this->tabla->isInUse())->toBeTrue()->and($this->henna->isInUse())->toBeFalse();
});

it('US-021 the general search finds a freelancer by name, number and role, and opens FRL-03', function () {
    $f = Freelancer::factory()->withRole($this->henna)->create(['name' => 'أم خالد', 'whatsapp' => '962791234567']);
    $group = new FreelancerGroup;

    $find = fn (string $t) => $group->matching(ArabicText::normalize($t), ArabicText::digits($t), $t)->pluck('id')->all();
    expect($find('ام خالد'))->toBe([$f->id])
        ->and($find('1234567'))->toBe([$f->id])
        ->and($find('حنه'))->toBe([$f->id])
        ->and($group->url($f))->toBe(route('frl03', $f));
});

/* ---------- SET-09 · سلة المحذوفات (US-016) ---------- */

it('US-021 a deleted freelancer is in the recycle bin and comes back with his roles', function () {
    $f = Freelancer::factory()->withRole($this->tabla, 20_000)->create(['name' => 'دعاء محمد', 'whatsapp' => '962791110005']);
    frlList()->call('delete', $f->id);

    $bin = Livewire::actingAs($this->ad)->test(RecycleBinPage::class)
        ->assertSeeHtml('data-row="freelancer:'.$f->id.'"')->assertSee('فري لانسر')->assertSee('دعاء محمد');
    $bin->set('search', '0791110005')->assertSeeHtml('data-row="freelancer:'.$f->id.'"');

    $bin->call('restore', 'freelancer:'.$f->id)->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('S-808', ['الاسم' => 'دعاء محمد']));
    expect($f->fresh()->trashed())->toBeFalse()->and($f->fresh()->feeMap())->toBe([$this->tabla->id => 20_000]);
});

it('US-021 a deleted freelancer whose number now belongs to another is not restored (E-813)', function () {
    $old = Freelancer::factory()->create(['whatsapp' => '962791110006']);
    $old->delete();
    Freelancer::factory()->create(['whatsapp' => '962791110006']);

    Livewire::actingAs($this->ad)->test(RecycleBinPage::class)->call('restore', 'freelancer:'.$old->id)
        ->assertDispatched('dania-toast', fn ($e, $p) => $p['text'] === msg('E-813', ['القيمة' => '079 111 0006']));
    expect($old->fresh()->trashed())->toBeTrue();
});
