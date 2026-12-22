<?php

namespace Tests\Browser\Fixtures;

use App\Livewire\Concerns\WithPrint;
use App\Models\Branch;
use App\Models\User;
use App\Support\Printing\PrintDocument;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A printable document used only by the EN-01d tests: a long table over several A4 pages.
 * Real documents (contract, receipt, reports) come with their stories.
 */
class DemoPrint extends Component
{
    use WithPrint;

    #[Locked]
    public int $rows = 70;

    #[Locked]
    public bool $report = true;

    #[Locked]
    public bool $landscape = false;

    #[Locked]
    public ?string $watermark = null;

    /** Stands for the screen's own rule of who may print. */
    #[Locked]
    public bool $allowed = true;

    public function mount(int $rows = 70, bool $report = true, bool $landscape = false, ?string $watermark = null, bool $allowed = true): void
    {
        [$this->rows, $this->report, $this->landscape, $this->watermark, $this->allowed] = [$rows, $report, $landscape, $watermark, $allowed];
    }

    protected function printDocument(): PrintDocument
    {
        abort_unless($this->allowed, 403);

        return new PrintDocument(
            title: 'كشف تجريبي',
            html: view('fixtures::print-body', ['rows' => $this->rows])->render(),
            filename: 'كشف-تجريبي-2026-12-22',
            landscape: $this->landscape,
            image: $this->report,
            watermark: $this->watermark,
            branch: Branch::where('name', 'فرع المول')->first(),
            entity: User::first(),
        );
    }

    public function render()
    {
        return view('fixtures::demo-print');
    }
}
