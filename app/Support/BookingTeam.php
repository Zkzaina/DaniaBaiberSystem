<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\ConfirmationStatus;
use App\Enums\PayableStatus;
use App\Enums\PayableType;
use App\Enums\PersonType;
use App\Enums\Role;
use App\Enums\TransportType;
use App\Messaging\Messenger;
use App\Messaging\NoWhatsAppNumber;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\CostumeColor;
use App\Models\Freelancer;
use App\Models\FreelancerRole;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payable;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The team of an event booking (US-037-a, BKG-09 and BKG-07 #27–#29, BKG-03 #21–#23): one assignment is a freelancer
 * or an internal user with a role, an amount, a costume colour and a note (FSD §10 booking_assignments).
 *
 * - check(): the fields of BKG-09 with their messages (E-001, E-004, E-009, E-113, E-123).
 * - save(), remove(): one assignment with its payable (A-39, A-29, A-52) and its messages, in one transaction.
 * - syncDraft(): the team of a draft that BKG-03 saves in one go (new or edited, removed rows deleted).
 * - announceAll(): when a draft is confirmed (ConfirmationEffects): a payable for each amount, N-02 or N-27 to each.
 *
 * Messages (team decisions 8 and 18, review changes): a new assignment on a confirmed or postponed booking sends N-02
 * (freelancer) or N-27 (internal user) at once; a change of role, amount, colour or note saves without a message;
 * removing one sends N-04 only when the assignment message was sent. Drafts send nothing and make no payable.
 */
final class BookingTeam
{
    public const ROLE_MAX = 50;

    public const NOTE_MAX = 255;

    /** cancel_reason of a payable cancelled here, with its assignment or its amount. */
    private const REMOVED = 'إلغاء التعيين';

    /** Statuses whose team is announced at once (BKG-09 #1): a confirmed or postponed booking. */
    private const ANNOUNCED = [BookingStatus::Confirmed, BookingStatus::Postponed];

    /**
     * The fields of one team row, checked as BKG-09 does: person, role (a name, so a new role can be typed), amount,
     * colour and note. $others are the other rows of the team, for E-113 (the same person with the same role).
     *
     * @param  array{kind?: ?string, person_id?: mixed, role?: ?string, amount?: ?string, color_id?: mixed, note?: ?string}  $raw
     * @param  list<array{kind: string, person_id: int, role: string}>  $others
     * @return array{kind: string, person_id: int, role: string, amount_fils: int, color_id: ?int, note: ?string}
     *
     * @throws ValidationException
     */
    public static function check(array $raw, ?BookingAssignment $current, array $others): array
    {
        $errors = [];
        $kind = (string) ($raw['kind'] ?? '');
        $personId = (int) ($raw['person_id'] ?? 0);
        $role = trim((string) ($raw['role'] ?? ''));
        $note = trim((string) ($raw['note'] ?? ''));
        $isFreelancer = $kind === PersonType::Freelancer->value;

        $person = null;
        if (! in_array($kind, [PersonType::Freelancer->value, PersonType::User->value], true) || $personId === 0) {
            $errors['person_id'] = msg('E-001');
        } elseif ($isFreelancer) {
            $person = Freelancer::assignable()->whereKey($personId)->first();
        } else {
            $person = User::query()->where('is_active', true)->whereIn('role', [Role::AD, Role::EM])->whereKey($personId)->first();
        }
        if ($personId !== 0 && ! $person && ! isset($errors['person_id'])) {
            $errors['person_id'] = msg('E-001');
        }

        if ($role === '') {
            $errors['role'] = msg('E-001');
        } elseif (mb_strlen($role) > self::ROLE_MAX) {
            $errors['role'] = msg('E-009', ['الحد' => self::ROLE_MAX]);
        }

        $amount = trim((string) ($raw['amount'] ?? ''));
        $fils = null;
        if ($amount === '') {
            if ($isFreelancer) {
                $errors['amount'] = msg('E-001');
            } else {
                $fils = 0;   // a user's amount defaults to 0 and makes a payable only above 0 (A-39)
            }
        } else {
            $fils = Money::parse($amount);
            if ($fils === null || $fils < 0) {
                $errors['amount'] = msg('E-004');
            }
        }
        if ($fils !== null && $current && $current->payable && (int) $current->payable->paid_fils > 0
            && $fils !== (int) $current->amount_fils) {
            $errors['amount'] = msg('E-123');   // A-52: a paid amount is not edited; the difference is a separate entry
        }

        $colorId = isset($raw['color_id']) && $raw['color_id'] !== '' && $raw['color_id'] !== null ? (int) $raw['color_id'] : null;
        if ($colorId !== null && ! CostumeColor::choices($current?->costume_color_id)->contains('id', $colorId)) {
            $colorId = null;
        }

        if (mb_strlen($note) > self::NOTE_MAX) {
            $errors['note'] = msg('E-009', ['الحد' => self::NOTE_MAX]);
        }

        if ($person && $role !== '' && ! isset($errors['role'])) {
            $folded = ArabicSearch::fold($role);
            foreach ($others as $o) {
                if ($o['kind'] === $kind && (int) $o['person_id'] === $personId && ArabicSearch::fold($o['role']) === $folded) {
                    $errors['role'] = msg('E-113', ['الاسم' => $person->name]);
                    break;
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'kind' => $kind,
            'person_id' => $personId,
            'role' => $role,
            'amount_fils' => (int) $fils,
            'color_id' => $colorId,
            'note' => $note === '' ? null : $note,
        ];
    }

    /** The other rows of a booking's team, for E-113 (the assignment being saved is left out). */
    public static function othersOf(Booking $b, ?int $exceptId = null): array
    {
        return $b->assignments()->with('role:id,name')
            ->when($exceptId, fn ($q, int $id) => $q->whereKeyNot($id))
            ->get()
            ->map(fn (BookingAssignment $a) => [
                'kind' => $a->person_type->value,
                'person_id' => (int) ($a->person_type === PersonType::Freelancer ? $a->freelancer_id : $a->user_id),
                'role' => (string) $a->role?->name,
            ])->values()->all();
    }

    /**
     * The booking row locked, and its status now: a window opened before someone cancelled or completed the booking on
     * another device changes nothing (BookingPage::can 'team').
     *
     * @throws Refusal E-118
     */
    private static function lockOpen(Booking $b): ?BookingStatus
    {
        $status = Booking::query()->whereKey($b->id)->lockForUpdate()->first(['id', 'status'])?->status;
        self::refuseClosed($status);

        return $status;
    }

    /** @throws Refusal E-118 on a completed or cancelled booking (A-27) */
    public static function refuseClosed(?BookingStatus $status): void
    {
        if (in_array($status, [BookingStatus::Completed, BookingStatus::Cancelled], true)) {
            throw new Refusal(['E-118', []]);
        }
    }

    /**
     * Assigns a person, or saves the changes of one assignment (BKG-09 «تعيين» and «حفظ»). The role is taken from SET-04
     * by its name, or added to the list when it is new (BR-054); a freelancer gets it in his file with this amount.
     * A payable is made for the amount on a confirmed or postponed booking (A-39); the message goes out once, when the
     * person is first assigned on such a booking.
     *
     * @param  array<string, mixed>  $raw  the fields of check()
     *
     * @throws ValidationException
     */
    public static function save(Booking $b, ?BookingAssignment $current, array $raw, User $actor, bool $announce = true): BookingAssignment
    {
        $row = self::check($raw, $current, self::othersOf($b, $current?->id));
        $isNew = $current === null;

        $a = DB::transaction(function () use ($b, $current, $row, $actor, &$announce) {
            $announce = $announce && in_array(self::lockOpen($b), self::ANNOUNCED, true);
            $role = self::roleNamed($row['role']);

            if ($row['kind'] === PersonType::Freelancer->value) {
                Freelancer::query()->whereKey($row['person_id'])->first()
                    ?->roles()->syncWithoutDetaching([$role->id => ['usual_fee_fils' => $row['amount_fils']]]);
            }

            $values = [
                'booking_id' => $b->id,
                'person_type' => $row['kind'],
                'freelancer_id' => $row['kind'] === PersonType::Freelancer->value ? $row['person_id'] : null,
                'user_id' => $row['kind'] === PersonType::User->value ? $row['person_id'] : null,
                'role_id' => $role->id,
                'amount_fils' => $row['amount_fils'],
                'costume_color_id' => $row['color_id'],
                'note' => $row['note'],
            ];

            $a = $current ?? new BookingAssignment(['confirmation_status' => 'unconfirmed']);
            $changes = $current ? self::changes($current, $values) : [];
            $a->fill($values);
            $a->save();

            if ($announce) {
                self::payableFor($b, $a, $actor);
            }
            Audit::log(Audit::UPDATE, $b, $current
                ? $changes
                : [Audit::row('إنشاء تعيين', null, self::label($a).' · '.Money::format($row['amount_fils']))], $actor);

            return $a;
        });

        if ($isNew && $announce) {
            self::notify($b, $a);
        }

        return $a;
    }

    /**
     * Removes an assignment (BKG-07 #29, BKG-09 #3, after C-105): a soft delete. Its unpaid payable is cancelled (A-29);
     * N-04 goes out when the assignment message was sent.
     */
    public static function remove(Booking $b, BookingAssignment $a, User $actor): void
    {
        $a->loadMissing(['freelancer', 'user', 'role', 'payable']);
        $wasAnnounced = self::announced($b, $a);
        $label = self::label($a);

        DB::transaction(function () use ($b, $a, $actor, $label) {
            self::lockOpen($b);
            $p = $a->payable;
            if ($p && $p->status !== PayableStatus::Cancelled && (int) $p->paid_fils === 0) {
                self::cancelPayable($p, $actor);
            }
            $a->delete();
            $rows = [Audit::row('إلغاء تعيين', $label, Audit::NONE)];
            // a driver leaves the team: the booking has no driver any more (US-037-c, BR-048)
            if (Booking::query()->whereKey($b->id)->where('driver_assignment_id', $a->id)->exists()) {
                Booking::query()->whereKey($b->id)->update(['transport_type' => TransportType::None->value, 'driver_assignment_id' => null]);
                $rows[] = Audit::row('تعديل المواصلات', BookingTransport::text(TransportType::Driver, $a), BookingTransport::text(TransportType::None, null));
            }
            Audit::log(Audit::UPDATE, $b, $rows, $actor);
        });

        if ($wasAnnounced) {
            self::notify($b, $a, 'N-04');
        }
    }

    /**
     * Marks an assignment as confirmed (BKG-07 #30 and FRL-03 #12, BR-055): who marked it and when are stored, and the
     * booking's log gets a line, and the freelancer's too (US-022).
     * A confirmed assignment is left as it is. The 48-hour N-20 alert belongs to US-091.
     */
    public static function confirm(Booking $b, BookingAssignment $a, User $actor): void
    {
        if ($a->confirmation_status === ConfirmationStatus::Confirmed) {
            return;
        }
        $label = self::label($a);

        DB::transaction(function () use ($b, $a, $actor, $label) {
            self::lockOpen($b);
            $a->update([
                'confirmation_status' => ConfirmationStatus::Confirmed,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);
            Audit::log(Audit::UPDATE, $b, [Audit::row('تأكيد حضور', $label, 'مؤكد')], $actor);
            if ($a->freelancer) {
                Audit::log('confirm_assignment', $a->freelancer, [Audit::row((string) $b->number, 'غير مؤكد', 'مؤكد')], $actor);
            }
        });
    }

    /**
     * «لون اللباس للمجموعة» (BKG-07 #33, BR-047): the chosen members get one colour at once. Nothing is sent (review
     * change). Each member that changes gets its own audit line. Returns how many members changed.
     *
     * @param  list<int>  $ids  assignments of this booking
     *
     * @throws ValidationException
     */
    public static function setGroupColour(Booking $b, array $ids, ?int $colorId, User $actor): int
    {
        $color = $colorId ? CostumeColor::choices()->firstWhere('id', $colorId) : null;
        if (! $color) {
            throw ValidationException::withMessages(['colorId' => msg('E-001')]);
        }
        if ($ids === []) {
            throw ValidationException::withMessages(['picked' => msg('E-001')]);
        }

        $changed = 0;
        DB::transaction(function () use ($b, $ids, $color, $actor, &$changed) {
            self::lockOpen($b);
            $rows = [];
            $members = $b->assignments()->with(['freelancer', 'user', 'costumeColor'])->whereIn('id', $ids)->get();
            foreach ($members as $a) {
                if ((int) $a->costume_color_id === (int) $color->id) {
                    continue;
                }
                $rows[] = Audit::row('تعديل تعيين: '.self::name($a).' — لون اللباس', (string) ($a->costumeColor?->name ?: Audit::NONE), $color->name);
                $a->update(['costume_color_id' => $color->id]);
            }
            $changed = count($rows);
            if ($rows) {
                Audit::log(Audit::UPDATE, $b, $rows, $actor);
            }
        });

        return $changed;
    }

    /**
     * The team of a draft as BKG-03 keeps it, saved with the booking: a row with an id is saved as that assignment,
     * a row without one is new; assignments not in the list are removed. Removals run first, so a row that takes
     * the place of a removed one does not clash with E-113.
     *
     * @param  list<array<string, mixed>>  $rows
     *
     * @throws ValidationException
     */
    public static function syncDraft(Booking $b, array $rows, User $actor, bool $announce = true): void
    {
        $existing = $b->assignments()->get()->keyBy('id');
        $kept = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id);

        foreach ($existing as $id => $a) {
            if (! $kept->contains($id)) {
                self::remove($b, $a, $actor);
            }
        }
        foreach ($rows as $row) {
            $current = ! empty($row['id']) ? $existing->get((int) $row['id']) : null;
            self::save($b, $current, $row, $actor, $announce);
        }
    }

    /**
     * The booking is confirmed (ConfirmationEffects, inside its transaction): every assignment gets its payable
     * (A-39), and each person gets N-02 or N-27 once the commit is done, unless the booking is imported (team decision 16).
     */
    public static function announceAll(Booking $b, bool $messages): void
    {
        $assignments = $b->assignments()->with(['freelancer', 'user', 'role', 'payable'])->get();
        foreach ($assignments as $a) {
            self::payableFor($b, $a, null);
        }
        if (! $messages || $assignments->isEmpty()) {
            return;
        }

        $bookingId = $b->id;
        $ids = $assignments->pluck('id')->all();
        DB::afterCommit(function () use ($bookingId, $ids) {
            $booking = Booking::query()->with(['responsible', 'assignments'])->find($bookingId);
            foreach ($ids as $id) {
                $a = BookingAssignment::query()->with(['freelancer', 'user', 'role', 'costumeColor'])->find($id);
                if ($booking && $a) {
                    self::notify($booking, $a);
                }
            }
        });
    }

    /* ---------- payables (A-39, A-29, A-52) ---------- */

    /** Makes or updates the unpaid payable of an assignment: a payable only above 0, cancelled at 0 (A-39). */
    private static function payableFor(Booking $b, BookingAssignment $a, ?User $actor): void
    {
        $amount = (int) $a->amount_fils;
        $p = $a->payable;

        if ($p && $p->status !== PayableStatus::Cancelled) {
            if ((int) $p->paid_fils === 0) {
                if ($amount > 0) {
                    if ((int) $p->amount_fils !== $amount) {
                        $p->update(['amount_fils' => $amount, 'description' => self::description($a)]);
                    }
                } else {
                    self::cancelPayable($p, $actor);
                }
            }

            return;
        }

        // cancelled in FIN-02 or with the booking: it stays cancelled until the amount itself changes
        if ($amount <= 0 || ($p && $p->cancel_reason !== self::REMOVED && (int) $p->amount_fils === $amount)) {
            return;
        }

        $isFreelancer = $a->person_type === PersonType::Freelancer;
        $payable = Payable::create([
            'type' => $isFreelancer ? PayableType::Freelancer : PayableType::UserAssignment,
            'booking_id' => $b->id,
            'freelancer_id' => $isFreelancer ? $a->freelancer_id : null,
            'user_id' => $isFreelancer ? null : $a->user_id,
            'description' => self::description($a),
            'amount_fils' => $amount,
            'paid_fils' => 0,
            'due_date' => self::eventDay($b),   // A-18: the event's date
            'status' => PayableStatus::Due,
        ]);
        $a->forceFill(['payable_id' => $payable->id])->saveQuietly();   // the link, not a change: no new version
    }

    private static function cancelPayable(Payable $p, ?User $actor): void
    {
        $p->update([
            'status' => PayableStatus::Cancelled,
            'cancel_reason' => self::REMOVED,
            'cancelled_by' => $actor?->id,
            'cancelled_at' => now(),
        ]);
    }

    private static function description(BookingAssignment $a): string
    {
        return 'تعيين '.self::label($a);
    }

    /* ---------- messages (N-02, N-04, N-27) ---------- */

    /** Sends the team message of this assignment: N-02 to a freelancer, N-27 (app and WhatsApp) to an internal user. */
    private static function notify(Booking $b, BookingAssignment $a, string $code = ''): void
    {
        $a->loadMissing(['freelancer', 'user', 'role', 'costumeColor']);
        $b->loadMissing('responsible');
        $isFreelancer = $a->person_type === PersonType::Freelancer;
        $code = $code !== '' ? $code : ($isFreelancer ? 'N-02' : 'N-27');
        $vars = self::vars($b, $a);

        if ($isFreelancer) {
            $phone = $a->freelancer?->whatsapp;
            app(Messenger::class)->toRecipient('freelancer', $a->freelancer_id, $phone, $code, $vars, $b->id);

            return;
        }

        $user = $a->user;
        if (! $user) {
            return;
        }
        Notices::send($user, $code, $vars, route('bkg07', $b->id));
        try {
            app(Messenger::class)->toUser($user, $code, $vars, bookingId: $b->id);
        } catch (NoWhatsAppNumber) {
            // no number: the in-app notice is all there is (E-722 is shown to whoever sends from the user's page)
        }
    }

    /** Whether the person of this assignment got its assignment message on this booking (N-02 or N-27). */
    private static function announced(Booking $b, BookingAssignment $a): bool
    {
        if ($a->person_type === PersonType::Freelancer) {
            return Message::query()->where('booking_id', $b->id)->where('template_code', 'N-02')
                ->where('recipient_type', PersonType::Freelancer->value)->where('recipient_id', $a->freelancer_id)
                ->where('status', '!=', Message::NO_NUMBER)->exists();
        }

        return $a->user_id !== null && Notification::query()->where('user_id', $a->user_id)
            ->where('code', 'N-27')->where('link', route('bkg07', $b->id))->exists();
    }

    /** The values of the team texts: the placeholders of the SET-05 templates (FSD §8). */
    private static function vars(Booking $b, BookingAssignment $a): array
    {
        $start = $b->starts_at ? Carbon::parse($b->starts_at)->setTimezone(AmmanTime::ZONE) : null;
        $responsible = $b->responsible;

        return [
            'الاسم' => self::name($a),
            'الدور' => (string) $a->role?->name,
            'اليوم' => $start ? explode(' ', AmmanTime::dayLabel($start))[0] : '',   // the weekday; the date is «التاريخ»
            'التاريخ' => $start ? AmmanTime::date($start) : '',
            'الوقت' => $start ? AmmanTime::time($start->format('H:i')) : '',
            'المكان' => (string) $b->venue,
            'رابط_الخريطة' => (string) $b->map_url,
            'اللون' => $a->costumeColor?->name ?? 'غير محدد',
            'المبلغ' => Money::number((int) $a->amount_fils),
            'اسم_الموظفة' => (string) $responsible?->name,
            'رقم_الموظفة' => $responsible?->phone ? Phone::format($responsible->phone) : '',
            'رقم_الحجز' => $b->number,
        ];
    }

    /* ---------- roles, names, dates ---------- */

    /** The SET-04 role with this name (folded, E-014 rule), or a new one at the end of the list (BR-054). */
    private static function roleNamed(string $name): FreelancerRole
    {
        $role = FreelancerRole::query()->whereRaw(ArabicSearch::sql('name').' = ?', [ArabicSearch::fold($name)])->first();

        return $role ?? FreelancerRole::create(['name' => $name, 'sort' => FreelancerRole::nextSort(), 'is_active' => true]);
    }

    private static function name(BookingAssignment $a): string
    {
        return (string) ($a->person_type === PersonType::Freelancer ? $a->freelancer?->name : $a->user?->name);
    }

    /** «الاسم (الدور)», as C-105 and the audit lines name a person. */
    private static function label(BookingAssignment $a): string
    {
        $a->loadMissing('role');

        return self::name($a).' ('.$a->role?->name.')';
    }

    private static function eventDay(Booking $b): string
    {
        $day = $b->event_date ?? $b->starts_at ?? now();

        return Carbon::parse($day)->setTimezone(AmmanTime::ZONE)->toDateString();
    }

    /** The changed fields of an assignment as audit lines (role, amount, colour, note). */
    private static function changes(BookingAssignment $a, array $values): array
    {
        $a->loadMissing(['role', 'costumeColor', 'freelancer', 'user']);
        $name = self::name($a);
        $rows = [];

        $newRole = FreelancerRole::find($values['role_id']);
        if ((int) $a->role_id !== (int) $values['role_id']) {
            $rows[] = Audit::row('تعديل تعيين: '.$name.' — الدور', (string) $a->role?->name, (string) $newRole?->name);
        }
        if ((int) $a->amount_fils !== (int) $values['amount_fils']) {
            $rows[] = Audit::row('تعديل تعيين: '.$name.' — المبلغ', Money::format((int) $a->amount_fils), Money::format((int) $values['amount_fils']));
        }
        if ((int) $a->costume_color_id !== (int) $values['costume_color_id']) {
            $rows[] = Audit::row('تعديل تعيين: '.$name.' — لون اللباس', (string) $a->costumeColor?->name ?: Audit::NONE, (string) CostumeColor::find($values['costume_color_id'])?->name ?: Audit::NONE);
        }
        if ((string) $a->note !== (string) $values['note']) {
            $rows[] = Audit::row('تعديل تعيين: '.$name.' — الملاحظة', (string) $a->note ?: Audit::NONE, (string) $values['note'] ?: Audit::NONE);
        }

        return $rows;
    }

    /** The team of a booking as rows the form keeps: id (null for a new one), kind, person, role, amount, colour, note. */
    public static function rowsOf(Booking $b): array
    {
        return $b->assignments()->with(['role:id,name'])->orderBy('group_no')->orderBy('id')->get()
            ->map(fn (BookingAssignment $a) => [
                'id' => $a->id,
                'kind' => $a->person_type->value,
                'person_id' => (int) ($a->person_type === PersonType::Freelancer ? $a->freelancer_id : $a->user_id),
                'role' => (string) $a->role?->name,
                'amount' => Money::forInput((int) $a->amount_fils),
                'color_id' => $a->costume_color_id,
                'note' => (string) $a->note,
            ])->values()->all();
    }
}
