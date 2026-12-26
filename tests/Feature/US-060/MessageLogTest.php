<?php

/*
 * US-060 · MSG-01 «سجل الرسائل»: the WhatsApp message log.
 * AC-1: a failed assignment message whose newer change message went to the same freelancer for the same booking is
 *       refused with E-721 when resent.
 * AC-3: a message to a recipient with no number is logged «لم تُرسل — لا يوجد رقم» and cannot be resent.
 * AC-5: a failure notifies the booking's follower and every active manager (N-22), with a link to MSG-01 on that message.
 * Extra rules: the default period is the last 7 days, search by recipient name, status filter, the side panel with the
 * exact text, E-904 for a missing message, export for SA and AD only, WH refused.
 * AC-2: «إعادة إرسال المحدد» resends the ticked messages on their own row (team review, same row); a refused one is skipped.
 * AC-4 («عرض النص» on BKG-07) is tested in tests/Feature/US-048. The queue's three tries wait for US-090: one attempt here.
 */

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\Role;
use App\Livewire\Messages\MessagesPage;
use App\Messaging\Messenger;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Freelancer;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Support\MessageLog;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-26 10:00', 'Asia/Amman'));
    $this->souq = Branch::create(['name' => 'فرع السوق', 'sort' => 1]);
    $this->ad = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id, 'is_active' => true]);
    $this->em = User::factory()->role(Role::EM)->create(['branch_id' => $this->souq->id, 'name' => 'ليلى الحسن']);
    $this->sa = User::factory()->role(Role::SA)->create(['branch_id' => $this->souq->id]);
    $this->wh = User::factory()->role(Role::WH)->create(['branch_id' => $this->souq->id]);
    $this->booking = Booking::factory()->create([
        'type' => BookingType::Event, 'status' => BookingStatus::Confirmed, 'branch_id' => $this->souq->id,
        'created_by' => $this->em->id, 'responsible_user_id' => $this->em->id, 'event_date' => '2027-01-10',
    ]);
    $this->freelancer = Freelancer::factory()->create(['name' => 'رنا الخطيب', 'whatsapp' => '962791234567']);
    $this->wa = FakeWhatsApp::install();
});

/** One line of the log; the defaults are a message to the freelancer about the booking. */
function logLine(array $over = []): Message
{
    return Message::create($over + [
        'template_code' => 'N-02',
        'recipient_type' => 'freelancer',
        'recipient_id' => test()->freelancer->id,
        'phone' => '962791234567',
        'body' => 'نص افتراضي',
        'booking_id' => test()->booking->id,
        'status' => Message::LOGGED,
        'attempts' => 1,
    ]);
}

/** Sets the day a line was written (created_at is not mass-assignable). */
function logAt(Message $m, string $when): void
{
    Message::query()->whereKey($m->id)->update(['created_at' => CarbonImmutable::parse($when, 'Asia/Amman')]);
}

it('US-060 AC-1 a failed message is refused with E-721 when a newer message went to the same recipient for the same booking', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض المزوّد الرقم', 'template_code' => 'N-02']);
    logLine(['template_code' => 'N-03', 'body' => 'تعديل الموعد']);

    expect(MessageLog::resendRefusal($failed))->toBe('E-721');
});

it('US-060 AC-1 a newer message for another booking does not block the resend', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);
    logLine(['booking_id' => null, 'body' => 'رسالة لا تخص الحجز']);

    expect(MessageLog::resendRefusal($failed))->toBeNull();
});

it('US-060 AC-1 a failed message with a number and no newer message can be sent again', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);

    expect(MessageLog::resendRefusal($failed))->toBeNull();
});

it('US-060 E-722 a recipient without a number cannot be sent to', function () {
    $failed = logLine(['status' => Message::FAILED, 'phone' => null, 'failure_reason' => 'رفض']);

    expect(MessageLog::resendRefusal($failed))->toBe('E-722');
});

it('US-060 AC-3 a confirmed booking with no customer number is logged «لم تُرسل — لا يوجد رقم» and has no resend', function () {
    $customer = Customer::factory()->create(['name' => 'سارة العلي']);

    $sent = app(Messenger::class)->toRecipient('customer', $customer->id, null, 'N-01', [
        'اسم_العميل' => 'سارة العلي', 'رقم_الحجز' => $this->booking->number, 'نوع_المناسبة' => 'حناء',
        'التاريخ' => '10/01/2027', 'الوقت' => '7:00 م', 'المكان' => 'قاعة', 'المدفوع' => '0', 'المتبقي' => '500',
        'واتساب_الفرع' => '0791230011',
    ], $this->booking->id);

    expect($sent->status)->toBe(Message::NO_NUMBER);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->assertSee('لم تُرسل — لا يوجد رقم')
        ->assertSee('سارة العلي');
});

it('US-060 AC-5 a failure notifies the follower and every active manager with a link to MSG-01 on that message', function () {
    $other = User::factory()->role(Role::AD)->create(['branch_id' => $this->souq->id, 'is_active' => false]);
    $message = logLine(['body' => 'تعيين الدور']);

    app(Messenger::class)->recordFailure($message, 'رفض المزوّد الرقم');

    $notes = Notification::query()->where('code', 'N-22')->get();
    expect($message->fresh()->status)->toBe(Message::FAILED)
        ->and($message->fresh()->failure_reason)->toBe('رفض المزوّد الرقم')
        ->and($notes->pluck('user_id')->sort()->values()->all())
        ->toEqual(collect([$this->ad->id, $this->em->id])->sort()->values()->all())
        ->and($notes->pluck('user_id'))->not->toContain($other->id)
        ->and($notes->first()->text)->toContain('رنا الخطيب')
        ->and($notes->first()->text)->toContain($this->booking->number)
        ->and($notes->first()->link)->toEndWith('/messages?message='.$message->id);
});

it('US-060 AC-5 the link opens MSG-01 on that one message', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'سبب الرسالة المقصودة']);
    $customer = Customer::factory()->create(['name' => 'منى الحربي']);
    logLine(['recipient_type' => 'customer', 'recipient_id' => $customer->id, 'phone' => '962790000001', 'template_code' => 'N-01']);

    $this->actingAs($this->ad)
        ->get(route('msg01', ['message' => $failed->id]))
        ->assertOk()
        ->assertSee('سبب الرسالة المقصودة')
        ->assertDontSee('منى الحربي');
});

it('US-060 the default period is the last 7 days, in Amman', function () {
    $oldCustomer = Customer::factory()->create(['name' => 'أحمد القديم']);
    $old = logLine(['recipient_type' => 'customer', 'recipient_id' => $oldCustomer->id, 'phone' => '962790000002', 'template_code' => 'N-01']);
    logAt($old, '2026-12-10 09:00');
    $recent = logLine([]);
    logAt($recent, '2026-12-25 09:00');

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->assertSee('رنا الخطيب')
        ->assertDontSee('أحمد القديم');
});

it('US-060 search finds a message by its recipient name', function () {
    logLine([]);
    $customer = Customer::factory()->create(['name' => 'منى الحربي']);
    logLine(['recipient_type' => 'customer', 'recipient_id' => $customer->id, 'phone' => '962790000001', 'template_code' => 'N-01']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->set('search', 'منى')
        ->assertSee('منى الحربي')
        ->assertDontSee('رنا الخطيب');
});

it('US-060 the status filter keeps only the failed messages', function () {
    $customer = Customer::factory()->create(['name' => 'سعاد الزعبي']);
    logLine(['recipient_type' => 'customer', 'recipient_id' => $customer->id, 'phone' => '962790000003', 'template_code' => 'N-01']);
    logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض المزوّد']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->call('openFilters')
        ->set('draft.status', Message::FAILED)
        ->call('applyFilters')
        ->assertSee('رفض المزوّد')
        ->assertDontSee('سعاد الزعبي');
});

it('US-060 a row opens the side panel with the exact text and the attempts', function () {
    $m = logLine(['body' => "نص كما أُرسل\nبسطر ثانٍ", 'attempts' => 2]);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->call('open', $m->id)
        ->assertSet('openId', $m->id)
        ->assertSee('نص كما أُرسل')
        ->assertSee('المحاولات');
});

it('US-060 a message that no longer exists says E-904 and opens no panel', function () {
    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->call('open', 999999)
        ->assertSet('openId', null)
        ->assertDispatched('dania-toast');
});

it('US-060 SA and AD export the log; EM cannot export', function () {
    logLine(['body' => 'للتصدير']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)->call('export')->assertFileDownloaded();
    Livewire::actingAs($this->em)->test(MessagesPage::class)->call('export')->assertNoFileDownloaded();
});

it('US-060 AC-1 «إعادة الإرسال» of a refused message shows E-721 at once and sends nothing', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);
    logLine(['template_code' => 'N-03', 'body' => 'تعديل الموعد']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->call('askResend', $failed->id)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-721'))
        ->assertNotDispatched('confirm-resend');

    expect($this->wa->sent)->toHaveCount(0)
        ->and($failed->fresh()->status)->toBe(Message::FAILED);
});

it('US-060 AC-1 «إعادة الإرسال» asks C-721 first, then sends the message on its own row (S-721)', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->call('askResend', $failed->id)
        ->assertDispatched('confirm-resend', fn ($name, $p) => $p['id'] === $failed->id)
        ->call('resendOne', $failed->id)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('S-721'));

    expect($this->wa->sent)->toHaveCount(1)
        ->and($this->wa->sent[0]['phone'])->toBe('962791234567')
        ->and(Message::query()->count())->toBe(1)
        ->and($failed->fresh()->status)->toBe(Message::LOGGED)
        ->and($failed->fresh()->failure_reason)->toBeNull()
        ->and(AuditLog::query()->where('action', 'resend')->where('entity_id', $failed->id)->exists())->toBeTrue();
});

it('US-060 AC-2 «إعادة إرسال المحدد» with 3 ticked, one refused: two go out and S-722 shows 2', function () {
    $c1 = Customer::factory()->create(['name' => 'منى الحربي']);
    $c2 = Customer::factory()->create(['name' => 'سعاد الزعبي']);
    $refused = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);
    logLine(['template_code' => 'N-03', 'body' => 'تعديل أحدث']);
    $a = logLine(['recipient_type' => 'customer', 'recipient_id' => $c1->id, 'phone' => '962790000001', 'template_code' => 'N-01', 'status' => Message::FAILED, 'failure_reason' => 'رفض']);
    $b = logLine(['recipient_type' => 'customer', 'recipient_id' => $c2->id, 'phone' => '962790000002', 'template_code' => 'N-01', 'status' => Message::FAILED, 'failure_reason' => 'رفض']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->set('selected', [$refused->id, $a->id, $b->id])
        ->call('askResendSelected')
        ->assertDispatched('confirm-resend-many', fn ($name, $p) => $p['count'] === 3)
        ->call('resendSelected')
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('S-722', ['العدد' => 2]));

    expect($this->wa->sent)->toHaveCount(2)
        ->and($refused->fresh()->status)->toBe(Message::FAILED)
        ->and($a->fresh()->status)->toBe(Message::LOGGED)
        ->and($b->fresh()->status)->toBe(Message::LOGGED);
});

it('US-060 only a «فشلت» line with a number can be ticked: no checkbox on a sent or a no-number line', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);
    $sent = logLine(['template_code' => 'N-03', 'body' => 'أُرسلت']);
    $noNumber = logLine(['status' => Message::NO_NUMBER, 'phone' => null, 'template_code' => 'N-05']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->assertSeeHtml('data-select="'.$failed->id.'"')
        ->assertDontSeeHtml('data-select="'.$sent->id.'"')
        ->assertDontSeeHtml('data-select="'.$noNumber->id.'"');
});

it('US-060 the side panel offers «إعادة الإرسال» only on a failed line with a number', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);
    $sent = logLine(['template_code' => 'N-03']);

    Livewire::actingAs($this->ad)->test(MessagesPage::class)->call('open', $failed->id)->assertSeeHtml('data-resend>');
    Livewire::actingAs($this->ad)->test(MessagesPage::class)->call('open', $sent->id)->assertDontSeeHtml('data-resend>');
});

it('US-060 a provider refusal on resend shows E-122 and leaves the line «فشلت»', function () {
    $failed = logLine(['status' => Message::FAILED, 'failure_reason' => 'رفض']);
    $this->wa->refuse = true;

    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->call('resendOne', $failed->id)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-122'));

    expect($failed->fresh()->status)->toBe(Message::FAILED)
        ->and($failed->fresh()->failure_reason)->toBe('رفض المزوّد الإرسال');
});

it('US-060 E-722 a resend to a recipient with no number is refused and sends nothing', function () {
    $failed = logLine(['status' => Message::FAILED, 'phone' => null, 'failure_reason' => 'رفض']);

    expect(fn () => app(Messenger::class)->resend($failed))->toThrow(Refusal::class)
        ->and($this->wa->sent)->toHaveCount(0);
});

it('US-060 E-904 when the message to resend is gone', function () {
    Livewire::actingAs($this->ad)->test(MessagesPage::class)
        ->call('askResend', 999999)
        ->assertDispatched('dania-toast', fn ($name, $p) => $p['text'] === msg('E-904'));
});

it('US-060 SA, AD and EM open the log; the warehouse keeper is refused', function () {
    $this->actingAs($this->sa)->get(route('msg01'))->assertOk();
    $this->actingAs($this->ad)->get(route('msg01'))->assertOk();
    $this->actingAs($this->em)->get(route('msg01'))->assertOk();
    $this->actingAs($this->wh)->get(route('msg01'))->assertForbidden();
});
