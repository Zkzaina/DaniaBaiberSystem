<?php

use App\Support\Money;
use App\Support\Msg;

if (! function_exists('msg')) {
    /** The exact FSD §13 text of a message code, e.g. msg('C-002', ['الاسم' => 'سارة']). */
    function msg(string $code, array $vars = []): string
    {
        return Msg::text($code, $vars);
    }
}

if (! function_exists('money')) {
    /** An amount in fils as the system shows it: money(1500500) → «1,500.500 د.أ» (FSD §7.3, CMP-07). */
    function money(int $fils): string
    {
        return Money::format($fils);
    }
}
