<?php

namespace App\Messaging;

use RuntimeException;

/** The recipient has no WhatsApp number (E-722). */
class NoWhatsAppNumber extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(msg('E-722'));
    }
}
