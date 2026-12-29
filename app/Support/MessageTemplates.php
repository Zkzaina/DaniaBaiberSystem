<?php

namespace App\Support;

use App\Events\WhatsAppConnected;
use App\Models\MessageTemplate;

/**
 * The one place every WhatsApp sender reads a template's text from (SET-05, US-012, BR-125):
 * - approved(): the approved text, also while a newer text waits for approval (AC-1);
 *   null for a switched-off or rejected template: nothing is sent and nothing is written to the message log (AC-4).
 * - fill(): the text with its values; preview() with the prototype's sample data.
 * - applyStatuses(): the provider's approval statuses after «اختبار الاتصال» (SET-11), listening to WhatsAppConnected.
 */
final class MessageTemplates
{
    /** Sample data for «معاينة» and «إرسال تجربة لرقمي», as the prototype. */
    public const SAMPLE = [
        'اسم_العميل' => 'ريم العزام', 'الاسم' => 'ريم العزام', 'رقم_الحجز' => 'DB-2026-0101', 'نوع_المناسبة' => 'عرس',
        'الوقت' => '7:00 م', 'المكان' => 'قاعة ليالي الأندلس - إربد', 'رابط_الخريطة' => 'https://maps.app.goo.gl/irbid1',
        'الدور' => 'طبالة', 'اللون' => 'عنابي', 'المبلغ' => '25', 'اسم_الموظفة' => 'رنا الخطيب', 'رقم_الموظفة' => '079 222 2222',
        'المدفوع' => '150', 'المتبقي' => '500', 'واتساب_الفرع' => '079 123 0011', 'رابط_التقييم' => 'https://daniabaibars.com/r/abc123',
        'العدد' => '3', 'الرمز' => '123456', 'الرقم' => '0791234567', 'كلمة_المرور' => '••••••••', 'رابط_النظام' => 'https://app.daniabaibars.com',
    ];

    /** The codes whose text in SET-05 holds more than one, between «»: the key of each in lang/ar/notifications.php. */
    private const TEXTS = [
        'N-05' => ['N-05', 'N-05-team'],
        'N-06' => ['N-06-date', 'N-06-none'],
        'N-11' => ['N-11'],   // the text of a removed item has no sender yet
        'N-27' => ['N-27'],   // a changed or cancelled assignment uses N-03 and N-04
    ];

    /** The text to send for a notice, or null when it must not be sent. A code with no template keeps lang/ar/notifications.php. */
    public static function approved(string $code, ?string $key = null): ?string
    {
        $t = MessageTemplate::query()->where('code', $code)->first();
        if (! $t) {
            return trans('notifications.'.($key ?? $code), [], 'ar');
        }
        if (($t->canSwitchOff() && ! $t->is_active) || $t->approval_status === MessageTemplate::REJECTED) {
            return null;
        }

        if ($t->approved_body === '') {
            return null;   // the provider never approved a text (US-090)
        }
        $texts = self::texts($code, $t->approved_body);

        return $texts[$key ?? array_key_first($texts)];
    }

    /**
     * The texts of a template, by key: «A» for one recipient or case, «B» for another (N-05, N-06, as FSD §8 writes them).
     * A text that is missing after an edit is the one of FSD §8.
     *
     * @return array<string, string>
     */
    public static function texts(string $code, string $body): array
    {
        if (! isset(self::TEXTS[$code])) {
            return [$code => $body];
        }
        $parts = preg_split('/»[^«]*«?/u', preg_replace('/^[^«»]*«/u', '', $body));

        $texts = [];
        foreach (self::TEXTS[$code] as $i => $key) {
            $texts[$key] = filled($parts[$i] ?? null) ? trim($parts[$i]) : trans('notifications.'.$key, [], 'ar');
        }

        return $texts;
    }

    /**
     * FSD §8: an empty value takes its part of the text with it. «{ لون اللباس: اللون}» goes when it has no value, and so
     * does the sentence «لون اللباس: {اللون}.» of N-02.
     */
    public static function withoutEmpty(string $text, array $vars): string
    {
        $text = preg_replace_callback('/\{([^{}]*?\s)([\p{L}_]+)\}/u', fn ($m) => filled($vars[$m[2]] ?? null) ? $m[1].'{'.$m[2].'}' : '', $text);

        return array_key_exists('اللون', $vars) && blank($vars['اللون'])
            ? preg_replace('/\s*[^.{}\n]*\{اللون\}[^.{}\n]*\.?/u', '', $text)
            : $text;
    }

    /** Puts the values into a text; an unknown variable stays as it is. */
    public static function fill(string $text, array $vars): string
    {
        return preg_replace_callback('/\{([^{}]+)\}/u', fn ($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $text);
    }

    /** The sample value of every variable in a text, for «إرسال تجربة لرقمي». */
    public static function sampleValues(string $text): array
    {
        $names = array_map(fn (string $v) => trim($v, '{}'), MessageTemplate::variablesIn(self::withoutEmpty($text, self::SAMPLE)));

        return array_combine($names, array_map(fn (string $n) => self::preview('{'.$n.'}'), $names));
    }

    /** The text with sample data: a variable with no sample shows as «[الاسم]». */
    public static function preview(string $text): string
    {
        $today = now();
        $sample = self::SAMPLE + ['التاريخ' => AmmanTime::date($today), 'اليوم' => AmmanTime::dayLabel($today)];

        return preg_replace_callback('/\{([^{}]+)\}/u', fn ($m) => $sample[$m[1]] ?? '['.$m[1].']', $text);
    }

    /**
     * The provider's statuses (code => approved | rejected | pending): an approved code makes its saved text the
     * approved one; a rejected code shows «مرفوض» and is not sent.
     */
    public static function applyStatuses(WhatsAppConnected $event): void
    {
        foreach ($event->statuses as $code => $status) {
            $t = MessageTemplate::query()->where('code', $code)->first();
            if (! $t) {
                continue;
            }
            if ($status === MessageTemplate::APPROVED) {
                $t->forceFill(['approved_body' => $t->body, 'approval_status' => MessageTemplate::APPROVED])->save();
            } elseif ($status === MessageTemplate::REJECTED) {
                $t->forceFill(['approval_status' => MessageTemplate::REJECTED])->save();
            }
        }
    }
}
