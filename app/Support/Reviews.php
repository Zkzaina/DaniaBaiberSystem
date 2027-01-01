<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\EventType;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * US-069 · the rules of WEB-09, the customer's review page: the token (A-88), the rate limit (NFR-09), the checks of the
 * form (E-740, E-009, E-002), what is saved, the audit line «العميل عبر الرابط» and N-24 to the responsible staff member
 * and every manager. Reviews are read only afterwards (A-87).
 */
final class Reviews
{
    /** NFR-09: the FSD gives no number; 10 requests a minute per token and address (approval asked in the PR). */
    public const PER_MINUTE = 10;

    /** E-009 limits (FSD §13): the comment 1000 characters, the name 100. */
    public const LIMITS = ['comment' => 1000, 'name' => 100];

    public static function bookingFor(string $token): ?Booking
    {
        return Booking::query()->where('review_token', $token)->first();
    }

    public static function for(Booking $b): ?Review
    {
        return Review::query()->where('booking_id', $b->id)->first();
    }

    /**
     * BKG-07 «نسخ رابط التقييم» (Zeina, 31-12-2026): the link N-12 carries, for the staff to send themselves, while the
     * booking has no review yet. Null with no link (no number, or SET-07 switched off: BR-031, BR-130).
     */
    public static function linkFor(Booking $b): ?string
    {
        if ($b->review_token === null || self::for($b) !== null) {
            return null;
        }

        return route('review.show', ['token' => $b->review_token]);
    }

    /** True when this token and address made too many requests in the last minute (every request counts). */
    public static function throttled(string $token, ?string $ip): bool
    {
        $key = 'review|'.$token.'|'.$ip;
        if (RateLimiter::tooManyAttempts($key, self::PER_MINUTE)) {
            return true;
        }
        RateLimiter::hit($key, 60);

        return false;
    }

    /** The values the form starts with: the booking's customer and event type (not changed by the review). */
    public static function prefill(Booking $b): array
    {
        $customer = $b->customer;

        return [
            'name' => (string) ($customer?->name ?? ''),
            'phone' => $customer ? Phone::format($customer->whatsapp ?: $customer->phone) : '',
            'event_type_id' => $b->event_type_id,
        ];
    }

    /**
     * The form's checks. Returns the values to save and the error codes by field (E-740, E-009 or E-002).
     *
     * @return array{data: array, errors: array<string, string>}
     */
    public static function check(array $input): array
    {
        $errors = [];
        $data = [];

        $stars = (string) ($input['stars'] ?? '');
        if (in_array($stars, ['1', '2', '3', '4', '5'], true)) {
            $data['stars'] = (int) $stars;
        } else {
            $errors['stars'] = 'E-740';
        }

        $comment = trim((string) ($input['comment'] ?? ''));
        if (mb_strlen($comment) > self::LIMITS['comment']) {
            $errors['comment'] = 'E-009';
        }
        $data['comment'] = $comment !== '' ? $comment : null;

        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) > self::LIMITS['name']) {
            $errors['name'] = 'E-009';
        }
        $data['name'] = $name !== '' ? $name : null;

        $phone = trim((string) ($input['phone'] ?? ''));
        $parsed = $phone !== '' ? Phone::parse($phone) : null;
        if ($phone !== '' && $parsed === null) {
            $errors['phone'] = 'E-002';
        }
        $data['phone'] = $parsed;

        $eventType = (int) ($input['event_type_id'] ?? 0);
        $data['event_type_id'] = $eventType > 0 && EventType::query()->whereKey($eventType)->where('is_active', true)->exists()
            ? $eventType : null;

        return ['data' => $data, 'errors' => $errors];
    }

    /** Both languages of a message of WEB-09: E-009 gets its limit from the field, and a text without an English one is Arabic. */
    public static function message(string $field, string $code): array
    {
        $vars = $code === 'E-009' ? ['الحد' => self::LIMITS[$field] ?? 0] : [];
        $en = __('messages.'.$code, $vars, 'en');

        return [
            'ar' => msg($code, $vars),
            'en' => $en === 'messages.'.$code ? msg($code, $vars) : $en,
        ];
    }

    /**
     * Saves the review, writes its audit line and sends N-24 after the commit. False when the booking already has one
     * (a second submit at the same moment): nothing is saved again.
     */
    public static function save(Booking $b, array $data, ?string $ip): bool
    {
        try {
            DB::transaction(function () use ($b, $data, $ip) {
                $review = Review::query()->create(['booking_id' => $b->id, 'submitted_at' => now()] + $data);

                AuditLog::query()->create([
                    'actor_type' => 'customer',   // «العميل عبر الرابط» (SET-10)
                    'user_id' => null,
                    'action' => 'create',
                    'entity_type' => $review->getMorphClass(),
                    'entity_id' => $review->id,
                    'changes' => [
                        Audit::row('النجوم', null, (string) $review->stars),
                        Audit::row('ملاحظات', null, $review->comment),
                        Audit::row('الاسم', null, $review->name),
                        Audit::row('رقم الهاتف', null, $review->phone),
                        Audit::row('نوع المناسبة', null, $review->event_type_id ? (string) $review->event_type_id : null),
                    ],
                    'ip' => $ip,
                ]);

                DB::afterCommit(fn () => self::notifyStaff($b, $review));
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    /** N-24 to the booking's responsible staff member and every active manager (BR-132), opening REV-02. */
    private static function notifyStaff(Booking $b, Review $review): void
    {
        $users = User::query()
            ->where('is_active', true)
            ->where(function ($q) use ($b) {
                $q->where('role', Role::AD);
                if ($b->responsible_user_id) {
                    $q->orWhere('id', $b->responsible_user_id);
                }
            })
            ->get();

        Notices::send($users, 'N-24', [
            'النجوم' => $review->stars,
            'رقم_الحجز' => $b->number,
        ], route('rev02', ['review' => $review->id]));
    }
}
