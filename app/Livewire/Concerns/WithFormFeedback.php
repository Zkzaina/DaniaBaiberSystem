<?php

namespace App\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

/**
 * Shared form behaviour for Livewire screens (FSD §6.0 CMP-14 and the general form rules).
 *
 * - validateForm(): on failure the browser moves to the first red field and shows E-021.
 * - toast(): a message at the top of the screen (s = success, w = warning, e = error).
 * - formSaved(): tells the browser the form has no unsaved changes any more (C-001 guard).
 */
trait WithFormFeedback
{
    protected function validateForm($rules = null, $messages = [], $attributes = []): array
    {
        try {
            return $this->validate($rules, $messages, $attributes);
        } catch (ValidationException $e) {
            $this->dispatch('dania-invalid');

            throw $e;
        }
    }

    protected function toast(string $text, string $kind = 's', bool $persist = false): void
    {
        $this->dispatch('dania-toast', text: $text, kind: $kind, persist: $persist);
    }

    protected function formSaved(): void
    {
        $this->dispatch('dania-saved');
    }
}
