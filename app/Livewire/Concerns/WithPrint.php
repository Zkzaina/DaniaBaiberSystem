<?php

namespace App\Livewire\Concerns;

use App\Support\Audit;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * CMP-12 for a Livewire screen: the A4 preview and its buttons «طباعة», «حفظ PDF», «حفظ صورة», «مشاركة», «إغلاق».
 *
 *     use WithPrint;
 *
 *     protected function printDocument(): PrintDocument
 *     {
 *         Gate::authorize('print', $this->booking);      // who may print is the screen's rule
 *         return new PrintDocument(title: ..., html: view(...)->render(), filename: ..., entity: $this->booking);
 *     }
 *
 * A button calls openPrint(); the view adds <x-print-preview /> once. Every print and download writes an
 * audit line on the document's record (FSD §7.5). A file that cannot be made shows E-900.
 */
trait WithPrint
{
    use WithFormFeedback;

    #[Locked]
    public bool $printOpen = false;

    /** The document; the screen checks here who may print it. */
    abstract protected function printDocument(): PrintDocument;

    public function openPrint(): void
    {
        $this->printDocument();
        $this->printOpen = true;
    }

    public function closePrint(): void
    {
        $this->printOpen = false;
    }

    /**
     * The preview: the same A4 page the PDF is made from, and which buttons it offers.
     *
     * @return array{html: string, image: bool, landscape: bool}
     */
    public function printPreview(): array
    {
        $doc = $this->printDocument();

        return ['html' => app(Printer::class)->html($doc), 'image' => $doc->image, 'landscape' => $doc->landscape];
    }

    /** «طباعة»: the device prints the preview; the server writes the audit line (without redrawing the sheet). */
    #[Renderless]
    public function logPrint(): void
    {
        $doc = $this->printDocument();
        $this->auditPrint($doc, 'print', $doc->title);
    }

    /** «حفظ PDF» */
    public function printPdf()
    {
        $doc = $this->printDocument();
        $pdf = $this->makePrintFile($doc, 'pdf');

        return $pdf === null ? null : response()->streamDownload(
            function () use ($pdf) {
                echo $pdf;
            },
            $doc->filename.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    /** «حفظ صورة» (PNG), for reports only. */
    public function printPng()
    {
        $doc = $this->printDocument();
        abort_unless($doc->image, 403);
        $png = $this->makePrintFile($doc, 'png');

        return $png === null ? null : response()->streamDownload(
            function () use ($png) {
                echo $png;
            },
            $doc->filename.'.png',
            ['Content-Type' => 'image/png'],
        );
    }

    /**
     * «مشاركة» on a phone: the PDF for the device's share menu.
     *
     * @return array{name: string, type: string, data: string}|null base64 data
     */
    #[Renderless]
    public function printShare(): ?array
    {
        $doc = $this->printDocument();
        $pdf = $this->makePrintFile($doc, 'pdf');

        return $pdf === null ? null : ['name' => $doc->filename.'.pdf', 'type' => 'application/pdf', 'data' => base64_encode($pdf)];
    }

    private function makePrintFile(PrintDocument $doc, string $kind): ?string
    {
        try {
            $file = $kind === 'pdf' ? app(Printer::class)->pdf($doc) : app(Printer::class)->png($doc);
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg($this->printError()), 'e');

            return null;
        }

        $this->auditPrint($doc, 'download', $doc->filename.'.'.$kind);

        return $file;
    }

    /** The audit line of a print or a download. A document page writes its own (WithDocPage). */
    protected function auditPrint(PrintDocument $doc, string $action, string $value): void
    {
        Audit::log($action, $doc->entity, [Audit::row('المستند', null, $value)]);
    }

    /** The message when a file cannot be made. */
    protected function printError(): string
    {
        return 'E-900';
    }
}
