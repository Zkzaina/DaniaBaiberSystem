<?php

namespace App\Livewire\Dashboards;

use App\Enums\Role;
use App\Models\Booking;
use App\Support\AmmanTime;
use App\Support\BookingAgenda;
use App\Support\Commissions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * DSH-02 · «يومي» (US-063): the staff member's home page; SA and AD open it from the menu, never WH (BR-004).
 * The greeting, «تحتاج متابعة» (her own bookings only), the bookings of today, tomorrow or the next 7 days with
 * «حجوزاتي / الكل», and for EM «إنجازي هذا الشهر» with her own figures (A-11). It writes nothing: no audit, no message.
 */
class TodayPage extends Component
{
    /** The tabs, as the prototype; «القادمة» starts tomorrow (review change). */
    public const TABS = ['today' => 'اليوم', 'tomorrow' => 'غداً', 'soon' => 'القادمة'];

    public const NOTHING = [
        'today' => 'لا حجوزات اليوم.',
        'tomorrow' => 'لا حجوزات غداً.',
        'soon' => 'لا حجوزات خلال الأيام السبعة القادمة.',
    ];

    private const SESSION = 'dsh02';

    #[Locked]
    public string $tab = 'today';

    /** «حجوزاتي» (A-59) or «الكل» (BR-003). */
    #[Locked]
    public bool $mine = false;

    /** Every request, Livewire's included: never for WH (BR-004). */
    public function boot(): void
    {
        abort_if(! auth()->check() || auth()->user()->role === Role::WH, 403);
    }

    /**
     * «حجوزاتي» is the default for EM, «الكل» for SA and AD. What she chose is kept for the session, as the prototype
     * does, so coming back from a booking finds the same list; a new day always starts on «اليوم».
     */
    public function mount(): void
    {
        $kept = (array) session(self::SESSION);
        $this->mine = $kept['mine'] ?? auth()->user()->role === Role::EM;
        if (($kept['day'] ?? null) === self::today()->toDateString()) {
            $this->tab = $kept['tab'];
        }
    }

    public function show(string $tab): void
    {
        if (isset(self::TABS[$tab])) {
            $this->tab = $tab;
            $this->keep();
        }
    }

    /** «حجوزاتي» (true) or «الكل» (false). */
    public function showMine(bool $mine): void
    {
        $this->mine = $mine;
        $this->keep();
    }

    private function keep(): void
    {
        session()->put(self::SESSION, ['tab' => $this->tab, 'mine' => $this->mine, 'day' => self::today()->toDateString()]);
    }

    private static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(AmmanTime::ZONE)->startOfDay();
    }

    /** The bookings of the open tab, by time. */
    private function bookings(int $userId): Collection
    {
        $tomorrow = self::today()->addDay();
        [$from, $to] = match ($this->tab) {
            'tomorrow' => [$tomorrow, $tomorrow],
            'soon' => [$tomorrow, self::today()->addDays(BookingAgenda::SOON_DAYS)],
            default => [self::today(), self::today()],
        };

        $q = BookingAgenda::between(BookingAgenda::counted(Booking::query()), $from, $to);
        if ($this->mine) {
            BookingAgenda::mine($q, $userId);
        }

        return BookingAgenda::withCard($q)->orderBy('bookings.list_at')->orderBy('bookings.id')->get();
    }

    public function render()
    {
        $user = auth()->user();
        $hers = BookingAgenda::mine(BookingAgenda::counted(Booking::query()), $user->id);

        return view('livewire.dashboards.today', [
            'greeting' => (CarbonImmutable::now(AmmanTime::ZONE)->hour < 12 ? 'صباح الخير' : 'مساء الخير').' '.Str::before(trim($user->name), ' '),
            'todayCount' => BookingAgenda::between($hers, self::today(), self::today())->count(),
            'followUps' => BookingAgenda::followUps($user->id),
            'bookings' => $this->bookings($user->id),
            'month' => $user->role === Role::EM ? $this->monthFigures($user->id) : null,
            'reportUrl' => route('rpt02', ['date' => self::today()->toDateString()]),
        ])->layout('components.layouts.app', ['title' => 'يومي', 'screen' => 'DSH-02']);
    }

    /** «إنجازي هذا الشهر» (her figures only, A-11): bookings and sales, and the commission so far (US-081). */
    private function monthFigures(int $userId): array
    {
        return BookingAgenda::monthOf($userId) + [
            'earned_fils' => Commissions::earnedSoFar($userId, Commissions::currentMonth()),
        ];
    }
}
