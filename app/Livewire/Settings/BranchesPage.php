<?php

namespace App\Livewire\Settings;

use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithVersion;
use App\Models\Branch;
use App\Models\CashClosing;
use App\Rules\PhoneNumber;
use App\Support\AmmanTime;
use App\Support\BranchDeactivationGuard;
use App\Support\Digits;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * SET-03 · الفروع (US-008), for SA and AD only (BR-001, NFR-08), as in the prototype: one card per branch
 * and the branch window. A new branch gets its stock location; its empty price column and W-802 come with
 * the catalogue (US-023, US-026, US-027). No delete. E-806 when disabling a branch that is still busy.
 */
class BranchesPage extends Component
{
    use WithFormFeedback, WithVersion;

    #[Locked]
    public bool $formOpen = false;

    /** The branch being edited; null for «فرع جديد». */
    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $name_en = '';

    public string $address_ar = '';

    public string $address_en = '';

    public string $phone = '';

    public string $whatsapp = '';

    public string $map_url = '';

    public string $sort = '';

    public string $hours_ar = '';

    public string $hours_en = '';

    public bool $is_active = true;

    /** Every request, including Livewire's: SA and AD only (NFR-08). */
    public function boot(): void
    {
        abort_unless(Gate::allows('manage-branches'), 403);
    }

    /* ---------- #1 «+ فرع», #2 a branch: the window ---------- */

    public function openForm(?int $id = null): void
    {
        $this->resetErrorBag();
        $branch = $id ? Branch::find($id) : null;
        if ($id && ! $branch) {
            $this->toast(msg('E-904'), 'e');

            return;
        }

        $this->editingId = $branch?->id;
        $this->name = (string) $branch?->name;
        $this->name_en = (string) $branch?->name_en;
        $this->address_ar = (string) $branch?->address_ar;
        $this->address_en = (string) $branch?->address_en;
        $this->phone = $branch?->phone ? Phone::format($branch->phone) : '';
        $this->whatsapp = $branch?->whatsapp ? Phone::format($branch->whatsapp) : '';
        $this->map_url = (string) $branch?->map_url;
        $this->sort = (string) ($branch?->sort ?? Branch::nextSort());
        $this->hours_ar = (string) $branch?->hours_ar;
        $this->hours_en = (string) $branch?->hours_en;
        $this->is_active = $branch?->is_active ?? true;
        $branch ? $this->keepVersion($branch) : $this->version = 0;
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->formOpen = false;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    /* ---------- #3 «حفظ» ---------- */

    public function save(): void
    {
        if (! $this->formOpen) {
            return;
        }
        foreach (['name', 'name_en', 'address_ar', 'address_en', 'phone', 'whatsapp', 'map_url', 'sort', 'hours_ar', 'hours_en'] as $field) {
            $this->{$field} = trim($this->{$field});
        }
        $this->sort = Digits::latin($this->sort);

        $tooLong = fn (int $max) => msg('E-009', ['الحد' => $max]);
        $this->validateForm([
            'name' => ['required', 'max:60'],
            'name_en' => ['required', 'max:60'],
            'address_ar' => ['required', 'max:200'],
            'address_en' => ['nullable', 'max:200'],
            'phone' => ['required', new PhoneNumber],
            'whatsapp' => ['required', new PhoneNumber],
            'map_url' => ['nullable', 'max:500', 'regex:#^https://\S+$#'],
            'sort' => ['required', 'regex:/^[1-9]\d{0,4}$/'],
            'hours_ar' => ['nullable', 'max:100'],
            'hours_en' => ['nullable', 'max:100'],
        ], [
            'required' => msg('E-001'),
            'name.max' => $tooLong(60), 'name_en.max' => $tooLong(60),
            'address_ar.max' => $tooLong(200), 'address_en.max' => $tooLong(200),
            'hours_ar.max' => $tooLong(100), 'hours_en.max' => $tooLong(100),
            'map_url.max' => $tooLong(500), 'map_url.regex' => msg('E-017'),
            'sort.regex' => msg('E-008'),
        ]);

        if (Branch::nameTaken($this->name, $this->editingId)) {
            $this->fail('name', msg('E-014'));
        }

        $values = [
            'name' => $this->name, 'name_en' => $this->name_en,
            'address_ar' => $this->address_ar, 'address_en' => $this->address_en ?: null,
            'phone' => Phone::parse($this->phone), 'whatsapp' => Phone::parse($this->whatsapp),
            'map_url' => $this->map_url ?: null, 'sort' => (int) $this->sort,
            'hours_ar' => $this->hours_ar ?: null, 'hours_en' => $this->hours_en ?: null,
            'is_active' => $this->is_active,
        ];

        if (! $this->editingId) {
            DB::transaction(fn () => Branch::create($values));   // with its stock location
            $this->formSaved();
            $this->closeForm();
            $this->toast(msg('S-001'));

            return;
        }

        $branch = Branch::find($this->editingId);
        if (! $branch) {
            $this->toast(msg('E-904'), 'e');

            return;
        }
        $branch->fill($values);
        if ($branch->isDirty('is_active') && ! $branch->is_active && BranchDeactivationGuard::blocks($branch)) {
            $this->fail('is_active', msg('E-806'));
        }
        if (! $branch->isDirty()) {   // «حفظ» with nothing changed just closes the window
            $this->formSaved();
            $this->closeForm();

            return;
        }
        if (! $this->saveVersioned($branch)) {
            return;   // E-905: the inputs stay in the window
        }

        $this->closeForm();
        $this->toast(msg('S-001'));
    }

    private function fail(string $key, string $message): never
    {
        $this->dispatch('dania-invalid');

        throw ValidationException::withMessages([$key => $message]);
    }

    public function render()
    {
        return view('livewire.settings.branches', [
            'branches' => Branch::orderBy('sort')->orderBy('id')->get(),
            'closedToday' => CashClosing::query()->whereDate('closing_date', now(AmmanTime::ZONE)->toDateString())->closed()->pluck('branch_id'),
        ])
            ->layout('components.layouts.app', ['title' => 'الفروع', 'screen' => 'SET-03']);
    }
}
