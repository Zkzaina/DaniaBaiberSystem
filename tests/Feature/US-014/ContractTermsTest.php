<?php

/*
 * US-014 · SET-06 نموذج العقد وشروطه: the five terms and the footer note, the shared terms block, «معاينة العقد»,
 * the HTML allow-list, «حفظ» and «إلغاء», E-009, E-905, the audit line, and SA/AD only.
 * Review change: contract printing (DOC-01) is US-052, so AC-1 and AC-4 are checked here on the shared terms block
 * and the preview; US-052 tests them again on the real contract.
 */

use App\Enums\Role;
use App\Livewire\Settings\ContractSettingsPage;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Setting;
use App\Models\User;
use App\Support\ContractTerms;
use App\Support\Navigation;
use App\Support\Printing\Printer;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Settings::forget();
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->manager = User::factory()->role(Role::AD)->create(['name' => 'دانيا', 'branch_id' => $this->souq->id]);
});

$toast = fn (string $code) => fn (string $e, array $p) => $p['text'] === msg($code);

function contractPage(?User $as = null)
{
    return Livewire::actingAs($as ?? test()->manager)->test(ContractSettingsPage::class);
}

function saveTerm(string $key, string $value): void
{
    Setting::updateOrCreate(['key' => $key], ['value' => $value]);
    Settings::forget();
}

/* ---------- AC-1 (on the shared terms block, review change) ---------- */

it('US-014 AC-1 after saving new cancellation terms, the terms block prints the new text, not a copy', function () use ($toast) {
    contractPage()->set('terms.terms_cancellation', '<p>يُرد نصف العربون عند الإلغاء.</p>')
        ->call('save')->assertHasNoErrors()->assertDispatched('dania-toast', $toast('S-001'));

    // a contract of any booking, old or new, renders the block at print time
    expect(Blade::render('<x-contract-terms />'))->toContain('<b>الإلغاء:</b> <p>يُرد نصف العربون عند الإلغاء.</p>');

    contractPage()->set('terms.terms_cancellation', '<p>لا يُرد العربون.</p>')->call('save');
    expect(Blade::render('<x-contract-terms />'))->toContain('لا يُرد العربون.')->not->toContain('يُرد نصف العربون');
});

it('US-014 AC-1 the terms block shows only the filled terms, in order, and the footer note', function () {
    saveTerm('terms_fines', '<b>غرامة</b> الكسر');
    saveTerm('terms_cancellation', 'إلغاء');
    saveTerm('footer_note', 'شكراً لثقتكم');

    $html = Blade::render('<x-contract-terms />');
    expect($html)->toContain('شروط التعامل')->toContain('<b>الغرامات:</b> <b>غرامة</b> الكسر')->toContain('شكراً لثقتكم')
        ->not->toContain('العربون:')->not->toContain('التأمين:')
        ->and(strpos($html, 'الإلغاء:'))->toBeLessThan(strpos($html, 'الغرامات:'));
});

/* ---------- AC-2 ---------- */

it('US-014 AC-2 cancellation terms over 3000 characters show E-009 and nothing is saved', function () {
    contractPage()->set('terms.terms_cancellation', '<p>'.str_repeat('ب', 3001).'</p>')
        ->call('save')->assertHasErrors(['terms.terms_cancellation' => msg('E-009', ['الحد' => 3000])]);

    expect(Setting::where('key', 'terms_cancellation')->exists())->toBeFalse();
});

it('US-014 AC-2 the limit counts visible characters, not tags; the footer note allows 300', function () {
    $bold = '<p>'.str_repeat('<b>ب</b>', 3000).'</p>';   // 3000 letters in more than 20,000 characters of HTML
    contractPage()->set('terms.terms_deposit', $bold)->call('save')->assertHasNoErrors();
    expect(ContractTerms::length(Settings::get('terms_deposit')))->toBe(3000);

    contractPage()->set('terms.footer_note', str_repeat('ب', 301))->call('save')
        ->assertHasErrors(['terms.footer_note' => msg('E-009', ['الحد' => 300])]);
    contractPage()->set('terms.footer_note', str_repeat('ب', 300))->call('save')->assertHasNoErrors();
});

/* ---------- AC-3 ---------- */

it('US-014 AC-3 «معاينة العقد» shows the unsaved text with sample data and saves nothing', function () {
    saveTerm('terms_security', 'النص المحفوظ');

    $page = contractPage()->set('terms.terms_security', '<p>نص <b>لم يُحفظ</b> بعد</p>')
        ->call('openPrint')->assertSet('printOpen', true);

    $html = $page->instance()->printPreview()['html'];
    expect($html)->toContain('عقد حجز')->toContain('بيانات العميل')->toContain('بيانات الحجز')
        ->toContain('<b>التأمين:</b> <p>نص <b>لم يُحفظ</b> بعد</p>')->not->toContain('النص المحفوظ')
        ->toContain('توقيع العميل');

    $page->assertSet('terms.terms_security', '<p>نص <b>لم يُحفظ</b> بعد</p>');
    expect(Settings::get('terms_security'))->toBe('النص المحفوظ')
        ->and(AuditLog::where('action', 'update')->whereNull('entity_type')->exists())->toBeFalse();
});

it('US-014 AC-3 a preview that cannot be made shows E-701', function () use ($toast) {
    $this->mock(Printer::class)->shouldReceive('html')->andThrow(new RuntimeException('Chrome is missing'));

    contractPage()->call('openPrint')->assertDispatched('dania-toast', $toast('E-701'))->assertSet('printOpen', false);
});

/* ---------- AC-4 (on the preview, review change) ---------- */

it('US-014 AC-4 the preview shows no costs, no freelancer dues and no supplier names', function () {
    saveTerm('terms_cancellation', 'إلغاء');

    $html = preg_replace('#<style.*?</style>#s', '', contractPage()->call('openPrint')->instance()->printPreview()['html']);   // what the page shows
    foreach (['د.أ', 'تكلفة', 'التكاليف', 'مستحق', 'فري لانسر', 'مورد'] as $word) {
        expect($html)->not->toContain($word);
    }
});

/* ---------- AC-5 ---------- */

it('US-014 AC-5 staff and warehouse are not offered SET-06 and the server refuses them', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $this->souq->id]);

    expect(Navigation::rolesFor('SET-06'))->not->toContain($role->value);
    $this->actingAs($u)->get('/settings/contract')->assertForbidden();
    Livewire::actingAs($u)->test(ContractSettingsPage::class)->assertForbidden();
})->with([Role::EM, Role::WH]);

it('US-014 AC-5 SA and AD open SET-06', function (Role $role) {
    $u = User::factory()->role($role)->create(['branch_id' => $role === Role::SA ? null : $this->souq->id]);

    $this->actingAs($u)->get('/settings/contract')->assertOk()
        ->assertSeeInOrder(['نموذج العقد وشروطه', 'معاينة العقد', 'شروط الإلغاء', 'شروط العربون', 'شروط التأمين', 'شروط الغرامات', 'شروط أخرى', 'ملاحظة أسفل العقد', 'حفظ', 'إلغاء'])
        ->assertSee('عريض')->assertSee('• قائمة');
})->with([Role::SA, Role::AD]);

/* ---------- AC-6 ---------- */

it('US-014 AC-6 a save writes one audit line with the old and new text of each changed field', function () {
    saveTerm('terms_cancellation', '<p>القديم</p>');

    contractPage()->set('terms.terms_cancellation', '<p>الجديد</p><ul><li>بند</li></ul>')
        ->set('terms.footer_note', 'ملاحظة')
        ->call('save')->assertHasNoErrors();

    $lines = AuditLog::where('action', 'update')->get();
    expect($lines)->toHaveCount(1)
        ->and($lines[0]->user_id)->toBe($this->manager->id)
        ->and($lines[0]->changes)->toEqual([
            ['field' => 'شروط الإلغاء', 'from' => 'القديم', 'to' => "الجديد\nبند"],
            ['field' => 'ملاحظة أسفل العقد', 'from' => '—', 'to' => 'ملاحظة'],
        ]);
});

/* ---------- the HTML allow-list (NFR-07) ---------- */

it('US-014 only bold and lists are kept: scripts, attributes and other tags are removed on the server', function () {
    $typed = '<div onclick="x()">سطر <b style="color:red">عريض</b> <i>مائل</i> <a href="https://evil.example">رابط</a></div>'
        .'<script>alert(1)</script><img src=x onerror=alert(1)><ol><li>واحد</li></ol><strong>قوي</strong><br><style>p{}</style>';

    contractPage()->set('terms.terms_other', $typed)->call('save')->assertHasNoErrors();

    expect(Settings::get('terms_other'))->toBe('<p>سطر <b>عريض</b> مائل رابط</p><ol><li>واحد</li></ol><strong>قوي</strong>');   // the empty line at the end is dropped
    expect(Blade::render('<x-contract-terms />'))->not->toContain('script')->not->toContain('onerror')->not->toContain('evil');

    expect(ContractTerms::clean('<p><br></p>  '))->toBe('')
        ->and(ContractTerms::clean('أ &lt;b&gt; ب'))->toBe('أ &lt;b&gt; ب');
});

/* ---------- «حفظ», «إلغاء», E-905 ---------- */

it('US-014 «حفظ» and «إلغاء» are enabled only when something changed; «إلغاء» brings back the saved text', function () {
    saveTerm('terms_fines', '<p>المحفوظ</p>');

    $page = contractPage();
    expect($page->instance()->dirty())->toBeFalse();
    $page->assertSeeHtml('data-save disabled');

    $page->set('terms.terms_fines', '<p>المحفوظ</p><p><br></p>');   // an empty line only: nothing changed
    expect($page->instance()->dirty())->toBeFalse();

    $page->set('terms.terms_fines', '<p>تغيير</p>');
    expect($page->instance()->dirty())->toBeTrue();
    $page->assertDontSeeHtml('data-save disabled');

    $page->call('cancel')->assertSet('terms.terms_fines', '<p>المحفوظ</p>');
    expect($page->instance()->dirty())->toBeFalse()->and(Settings::get('terms_fines'))->toBe('<p>المحفوظ</p>');
});

it('US-014 a term saved by someone else after opening shows E-905 and keeps the typed text', function () use ($toast) {
    $page = contractPage();
    saveTerm('terms_deposit', 'نص زميلة');   // another user saves first
    Setting::where('key', 'terms_deposit')->update(['version' => 2]);

    $page->set('terms.terms_deposit', '<p>نصي</p>')->call('save')
        ->assertDispatched('dania-toast', $toast('E-905'))->assertSet('terms.terms_deposit', '<p>نصي</p>');

    expect(Settings::get('terms_deposit'))->toBe('نص زميلة');
});

it('US-014 the terms start empty until the team approves a starting text', function () {
    expect(ContractTerms::current())->toBe(array_fill_keys(ContractTerms::keys(), ''))
        ->and(Blade::render('<x-contract-terms />'))->not->toContain('data-term=');
});
