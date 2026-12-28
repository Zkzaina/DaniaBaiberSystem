<?php

/*
 * US-057 · WH-03 تنفيذ الإرجاع: the keeper photographs what came back and confirms the return (BR-063).
 * AC-1, AC-2 and AC-4 are here, AC-3 (N-26) is in ReturnRemindersTest.php. The photos, the note and the confirmation are
 * one component with WH-02, tested file by file in tests/Feature/US-056; here: what WH-03 does its own way, and that the
 * shared part works for a return too. The screen at 360 px and with no connection is in tests/Browser/US-057.
 * Manual QA: the camera and the upload progress on a real phone.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Enums\WarehouseTaskStatus;
use App\Enums\WarehouseTaskType;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Bookings\CompletionWindow;
use App\Livewire\Calendar\CalendarPage;
use App\Livewire\Warehouse\MyTasksPage;
use App\Livewire\Warehouse\ReturnPage;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Media;
use App\Models\Notification;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\BookingPostponement;
use App\Support\ConfirmationEffects;
use App\Support\Photos;
use Carbon\CarbonImmutable;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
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

/**
 * The return task of a booking that $em follows, with 10 chairs and 2 stands of the warehouse. With no $booking: an event
 * today, 25/12/2026 from 7:00 م to 11:00 م. The task is due as the system makes it (ConfirmationEffects::returnDueAt).
 */
function wh3Task(array $booking = [], WarehouseTaskStatus $status = WarehouseTaskStatus::Awaiting, array $attrs = []): WarehouseTask
{
    $b = Booking::factory()->create($booking + [
        'status' => BookingStatus::Confirmed, 'branch_id' => test()->souq->id, 'event_date' => '2026-12-25',
        'starts_at' => '2026-12-25 19:00', 'ends_at' => '2026-12-25 23:00', 'responsible_user_id' => test()->em->id, 'created_by' => test()->em->id,
    ]);
    $task = WarehouseTask::create($attrs + ['booking_id' => $b->id, 'type' => WarehouseTaskType::Return, 'status' => $status, 'due_at' => ConfirmationEffects::returnDueAt($b)]);
    $task->update(['number' => 'T-'.$task->id]);
    foreach (['كرسي' => 10, 'ستاند' => 2] as $name => $qty) {
        $item = InventoryItem::firstWhere('name', $name) ?? InventoryItem::factory()->create(['name' => $name]);
        $task->items()->create(['item_type' => InventoryItem::class, 'item_id' => $item->id, 'qty' => $qty]);
    }

    return $task;
}

/** An event on $day, from 7:00 م to 11:00 م. */
function wh3Event(string $day): array
{
    return ['event_date' => $day, 'starts_at' => $day.' 19:00', 'ends_at' => $day.' 23:00'];
}

/** A rental handed over on 26/12/2026 at 10:00 ص and back on 29/12/2026 at 12:00 م, as BKG-05 saves it. */
function wh3Rental(): array
{
    return ['type' => BookingType::Rental, 'event_date' => '2026-12-26', 'starts_at' => '2026-12-26 10:00', 'ends_at' => '2026-12-29 12:00',
        'delivery_at' => '2026-12-26 10:00', 'return_at' => '2026-12-29 12:00'];
}

function wh3Page(WarehouseTask $task, ?User $as = null)
{
    return Livewire::actingAs($as ?? test()->wh)->test(ReturnPage::class, ['task' => (string) $task->id]);
}

/** One upload, as public/js/dania-photos.js does it: the file, then addPhoto(). */
function wh3Upload($page, string $name = 'back.jpg')
{
    return $page->set('photoUpload', UploadedFile::fake()->image($name, 40, 30))->call('addPhoto', 'photos', 10);
}

/** A photo already saved with the task. */
function wh3Photo(WarehouseTask $task): Media
{
    return Photos::store(UploadedFile::fake()->image('p.jpg', 40, 30), $task, WarehouseTask::PHOTOS, 0, test()->wh->id);
}

/** The texts of the toasts of the last request, as the browser gets them. */
function wh3Toasts($page): array
{
    return collect($page->effects['dispatches'] ?? [])->where('name', 'dania-toast')->pluck('params.text')->values()->all();
}

/** One place of the page as the server draws it, with its spaces in order; null when it is not there. */
function wh3At($page, string $selector): ?string
{
    $el = HTMLDocument::createFromString($page->html(), LIBXML_NOERROR)->querySelector($selector);

    return $el ? trim(preg_replace('/\s+/u', ' ', $el->textContent)) : null;
}

/** Whether «تأكيد الإرجاع» can be pressed; null when it is not there. */
function wh3Button($page): ?bool
{
    $button = HTMLDocument::createFromString($page->html(), LIBXML_NOERROR)->querySelector('[data-confirm-job]');

    return $button ? ! $button->hasAttribute('disabled') : null;
}

/* ---------- acceptance criteria ---------- */

it('US-057 AC-1 an event tomorrow: today «تأكيد الإرجاع» is disabled, the start date shows, and the server refuses it too', function () {
    $task = wh3Task(wh3Event('2026-12-26'));

    $page = wh3Page($task);
    expect(wh3At($page, '[data-wait]'))->toBe('يبدأ الإرجاع من 26/12/2026.')
        ->and(wh3At($page, '[data-hint]'))->toBe('يبدأ الإرجاع من 26/12/2026.')
        ->and(wh3Button($page))->toBeFalse();

    // he can already photograph and write, but the photo does not open the button
    wh3Upload($page)->set('note', 'وصلت قبل الموعد');
    expect(wh3Button($page))->toBeFalse()->and($task->fresh()->note)->toBe('وصلت قبل الموعد')->and(Media::of($task, WarehouseTask::PHOTOS)->count())->toBe(1);

    // asked for anyway, past the button
    $page->call('confirm')->assertNoRedirect();
    expect(wh3Toasts($page))->toBe(['لا يمكن تأكيد الإرجاع قبل موعد المناسبة.'])
        ->and($task->fresh()->status)->toBe(WarehouseTaskStatus::Awaiting)->and($task->fresh()->confirmed_by)->toBeNull()
        ->and(Notification::where('code', 'N-15')->count())->toBe(0)
        ->and(AuditLog::where('action', 'confirm_return')->count())->toBe(0);
});

it('US-057 AC-1 it opens with the event\'s own day, whatever the hour, and not a minute before', function () {
    $task = wh3Task(wh3Event('2026-12-26'));
    wh3Photo($task);

    $this->travelTo(CarbonImmutable::parse('2026-12-25 23:59', 'Asia/Amman'));
    expect(wh3Button(wh3Page($task)))->toBeFalse();

    $this->travelTo(CarbonImmutable::parse('2026-12-26 00:00', 'Asia/Amman'));   // hours before the event itself
    $page = wh3Page($task);
    expect(wh3Button($page))->toBeTrue()->and(wh3At($page, '[data-wait]'))->toBeNull()->and(wh3At($page, '[data-hint]'))->toBe('');
    $page->call('confirm')->assertRedirect(route('wh01'));
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Returned);
});

it('US-057 AC-1 a rental opens with its hand-over day, not with its return day', function () {
    $task = wh3Task(wh3Rental());
    wh3Photo($task);

    $page = wh3Page($task)->assertSee('إرجاع — 29/12/2026 12:00 م');
    expect(wh3At($page, '[data-wait]'))->toBe('يبدأ الإرجاع من 26/12/2026.');
    $page->call('confirm');
    expect(wh3Toasts($page))->toBe([msg('E-503')]);

    $this->travelTo(CarbonImmutable::parse('2026-12-26 08:00', 'Asia/Amman'));   // brought back before its time
    wh3Page($task)->call('confirm')->assertRedirect(route('wh01'));
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Returned);
});

it('US-057 AC-1 an event that ends after midnight opens with the day it starts on', function () {
    $task = wh3Task(['ends_at' => '2026-12-26 01:00']);   // today at 7:00 م, to tomorrow at 1:00 ص
    wh3Photo($task);

    expect(wh3Button(wh3Page($task)->assertSee('إرجاع — 26/12/2026 1:00 ص')))->toBeTrue();
});

it('US-057 AC-1 a booking moved to a later day: its return waits for that day', function () {
    $task = wh3Task();
    wh3Photo($task);
    $page = wh3Page($task);
    expect(wh3Button($page))->toBeTrue();
    $b = Booking::find($task->booking_id);
    BookingPostponement::postpone($b, $b->version, ['start' => CarbonImmutable::parse('2026-12-30 19:00', 'Asia/Amman'), 'end' => CarbonImmutable::parse('2026-12-30 23:00', 'Asia/Amman')], null, $this->em);

    // the page he had open is refused, and shows him why
    $this->actingAs($this->wh);
    $page->call('confirm')->assertNoRedirect();
    expect(wh3Toasts($page))->toBe([msg('E-905')])->and(wh3At($page, '[data-wait]'))->toBe('يبدأ الإرجاع من 30/12/2026.')
        ->and(wh3At($page, '[data-change]'))->toBe('تعديل على المهمة: الموعد تغيّر');

    wh3Page($task)->call('confirm')->assertNoRedirect();
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Awaiting)
        ->and(Notification::where('code', 'N-18')->where('user_id', $this->wh->id)->sole()->link)->toBe(route('wh03', $task));
});

it('US-057 AC-2 after a confirmed return BKG-15 shows no W-102', function () {
    $task = wh3Task();
    BookingPayment::factory()->create(['booking_id' => $task->booking_id, 'amount_fils' => 500_000]);
    $window = fn () => Livewire::actingAs($this->em)->test(CompletionWindow::class, ['bookingId' => $task->booking_id, 'version' => Booking::find($task->booking_id)->version]);

    expect(wh3At($window(), '[data-w102]'))->toBe('توجد أغراض لم يُؤكَّد إرجاعها: كرسي، ستاند. يمكنك الإنهاء مع ذلك.');

    $page = wh3Page($task);
    wh3Upload($page);
    $page->call('confirm')->assertRedirect(route('wh01'));

    $after = $window()->assertDontSee('توجد أغراض لم يُؤكَّد إرجاعها');
    expect(wh3At($after, '[data-w102]'))->toBeNull();
    $after->call('save')->assertDispatched('confirm-complete')->call('confirmAnswer')->assertDispatched('complete-closed');
    expect(Booking::find($task->booking_id)->status)->toBe(BookingStatus::Completed)
        ->and(AuditLog::where('action', 'complete')->sole()->changes)->toHaveCount(1);   // the state only, no «تحذير»
});

it('US-057 AC-4 a confirmed return: the follower and every manager receive N-15, once each, and it opens «المستودع» of BKG-07', function () {
    $managers = User::factory()->role(Role::AD)->count(2)->create();
    User::factory()->role(Role::AD)->create(['is_active' => false]);
    User::factory()->role(Role::EM)->create();
    User::factory()->role(Role::SA)->create();
    User::factory()->role(Role::WH)->create();
    $task = wh3Task();
    $b = Booking::find($task->booking_id);

    $page = wh3Page($task);
    wh3Upload($page, 'one.jpg');
    wh3Upload($page, 'two.jpg');
    $page->call('confirm')->assertRedirect(route('wh01'));
    expect(session('toast'))->toBe(['text' => 'تم تأكيد الإرجاع.', 'kind' => 's']);

    $n15 = Notification::where('code', 'N-15')->get();
    expect($n15->pluck('user_id')->sort()->values()->all())->toBe([$this->em->id, ...$managers->pluck('id')])
        ->and($n15->pluck('text')->unique()->all())->toBe(["تم تأكيد إرجاع أغراض الحجز {$b->number}."])
        ->and($n15->pluck('link')->unique()->all())->toBe([route('bkg07', ['booking' => $b->id, 'tab' => 'warehouse'])])
        ->and(Notification::where('code', '!=', 'N-15')->count())->toBe(0);
});

it('US-057 AC-4 a follower who is a manager gets one N-15, and one who has left gets none', function () {
    $manager = User::factory()->role(Role::AD)->create();
    $first = wh3Task(['responsible_user_id' => $manager->id]);
    wh3Photo($first);
    wh3Page($first)->call('confirm')->assertRedirect(route('wh01'));
    expect(Notification::where('code', 'N-15')->pluck('user_id')->all())->toBe([$manager->id]);

    $this->em->forceFill(['is_active' => false])->save();
    $second = wh3Task();
    wh3Photo($second);
    wh3Page($second)->call('confirm')->assertRedirect(route('wh01'));
    expect(Notification::where('code', 'N-15')->pluck('user_id')->all())->toBe([$manager->id, $manager->id]);
});

/* ---------- the screen ---------- */

it('US-057 WH-03 shows the day, the state, and each item with its photo and quantity, with no «جُهّز»', function () {
    $task = wh3Task();
    $chair = Photos::store(UploadedFile::fake()->image('chair.jpg'), InventoryItem::firstWhere('name', 'كرسي'), InventoryItem::PHOTOS, 0, $this->wh->id);

    $html = $this->actingAs($this->wh)->get(route('wh03', $task))->assertOk()
        ->assertSeeInOrder(['<h2>إرجاع — 25/12/2026 11:00 م</h2>', 'بانتظار الإرجاع', $task->number, '2 أغراض', 'الأغراض', 'كرسي', '10', 'ستاند', '2',
            'صور الإرجاع', 'صورة واحدة على الأقل، حتى 10', 'الكاميرا', 'المعرض', 'الصور هي المرجع عند أي تلف أو نقص.',
            'ملاحظة', 'تظهر للموظفة في الحجز.', msg('E-502'), 'تأكيد الإرجاع'], false)
        ->assertSee(route('media.show', $chair->id), false)
        ->assertSee('href="'.route('wh01').'"', false)
        ->assertDontSee('قيد البناء')->assertDontSee('جُهّز')->assertDontSee('صور التجهيز')->assertDontSee('تأكيد الجاهزية')
        ->getContent();
    expect($html)->toMatch('/<title>[^<]*إرجاع — 25\/12\/2026 11:00 م/u')->not->toContain('type="checkbox"');
});

it('US-057 with no photo «تأكيد الإرجاع» is disabled and the server says E-502; one photo opens it', function () {
    $task = wh3Task();
    $page = wh3Page($task);
    expect(wh3Button($page))->toBeFalse()->and(wh3At($page, '[data-hint]'))->toBe('ارفع صورة واحدة على الأقل قبل التأكيد.');
    $page->call('confirm')->assertNoRedirect();
    expect(wh3Toasts($page))->toBe([msg('E-502')])->and($task->fresh()->status)->toBe(WarehouseTaskStatus::Awaiting);

    wh3Upload($page);
    expect(wh3Button($page))->toBeTrue();
    $page->call('removePhoto', 'photos', 0);
    expect(wh3Button($page))->toBeFalse();

    // «رفع صورة» and «حذف صورة» in the booking's «السجل», with the task's number
    $lines = AuditLog::where('entity_type', Booking::class)->where('entity_id', $task->booking_id)->whereIn('action', ['photo_add', 'photo_delete'])->orderBy('id')->get();
    expect($lines->pluck('action')->all())->toBe(['photo_add', 'photo_delete'])
        ->and($lines->pluck('changes')->all())->toEqual([[['field' => $task->number, 'from' => '0 صور', 'to' => '1 صور']], [['field' => $task->number, 'from' => '1 صور', 'to' => '0 صور']]]);
});

it('US-057 a confirmed return is «تم الإرجاع» with who and when, a line in «السجل», and its photos and note in BKG-07', function () {
    $task = wh3Task(attrs: ['is_modified' => true, 'change_summary' => 'الموعد تغيّر']);
    $photo = wh3Photo($task);

    wh3Page($task)->assertSee('معدّلة')->assertSee('الموعد تغيّر')->set('note', 'كرسي مكسور')->call('confirm')->assertRedirect(route('wh01'));

    $task->refresh();
    expect($task->status)->toBe(WarehouseTaskStatus::Returned)->and($task->confirmed_by)->toBe($this->wh->id)
        ->and($task->confirmed_at->format('Y-m-d H:i'))->toBe('2026-12-25 10:00')
        ->and($task->is_modified)->toBeFalse()->and($task->change_summary)->toBeNull();
    $line = AuditLog::where('action', 'confirm_return')->sole();
    expect($line->entity_type)->toBe(Booking::class)->and($line->entity_id)->toBe($task->booking_id)->and($line->user_id)->toBe($this->wh->id)
        ->and($line->changes)->toEqual([['field' => $task->number, 'from' => 'بانتظار الإرجاع', 'to' => 'تم الإرجاع — 1 صور']]);

    $tab = fn (string $name, User $as) => Livewire::withQueryParams(['tab' => $name])->actingAs($as)->test(BookingPage::class, ['booking' => $task->booking_id]);
    $tab('warehouse', $this->em)->assertSee('تم الإرجاع')->assertSee('أكّدها محمود الزعبي في 25/12/2026 10:00 ص · 1 صور')
        ->assertSee('ملاحظة المستودع: كرسي مكسور')->assertSeeHtml('data-strip-photo="'.$photo->id.'"');
    $tab('log', User::factory()->role(Role::AD)->create())->assertSee('تأكيد إرجاع')->assertSee('تم الإرجاع — 1 صور');   // AD sees «السجل»

    // no damage and no quantity is kept as data (BR-063): the items are as they went out
    expect($task->items()->orderBy('id')->pluck('qty')->all())->toBe([10, 2]);
});

/* ---------- the states ---------- */

it('US-057 a cancelled, a held and a returned task are there to look at, and every write is refused', function (WarehouseTaskStatus $status, string $says, string $refusal, ?bool $button) {
    $done = $status === WarehouseTaskStatus::Returned;
    // an event tomorrow: a task that is not open says its state, not the day it would open on
    $task = wh3Task(wh3Event('2026-12-26'), $status, ['note' => 'على الرف الأول', 'confirmed_by' => $done ? $this->wh->id : null, 'confirmed_at' => $done ? '2026-12-24 16:30' : null]
        + ($status === WarehouseTaskStatus::Suspended ? ['due_at' => null] : []));
    $photo = wh3Photo($task);
    $before = $task->fresh()->getAttributes();

    $page = wh3Page($task)->assertSeeHtml('data-strip-photo="'.$photo->id.'"')->assertSee('على الرف الأول')->assertSee('الصور هي المرجع عند أي تلف أو نقص.')
        ->assertDontSee('الكاميرا')->assertDontSeeHtml('<textarea')->assertDontSeeHtml('data-del=')->assertDontSee('يبدأ الإرجاع من');
    expect(wh3At($page, '[data-state]'))->toBe($says)->and(wh3Button($page))->toBe($button)
        ->and(wh3At($page, 'h2'))->toBe($status === WarehouseTaskStatus::Suspended ? 'إرجاع — بلا موعد' : 'إرجاع — 26/12/2026 11:00 م');

    foreach ([
        fn () => $page->call('confirm'), fn () => $page->call('removePhoto', 'photos', 0),
        fn () => $page->set('note', 'غيرها'), fn () => wh3Upload($page),
    ] as $write) {
        $write();
        expect(wh3Toasts($page))->toBe([msg($refusal)]);
        $page->assertNoRedirect();
    }
    expect($task->fresh()->getAttributes())->toBe($before)->and(Media::of($task, WarehouseTask::PHOTOS)->pluck('id')->all())->toBe([$photo->id])
        ->and(Notification::where('code', 'N-15')->count())->toBe(0);
})->with([
    'ملغاة' => [WarehouseTaskStatus::Cancelled, 'أُلغيت هذه المهمة.', 'E-504', null],
    'معلّقة' => [WarehouseTaskStatus::Suspended, 'المهمة معلّقة حتى يتحدد موعد جديد.', 'E-504', false],
    'تم الإرجاع' => [WarehouseTaskStatus::Returned, 'تم الإرجاع — أكّدها محمود الزعبي في 24/12/2026 4:30 م.', 'E-905', null],
]);

it('US-057 a task cancelled or held while he has it open: E-504, and nothing is confirmed', function () {
    foreach ([WarehouseTaskStatus::Cancelled, WarehouseTaskStatus::Suspended] as $status) {
        $task = wh3Task();
        wh3Photo($task);
        $page = wh3Page($task);
        $task->fresh()->update(['status' => $status]);

        $page->call('confirm')->assertNoRedirect();
        expect(wh3Toasts($page))->toBe(['هذه المهمة لم تعد متاحة لأنها أُلغيت أو عُلّقت.'])
            ->and($task->fresh()->status)->toBe($status)->and($task->fresh()->confirmed_by)->toBeNull();
    }
    expect(Notification::where('code', 'N-15')->count())->toBe(0);
});

it('US-057 two phones on the same return: the second confirmation is refused and N-15 goes out once', function () {
    $task = wh3Task();
    wh3Photo($task);
    $other = User::factory()->role(Role::WH)->create();
    [$one, $two] = [wh3Page($task), wh3Page($task, $other)];

    $this->actingAs($this->wh);
    $one->call('confirm')->assertRedirect(route('wh01'));
    $this->actingAs($other);
    $two->call('confirm')->assertNoRedirect()->assertSee('أكّدها محمود الزعبي');
    expect(wh3Toasts($two))->toBe(['عدّل مستخدم آخر هذا السجل بعد فتحك له. حدّث الصفحة ثم أعد التعديل.'])
        ->and($task->fresh()->confirmed_by)->toBe($this->wh->id)
        ->and(Notification::where('code', 'N-15')->count())->toBe(1);
});

it('US-057 the return of a booking that is already «منتهٍ» can still be confirmed', function () {
    $task = wh3Task(['status' => BookingStatus::Completed]);   // finished with W-102, which does not stop it (BR-038)
    wh3Photo($task);

    wh3Page($task)->call('confirm')->assertRedirect(route('wh01'));
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Returned)->and(Notification::where('code', 'N-15')->pluck('user_id')->all())->toBe([$this->em->id]);
});

/* ---------- who may use it, and what he receives ---------- */

it('US-057 WH and SA only, on every request', function () {
    $task = wh3Task();
    wh3Photo($task);
    foreach ([Role::AD, Role::EM] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get(route('wh03', $task))->assertForbidden();
        // a page left open by someone whose role has changed since
        foreach ([['confirm'], ['addPhoto', 'photos', 10], ['removePhoto', 'photos', 0], ['$set', 'note', 'x']] as $call) {
            $keeper = User::factory()->role(Role::WH)->create();
            $page = wh3Page($task, $keeper);
            $keeper->forceFill(['role' => $role])->save();
            $page->call(...$call)->assertForbidden();
        }
    }
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Awaiting)->and(Media::of($task, WarehouseTask::PHOTOS)->count())->toBe(1);

    wh3Page($task, User::factory()->role(Role::SA)->create())->call('confirm')->assertRedirect(route('wh01'));   // SA for support
    expect($task->fresh()->status)->toBe(WarehouseTaskStatus::Returned);
});

it('US-057 the page keeps its own task: the browser cannot point it at another one', function () {
    [$mine, $other] = [wh3Task(), wh3Task()];

    expect(fn () => wh3Page($mine)->set('taskId', $other->id))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('US-057 drawing the page reads the day of the booking and nothing else of it, and no customer or price', function () {
    $task = wh3Task(wh3Event('2026-12-26'));
    $this->actingAs($this->wh);
    DB::enableQueryLog();
    wh3Upload(wh3Page($task));
    $sql = collect(DB::getQueryLog())->pluck('query');

    $ofBooking = $sql->filter(fn (string $q) => str_contains($q, '`bookings`'))->map(fn (string $q) => preg_replace('/ from .*/', '', $q))->unique()->values()->all();
    expect($ofBooking)->toEqualCanonicalizing(['select `list_at`', 'select `id`'])   // the day it opens on; the id for «السجل»
        ->and($sql->implode("\n"))->not->toContain('customers')->not->toContain('fils');
});

it('US-057 a return opens from its day in the calendar (CAL-02)', function () {
    $task = wh3Task();

    Livewire::actingAs($this->wh)->test(CalendarPage::class)->call('openDay', '2026-12-25')->assertSeeHtml('href="'.route('wh03', $task).'"');
});

it('US-057 a confirmed return moves from «اليوم» to «المنجزة» in WH-01', function () {
    $task = wh3Task();
    wh3Photo($task);
    $list = fn (string $tab) => Livewire::actingAs($this->wh)->test(MyTasksPage::class)->call('show', $tab);

    $list('today')->assertSeeHtml('href="'.route('wh03', $task).'"');
    wh3Page($task)->call('confirm');
    $list('today')->assertDontSeeHtml('data-task="'.$task->id.'"');
    $list('done')->assertSeeHtml('data-task="'.$task->id.'"');
});
