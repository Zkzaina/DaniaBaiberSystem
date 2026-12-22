<?php

namespace Tests\Browser\Fixtures;

use App\Livewire\Concerns\WithFormFeedback;
use Livewire\Component;

/** A small form used only by the EN-01 browser tests to exercise the shared components. */
class DemoForm extends Component
{
    use WithFormFeedback;

    public string $name = '';

    public string $note = '';

    public function save(): void
    {
        $this->validateForm(
            ['name' => 'required', 'note' => 'required'],
            ['name.required' => msg('E-001'), 'note.required' => msg('E-001')],
        );

        $this->toast(msg('S-001'));
        $this->formSaved();
    }

    public function render()
    {
        return view('fixtures::demo-form');
    }
}
