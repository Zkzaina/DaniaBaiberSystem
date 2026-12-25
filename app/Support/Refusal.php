<?php

namespace App\Support;

use RuntimeException;

/**
 * Stops a write inside its database transaction and carries the refusal ([code, vars], as the services return it)
 * out, so the rows written before it are rolled back (US-067, FIN-03).
 */
final class Refusal extends RuntimeException
{
    /** @param  array{0: string, 1: array<string, string>}  $refusal */
    public function __construct(public readonly array $refusal)
    {
        parent::__construct($refusal[0]);
    }
}
