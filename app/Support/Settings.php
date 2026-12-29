<?php

namespace App\Support;

use App\Models\Setting;
use DateTimeInterface;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * The general settings (SET-07, US-010), stored as key and text value. A key with no row reads its default.
 *
 * Values as stored:
 *   business_name          text
 *   commission_rate        hundredths of a percent (2% = 200)            BR-150
 *   henna_threshold        fils (31 د.أ = 31000)                          BR-151
 *   henna_rate             hundredths of a percent (30% = 3000)          BR-151
 *   morning_summary_time   «HH:MM», Asia/Amman wall clock                N-13 (BR-113)
 *   event_reminder_time    «HH:MM», Asia/Amman wall clock                N-08, N-09 (BR-126)
 *   alert_hours            whole hours, 1 to 168                         N-19 to N-21
 *   auto_review_link       1 or 0                                        N-12 (BR-130)
 *   points_earn_amount     fils: one point for each such amount paid    BR-191, BR-196 (US-011)
 *   points_min_redeem      whole points, 1 or more                       BR-193, BR-196 (US-011)
 *   points_per_jod         whole points worth 1 د.أ, 1 or more           BR-193, BR-196 (US-011)
 *
 * Technical settings (SET-11, US-013, SA only):
 *   wa_provider            «meta» or «broker», none until chosen        BR-125
 *   wa_account_id, wa_api_key, wa_phone_number_id   encrypted (secret()), never sent to the browser (NFR-07)
 *   wa_sender              WhatsApp Business number, 962791234567
 *   wa_halted              1 while sending is stopped: from a provider change until «اختبار الاتصال» succeeds
 *   backup_time            «HH:MM», Asia/Amman wall clock
 *   backup_retention       days, 7 to 365 (NFR-06)
 *   backup_last_day        the date the daily backup last ran (Y-m-d)
 *
 * The rates take effect from the moment they are saved and never change what was calculated before (C-806):
 * use valueAt() with the moment of the calculation (e.g. the booking's confirmation for its commission).
 */
final class Settings
{
    public const DEFAULTS = [
        'business_name' => 'دانيا بيبرس',
        'commission_rate' => '200',
        'henna_threshold' => '31000',
        'henna_rate' => '3000',
        'morning_summary_time' => '08:00',
        'event_reminder_time' => '08:00',
        'alert_hours' => '48',
        'auto_review_link' => '1',
        'points_earn_amount' => '10000',
        'points_min_redeem' => '10',
        'points_per_jod' => '10',
        'wa_provider' => null,
        'wa_account_id' => null,
        'wa_api_key' => null,
        'wa_phone_number_id' => null,
        'wa_sender' => null,
        'wa_halted' => '1',
        'backup_time' => '03:00',
        'backup_retention' => '30',
        'backup_last_day' => null,
        // SET-06 contract terms (US-014): empty until the team approves the starting text (FSD «النص الذي يصيغه المزوّد»)
        'terms_cancellation' => '',
        'terms_deposit' => '',
        'terms_security' => '',
        'terms_fines' => '',
        'terms_other' => '',
        'footer_note' => '',
    ];

    /** Keys kept encrypted. */
    public const SECRETS = ['wa_account_id', 'wa_api_key', 'wa_phone_number_id'];

    public const PROVIDERS = ['meta' => 'Meta مباشرة', 'broker' => 'مزوّد وسيط'];

    /** Keys whose changes are kept with the time they take effect, and asked C-806 before saving (fields 3 to 5 and 10 to 12). */
    public const RATES = ['commission_rate', 'henna_threshold', 'henna_rate', 'points_earn_amount', 'points_min_redeem', 'points_per_jod'];

    /** The delivered logo (brand kit), used until another is uploaded. */
    public const DEFAULT_LOGO = 'img/logo.jpg';

    private static ?array $cache = null;

    /** The current value of a key, as stored (text). */
    public static function get(string $key): ?string
    {
        return self::all()[$key] ?? null;
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function bool(string $key): bool
    {
        return self::get($key) === '1';
    }

    /** Every key with its current value. */
    public static function all(): array
    {
        return self::$cache ??= array_merge(self::DEFAULTS, Setting::query()->pluck('value', 'key')->all());
    }

    /** key => version as saved now (0 for a key that has no row yet): kept when a page opens, for E-905. */
    public static function versions(): array
    {
        return Setting::query()->pluck('version', 'key')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * The value that was in force at $at: the newest change made at or before $at; before the first change, the value
     * that change replaced; with no change at all, the current value.
     */
    public static function valueAt(string $key, DateTimeInterface $at): ?string
    {
        $last = DB::table('setting_history')->where('key', $key)->where('effective_at', '<=', $at)
            ->orderByDesc('effective_at')->orderByDesc('id')->first();
        if ($last) {
            return $last->new_value;
        }

        $first = DB::table('setting_history')->where('key', $key)->where('effective_at', '>', $at)
            ->orderBy('effective_at')->orderBy('id')->first();

        return $first ? $first->old_value : self::get($key);
    }

    /** The row of a key, created with its default when missing (the logo photo needs an owner). */
    public static function row(string $key): Setting
    {
        return Setting::firstOrCreate(['key' => $key], ['value' => self::DEFAULTS[$key] ?? null]);
    }

    /** A secret as saved (decrypted), or null. Only the WhatsApp driver reads it; never put it in a page. */
    public static function secret(string $key): ?string
    {
        $value = self::get($key);

        return $value === null || $value === '' ? null : Crypt::decryptString($value);
    }

    public static function hasSecret(string $key): bool
    {
        return filled(self::get($key));
    }

    /** Writes keys outside the settings screens (the backup runner, «اختبار الاتصال»). */
    public static function put(string $key, ?string $value): void
    {
        $row = Setting::firstOrNew(['key' => $key]);
        $row->fill(['value' => $value, 'version' => (int) $row->version + 1])->save();
        self::forget();
    }

    /** Whether WhatsApp may send: a provider, its credentials and a sender saved, and not stopped (C-809). US-090 checks it. */
    public static function whatsappReady(): bool
    {
        return filled(self::get('wa_provider')) && self::hasSecret('wa_account_id') && self::hasSecret('wa_api_key') && self::hasSecret('wa_phone_number_id')
            && filled(self::get('wa_sender')) && self::get('wa_halted') !== '1';
    }

    public static function forget(): void
    {
        self::$cache = null;
    }

    /* ---------- percentages: hundredths of a percent, without floats ---------- */

    /** «2», «2.5», «2.50», «٢٫٥» → 200, 250, 250, 250; anything else, more than two decimals or above 100 → null (E-018). */
    public static function parsePercent(?string $input): ?int
    {
        $s = str_replace(['٫', ','], '.', trim(Digits::latin((string) $input)));
        if (! preg_match('/^(\d{1,3})(?:\.(\d{1,2}))?$/', $s, $m)) {
            return null;
        }
        $value = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');

        return $value <= 10000 ? $value : null;
    }

    /** 200 → «2», 250 → «2.5», 205 → «2.05». */
    public static function formatPercent(int $hundredths): string
    {
        $whole = intdiv($hundredths, 100);
        $rest = $hundredths % 100;

        return $rest === 0 ? (string) $whole : $whole.'.'.rtrim(str_pad((string) $rest, 2, '0', STR_PAD_LEFT), '0');
    }
}
