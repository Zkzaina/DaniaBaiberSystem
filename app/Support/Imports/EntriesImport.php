<?php

namespace App\Support\Imports;

use App\Models\Booking;
use App\Support\Digits;
use App\Support\Money;
use App\Support\Refusal;
use App\Support\StandaloneEntries;

/**
 * What the standalone income and expenses share (Leen, 30-12-2026): FIN-03's rules, written through StandaloneEntries.
 * The payments of bookings, freelancers and suppliers are never imported: they come from their own records. The same
 * entry again is «مكرر», so a file uploaded twice counts its money once.
 */
abstract class EntriesImport extends ImportKind
{
    /** @return list<array{0: int, 1: string}> the description, the amount and the booking, at these columns */
    protected static function checkCommon(string $text, string $amount, string $booking, string $note, array $at): array
    {
        $errors = [];
        if ($text === '') {
            $errors[] = [$at[0], msg('E-001')];
        } elseif ($error = self::tooLong(StandaloneEntries::text($text, $note), 255)) {
            $errors[] = [$at[0], $error];
        }
        if ((int) Money::parse(self::amount($amount)) <= 0) {
            $errors[] = [$at[1], msg($amount === '' ? 'E-001' : 'E-003')];
        }
        if ($booking !== '' && ! self::bookingId($booking)) {
            $errors[] = [$at[2], msg('E-904')];
        }

        return $errors;
    }

    protected static function bookingId(string $number): ?int
    {
        return $number === '' ? null : Booking::query()->where('number', strtoupper(Digits::latin($number)))->value('id');
    }

    /** Writes the entry, or throws the refusal of the service: Importer shows it beside the row. */
    protected function write(array $entry): void
    {
        if ($refused = StandaloneEntries::save($entry + ['method' => null, 'branch' => null, 'at' => null, 'due_date' => null], $this->user)) {
            throw new Refusal($refused);
        }
    }
}
