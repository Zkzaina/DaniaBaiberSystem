<?php

namespace Tests\Browser\Fixtures;

use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A small edit form used only by the US-089 tests: it edits a user's name with the version check,
 * and has a «تأكيد» button that creates a movement (counted in the cache) once per 10 seconds.
 */
class DemoRecord extends Component
{
    use WithFormFeedback, WithVersion;

    #[Locked]
    public int $recordId;

    public string $name = '';

    public function mount(User $user): void
    {
        $this->recordId = $user->id;
        $this->name = $user->name;
        $this->keepVersion($user);
    }

    public function save(): void
    {
        $this->validateForm(['name' => 'required'], ['name.required' => msg('E-001')]);

        $user = User::findOrFail($this->recordId);
        $user->name = $this->name;

        if ($this->saveVersioned($user)) {
            $this->toast(msg('S-001'));
        }
    }

    public function confirm(): void
    {
        if (! $this->once('confirm', ['record' => $this->recordId])) {
            return; // the same request again within 10 seconds: refused, nothing is created
        }

        usleep(300_000); // a slow answer, so the browser test sees the button wait
        Cache::increment('demo-confirms:'.$this->recordId);
    }

    public function render()
    {
        return view('fixtures::demo-record');
    }
}
