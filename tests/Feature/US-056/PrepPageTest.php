<?php

/*
 * US-056 · WH-02 تنفيذ التجهيز: the keeper ticks the items of a prep task, photographs them and confirms (BR-062).
 * AC-1 and AC-2 are here, AC-3 is in TaskChangesTest.php. The screen at 360 px and with no connection is in
 * tests/Browser/US-056. Manual QA: the camera and the upload progress on a real phone.
 */

use App\Enums\BookingStatus;
use App\Enums\LineType;
use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Warehouse\MyTasksPage;
use App\Livewire\Warehouse\PrepPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\Notification;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\PaymentRecorder;
use App\Support\Photos;
use Carbon\CarbonImmutable;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('media');
    $this->travelTo(CarbonImmutable::parse('2026-12-25 10:00', 'Asia/Amman'));   // a Friday
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->wh = User::factory()->role(Role::WH)->create(['name' => 'محمود الزعبي']);
    $this->em = User::factory()->role(Role::EM)->create(['name' => 'ريم']);
});

/* ---------- helpers ---------- */

/** The prep task of a booking for 26/12/2026 at 7:00 م that $em follows, with 10 chairs and 2 stands of the warehouse. */
function wh2Task(WarehouseTaskStatus $status = WarehouseTaskStatus::New, array $attrs = []): WarehouseTask
{
    $b = Booking::factory()->create([
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_date' => '2026-12-26',
        'starts_at' => '2026-12-26 19:00', 'ends_at' => '2026-12-26 23:00', 'responsible_user_id' => test()->em->id, 'created_by' => test()->em->id,
    ]);
    $task = WarehouseTask::create($attrs + ['booking_id' => $b->id, 'type' => WarehouseTaskType::Prep, 'status' => $status, 'due_at' => '2026-12-25 19:00']);
    $task->update(['number' => 'T-'.$task->id]);
    foreach (['كرسي' => 10, 'ستاند' => 2] as $name => $qty) {
        $item = InventoryItem::firstWhere('name', $name) ?? InventoryItem::factory()->create(['name' => $name]);
        $task->items()->create(['item_type' => InventoryItem::class, 'item_id' => $item->id, 'qty' => $qty]);
    }

    return $task;
}

function wh2Page(WarehouseTask $task, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->wh)->test(PrepPage::class, ['task' => (string) $task->id]);
}

/** One upload, as public/js/dania-photos.js does it: the file, then addPhoto(). */
function wh2Upload($page, string $name = 'a.jpg', ?UploadedFile $file = null)
{
    return $page->set('photoUpload', $file ?? UploadedFile::fake()->image($name, 40, 30))->call('addPhoto', 'photos', 10);
}

/** A photo already saved with the task. */
function wh2Photo(WarehouseTask $task, int $sort = 0): Media
{
    return Photos::store(UploadedFile::fake()->image('p'.$sort.'.jpg', 40, 30), $task, WarehouseTask::PHOTOS, $sort, test()->wh->id);
}

/** The codes of the toasts of the last request: its texts, as the browser gets them. */
function wh2Toasts($page): array
{
    return collect($page->effects['dispatches'] ?? [])->where('name', 'dania-toast')->pluck('params.text')->values()->all();
}

/** How many N-14 went out. */
function wh2Sent(): int
{
    return Notification::where('code', 'N-14')->count();
}

/** «تأكيد الجاهزية» as the server draws it: true when it can be pressed, null when it is not there. */
function wh2Button($page): ?bool
{
    $button = HTMLDocument::createFromString($page->html(), LIBXML_NOERROR)->querySelector('[data-confirm-job]');

    return $button ? ! $button->hasAttribute('disabled') : null;
}

/* ---------- acceptance criteria ---------- */

it('US-056 AC-1 a task with no photos: «تأكيد الجاهزية» is disabled, and the server refuses it too', function () {
    $task = wh2Task();

    $page = wh2Page($task)->assertSeeInOrder(['تأكيد الجاهزية'])->assertSeeHtml('data-hint>'.msg('E-502').'<');
    expect(wh2Button($page))->toBeFalse();

    // asked for anyway, past the button
    $page->call('confirm')->assertNoRedirect();
    expect(wh2Toasts($page))->toBe(['ارفع صورة واحدة على الأقل قبل التأكيد.'])
        ->and($task->fresh()->status)->toBe(WarehouseTaskStatus::New)
        ->and(wh2Sent())->toBe(0);

    // one photo is enough, and with it deleted the button stops again
    wh2Upload($page)->assertDontSeeHtml(msg('E-502'));
    expect(wh2Button($page))->toBeTrue();
    $page->call('removePhoto', 'photos', 0);
    expect(wh2Button($page))->toBeFalse();
});

it('US-056 AC-2 two photos and a confirmation: the follower and every manager receive N-14, and both photos show in «المستودع» of BKG-07', function () {
    $managers = User::factory()->role(Role::AD)->count(2)->create();
    $left = User::factory()->role(Role::AD)->create(['is_active' => false]);
    $other = User::factory()->role(Role::EM)->create();
    $sa = User::factory()->role(Role::SA)->create();
    $task = wh2Task();
    $b = Booking::find($task->booking_id);

    $page = wh2Page($task);
    wh2Upload($page, 'one.jpg');
    wh2Upload($page, 'two.png');
    $page->call('confirm')->assertRedirect(route('wh01'));
    expect(session('toast'))->toBe(['text' => 'تم تأكيد الجاهزية وإبلاغ الموظفة المسؤولة.', 'kind' => 's']);

    $task->refresh();
    expect($task->status)->toBe(WarehouseTaskStatus::Ready)
        ->and($task->confirmed_by)->toBe($this->wh->id)
        ->and($task->confirmed_at->format('Y-m-d H:i'))->toBe('2026-12-25 10:00');

    $n14 = Notification::where('code', 'N-14')->get();
    expect($n14->pluck('user_id')->sort()->values()->all())->toBe([$this->em->id, ...$managers->pluck('id')])   // once each; not $left, $other, $sa or the keeper
        ->and($n14->pluck('text')->unique()->all())->toBe(["جاهزية تجهيز الحجز {$b->number} ليوم 26/12/2026 — 2 صور."])
        ->and($n14->pluck('link')->unique()->all())->toBe([route('bkg07', ['booking' => $b->id, 'tab' => 'warehouse'])]);

    $tab = Livewire::withQueryParams(['tab' => 'warehouse'])->actingAs($this->em)->test(BookingPage::class, ['booking' => $b->id]);
    foreach (Media::of($task, WarehouseTask::PHOTOS)->get() as $photo) {
        $tab->assertSeeHtml('data-strip-photo="'.$photo->id.'"');
    }
    $tab->assertSee('جاهزة')->assertSee('أكّدها محمود الزعبي في 25/12/2026 10:00 ص · 2 صور');
    expect(Media::of($task, WarehouseTask::PHOTOS)->count())->toBe(2);
});

/* ---------- the screen ---------- */

it('US-056 WH-02 shows the day, the state, and each item with its photo, quantity and tick', function () {
    $task = wh2Task();
    $chair = $task->items()->orderBy('id')->first();
    $photo = Photos::store(UploadedFile::fake()->image('chair.jpg'), InventoryItem::find($chair->item_id), InventoryItem::PHOTOS, 0, $this->wh->id);

    $this->actingAs($this->wh)->get(route('wh02', $task))->assertOk()
        ->assertSeeInOrder(['<h2>تجهيز — الجمعة 25/12/2026 7:00 م</h2>', 'جديدة', $task->number, '2 أغراض', 'الأغراض', 'كرسي', '10', 'جُهّز', 'ستاند', '2',
            'صور التجهيز', 'صورة واحدة على الأقل، حتى 10', 'الكاميرا', 'المعرض', 'ملاحظة', 'تظهر للموظفة في الحجز وفي إشعار الجاهزية.', 'تأكيد الجاهزية'], false)
        ->assertSee(route('media.show', $photo->id), false)
        ->assertSee('href="'.route('wh01').'"', false)
        ->assertDontSee('قيد البناء');
});

it('US-056 a tick is saved with the task at once, for its own items only', function () {
    $task = wh2Task();
    [$chair, $stand] = $task->items()->orderBy('id')->get();
    $foreign = wh2Task()->items()->first();
    $version = $task->fresh()->version;
    $lines = fn () => AuditLog::where('entity_type', Booking::class)->where('entity_id', $task->booking_id)->count();
    $before = $lines();

    $page = wh2Page($task)->call('tick', $chair->id, true)->call('tick', $foreign->id, true);
    expect($chair->fresh()->checked)->toBeTrue()->and($stand->fresh()->checked)->toBeFalse()->and($foreign->fresh()->checked)->toBeFalse()
        ->and($task->fresh()->version)->toBe($version)   // a help for himself, not a change of the task
        ->and($lines())->toBe($before);

    $page->call('tick', $chair->id, false);
    expect($chair->fresh()->checked)->toBeFalse();
});

it('US-056 a photo is saved with the task as soon as it is uploaded, and «رفع صورة» is written', function () {
    $task = wh2Task();

    wh2Upload(wh2Page($task));

    $photo = Media::sole();
    expect($photo->owner_type)->toBe(WarehouseTask::class)->and($photo->owner_id)->toBe($task->id)
        ->and($photo->collection)->toBe(WarehouseTask::PHOTOS)->and($photo->uploaded_by)->toBe($this->wh->id);
    Storage::disk('media')->assertExists($photo->path);

    // he goes back without confirming and opens it again: the photo is there
    wh2Page($task)->assertSeeHtml(route('media.show', $photo->id));

    $line = AuditLog::where('action', 'photo_add')->sole();
    expect($line->entity_type)->toBe(Booking::class)->and($line->entity_id)->toBe($task->booking_id)->and($line->user_id)->toBe($this->wh->id)
        ->and($line->changes)->toEqual([['field' => $task->number, 'from' => '0 صور', 'to' => '1 صور']])
        ->and(__('audit.actions.photo_add'))->toBe('رفع صورة');
});

it('US-056 up to 10 photos, counted as they are saved now, whoever added them', function () {
    $task = wh2Task();
    foreach (range(0, 8) as $i) {
        wh2Photo($task, $i);
    }
    $page = wh2Page($task);
    wh2Photo($task, 9);   // from another phone, after he opened the page

    wh2Upload($page);
    expect(wh2Toasts($page))->toBe(['الحد الأقصى 10 صور.'])->and(Media::count())->toBe(10);
    $page->assertDontSee('الكاميرا')->assertDontSee('المعرض');   // no place left
});

it('US-056 a file that is not a photo, a large one, or none: E-010, E-011 and E-013, and nothing is saved', function () {
    $task = wh2Task();
    $page = wh2Page($task);

    foreach ([
        [UploadedFile::fake()->create('contract.pdf', 50, 'application/pdf'), 'صيغة الملف غير مدعومة. الصيغ المسموحة: JPG وPNG وHEIC وWEBP.'],
        [UploadedFile::fake()->create('big.jpg', 11 * 1024, 'image/jpeg'), 'حجم الصورة أكبر من 10 ميغابايت.'],
    ] as [$file, $text]) {
        wh2Upload($page, file: $file);
        expect(wh2Toasts($page))->toBe([$text]);
    }
    $page->call('addPhoto', 'photos', 10);
    expect(wh2Toasts($page))->toBe(['تعذّر رفع الصورة. تحقق من الاتصال وحاول مرة أخرى.'])
        ->and(Media::count())->toBe(0)->and(AuditLog::where('action', 'photo_add')->count())->toBe(0);
});

it('US-056 «×» deletes the photo he saw, with its file and «حذف صورة», and never a photo of something else', function () {
    $task = wh2Task();
    [$first, $second] = [wh2Photo($task, 0), wh2Photo($task, 1)];
    $page = wh2Page($task);
    Photos::delete($first);   // from another phone: «second» is the first one now

    $page->call('removePhoto', 'photos', 0);
    expect(Media::pluck('id')->all())->toBe([$second->id]);   // the one he pointed at was already gone

    $page->call('removePhoto', 'photos', 0);
    expect(Media::count())->toBe(0);
    Storage::disk('media')->assertMissing($second->path);
    $line = AuditLog::where('action', 'photo_delete')->sole();
    expect($line->changes)->toEqual([['field' => $task->number, 'from' => '1 صور', 'to' => '0 صور']])->and($line->entity_id)->toBe($task->booking_id);

    $page->call('removePhoto', 'photos', 7);   // nothing at that place
    expect(AuditLog::where('action', 'photo_delete')->count())->toBe(1);
});

it('US-056 the note is saved when he leaves the field, ends N-14 with « ملاحظة: …» and shows in BKG-07', function () {
    $task = wh2Task();
    wh2Photo($task);

    $page = wh2Page($task)->set('note', '  كرسيان بدون غطاء ');
    expect($task->fresh()->note)->toBe('كرسيان بدون غطاء');

    $page->call('confirm')->assertRedirect(route('wh01'));   // his own note is no one else's change
    $number = Booking::find($task->booking_id)->number;
    expect(Notification::where('code', 'N-14')->sole()->text)->toBe("جاهزية تجهيز الحجز {$number} ليوم 26/12/2026 — 1 صور. ملاحظة: كرسيان بدون غطاء");

    Livewire::withQueryParams(['tab' => 'warehouse'])->actingAs($this->em)->test(BookingPage::class, ['booking' => $task->booking_id])
        ->assertSee('ملاحظة المستودع: كرسيان بدون غطاء');
});

it('US-056 a note longer than 255 shows E-009, is not saved, and stops the confirmation; an emptied one is removed', function () {
    $task = wh2Task(attrs: ['note' => 'قديمة']);
    wh2Photo($task);

    $page = wh2Page($task)->set('note', str_repeat('ا', 256))->assertHasErrors('note')->assertSee('النص أطول من المسموح (255 حرفاً).');
    $page->call('confirm')->assertHasErrors('note')->assertNoRedirect();
    expect($task->fresh()->note)->toBe('قديمة')->and($task->fresh()->status)->toBe(WarehouseTaskStatus::New);

    $page->set('note', str_repeat('ا', 255))->assertHasNoErrors()->set('note', '');
    expect($task->fresh()->note)->toBeNull();
});

it('US-056 «تأكيد الجاهزية» writes its line in the booking\'s «السجل», and removes «معدّلة»', function () {
    $task = wh2Task(attrs: ['is_modified' => true, 'change_summary' => 'الموعد تغيّر']);
    wh2Photo($task, 0);
    wh2Photo($task, 1);

    wh2Page($task)->assertSee('معدّلة')->assertSee('تعديل على المهمة:')->assertSee('الموعد تغيّر')->call('confirm')->assertRedirect(route('wh01'));

    $task->refresh();
    expect($task->is_modified)->toBeFalse()->and($task->change_summary)->toBeNull();
    $line = AuditLog::where('action', 'confirm_prep')->sole();
    expect($line->entity_type)->toBe(Booking::class)->and($line->entity_id)->toBe($task->booking_id)
        ->and($line->changes)->toEqual([['field' => $task->number, 'from' => 'جديدة', 'to' => 'جاهزة — 2 صور']]);
    Livewire::withQueryParams(['tab' => 'log'])->actingAs(User::factory()->role(Role::AD)->create())->test(BookingPage::class, ['booking' => $task->booking_id])
        ->assertSee('تأكيد جاهزية')->assertSee('جاهزة — 2 صور');
});

it('US-056 the follower who is a manager herself gets one N-14, and a follower who left gets none', function () {
    $manager = User::factory()->role(Role::AD)->create();
    $task = wh2Task();
    Booking::whereKey($task->booking_id)->update(['responsible_user_id' => $manager->id]);
    wh2Photo($task);
    wh2Page($task)->call('confirm');
    expect(Notification::where('code', 'N-14')->pluck('user_id')->all())->toBe([$manager->id]);

    $this->em->forceFill(['is_active' => false])->save();
    $second = wh2Task();
    wh2Photo($second);
    wh2Page($second)->call('confirm');
    expect(Notification::where('code', 'N-14')->pluck('user_id')->all())->toBe([$manager->id, $manager->id]);
});

/* ---------- the states ---------- */

it('US-056 a cancelled, a held and a ready task are there to look at, and every write is refused', function (WarehouseTaskStatus $status, string $says, string $refusal, ?bool $button) {
    $task = wh2Task($status, ['note' => 'على الرف الأول', 'confirmed_by' => $status === WarehouseTaskStatus::Ready ? $this->wh->id : null,
        'confirmed_at' => $status === WarehouseTaskStatus::Ready ? '2026-12-24 16:30' : null, 'due_at' => $status === WarehouseTaskStatus::Suspended ? null : '2026-12-25 19:00']);
    $photo = wh2Photo($task);
    $item = $task->items()->first();
    $before = $task->fresh()->getAttributes();

    $page = wh2Page($task)->assertSee($says)->assertSeeHtml('data-strip-photo="'.$photo->id.'"')->assertSee('على الرف الأول')
        ->assertDontSee('الكاميرا')->assertDontSeeHtml('<textarea')->assertDontSeeHtml('data-del=')->assertDontSeeHtml(msg('E-502'));
    expect(wh2Button($page))->toBe($button)
        ->and(substr_count($page->html(), 'type="checkbox"'))->toBe(2)
        ->and(preg_match_all('/<input type="checkbox"[^>]*\sdisabled/', $page->html()))->toBe(2);

    $try = [
        fn () => $page->call('confirm'), fn () => $page->call('tick', $item->id, true), fn () => $page->call('removePhoto', 'photos', 0),
        fn () => $page->set('note', 'غيرها'), fn () => wh2Upload($page),
    ];
    foreach ($try as $write) {
        $write();
        expect(wh2Toasts($page))->toBe([msg($refusal)]);
        $page->assertNoRedirect();
    }
    expect($task->fresh()->getAttributes())->toBe($before)->and($item->fresh()->checked)->toBeFalse()
        ->and(Media::pluck('id')->all())->toBe([$photo->id])->and(wh2Sent())->toBe(0)
        ->and(AuditLog::whereIn('action', ['photo_add', 'photo_delete', 'confirm_prep'])->count())->toBe(0);
})->with([
    'ملغاة' => [WarehouseTaskStatus::Cancelled, 'أُلغيت هذه المهمة.', 'E-504', null],
    'معلّقة' => [WarehouseTaskStatus::Suspended, 'المهمة معلّقة حتى يتحدد موعد جديد.', 'E-504', false],
    'جاهزة' => [WarehouseTaskStatus::Ready, 'جاهزة — أكّدها محمود الزعبي في', 'E-905', null],
]);

it('US-056 a held task has no date in its title, and a ready one says who confirmed it and when', function () {
    wh2Page(wh2Task(WarehouseTaskStatus::Suspended, ['due_at' => null]))->assertSee('تجهيز — بلا موعد');

    $ready = wh2Page(wh2Task(WarehouseTaskStatus::Ready, ['confirmed_by' => $this->wh->id, 'confirmed_at' => '2026-12-24 16:30']))->html();
    expect(preg_replace('/\s+/u', ' ', strip_tags($ready)))->toContain('جاهزة — أكّدها محمود الزعبي في 24/12/2026 4:30 م.');
});

it('US-056 a task cancelled or held while he has it open: E-504, nothing is confirmed, and the page shows it', function () {
    foreach ([[WarehouseTaskStatus::Cancelled, 'أُلغيت هذه المهمة.'], [WarehouseTaskStatus::Suspended, 'المهمة معلّقة حتى يتحدد موعد جديد.']] as [$status, $says]) {
        $task = wh2Task();
        wh2Photo($task);
        $page = wh2Page($task)->assertDontSee($says);
        $task->fresh()->update(['status' => $status]);

        $page->call('confirm')->assertNoRedirect()->assertSee($says);
        expect(wh2Toasts($page))->toBe(['هذه المهمة لم تعد متاحة لأنها أُلغيت أو عُلّقت.'])
            ->and($task->fresh()->status)->toBe($status)->and($task->fresh()->confirmed_by)->toBeNull();
    }
    expect(wh2Sent())->toBe(0);
});

it('US-056 a task changed since he opened it: E-905 until he opens the page again, even after his own note', function () {
    $task = wh2Task();
    wh2Photo($task);
    $page = wh2Page($task);
    $task->fresh()->update(['is_modified' => true, 'change_summary' => 'الموعد تغيّر']);

    foreach ([fn () => $page, fn () => $page->set('note', 'ملاحظتي')] as $first) {
        $first();
        $page->call('confirm')->assertNoRedirect()->assertSee('الموعد تغيّر');
        expect(wh2Toasts($page))->toBe(['عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل.'])
            ->and($task->fresh()->status)->toBe(WarehouseTaskStatus::New);
    }
    expect($task->fresh()->note)->toBe('ملاحظتي');   // his words are kept

    wh2Page($task)->call('confirm')->assertRedirect(route('wh01'));
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Ready);
});

it('US-056 two phones on the same task: the second confirmation is refused and N-14 goes out once', function () {
    $task = wh2Task();
    wh2Photo($task);
    $other = User::factory()->role(Role::WH)->create();
    [$one, $two] = [wh2Page($task), wh2Page($task, $other)];

    $this->actingAs($this->wh);
    $one->call('confirm')->assertRedirect(route('wh01'));
    $this->actingAs($other);
    $two->call('confirm')->assertNoRedirect()->assertSee('أكّدها محمود الزعبي');
    expect(wh2Toasts($two))->toBe([msg('E-905')])
        ->and($task->fresh()->confirmed_by)->toBe($this->wh->id)
        ->and(Notification::where('code', 'N-14')->count())->toBe(1);
});

/* ---------- who may use it, and what he receives ---------- */

it('US-056 WH and SA only, on every request', function () {
    $task = wh2Task();
    $item = $task->items()->first();
    foreach ([Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('wh02', $task))->assertForbidden();
        // a page left open by someone whose role has changed since
        foreach ([['confirm'], ['tick', $item->id, true], ['addPhoto', 'photos', 10], ['removePhoto', 'photos', 0]] as $call) {
            $keeper = User::factory()->role(Role::WH)->create();
            $page = wh2Page($task, $keeper);
            $keeper->forceFill(['role' => $role])->save();
            $page->call(...$call)->assertForbidden();
        }
    }
    expect($item->fresh()->checked)->toBeFalse();

    wh2Photo($task);
    wh2Page($task, User::factory()->role(Role::SA)->create())->call('confirm')->assertRedirect(route('wh01'));   // SA for support
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Ready);
});

it('US-056 drawing the page and ticking read nothing of the booking, its customer or a price', function () {
    $task = wh2Task();
    wh2Photo($task);
    $this->actingAs($this->wh);
    DB::enableQueryLog();
    wh2Page($task)->call('tick', $task->items()->first()->id, true);
    $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");

    expect($sql)->toContain('warehouse_tasks')->toContain('warehouse_task_items')
        ->not->toContain('`bookings`')->not->toContain('customers')->not->toContain('fils');
});

it('US-056 the keeper opens the photos of his tasks and of the stock, never those of a booking', function () {
    $task = wh2Task();
    $owners = [
        [$task, WarehouseTask::PHOTOS, 200], [InventoryItem::firstWhere('name', 'كرسي'), InventoryItem::PHOTOS, 200],
        [$this->wh, User::AVATAR, 200], [Booking::find($task->booking_id), Booking::PHOTOS, 403],
    ];
    foreach ($owners as [$owner, $collection, $status]) {
        $photo = Photos::store(UploadedFile::fake()->image('x.jpg'), $owner, $collection, 0, $this->em->id);
        $this->actingAs($this->wh)->get(route('media.show', $photo))->assertStatus($status);
        foreach ([Role::SA, Role::AD, Role::EM] as $role) {
            $this->actingAs(User::factory()->role($role)->create())->get(route('media.show', $photo))->assertOk();
        }
    }
});

it('US-056 N-17 of a confirmed booking opens WH-02 of its prep task', function () {
    $b = Booking::factory()->create([
        'status' => BookingStatus::Draft, 'branch_id' => $this->souq->id, 'event_type_id' => EventType::factory()->create()->id, 'event_date' => '2026-12-26', 'starts_at' => '2026-12-26 19:00',
        'ends_at' => '2026-12-26 23:00', 'venue' => 'قاعة', 'final_price_fils' => 500_000, 'paid_fils' => 0, 'created_by' => $this->em->id, 'responsible_user_id' => $this->em->id,
    ]);
    BookingItem::factory()->ofType(LineType::InventoryItem)->create(['booking_id' => $b->id, 'ref_id' => InventoryItem::factory()->create()->id, 'qty' => 3]);
    PaymentRecorder::record($b->id, ['amount' => 100_000, 'method' => PaymentMethod::Cash, 'branch_id' => $this->souq->id, 'paid_at' => CarbonImmutable::now('Asia/Amman'),
        'received_by' => $this->em->id, 'reference_no' => null, 'note' => null], $this->em);

    $prep = WarehouseTask::where('booking_id', $b->id)->where('type', WarehouseTaskType::Prep)->sole();
    $n17 = Notification::where('code', 'N-17')->sole();
    expect($n17->user_id)->toBe($this->wh->id)->and($n17->link)->toBe(route('wh02', $prep));
    $this->actingAs($this->wh)->get($n17->link)->assertOk()->assertSee('تجهيز — الجمعة 25/12/2026 7:00 م');
});

it('US-056 a confirmed task moves from «اليوم» to «المنجزة» in WH-01', function () {
    $task = wh2Task();
    wh2Photo($task);
    $list = fn (string $tab) => Livewire::actingAs($this->wh)->test(MyTasksPage::class)->call('show', $tab);

    $list('today')->assertSeeHtml('data-task="'.$task->id.'"');
    wh2Page($task)->call('confirm');
    $list('today')->assertDontSeeHtml('data-task="'.$task->id.'"');
    $list('done')->assertSeeHtml('data-task="'.$task->id.'"');
});
