<?php

namespace App\Support;

/**
 * Reads the FSD §13 messages from lang/ar/messages.php.
 * Placeholders keep the FSD form ({الاسم}, {الحد}) so the stored text stays word for word.
 */
class Msg
{
    public static function text(string $code, array $vars = []): string
    {
        $key = 'messages.'.$code;
        $text = trans($key, [], 'ar');

        if ($text === $key) {
            throw new \InvalidArgumentException("Unknown message code {$code}");
        }

        foreach ($vars as $name => $value) {
            $text = str_replace('{'.$name.'}', (string) $value, $text);
        }

        return $text;
    }

    /** @return array{0: string, 1: string} the confirm and cancel labels of a C-xxx message */
    public static function buttons(string $code): array
    {
        return trans('messages.buttons', [], 'ar')[$code] ?? ['تأكيد', 'تراجع'];
    }

    /** Every message the browser needs, keyed by code, for public/js/dania.js. */
    public static function forBrowser(): array
    {
        $all = trans('messages', [], 'ar');

        return ['texts' => array_diff_key($all, ['buttons' => true]), 'buttons' => $all['buttons']];
    }
}
