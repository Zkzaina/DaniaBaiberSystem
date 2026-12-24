<?php

/*
 * US-024 in a browser, at phone width 360 px: «+ كوشة» opens with the three suggested groups; «+ خيار» and
 * «+ مجموعة»; the drag handles (arrow keys); «×» on a group asks C-651; «حفظ» with an empty group shows E-653, then S-652 back on CAT-03.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Kosha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
});

it('US-024 on a phone: a kosha with its option groups is saved with S-652', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());

    $page = visit('/catalogue/koshas')->resize(360, 740);
    $page->assertSee('لا توجد كوشات بعد.')
        ->click('.ph [data-new]')
        ->assertSee('كوشة جديدة')
        ->assertValue('[id="groups.g1.name"]', 'الثيمة')
        ->assertValue('[id="groups.g3.name"]', 'الألوان')
        ->assertValue('[id="groups.g5.name"]', 'الورد')
        ->type('#name', 'كوشة الورد الأبيض')
        ->type('#prices\\.'.$this->souq->id, '250')
        ->type('[data-group]:nth-child(1) [data-gvalue]', 'تراثي')
        ->click('[data-group]:nth-child(1) [data-addv]')
        ->type('[data-group]:nth-child(1) .oval:nth-child(2) [data-gvalue]', 'عصري')
        ->type('[data-group]:nth-child(3) [data-gvalue]', 'ورد أبيض')
        // the arrow key on a handle moves its row: «عصري» before «تراثي», then «الورد» above «الألوان»
        ->keys('[data-group]:nth-child(1) .oval:nth-child(2) [data-handle]', 'ArrowUp')
        ->keys('[data-group]:nth-child(3) > .row [data-handle]', 'ArrowUp')
        ->assertValue('[data-group]:nth-child(2) [data-gname]', 'الورد')
        ->assertValue('[data-group]:nth-child(1) .oval:nth-child(1) [data-gvalue]', 'عصري')
        ->click('[data-save]')
        ->assertSee(msg('E-653'))
        ->click('[data-group]:nth-child(3) [data-delg]')
        ->assertSee(msg('C-651', ['الاسم' => 'الألوان']))
        ->click('.ov.cf [data-ok]')
        ->assertDontSee(msg('E-653'))
        ->assertScript('document.querySelectorAll("[data-group]").length', 2)
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-save]')
        ->assertPathIs('/catalogue/koshas')
        ->assertSee(msg('S-652'))
        ->assertSee('كوشة الورد الأبيض')
        ->assertNoJavaScriptErrors();

    expect(Kosha::sole()->optionLists())->toBe(['الثيمة' => ['عصري', 'تراثي'], 'الورد' => ['ورد أبيض']]);
});
