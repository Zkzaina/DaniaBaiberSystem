<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * A product's moving average cost (BR-161, A-71): the one formula every receipt uses (WH-05 · US-059).
 * (current qty × current average + received qty × unit cost) ÷ (current qty + received qty), in integer fils,
 * rounded half up. Receiving into an empty stock gives the unit cost.
 */
final class AverageCost
{
    public static function after(int $qty, int $avgFils, int $receivedQty, int $unitCostFils): int
    {
        if ($qty < 0 || $receivedQty <= 0 || $avgFils < 0 || $unitCostFils < 0) {
            throw new InvalidArgumentException('Quantities and costs must be zero or more, and something must be received.');
        }

        $total = $qty * $avgFils + $receivedQty * $unitCostFils;
        $pieces = $qty + $receivedQty;

        // integer division rounded half up: (2·total + pieces) ÷ (2·pieces)
        return intdiv(2 * $total + $pieces, 2 * $pieces);
    }
}
