<?php

namespace App\Livewire\Concerns;

use App\Support\Audit;
use App\Support\Printing\PrintDocument;
use Livewire\Attributes\Renderless;

/**
 * A document with a page of its own (FSD 6.10): the receipt DOC-02 (US-053) and the contract DOC-01 (US-052), whose
 * buttons 1 to 3 are the same. <x-doc-page> shows the A4 sheet under «طباعة» and «تنزيل PDF».
 *
 *     use WithDocPage;
 *
 *     protected function printDocument(): PrintDocument { ... }                        // as WithPrint
 *     protected function docAudit(): array { return ['receipt', $number]; }
 *     public function render() { ... app(Printer::class)->html($this->printDocument()) ... }
 *
 * WithPrint does the work. What differs from its window (FSD DOC-01 #2 and #3): the audit actions are the document's
 * own («طباعة إيصال», «تنزيل إيصال»), a ready file says S-003, and one that cannot be made says E-701.
 */
trait WithDocPage
{
    use WithPrint {
        printPdf as private pdfDownload;
        printShare as private pdfToShare;
    }

    /**
     * The document's audit name, so print_{name} and download_{name} in lang/ar/audit.php, and its number.
     *
     * @return array{0: string, 1: string}
     */
    abstract protected function docAudit(): array;

    /** «تنزيل PDF» on a computer: the file. */
    #[Renderless]
    public function printPdf()
    {
        return $this->ready($this->pdfDownload());
    }

    /** «تنزيل PDF» on a phone: the file for the device's share menu. */
    #[Renderless]
    public function printShare(): ?array
    {
        return $this->ready($this->pdfToShare());
    }

    private function ready(mixed $file): mixed
    {
        if ($file !== null) {
            $this->toast(msg('S-003'));
        }

        return $file;
    }

    /** As the prototype: the document's number for a print, the file name for a download. */
    protected function auditPrint(PrintDocument $doc, string $action, string $value): void
    {
        [$name, $number] = $this->docAudit();

        Audit::log($action.'_'.$name, $doc->entity, [Audit::row(Audit::NONE, null, $action === 'print' ? $number : $value)]);
    }

    protected function printError(): string
    {
        return 'E-701';
    }
}
