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

    /** The text to send for a notice, or null when it must not be sent. A code with no template keeps lang/ar/notifications.php. */
    public static function approved(string $code): ?string
    {
        $t = MessageTemplate::query()->where('code', $code)->first();
        if (! $t) {
            return trans('notifications.'.$code, [], 'ar');
        }
        if (($t->canSwitchOff() && ! $t->is_active) || $t->approval_status === MessageTemplate::REJECTED) {
            return null;
        }

        return $t->approved_body;
    }

    /** Puts the values into a text; an unknown variable stays as it is. */
    public static function fill(string $text, array $vars): string
    {
        return preg_replace_callback('/\{([^{}]+)\}/u', fn ($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $text);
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
