<?php

/*
 * US-058 in a browser, at phone width 360 px: the thumbnail is the only thing to tap on a WH-06 card; it opens the
 * photo large («معاينة الصورة» with «×»), and «×» closes it.
 */

use App\Enums\Role;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    registerDemoPages(); // Livewire needs the session between requests
});

it('US-058 on a phone: a tap on the thumbnail opens the photo large, «×» closes it, and the list has no export', function () {
    Storage::fake('media');
    $wh = User::factory()->role(Role::WH)->create();
    $this->actingAs($wh);
    $item = InventoryItem::factory()->create(['name' => 'كراسي ذهبية']);
    Storage::disk('media')->put('item/a.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    Media::create(['owner_type' => $item->getMorphClass(), 'owner_id' => $item->id, 'collection' => InventoryItem::PHOTOS,
        'path' => 'item/a.png', 'sort' => 0, 'uploaded_by' => $wh->id]);
    Product::factory()->create(['name' => 'شموع']);

    $page = visit('/warehouse/items')->resize(360, 740);
    $page->assertSee('كراسي ذهبية')->assertSee('شموع')->assertDontSee('تصدير')->assertDontSee('معاينة الصورة')
        ->click('.only-mob [data-zoom-photo="item:'.$item->id.'"]')
        ->assertSee('معاينة الصورة')
        ->click('[data-zoom-window] [data-x]')
        ->assertDontSee('معاينة الصورة');
});
