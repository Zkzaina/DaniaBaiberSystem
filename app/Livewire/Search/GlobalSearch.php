<?php

namespace App\Livewire\Search;

use App\Support\ArabicText;
use App\Support\Navigation;
use App\Support\Search\BookingGroup;
use App\Support\Search\CatalogueGroup;
use App\Support\Search\CustomerGroup;
use App\Support\Search\FreelancerGroup;
use App\Support\Search\SearchGroup;
use App\Support\Search\StockGroup;
use App\Support\Search\SupplierGroup;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * GEN-01 · البحث العام (US-007): a window over any screen, opened from the header icon or Ctrl+K, for
 * SA, AD and EM only (WH: no icon, and every request is refused, BR-004).
 * The browser sends the text only from 2 characters, 300 ms after typing stops (field 1); under 2 characters
 * the window shows the last 5 records the user opened from it. Results: 5 per group, then «عرض الكل».
 */
class GlobalSearch extends Component
{
    public const MIN = 2;

    public const PER_GROUP = 5;

    public const MAX = 100;

    /** In the order the prototype lists them. */
    public const GROUPS = [BookingGroup::class, CustomerGroup::class, FreelancerGroup::class, SupplierGroup::class, StockGroup::class, CatalogueGroup::class];

    private const RECENT = 'search.recent';

    public string $q = '';

    /** Every request, Livewire's included: never for WH (BR-004, WF-103). */
    public function boot(): void
    {
        abort_unless(auth()->check() && Navigation::canSearch(auth()->user()), 403);
    }

    /** @return array<string, SearchGroup> the groups this user may see */
    private function groups(): array
    {
        $groups = [];
        foreach (self::GROUPS as $class) {
            $group = app($class);
            if ($group->visibleTo(auth()->user())) {
                $groups[$group->key()] = $group;
            }
        }

        return $groups;
    }

    public function text(): string
    {
        return trim(mb_substr($this->q, 0, self::MAX));
    }

    /** Result groups with matches: title, total, the first 5 rows and the «عرض الكل» link. */
    #[Computed]
    public function results(): array
    {
        $text = $this->text();
        if (mb_strlen($text) < self::MIN) {
            return [];
        }

        $folded = ArabicText::normalize($text);
        $digits = ArabicText::digits($text);
        $out = [];
        foreach ($this->groups() as $key => $group) {
            $query = $group->matching($folded, $digits, $text);
            $total = (clone $query)->count();
            if ($total) {
                $out[] = [
                    'key' => $key,
                    'title' => $group->title(),
                    'total' => $total,
                    'rows' => $query->limit(self::PER_GROUP)->get(),
                    'all' => Navigation::SCREENS[$group->listScreen()][1].'?'.http_build_query(['q' => $text]),
                ];
            }
        }

        return $out;
    }

    /** «آخر ما فتحتِه»: the last 5 records opened from the search, newest first. */
    #[Computed]
    public function recent(): array
    {
        return array_values(array_filter(session(self::RECENT, []), fn ($r) => isset($this->groups()[$r['key']])));
    }

    /** GEN-01 #2: open a result row, or E-904 when the record was deleted after the search. */
    public function open(string $key, int $id): void
    {
        $group = $this->groups()[$key] ?? null;
        $record = $group?->find($id);

        if (! $record) {
            $this->forget($key, $id);
            $this->dispatch('dania-toast', text: msg('E-904'), kind: 'e', persist: false);

            return;
        }

        $entry = ['key' => $key, 'id' => $record->getKey(), 'label' => $group->label($record)];
        $others = array_filter(session(self::RECENT, []), fn ($r) => ! ($r['key'] === $key && $r['id'] === $record->getKey()));
        session([self::RECENT => array_slice([$entry, ...$others], 0, self::PER_GROUP)]);

        $this->redirect($group->url($record));
    }

    private function forget(string $key, int $id): void
    {
        session([self::RECENT => array_values(array_filter(session(self::RECENT, []), fn ($r) => ! ($r['key'] === $key && $r['id'] === $id)))]);
        unset($this->recent);
    }

    public function render()
    {
        return view('livewire.search.global-search');
    }
}
