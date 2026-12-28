<?php

/*
 * US-082 · COM-02 «كشف الراتب الشهري»: the salary statement of one staff member for one month.
 * AC-1: base 300 JOD, commissions 50, henna 12 and an adjustment of −20 → the saved total is 342 JOD.
 * AC-2: a paid statement is read-only; a save is refused on the server with E-780.
 * AC-3: marking a statement «مصروف» writes no box movement (A-66).
 * Extra rules: E-781 for a future month, E-005 for a future payment date, E-905 for a stale version, the reason of
 * C-781, the automatic adjustment lines in the total, figures frozen on «مصروف», roles (WH refused, EM reads only her own
 * statement) and the print preview.
 */

use App\Enums\CommissionKind;
use App\Enums\Role;
use App\Livewire\Commissions\SalaryPage;
use App\Models\Branch;
use App\Models\Commission;
use App\Models\PayrollSheet;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\SalaryStatements;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'ليلى الحسن', 'base_salary_fils' => 250_000]);
    $this->otherEm = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'مريم الخطيب']);
    $this->ad = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]);
    $this->sa = User::factory()->role(Role::SA)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['branch_id' => $this->souq->id]);
});

/** One commission line of a month with a given amount (fils); the base and rate are not read by the statement. */
function salLine(User $user, string $month, CommissionKind $kind, int $amount, ?string $day = null): Commission
{
    return Commission::create([
        'user_id' => $user->id,
        'month' => $month,
        'kind' => $kind,
        'booking_id' => null,
        'source_date' => $day ?? $month.'-15',
        'base_fils' => 0,
        'rate' => 0,
        'amount_fils' => $amount,
    ]);
}

/** Marks a statement «مصروف» on the given day, as SA or AD would. */
function salMarkPaid(PayrollSheet $sheet, User $actor, string $day = '2026-12-10'): void
{
    SalaryStatements::markPaid($sheet->id, (int) $sheet->fresh()->version, CarbonImmutable::parse($day, 'Asia/Amman'), $actor);
}

/** The refusal code of a statement action, or null when it passed. */
function salRefusal(callable $action): ?string
{
    try {
        $action();
    } catch (Refusal $e) {
        return $e->refusal[0];
    }

    return null;
}

it('US-082 AC-1 the statement adds the base, commissions, henna and adjustments into the saved total', function () {
    salLine($this->em, '2026-12', CommissionKind::Commission, 50_000);
    salLine($this->em, '2026-12', CommissionKind::Henna, 12_000);

    Livewire::actingAs($this->ad)->test(SalaryPage::class, ['user' => $this->em->id])
        ->set('base', '300')
        ->call('addRow')
        ->set('rows.0.label', 'خصم سلفة')
        ->set('rows.0.amount', '-20')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee(Money::format(342_000));

    $sheet = PayrollSheet::where('user_id', $this->em->id)->where('month', '2026-12')->firstOrFail();
    expect((int) $sheet->base_salary_fils)->toBe(300_000)
        ->and(SalaryStatements::figures($sheet))->toMatchArray([
            'base' => 300_000, 'commission' => 50_000, 'henna' => 12_000, 'adjustments' => -20_000, 'total' => 342_000,
        ]);
});

it('US-082 AC-2 a paid statement is read only and a save is refused with E-780', function () {
    $sheet = SalaryStatements::open($this->em, '2026-12');
    salMarkPaid($sheet, $this->ad);

    Livewire::actingAs($this->ad)->test(SalaryPage::class, ['user' => $this->em->id])
        ->assertDontSeeHtml('data-save')
        ->assertDontSeeHtml('data-add-row')
        ->assertSee('إلغاء التأشير');

    expect(salRefusal(fn () => SalaryStatements::save($sheet->id, (int) $sheet->fresh()->version, 100_000, [], $this->ad)))
        ->toBe('E-780');
});

it('US-082 AC-3 marking a statement «مصروف» writes no box movement', function () {
    salLine($this->em, '2026-12', CommissionKind::Commission, 50_000);
    $before = Transaction::count();

    $sheet = SalaryStatements::open($this->em, '2026-12');
    salMarkPaid($sheet, $this->ad);

    expect(Transaction::count())->toBe($before)
        ->and($sheet->fresh()->status)->toBe('paid')
        ->and((int) $sheet->fresh()->total_fils)->toBe(250_000 + 50_000);
});

it('US-082 the automatic adjustment lines of the month count in the total', function () {
    salLine($this->em, '2026-12', CommissionKind::Commission, 50_000);
    salLine($this->em, '2026-12', CommissionKind::Adjustment, -4_000);

    $sheet = SalaryStatements::open($this->em, '2026-12');

    expect(SalaryStatements::figures($sheet))->toMatchArray(['adjustments' => -4_000, 'total' => 250_000 + 50_000 - 4_000]);
});

it('US-082 E-781 a future month cannot be marked «مصروف»', function () {
    $sheet = SalaryStatements::open($this->em, '2027-01');

    expect(salRefusal(fn () => salMarkPaid($sheet, $this->ad)))->toBe('E-781');
});

it('US-082 E-005 a payment date after today is refused', function () {
    $sheet = SalaryStatements::open($this->em, '2026-12');

    expect(salRefusal(fn () => salMarkPaid($sheet, $this->ad, '2026-12-11')))->toBe('E-005');
});

it('US-082 E-905 a save from a form that opened before the last change is refused', function () {
    $sheet = SalaryStatements::open($this->em, '2026-12');
    SalaryStatements::save($sheet->id, (int) $sheet->version, 300_000, [], $this->ad);

    expect(salRefusal(fn () => SalaryStatements::save($sheet->id, (int) $sheet->version, 310_000, [], $this->ad)))
        ->toBe('E-905')
        ->and((int) $sheet->fresh()->version)->toBe(2);
});

it('US-082 a change of the adjustments alone also takes the version up', function () {
    $sheet = SalaryStatements::open($this->em, '2026-12');
    SalaryStatements::save($sheet->id, 1, 250_000, [['id' => null, 'label' => 'مكافأة', 'amount' => 10_000]], $this->ad);

    expect((int) $sheet->fresh()->version)->toBe(2);
});

it('US-082 the figures of a paid statement stay as they were when it was marked', function () {
    salLine($this->em, '2026-12', CommissionKind::Commission, 50_000);
    $sheet = SalaryStatements::open($this->em, '2026-12');
    salMarkPaid($sheet, $this->ad);
    $total = SalaryStatements::figures($sheet->fresh())['total'];

    salLine($this->em, '2026-12', CommissionKind::Henna, 12_000);

    expect(SalaryStatements::figures($sheet->fresh())['total'])->toBe($total)
        ->and($total)->toBe(250_000 + 50_000);
});

it('US-082 «إلغاء التأشير» needs a reason and reopens the statement for SA and AD', function () {
    $sheet = SalaryStatements::open($this->em, '2026-12');
    salMarkPaid($sheet, $this->ad);

    Livewire::actingAs($this->ad)->test(SalaryPage::class, ['user' => $this->em->id])
        ->call('openUnmark')
        ->set('reason', '')
        ->call('unmark')
        ->assertHasErrors(['reason']);

    SalaryStatements::unmark($sheet->id, (int) $sheet->fresh()->version, 'خطأ في تاريخ الصرف', $this->sa);

    expect($sheet->fresh()->status)->toBe('open')
        ->and($sheet->fresh()->total_fils)->toBeNull();
});

it('US-082 only SA and AD write: EM and WH cannot save, mark or unmark', function () {
    $sheet = SalaryStatements::open($this->em, '2026-12');

    expect(fn () => SalaryStatements::save($sheet->id, 1, 1_000, [], $this->em))->toThrow(HttpException::class);
    expect(fn () => SalaryStatements::save($sheet->id, 1, 1_000, [], $this->wh))->toThrow(HttpException::class);
    expect(fn () => SalaryStatements::unmark($sheet->id, 1, 'سبب', $this->em))->toThrow(HttpException::class);
});

it('US-082 an adjustment of zero is refused (E-003) and a label is required (E-001)', function () {
    Livewire::actingAs($this->ad)->test(SalaryPage::class, ['user' => $this->em->id])
        ->call('addRow')
        ->set('rows.0.label', '')
        ->set('rows.0.amount', '0')
        ->call('save')
        ->assertHasErrors(['rows.0.label', 'rows.0.amount']);
});

it('US-082 EM opens her own statement read only; another EM and WH are refused', function () {
    Livewire::actingAs($this->em)->test(SalaryPage::class, ['user' => $this->em->id])
        ->assertDontSeeHtml('data-save')
        ->assertDontSeeHtml('data-add-row')
        ->assertDontSeeHtml('data-mark-paid');

    $this->actingAs($this->em)->get(route('com02', ['user' => $this->em->id]))->assertOk();
    $this->actingAs($this->otherEm)->get(route('com02', ['user' => $this->em->id]))->assertForbidden();
    $this->actingAs($this->wh)->get(route('com02', ['user' => $this->em->id]))->assertForbidden();
});

it('US-082 the print preview of the statement opens', function () {
    Livewire::actingAs($this->ad)->test(SalaryPage::class, ['user' => $this->em->id])
        ->call('openPrint')
        ->assertSet('printOpen', true);
});

it('US-082 «تأشير مصروف» reads the day as dd/mm/yyyy: E-001 when empty, E-005 when wrong, then the statement is paid', function () {
    $page = Livewire::actingAs($this->ad)->test(SalaryPage::class, ['user' => $this->em->id])
        ->call('openPaid')->assertSet('paidOn', '10/12/2026');

    $page->set('paidOn', '')->call('markPaid')->assertHasErrors('paidOn')->assertSee(msg('E-001'));
    $page->set('paidOn', '45/12/2026')->call('markPaid')->assertSee(msg('E-005'));
    $page->set('paidOn', '09/12/2026')->call('markPaid')->assertHasNoErrors();

    $sheet = PayrollSheet::query()->where('user_id', $this->em->id)->sole();
    expect($sheet->paid_on->toDateString())->toBe('2026-12-09');
});
