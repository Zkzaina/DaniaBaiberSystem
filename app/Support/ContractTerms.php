<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * SET-06 · the contract terms (US-014): five rich texts (bold and lists only) and the footer note, kept as
 * settings. Every contract shows them through the shared <x-contract-terms /> block (DOC-01, US-052).
 *
 * The HTML is cleaned on the server with an allow-list before it is saved or shown (NFR-07). Limits count the
 * visible characters, not the tags (E-009).
 */
final class ContractTerms
{
    public const MAX = 3000;

    public const FOOTER = 'footer_note';

    public const FOOTER_MAX = 300;

    /** key => [the field's name in SET-06, its heading in the contract] (the prototype's DOC-01 «شروط التعامل»). */
    public const TERMS = [
        'terms_cancellation' => ['شروط الإلغاء', 'الإلغاء'],
        'terms_deposit' => ['شروط العربون', 'العربون'],
        'terms_security' => ['شروط التأمين', 'التأمين'],
        'terms_fines' => ['شروط الغرامات', 'الغرامات'],
        'terms_other' => ['شروط أخرى', 'شروط أخرى'],
    ];

    public const FOOTER_LABEL = 'ملاحظة أسفل العقد';

    /** Tags kept by clean(); <div> (a new line typed in the editor) becomes <p>. */
    private const ALLOWED = ['b', 'strong', 'ul', 'ol', 'li', 'p', 'br'];

    /** Removed with everything inside them. */
    private const DROPPED = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'head', 'title', 'meta', 'link', 'noscript', 'svg', 'math'];

    /** @return list<string> the six setting keys */
    public static function keys(): array
    {
        return [...array_keys(self::TERMS), self::FOOTER];
    }

    /** The saved terms, as every contract prints them now. */
    public static function current(): array
    {
        $all = Settings::all();

        return array_combine(self::keys(), array_map(fn ($k) => (string) ($all[$k] ?? ''), self::keys()));
    }

    /**
     * A booking keeps the terms of the moment it is confirmed (team decision 2, US-052), called by ConfirmationEffects.
     * It is not an edit of the booking: no audit line and no new version.
     */
    public static function keep(Booking $b): void
    {
        Settings::forget();   // read again: the import confirms bookings in a worker that stays on between jobs
        $kept = ['contract_terms_snapshot' => json_encode(self::current(), JSON_UNESCAPED_UNICODE), 'contract_terms_snapshot_at' => now()];
        Booking::query()->whereKey($b->getKey())->update($kept);
        $b->forceFill($kept)->syncOriginalAttributes(array_keys($kept));
    }

    /**
     * The terms the contract of this booking prints: the ones it kept when it was confirmed. A draft prints the terms
     * saved now, and so does a booking confirmed before any term was written, which has none to keep.
     */
    public static function of(Booking $b): array
    {
        $kept = $b->status === BookingStatus::Draft ? null : json_decode((string) $b->contract_terms_snapshot, true);

        return is_array($kept) && ! self::isEmpty($kept) ? $kept : self::current();
    }

    /** None of the five terms is written (W-701). The footer note alone does not count, as in the prototype. */
    public static function isEmpty(array $terms): bool
    {
        foreach (array_keys(self::TERMS) as $key) {
            if (self::text($terms[$key] ?? '') !== '') {
                return false;
            }
        }

        return true;
    }

    /** The label of a key in SET-06 (also the audit line's field). */
    public static function label(string $key): string
    {
        return $key === self::FOOTER ? self::FOOTER_LABEL : self::TERMS[$key][0];
    }

    /** Only bold and lists survive, with no attributes; an empty text gives ''. */
    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $errors = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div id="dania-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        $root = $doc->getElementById('dania-root');
        $out = $root ? trim(self::walk($root)) : '';
        // empty lines at the start and the end (the editor leaves them) are not part of the text
        $empty = '(?:<p>(?:\s|<br>)*</p>|<br>|\s)+';
        $out = preg_replace("#^{$empty}|{$empty}$#u", '', $out);

        return self::text($out) === '' ? '' : $out;
    }

    /** The visible text: lines and list items on their own lines. */
    public static function text(?string $html): string
    {
        $s = preg_replace('#<br\s*/?>|</(p|li|div)>#i', "\n", (string) $html);
        $s = html_entity_decode(strip_tags((string) $s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = str_replace("\u{00A0}", ' ', $s);

        return trim(preg_replace("/[ \t]*\n[ \t\n]*/u", "\n", $s));
    }

    /** Visible characters, as the counter under each field shows them (E-009). */
    public static function length(?string $html): int
    {
        return mb_strlen(str_replace("\n", '', self::text($html)));
    }

    private static function walk(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $out .= htmlspecialchars($child->data, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;   // comments and the like
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROPPED, true)) {
                continue;
            }
            $tag = $tag === 'div' ? 'p' : $tag;
            if ($tag === 'br') {
                $out .= '<br>';
            } elseif (in_array($tag, self::ALLOWED, true)) {
                $out .= "<{$tag}>".self::walk($child)."</{$tag}>";
            } else {
                $out .= self::walk($child);   // any other tag: its text stays, the tag goes
            }
        }

        return $out;
    }
}
