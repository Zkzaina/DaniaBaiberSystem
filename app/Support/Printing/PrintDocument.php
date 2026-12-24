<?php

namespace App\Support\Printing;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Model;

/**
 * One printable document (CMP-12): what a screen gives the print preview, the PDF and the image.
 *
 *     new PrintDocument(
 *         title: 'تنظيمات يوم السبت 26/12/2026',
 *         html: view('reports.organisation', [...])->render(),
 *         filename: 'تنظيم-2026-12-26',
 *         landscape: true, image: true, branch: $branch, entity: $booking,
 *     );
 *
 * The html is the page body only; the logo, branch details, page numbers and issue time are added around it.
 * Escape everything in it that came from users (Blade's {{ }} does).
 */
final readonly class PrintDocument
{
    public function __construct(
        public string $title,
        public string $html,
        /** File name without .pdf / .png, e.g. «B-1042-عقد». */
        public string $filename,
        /** A4 across, for wide reports. */
        public bool $landscape = false,
        /** «حفظ صورة» (PNG) is offered for reports only. */
        public bool $image = false,
        /** A large faint word across the page, such as «ملغى». */
        public ?string $watermark = null,
        /** Whose details go at the top; the first branch when none is given. */
        public ?Branch $branch = null,
        /** The record the audit line is written on (a booking, a supplier …). */
        public ?Model $entity = null,
        /**
         * The logo, branch, title, page number and issue time around the html. False when the html is the whole sheet
         * with its own (the half-page receipt, DOC-02).
         */
        public bool $letterhead = true,
    ) {}
}
