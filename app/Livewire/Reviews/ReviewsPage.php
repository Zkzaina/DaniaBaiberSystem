<?php

namespace App\Livewire\Reviews;

use App\Enums\Role;
use App\Livewire\Concerns\WithList;
use App\Models\Branch;
use App\Models\EventType;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;
use App\Support\AmmanTime;
use App\Support\Lists\Column;
use App\Support\Lists\Filter;
use App\Support\Phone;
use App\Support\ReviewIndicators;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * US-070 · REV-01 «التقييمات» (SA, AD, EM; WH never: E-903) and its window REV-02 «تفاصيل تقييم», at /reviews and
 * /reviews/{review} (N-24 opens the window). Reviews are read only (A-87): the screen has no edit or delete.
 * Indicators follow the list's filters (average, count, distribution); the review rate follows the prototype (see
 * App\Support\ReviewIndicators). A tap on a star bar adds that star to the filter. Search, filters, sorting, paging
 * and export come from WithList (CMP-02, CMP-03, CMP-11).
 */
class ReviewsPage extends Component
{
    use WithList;

    /** The review whose window (REV-02) is open. */
    #[Locked]
    public ?int $open = null;

    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /** /reviews/{review} (N-24) opens that review's window; a review that does not exist says E-904. */
    public function mount(?int $review = null): void
    {
        if ($review !== null) {
            $this->show($review);
        }
    }

    protected function listName(): string
    {
        return 'التقييمات';
    }

    protected function listQuery(): Builder
    {
        return Review::query()
            ->join('bookings', 'bookings.id', '=', 'reviews.booking_id')
            ->select('reviews.*')
            ->with([
                'eventType:id,name',
                'booking:id,number,branch_id,responsible_user_id,customer_id,event_type_id,event_date',
                'booking.branch:id,name',
                'booking.responsible:id,name',
                'booking.customer:id,name,phone,whatsapp',
            ]);
    }

    protected function listColumns(): array
    {
        return [
            Column::make('date', 'التاريخ')->sortable('reviews.submitted_at')->value(fn (Review $r) => AmmanTime::dateTime($r->submitted_at)),
            Column::make('name', 'اسم العميل')->value(fn (Review $r) => $r->name),
            Column::make('stars', 'النجوم')->sortable('reviews.stars')->value(fn (Review $r) => (string) $r->stars),
            Column::make('event_type', 'نوع المناسبة')->value(fn (Review $r) => $r->eventType?->name),
            Column::make('booking', 'رقم الحجز')->value(fn (Review $r) => $r->booking?->number),
            Column::make('branch', 'الفرع')->value(fn (Review $r) => $r->booking?->branch?->name),
            Column::make('responsible', 'الموظفة المسؤولة')->value(fn (Review $r) => $r->booking?->responsible?->name),
            Column::make('comment', 'مقتطف الملاحظات')->value(fn (Review $r) => $r->comment ? Str::limit($r->comment, 80) : null),
        ];
    }

    /** CMP-11: the list's columns, the phone, and the whole comment. */
    protected function listExportColumns(): array
    {
        [$date, $name, $stars, $eventType, $booking, $branch, $responsible] = $this->listColumns();

        return [
            $date, $name,
            Column::make('phone', 'رقم الهاتف')->value(fn (Review $r) => $r->phone ? Phone::format($r->phone) : null),
            $stars, $eventType, $booking, $branch, $responsible,
            Column::make('comment', 'الملاحظات')->value(fn (Review $r) => $r->comment),
        ];
    }

    /** Search by name, phone (a number typed without the country code finds it too), booking number and comment. */
    protected function listSearchColumns(): array
    {
        return ['reviews.name', 'reviews.phone', 'bookings.number', 'reviews.comment'];
    }

    protected function listFilters(): array
    {
        $staff = User::query()->whereIn('role', [Role::AD->value, Role::EM->value])->orderBy('name')->pluck('name', 'id')->all();

        return [
            Filter::period('per', 'الفترة')->using(fn (Builder $q, array $v) => $q
                ->when($v['from'] ?? '', fn ($q, $from) => $q->where('reviews.submitted_at', '>=', CarbonImmutable::parse($from, AmmanTime::ZONE)->startOfDay()))
                ->when($v['to'] ?? '', fn ($q, $to) => $q->where('reviews.submitted_at', '<=', CarbonImmutable::parse($to, AmmanTime::ZONE)->endOfDay()))),
            Filter::multi('stars', 'النجوم', [
                '5' => '5 نجوم', '4' => '4 نجوم', '3' => '3 نجوم', '2' => '2 نجوم', '1' => 'نجمة واحدة',
            ])->using(fn (Builder $q, array $v) => $q->whereIn('reviews.stars', array_map('intval', $v))),
            Filter::multi('et', 'نوع المناسبة', EventType::query()->ordered()->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->whereIn('reviews.event_type_id', $v)),
            Filter::one('br', 'الفرع', Branch::query()->orderBy('sort')->orderBy('id')->pluck('name', 'id')->all())
                ->using(fn (Builder $q, array $v) => $q->where('bookings.branch_id', (int) reset($v))),
            Filter::one('by', 'الموظفة المسؤولة', $staff)
                ->using(fn (Builder $q, array $v) => $q->where('bookings.responsible_user_id', (int) reset($v))),
        ];
    }

    protected function listDefaultSort(): array
    {
        return ['date', 'desc'];
    }

    /**
     * The indicator strip (KPI-12 on the filtered list) and the review rate (KPI-13, the prototype's: every review over
     * every N-12 sent, with no filter).
     *
     * @return array{count: int, average: ?string, distribution: array<int, array{count: int, pct: int}>, rate: ?int}
     */
    public function summary(): array
    {
        $counts = $this->filteredListQuery()->reorder()->getQuery()->cloneWithout(['columns', 'orders'])
            ->selectRaw('reviews.stars, COUNT(*) AS c')->groupBy('reviews.stars')->pluck('c', 'stars')
            ->mapWithKeys(fn ($c, $star) => [(int) $star => (int) $c])->all();

        $sent = Message::query()->where('template_code', 'N-12')->whereIn('status', [Message::LOGGED, 'sent'])->count();

        return ReviewIndicators::of($counts) + ['rate' => ReviewIndicators::rate(Review::query()->count(), $sent), 'sent' => $sent];
    }

    /** A tap on a star bar: adds that star to the filter (FSD REV-01 #3). */
    public function filterStars(int $star): void
    {
        if ($star < 1 || $star > 5) {
            return;
        }
        $current = (array) ($this->filters['stars'] ?? []);
        $this->filters['stars'] = array_values(array_unique(array_merge($current, [(string) $star])));
        $this->restartList();
    }

    /** A row or a card (REV-01 #4): opens REV-02. A review that does not exist says E-904. */
    public function show(int $id): void
    {
        if (Review::query()->whereKey($id)->exists()) {
            $this->open = $id;

            return;
        }
        $this->open = null;
        $this->toast(msg('E-904'), 'e');
    }

    public function hide(): void
    {
        $this->open = null;
    }

    /** The open review with what REV-02 shows, or null. */
    public function current(): ?Review
    {
        if ($this->open === null) {
            return null;
        }

        return Review::query()->with([
            'eventType:id,name',
            'booking:id,number,branch_id,responsible_user_id,customer_id,event_type_id,event_date',
            'booking.branch:id,name',
            'booking.responsible:id,name',
            'booking.customer:id,name,phone,whatsapp',
            'booking.eventType:id,name',
        ])->find($this->open);
    }

    public function render()
    {
        return view('livewire.reviews.reviews-page')
            ->layout('components.layouts.app', ['title' => 'التقييمات', 'screen' => 'REV-01']);
    }
}
