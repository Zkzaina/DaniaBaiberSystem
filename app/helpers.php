<?php

use App\Support\Msg;

if (! function_exists('msg')) {
    /** The exact FSD §13 text of a message code, e.g. msg('C-002', ['الاسم' => 'سارة']). */
    function msg(string $code, array $vars = []): string
    {
        return Msg::text($code, $vars);
    }
}
