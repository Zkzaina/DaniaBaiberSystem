<?php

namespace Tests\Browser\Fixtures;

use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

/**
 * A form used only by the EN-01c tests: one photo field attached to a user as its owner
 * (the real owners, such as bookings and koshas, come with their stories).
 */
class DemoPhotos extends Component
{
    use WithFormFeedback, WithPhotos;

    public int $ownerId;

    /** What the server stored, shown on the page for the tests. */
    public array $stored = [];

    public function mount(): void
    {
        $owner = User::firstOrFail();
        Auth::login($owner); // test only: US-001 brings the real sign-in
        $this->ownerId = $owner->id;
        $this->loadPhotos('photos', $owner, 'demo');
    }

    public function save(): void
    {
        $owner = User::findOrFail($this->ownerId);
        $this->savePhotos('photos', $owner, 'demo');

        $this->stored = Media::of($owner, 'demo')->get()->map(function (Media $m) {
            [$w, $h] = getimagesize(Storage::disk('media')->path($m->path)) ?: [0, 0];

            return ['sort' => $m->sort, 'w' => $w, 'h' => $h];
        })->all();

        $this->toast(msg('S-001'));
        $this->formSaved();
    }

    public function render()
    {
        return view('fixtures::demo-photos');
    }
}
