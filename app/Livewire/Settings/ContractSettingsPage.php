<?php

namespace App\Livewire\Settings;

use App\Enums\Role;
use App\Livewire\Concerns\WithPrint;
use App\Models\EventType;
use App\Models\Setting;
use App\Support\AmmanTime;
use App\Support\Audit;
use App\Support\ContractTerms;
use App\Support\Printing\PrintDocument;
use App\Support\Printing\Printer;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * SET-06 · نموذج العقد وشروطه (US-014), for SA and AD only (also on Livewire's own requests): the five terms
 * (bold and lists) and the footer note. «حفظ» and «إلغاء» are enabled when something changed; «إلغاء» asks C-001.
 * «معاينة العقد» shows a sample contract with the text as typed, saving nothing (E-701 if it cannot be made).
 * Each save writes one audit line with the old and new text of every changed field (§7.5).
 */
class ContractSettingsPage extends Component
{
    use WithPrint;

    /** key => the text in the field (HTML for the five terms, plain text for the footer note). */
    public array $terms = [];

    /** key => version when the page opened (E-905). */
    #[Locked]
    public array $versions = [];

    /** Goes up when the saved text comes back into the editors (after «حفظ» or «إلغاء»). */
    #[Locked]
    public int $revision = 0;

    public function boot(): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->role, [Role::SA, Role::AD], true), 403);
    }

    public function mount(): void
    {
        $this->loadSaved();
    }

    private function loadSaved(): void
    {
        Settings::forget();
        $this->terms = $this->saved();
        $this->versions = Settings::versions();
        $this->revision++;
    }

    /** The saved texts, cleaned as they print. */
    private function saved(): array
    {
        return $this->normalise(ContractTerms::current());
    }

    /** The texts typed now, cleaned as they would be saved. */
    private function draft(): array
    {
        return $this->normalise($this->terms);
    }

    private function normalise(array $values): array
    {
        $out = [];
        foreach (ContractTerms::keys() as $key) {
            $v = (string) ($values[$key] ?? '');
            $out[$key] = $key === ContractTerms::FOOTER ? trim($v) : ContractTerms::clean($v);
        }

        return $out;
    }

    /** Whether «حفظ» and «إلغاء» are enabled. */
    public function dirty(): bool
    {
        return $this->draft() !== $this->saved();
    }

    /* ---------- #2 «حفظ» ---------- */

    public function save(): void
    {
        $draft = $this->draft();

        $errors = [];
        foreach (ContractTerms::TERMS as $key => $label) {
            if (ContractTerms::length($draft[$key]) > ContractTerms::MAX) {
                $errors["terms.{$key}"] = msg('E-009', ['الحد' => ContractTerms::MAX]);
            }
        }
        if (mb_strlen($draft[ContractTerms::FOOTER]) > ContractTerms::FOOTER_MAX) {
            $errors['terms.'.ContractTerms::FOOTER] = msg('E-009', ['الحد' => ContractTerms::FOOTER_MAX]);
        }
        $this->resetErrorBag();
        if ($errors) {
            $this->dispatch('dania-invalid');

            throw ValidationException::withMessages($errors);
        }

        $saved = $this->saved();
        $changes = array_filter(
            array_map(fn ($key) => $draft[$key] !== $saved[$key] ? [$saved[$key], $draft[$key]] : null, array_combine(ContractTerms::keys(), ContractTerms::keys())),
        );
        if (! $changes) {
            return;
        }

        try {
            $stored = DB::transaction(fn () => $this->store($changes));
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-900'), 'e', true);

            return;
        }

        if (! $stored) {
            $this->toast(msg('E-905'), 'e', true);   // the typed text stays in the page

            return;
        }

        $this->loadSaved();
        $this->formSaved();
        $this->toast(msg('S-001'));
    }

    /** False (nothing saved) when another user saved one of these fields after the page opened. */
    private function store(array $changes): bool
    {
        $rows = Setting::query()->whereIn('key', array_keys($changes))->lockForUpdate()->get()->keyBy('key');
        foreach (array_keys($changes) as $key) {
            if ((int) ($rows[$key]->version ?? 0) !== (int) ($this->versions[$key] ?? 0)) {
                return false;
            }
        }

        $lines = [];
        foreach ($changes as $key => [$old, $new]) {
            $row = $rows[$key] ?? new Setting(['key' => $key, 'version' => 0]);
            $row->fill(['value' => $new, 'version' => (int) $row->version + 1, 'updated_by' => auth()->id()])->save();
            $lines[] = Audit::row(ContractTerms::label($key), ContractTerms::text($old), ContractTerms::text($new));
        }
        Audit::log(Audit::UPDATE, null, $lines);   // one line for the save, a row per changed field
        Settings::forget();

        return true;
    }

    /* ---------- #3 «إلغاء», after C-001 in the page ---------- */

    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->loadSaved();
        $this->formSaved();
    }

    /* ---------- #1 «معاينة العقد» ---------- */

    /** Opens the preview only when the sample contract can be made; E-701 otherwise. Nothing is saved. */
    public function openPrint(): void
    {
        try {
            app(Printer::class)->html($this->printDocument());
        } catch (Throwable $e) {
            report($e);
            $this->toast(msg('E-701'), 'e');

            return;
        }

        $this->printOpen = true;
    }

    protected function printDocument(): PrintDocument
    {
        $date = now()->addDays(30);

        return new PrintDocument(
            title: 'معاينة العقد',
            html: view('print.contract-sample', [
                'terms' => $this->draft(),
                'eventType' => EventType::choices()->first()?->name ?? '—',
                'date' => AmmanTime::date($date),
                'time' => AmmanTime::time('19:00').' – '.AmmanTime::time('23:00'),
            ])->render(),
            filename: 'معاينة-العقد',
        );
    }

    public function render()
    {
        return view('livewire.settings.contract')
            ->layout('components.layouts.app', ['title' => 'نموذج العقد وشروطه', 'screen' => 'SET-06']);
    }
}
