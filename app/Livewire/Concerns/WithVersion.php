<?php

namespace App\Livewire\Concerns;

use App\Exceptions\VersionConflict;
use App\Support\Once;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

/**
 * FSD §7.4 for Livewire forms (US-089):
 * - keepVersion() on opening the record; saveVersioned() on saving it. When someone else saved in
 *   between, E-905 shows, nothing is saved and the inputs stay in the form.
 * - once() for buttons that create movements: the same request again within 10 seconds does nothing.
 * Use with WithFormFeedback.
 */
trait WithVersion
{
    #[Locked]
    public int $version = 0;

    protected function keepVersion(Model $record): void
    {
        $this->version = (int) $record->version;
    }

    /** Save $record (already filled with the inputs); false and E-905 when it changed after opening. */
    protected function saveVersioned(Model $record): bool
    {
        try {
            $record->saveAtVersion($this->version);
        } catch (VersionConflict) {
            $record->refresh();
            $this->toast(msg('E-905'), 'e', true);

            return false;
        }

        $this->version = (int) $record->version;
        $this->formSaved();

        return true;
    }

    protected function once(string $action, array $data = []): bool
    {
        return Once::claim(static::class.'@'.$action, $data);
    }
}
