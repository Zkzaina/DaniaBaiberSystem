<?php

namespace App\Messaging;

use RuntimeException;

/** Meta refused a call or did not answer: the reason in Arabic (the message), its code and its own words. */
class MetaError extends RuntimeException
{
    public function __construct(string $reason, public readonly ?int $metaCode = null, public readonly string $detail = '')
    {
        parent::__construct($reason);
    }
}
