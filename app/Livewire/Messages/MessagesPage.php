<?php

namespace App\Livewire\Messages;

use App\Enums\Role;
use App\Livewire\Bookings\BookingPage;
use App\Livewire\Concerns\WithList;
use App\Messaging\Messenger;
use App\Messaging\WhatsAppSendFailed;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Support\AmmanTime;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\MessageLog;
use App\Support\Phone;
use App\Support\Refusal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * MSG-01 · سجل الرسائل (US-060): every WhatsApp message in the log, with the search, filters, sort and pages of
 * CMP-02 and CMP-03. A row opens its exact text, its attempts and its failure reason on a side panel.
 * The default period is the last 7 days (Amman). SA and AD export (CMP-11); EM reads; WH has no access.
 * N-22 opens this page on one message (?message=), and BKG-07 «الرسائل» on one booking (?booking=).
 *
 * A failed message is resent on its own row («إعادة الإرسال» on the side panel, or «إعادة إرسال المحدد» for the ticked
 * rows): E-721 and E-722 are checked before the confirmation (C-721, C-722); a bulk resend skips the refused rows.
 */
class MessagesPage extends Component
{
    use WithList { listView as baseListView; }

    /** The ticked rows for «إعادة إرسال المحدد»: only «فشلت» lines with a number can be ticked. */
    public array $selected = [];

    /** Opened from N-22: that one message only, whatever the period. */
    #[Locked]
    public ?int $onlyMessage = null;

    /** Opened from BKG-07 «الرسائل»: that booking's messages only. */
    #[Locked]
    public ?int $onlyBooking = null;

    /** The message on the side panel. */
    #[Locked]
    public ?int $openId = null;

    /** Every request, Livewire's included: never for WH. */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    public function mount(): void
    {
        $this->onlyMessage = $this->queryId('message');
        $this->onlyBooking = $this->queryId('booking');

        if ($this->onlyMessage || $this->onlyBooking) {
            // a link from N-22 or BKG-07 shows what it names, not the saved period
            $this->filters = [];
            $this->rememberList();

            return;
        }

        if (! session()->has($this->listSessionKey())) {
            $today = CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
            $this->filters = ['created_at' => ['from' => $today->subDays(6)->format('Y-m-d'), 'to' => $today->format('Y-m-d')]];
            $this->rememberList();
        }
    }

    protected function listName(): string
    {
        return 'سجل الرسائل';
    }

    protected function listQuery(): Builder
    {
        return Message::query()
            ->select('messages.*')
            ->selectRaw(MessageLog::recipientNameSql().' as recipient_name')
            ->selectRaw(MessageLog::bookingNumberSql().' as booking_number')
            ->when($this->onlyMessage, fn (Builder $q, int $id) => $q->whereKey($id))
            ->when($this->onlyBooking, fn (Builder $q, int $id) => $q->where('messages.booking_id', $id));
    }

    protected function listSearchColumns(): array
    {
        return ['messages.phone', MessageLog::bookingNumberSql(), MessageLog::recipientNameSql()];
    }

    protected function listColumns(): array
    {
        $templates = MessageTemplate::query()->pluck('name', 'code')->all();

        return [
            Column::make('created_at', 'الوقت')->sortable('messages.created_at')
                ->value(fn (Message $m) => AmmanTime::dateTime($m->created_at)),
            Column::make('recipient', 'المستلم')
                ->value(fn (Message $m) => $m->recipient_name ?: ($m->phone ? Phone::format($m->phone) : '—')),
            Column::make('recipient_type', 'نوع المستلم')
                ->value(fn (Message $m) => MessageLog::RECIPIENT_TYPES[$m->recipient_type] ?? $m->recipient_type),
            Column::make('phone', 'الرقم')->value(fn (Message $m) => $m->phone ? Phone::format($m->phone) : '—'),
            Column::make('template', 'نوع الرسالة')
                ->value(fn (Message $m) => $templates[$m->template_code] ?? $m->template_code),
            Column::make('booking', 'رقم الحجز')->value(fn (Message $m) => $m->booking_number ?? '—'),
            Column::make('status', 'الحالة')->sortable('messages.status')
                ->value(fn (Message $m) => BookingPage::MESSAGE_STATUS[$m->status][0] ?? $m->status),
            Column::make('failure_reason', 'سبب الفشل')->value(fn (Message $m) => $m->failure_reason ?? '—'),
        ];
    }

    protected function listFilters(): array
    {
        $templates = MessageTemplate::query()->pluck('name', 'code')->all();
        $used = Message::query()->distinct()->orderBy('template_code')->pluck('template_code');

        return [
            Filter::period('created_at', 'الفترة'),
            Filter::one('status', 'الحالة', [
                Message::SENT => 'أُرسلت',
                Message::QUEUED => 'قيد الإرسال',
                Message::FAILED => 'فشلت',
                Message::NO_NUMBER => 'لم تُرسل — لا يوجد رقم',
            ])->using(fn (Builder $q, array $v) => $q->whereIn('messages.status', reset($v) === Message::SENT ? [Message::SENT, Message::LOGGED] : $v)),
            Filter::multi('recipient_type', 'نوع المستلم', MessageLog::RECIPIENT_TYPES),
            Filter::multi('template_code', 'نوع الرسالة', $used->mapWithKeys(fn ($code) => [$code => $templates[$code] ?? $code])->all()),
            Filter::one('branch', 'الفرع', Branch::query()->orderBy('sort')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('messages.booking_id', Booking::query()
                    ->whereIn('branch_id', array_map('intval', $v))->select('id'))),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['created_at', 'desc'];
    }

    /** Export is for SA and AD (CMP-11); the server refuses EM and WH too. */
    protected function canExport(): bool
    {
        return in_array(auth()->user()->role, [Role::SA, Role::AD], true);
    }

    /** The message on the side panel, with its booking; null when none is open or it no longer exists. */
    public function openMessage(): ?Message
    {
        if ($this->openId === null) {
            return null;
        }

        return Message::query()->with('booking:id,number')->find($this->openId);
    }

    /** A row click: the side panel. E-904 when the message is gone. */
    public function open(int $id): void
    {
        if (! Message::query()->whereKey($id)->exists()) {
            $this->toast(msg('E-904'), 'e');

            return;
        }

        $this->openId = $id;
    }

    public function closePanel(): void
    {
        $this->openId = null;
    }

    /** The message if it exists and is «فشلت»; E-904 when it is gone, nothing when it is another status. */
    private function failedMessage(int $id): ?Message
    {
        $m = Message::query()->whereKey($id)->first();
        if ($m === null) {
            $this->toast(msg('E-904'), 'e');

            return null;
        }

        return $m->status === Message::FAILED ? $m : null;
    }

    /**
     * «إعادة الإرسال» on the side panel: E-721 or E-722 show at once, without the confirmation; otherwise C-721 asks
     * first (the page's listener shows it and then calls resendOne).
     */
    public function askResend(int $id): void
    {
        $m = $this->failedMessage($id);
        if ($m === null) {
            return;
        }

        if (($code = MessageLog::resendRefusal($m)) !== null) {
            $this->toast(msg($code), 'e');

            return;
        }

        $this->dispatch('confirm-resend', id: $m->id, name: MessageLog::recipientName($m));
    }

    /** After C-721: one attempt on the same row. S-721 on success; a provider refusal shows E-122 and the row stays «فشلت». */
    public function resendOne(int $id): void
    {
        $m = $this->failedMessage($id);
        if ($m === null) {
            return;
        }

        try {
            app(Messenger::class)->resend($m);
            $this->toast(msg('S-721'));
        } catch (Refusal $e) {
            $this->toast(msg($e->refusal[0]), 'e');
        } catch (WhatsAppSendFailed) {
            $this->toast(msg('E-122'), 'e');
        }
    }

    /** «إعادة إرسال المحدد»: C-722 asks with the number ticked. */
    public function askResendSelected(): void
    {
        if (count($this->selectedIds()) > 0) {
            $this->dispatch('confirm-resend-many', count: count($this->selectedIds()));
        }
    }

    /**
     * After C-722: resends every ticked «فشلت» row that can be sent. A row refused by E-721 or E-722, or by the provider,
     * is skipped without an error; S-722 shows how many were sent.
     */
    public function resendSelected(): void
    {
        $sent = 0;
        $rows = Message::query()->whereIn('id', $this->selectedIds())->where('status', Message::FAILED)->get();

        foreach ($rows as $m) {
            if (MessageLog::resendRefusal($m) !== null) {
                continue;
            }

            try {
                app(Messenger::class)->resend($m);
                $sent++;
            } catch (Refusal|WhatsAppSendFailed) {
                continue;
            }
        }

        $this->selected = [];
        $this->toast(msg('S-722', ['العدد' => $sent]));
    }

    /** @return list<int> */
    /** «تحديد الكل» (prototype): ticks every failed message of the page shown that has a number, or clears them. */
    public function togglePage(): void
    {
        $failed = $this->failedOnPage();
        $this->selected = $this->allTicked()
            ? array_values(array_diff($this->selected, $failed))
            : array_values(array_unique([...$this->selected, ...$failed]));
    }

    public function allTicked(): bool
    {
        $failed = $this->failedOnPage();

        return $failed !== [] && array_diff($failed, $this->selected) === [];
    }

    /** @return list<string> */
    public function failedOnPage(): array
    {
        return $this->listRows->getCollection()->filter(fn (Message $m) => $m->status === Message::FAILED && $m->phone)->map(fn (Message $m) => (string) $m->id)->values()->all();
    }

    private function selectedIds(): array
    {
        return array_values(array_filter(array_map('intval', $this->selected), fn (int $id) => $id > 0));
    }

    public function render()
    {
        return view('livewire.messages.messages-page', [
            'list' => $this->listView(),
            'open' => $this->openMessage(),
            'names' => MessageTemplate::query()->pluck('name', 'code')->all(),
            'canExport' => $this->canExport(),
        ])->layout('components.layouts.app', ['title' => 'سجل الرسائل', 'screen' => 'MSG-01']);
    }

    private function queryId(string $key): ?int
    {
        $value = request()->query($key);

        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }
}
