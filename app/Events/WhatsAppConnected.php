<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * «اختبار الاتصال» succeeded (SET-11, US-013), with the provider's approval status of each template.
 * SET-05 (US-012) listens to it to refresh the templates' approval status (BR-125).
 */
class WhatsAppConnected
{
    use Dispatchable;

    /** @param  array<string, string>  $statuses  template code => status */
    public function __construct(public array $statuses) {}
}
