<?php

/*
 * US-014 in a browser: SET-06 on a 360 px phone. Typing in a term, «B عريض» and «• قائمة», the visible-character
 * counter, «حفظ» (S-001, HTML cleaned on the server), and «إلغاء» with C-001.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    Settings::forget();
    $souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->actingAs(User::factory()->role(Role::AD)->create(['branch_id' => $souq->id]));
});

it('US-014 a term typed with «B عريض» and «• قائمة» is saved as bold and a list', function () {
    $page = visit('/settings/contract')->resize(360, 740);

    $page->assertSee('نموذج العقد وشروطه')
        ->assertAttribute('[data-save]', 'disabled', '')
        ->click('#ed-terms_cancellation')
        ->keys('#ed-terms_cancellation', ['a', 'b', 'c'])
        ->click('[wire\\:key^="term-terms_cancellation"] [data-bold]')
        ->keys('#ed-terms_cancellation', ['d', 'e'])
        ->click('[wire\\:key^="term-terms_cancellation"] [data-bold]')
        ->keys('#ed-terms_cancellation', ['f'])
        ->click('[wire\\:key^="term-terms_cancellation"] [data-list]')   // the line becomes a list item
        ->assertSeeIn('[wire\\:key^="term-terms_cancellation"] .hint', '6 / 3000')
        ->wait(1)
        ->click('[data-save]')
        ->assertSee(msg('S-001'))
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();

    Settings::forget();
    expect(Settings::get('terms_cancellation'))->toBe('<ul><li>abc<b>de</b>f</li></ul>')->not->toContain('style=');
});

it('US-014 «إلغاء» asks C-001 and brings back the saved text', function () {
    $page = visit('/settings/contract')->resize(360, 740);

    $page->click('#ed-terms_fines')
        ->keys('#ed-terms_fines', ['d', 'e'])
        ->wait(1)
        ->click('[data-cancel]')
        ->assertSee(msg('C-001'))
        ->click('الخروج دون حفظ')
        ->wait(1)
        ->assertScript("document.querySelector('#ed-terms_fines').innerText.trim()", '')
        ->assertAttribute('[data-save]', 'disabled', '')
        ->assertNoJavaScriptErrors();

    Settings::forget();
    expect(Settings::get('terms_fines'))->toBe('');
});
