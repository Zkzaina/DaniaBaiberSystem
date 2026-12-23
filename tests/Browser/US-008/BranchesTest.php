<?php

/*
 * US-008 in a browser: SET-03 on a 360 px phone. AC-4: on a new branch the WhatsApp number follows the phone
 * until it is edited (BR-172, prototype); on an existing branch it never follows.
 */

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1, 'whatsapp' => '962790000001']);
    $this->actingAs(User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id]));
});

it('US-008 AC-4 on a new branch the WhatsApp number starts as the phone and can be changed', function () {
    $page = visit('/settings/branches')->resize(360, 740);

    $page->click('[data-new]')
        ->assertSee('فرع جديد')
        ->type('#phone', '0791234567')
        ->assertValue('#whatsapp', '0791234567')
        ->clear('#whatsapp')->type('#whatsapp', '0787654321')
        ->clear('#phone')->type('#phone', '0791111111')
        ->assertValue('#whatsapp', '078 765 4321')   // once edited it no longer follows (shown as CMP-08 formats it)
        ->type('#name', 'فرع الجامعة')
        ->type('#name_en', 'University branch')
        ->type('#address_ar', 'إربد')
        ->click('[data-branch-form] [data-save]')
        ->assertSee(msg('S-001'))
        ->assertMissing('[data-branch-form]')
        ->assertSee('فرع الجامعة')
        ->assertScript('document.documentElement.scrollWidth <= 360', true)
        ->assertNoJavaScriptErrors();

    expect(Branch::where('name', 'فرع الجامعة')->first()->only(['phone', 'whatsapp']))
        ->toBe(['phone' => '962791111111', 'whatsapp' => '962787654321']);
});

it('US-008 AC-4 on an existing branch the WhatsApp number does not follow the phone', function () {
    $page = visit('/settings/branches')->resize(360, 740);

    $page->click('[data-branch="'.$this->souq->id.'"]')
        ->assertSee('تعديل الفرع')
        ->type('#phone', '0791234567')
        ->assertValue('#whatsapp', '079 000 0001')
        ->assertNoJavaScriptErrors();
});
