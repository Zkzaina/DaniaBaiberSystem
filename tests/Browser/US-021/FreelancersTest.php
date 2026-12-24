<?php

/*
 * US-021 in a browser, at phone width 360 px: «+ فري لانسر», picking roles as chips, a usual fee per role, a new role
 * added by the manager, «حفظ» with S-351; the row «⋮» «تعطيل» with C-351; «إلغاء» with changes asks C-001.
 */

use App\Enums\Role;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->tabla = FreelancerRole::factory()->create(['name' => 'طبالة', 'sort' => 1]);
    FreelancerRole::factory()->create(['name' => 'رسامة حنة', 'sort' => 2]);
});

it('US-021 on a phone: a new freelancer with a role, a fee and a new role is saved with S-351', function () {
    $this->actingAs(User::factory()->role(Role::AD)->create());

    $page = visit('/freelancers')->resize(360, 740);
    $page->assertSee('لا يوجد فري لانسرز بعد.')
        ->click('.ph [data-new]')
        ->assertSee('فري لانسر جديد')
        ->type('#name', 'أم خالد')
        ->type('#whatsapp', '0791234567')
        ->click('[data-role="'.$this->tabla->id.'"]')
        ->assertSee('الأجر المعتاد لكل دور')
        ->type('#fees\\.'.$this->tabla->id, '20')
        ->type('[data-newrole]', 'دبكة')
        ->assertSee('إضافة «دبكة» كدور جديد')
        ->click('[data-addrole]')
        ->assertScript("document.querySelector('[data-role=\"n1\"]').getAttribute('aria-pressed')", 'true')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->click('[data-freelancer-form] [data-save]')
        ->assertSee(msg('S-351'))
        ->assertMissing('[data-freelancer-form] .ov')
        ->assertSee('أم خالد')
        ->assertNoJavaScriptErrors();

    $f = Freelancer::sole();
    $dabka = FreelancerRole::where('name', 'دبكة')->sole();
    expect($f->whatsapp)->toBe('962791234567')->and($f->feeMap())->toBe([$this->tabla->id => 20_000, $dabka->id => null]);
});

it('US-021 «⋮» «تعطيل» asks C-351 and hides him from the «نشط» list; «إلغاء» with changes asks C-001', function () {
    $this->actingAs(User::factory()->role(Role::EM)->create());
    $f = Freelancer::factory()->withRole($this->tabla)->create(['name' => 'أبو علي']);

    $page = visit('/freelancers')->resize(360, 740);
    $page->assertMissing('[data-newrole]', false)
        ->click('[data-card="'.$f->id.'"] [data-kebab]')
        ->click('[data-card="'.$f->id.'"] [data-disable]')
        ->assertSee(msg('C-351', ['الاسم' => 'أبو علي', 'العدد' => 0]))
        ->click('.ov.cf [data-ok]')
        ->assertSee(msg('S-352', ['الاسم' => 'أبو علي']))
        ->assertDontSee('079');
    expect($f->fresh()->is_active)->toBeFalse();

    $page->click('.ph [data-new]')
        ->assertMissing('[data-newrole]')                // EM in the full form: no new role (BR-054)
        ->type('#name', 'س')
        ->click('[data-freelancer-form] [data-cancel]')
        ->assertSee(msg('C-001'))
        ->assertNoJavaScriptErrors();
});
