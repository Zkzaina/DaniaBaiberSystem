<?php

namespace App\Livewire\Settings;

use App\Enums\AutoFill;
use App\Exceptions\VersionConflict;
use App\Livewire\Concerns\ExportsImportKind;
use App\Livewire\Concerns\WithFormFeedback;
use App\Models\ContractElement;
use App\Models\CostumeColor;
use App\Models\EventType;
use App\Models\FreelancerRole;
use App\Models\OrganizationCategory;
use App\Models\ViolationType;
use App\Rules\Amount;
use App\Support\Audit;
use App\Support\Imports\ReferenceListsImport;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * SET-04 · القوائم المرجعية (US-009), for SA and AD only (BR-001, NFR-08), as in the prototype:
 * one tab per list; every row saves on its own when a field is left or on Enter (S-001), with its own
 * version (E-905); «+ إضافة» puts an empty row at the top, kept only once it has a name; the drag handle
 * reorders (one audit line); the switch disables with C-803; «حذف» moves an unused item to the recycle bin (C-002, S-002)
 * and refuses a used one (E-807).
 */
class ReferenceListsPage extends Component
{
    use ExportsImportKind, WithFormFeedback;

    /** tab => [model, tab name], in the prototype's order. */
    public const TABS = [
        'event-types' => [EventType::class, 'أنواع المناسبات'],
        'org-categories' => [OrganizationCategory::class, 'تصنيفات التنظيمات'],
        'colors' => [CostumeColor::class, 'ألوان اللباس'],
        'elements' => [ContractElement::class, 'عناصر الحفل'],
        'roles' => [FreelancerRole::class, 'أدوار الفري لانسرز'],
        'violations' => [ViolationType::class, 'أنواع المخالفات'],
    ];

    /** The extra field of each tab (FSD SET-04 table). */
    public const EXTRA = [
        'event-types' => 'name_en',
        'org-categories' => 'auto_fill',
        'colors' => 'color',
        'violations' => 'amount',
    ];

    public const NAME_MAX = 60;

    public const DEFAULT_COLOR = '#771d36';

    #[Url]
    public string $tab = 'event-types';

    /** The rows of the open tab as the inputs show them: id => [name, name_en | auto_fill | color | amount]. */
    public array $rows = [];

    /** The version each row was opened at (A-23). */
    #[Locked]
    public array $versions = [];

    /** The new row of «+ إضافة», or null. */
    public ?array $draft = null;

    /** Every request, including Livewire's: SA and AD only (NFR-08). */
    public function boot(): void
    {
        abort_unless(Gate::allows('manage-lists'), 403);
    }

    public function mount(): void
    {
        if (! isset(self::TABS[$this->tab])) {
            $this->tab = 'event-types';
        }
        $this->load();
    }

    /** «تصدير»: the six lists in one file, in the columns of their import (Leen, 30-12-2026). */
    public function export()
    {
        return $this->exportKind(new ReferenceListsImport);
    }

    /* ---------- #1 tabs ---------- */

    public function showTab(string $tab): void
    {
        if (! isset(self::TABS[$tab])) {
            return;
        }
        $this->tab = $tab;
        $this->draft = null;
        $this->resetValidation();
        $this->load();
    }

    /* ---------- #2 «+ إضافة» and the new row ---------- */

    public function add(): void
    {
        $this->draft ??= ['name' => '', 'name_en' => '', 'auto_fill' => '', 'color' => self::DEFAULT_COLOR, 'amount' => ''];
    }

    /** The new row's name was left: an empty row is dropped, a named one is saved at the end of the list (AC-1). */
    public function saveNew(): void
    {
        if ($this->draft === null) {
            return;
        }
        $name = trim((string) $this->draft['name']);
        if ($name === '') {
            $this->draft = null;
            $this->resetValidation();

            return;
        }

        $this->draft['name'] = $name;
        $values = $this->checked('draft', $this->draft);
        if ($this->model()::nameTaken($name)) {
            $this->fail('draft.name', msg('E-014'));
        }

        $this->model()::create($values + ['name' => $name, 'sort' => $this->model()::nextSort(), 'is_active' => true]);
        $this->draft = null;
        $this->resetValidation();
        $this->toast(msg('S-001'));
        $this->load();
    }

    /* ---------- #3 the name, and #7 the tab's own field ---------- */

    /** A row's field was left or Enter pressed: saves it when it changed. */
    public function saveRow(int $id, string $field = 'name'): void
    {
        $item = $this->item($id);
        if (! $item || ! isset($this->rows[$id]) || ! in_array($field, ['name', self::EXTRA[$this->tab] ?? 'name'], true)) {
            return;
        }

        $key = "rows.{$id}";
        if ($field === 'name') {
            $name = trim((string) $this->rows[$id]['name']);
            $this->rows[$id]['name'] = $name;
            $this->checkName($key.'.name', $name);
            if ($this->model()::nameTaken($name, $id)) {
                $this->fail($key.'.name', msg('E-014'));
            }
            $item->name = $name;
        } else {
            $item->fill($this->checked($key, $this->rows[$id], $field));
        }

        $this->resetValidation($key.'.'.$field);
        $this->store($item);
    }

    /* ---------- #5 the status switch (C-803 is asked in the browser before disabling) ---------- */

    public function setActive(int $id, bool $on): void
    {
        $item = $this->item($id);
        if (! $item) {
            return;
        }
        $item->is_active = $on;
        $this->store($item);
        $this->load();
    }

    /* ---------- #6 «حذف» ---------- */

    /** Before C-002: a used item cannot be deleted (E-807). */
    public function canDelete(int $id): bool
    {
        $item = $this->item($id);
        if ($item && $item->isInUse()) {
            $this->toast(msg('E-807'), 'e');

            return false;
        }

        return (bool) $item;
    }

    public function delete(int $id): void
    {
        $item = $this->item($id);
        if (! $item || ! $this->canDelete($id)) {
            return;
        }
        $item->delete();   // soft delete: the recycle bin (BR-006); the audit line is written by the model
        $this->toast(msg('S-002'));
        $this->load();
    }

    /* ---------- #4 drag to reorder ---------- */

    /** @param  list<int|string>  $ids  every item of the tab, in the new order */
    public function reorder(array $ids): void
    {
        $model = $this->model();
        $items = $model::query()->ordered()->get()->keyBy('id');
        $ids = array_map('intval', $ids);
        if (count($ids) !== $items->count() || array_diff($ids, $items->keys()->all())) {
            $this->load();

            return;
        }
        if ($ids === $items->keys()->all()) {
            return;
        }

        DB::transaction(function () use ($model, $ids, $items) {
            foreach ($ids as $i => $id) {
                if ($items[$id]->sort !== $i + 1) {
                    $model::query()->whereKey($id)->update(['sort' => $i + 1, 'version' => DB::raw('version + 1')]);
                }
            }
            $names = array_map(fn (int $id) => $items[$id]->name, $ids);
            Audit::log('reorder', new $model, [Audit::row('الترتيب', null, implode('، ', $names))]);
        });

        $this->toast(msg('S-001'));
        $this->load();
    }

    /* ---------- helpers ---------- */

    /** @return class-string<Model> */
    private function model(): string
    {
        return self::TABS[$this->tab][0];
    }

    private function item(int $id): ?Model
    {
        return $this->model()::find($id);
    }

    private function load(): void
    {
        $extra = self::EXTRA[$this->tab] ?? null;
        $this->rows = [];
        $this->versions = [];
        foreach ($this->model()::query()->ordered()->get() as $item) {
            $row = ['name' => $item->name, 'on' => $item->is_active];
            if ($extra) {
                $row[$extra] = match ($extra) {
                    'auto_fill' => $item->auto_fill?->value ?? '',
                    'amount' => $item->default_amount_fils === null ? '' : Money::forInput($item->default_amount_fils),
                    default => (string) $item->{$extra},
                };
            }
            $this->rows[$item->id] = $row;
            $this->versions[$item->id] = $item->version;
        }
    }

    /** Saves a row at the version it was opened at; E-905 when someone else saved it in between. */
    private function store(Model $item): void
    {
        if (! $item->isDirty()) {
            return;
        }

        try {
            $item->saveAtVersion((int) ($this->versions[$item->id] ?? 0));
        } catch (VersionConflict) {
            $this->toast(msg('E-905'), 'e', true);

            return;
        }

        $this->versions[$item->id] = $item->version;
        $this->toast(msg('S-001'));
    }

    private function checkName(string $key, string $name): void
    {
        if ($name === '') {
            $this->fail($key, msg('E-001'));
        }
        if (mb_strlen($name) > self::NAME_MAX) {
            $this->fail($key, msg('E-009', ['الحد' => self::NAME_MAX]));
        }
    }

    /**
     * The tab's own field of $values, checked, as model attributes.
     *
     * @return array<string, mixed>
     */
    private function checked(string $key, array $values, ?string $only = null): array
    {
        $field = self::EXTRA[$this->tab] ?? null;
        if ($key === 'draft') {
            $this->checkName('draft.name', (string) $values['name']);
        }
        if (! $field || ($only && $only !== $field)) {
            return [];
        }

        $value = trim((string) ($values[$field] ?? ''));

        return match ($field) {
            'name_en' => mb_strlen($value) > self::NAME_MAX
                ? $this->fail("{$key}.name_en", msg('E-009', ['الحد' => self::NAME_MAX]))
                : ['name_en' => $value === '' ? null : $value],
            'auto_fill' => ['auto_fill' => AutoFill::tryFrom($value)],
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $value)
                ? ['color' => strtolower($value)]
                : $this->fail("{$key}.color", msg('E-900')),
            'amount' => $this->amount("{$key}.amount", $value),
        };
    }

    /** «المبلغ الافتراضي» (CMP-07, optional, zero allowed): E-004. */
    private function amount(string $key, string $value): array
    {
        if ($value === '') {
            return ['default_amount_fils' => null];
        }
        $error = null;
        Amount::zeroOrMore()->validate($key, $value, function (string $m) use (&$error) {
            $error = $m;
        });
        if ($error !== null) {
            $this->fail($key, $error);
        }

        return ['default_amount_fils' => Money::parse($value)];
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }

    public function render()
    {
        return view('livewire.settings.reference-lists')
            ->layout('components.layouts.app', ['title' => 'القوائم المرجعية', 'screen' => 'SET-04']);
    }
}
