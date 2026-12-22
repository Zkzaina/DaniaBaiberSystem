<?php

namespace App\Support\Lists;

use App\Support\AmmanTime;
use App\Support\ArabicSearch;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * One filter of the «فلترة» panel (CMP-02), with the kinds the prototype uses:
 *
 *     Filter::multi('role', 'الدور', ['admin' => 'المديرة', ...])      several choices (whereIn)
 *     Filter::one('branch_id', 'الفرع', [1 => 'فرع السوق', ...])        one choice (where =)
 *     Filter::text('area', 'المنطقة')                                   contains the text (Arabic folding)
 *     Filter::flag('credit', 'له رصيد دائن', fn ($q) => $q->where(...)) a tick box
 *     Filter::period('created_at', 'تاريخ الإضافة')                     from / to dates (dd/mm/yyyy)
 *
 * Each applies itself to the query; pass ->using(fn (Builder $q, $value) => ...) for anything else.
 * Values as stored by WithList: multi and one: list of strings; text: string; flag: true;
 * period: ['from' => 'Y-m-d' or '', 'to' => 'Y-m-d' or ''].
 */
final class Filter
{
    private ?Closure $apply = null;

    /** @param array<string|int, string> $options value => label */
    private function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $type,
        public readonly array $options = [],
    ) {}

    public static function multi(string $key, string $label, array $options): self
    {
        return new self($key, $label, 'multi', $options);
    }

    public static function one(string $key, string $label, array $options): self
    {
        return new self($key, $label, 'one', $options);
    }

    public static function text(string $key, string $label): self
    {
        return new self($key, $label, 'text');
    }

    public static function flag(string $key, string $label, Closure $apply): self
    {
        return (new self($key, $label, 'flag'))->using($apply);
    }

    public static function period(string $key, string $label): self
    {
        return new self($key, $label, 'period');
    }

    /** @param Closure(Builder, mixed): mixed $apply */
    public function using(Closure $apply): self
    {
        $this->apply = $apply;

        return $this;
    }

    public function isActive(mixed $value): bool
    {
        return match ($this->type) {
            'period' => is_array($value) && (($value['from'] ?? '') !== '' || ($value['to'] ?? '') !== ''),
            'text' => trim((string) $value) !== '',
            'flag' => (bool) $value,
            default => is_array($value) && $value !== [],
        };
    }

    public function apply(Builder $query, mixed $value): void
    {
        if (! $this->isActive($value)) {
            return;
        }

        if ($this->apply) {
            ($this->apply)($query, $value);

            return;
        }

        match ($this->type) {
            'multi' => $query->whereIn($this->key, array_values($value)),
            'one' => $query->where($this->key, reset($value)),
            'text' => ArabicSearch::apply($query, (string) $value, [$this->key]),
            'period' => $query
                ->when($value['from'] ?? '', fn ($q, $from) => $q->where($this->key, '>=', CarbonImmutable::parse($from, AmmanTime::ZONE)->startOfDay()))
                ->when($value['to'] ?? '', fn ($q, $to) => $q->where($this->key, '<=', CarbonImmutable::parse($to, AmmanTime::ZONE)->endOfDay())),
            default => null,
        };
    }

    /**
     * The chips shown above the list for this filter: [value to remove (null = whole filter), text].
     *
     * @return list<array{0: ?string, 1: string}>
     */
    public function chips(mixed $value): array
    {
        if (! $this->isActive($value)) {
            return [];
        }

        $dmy = fn (string $ymd) => $ymd === '' ? '…' : AmmanTime::date(CarbonImmutable::parse($ymd, AmmanTime::ZONE));

        return match ($this->type) {
            'period' => [[null, $this->label.': '.$dmy($value['from'] ?? '').' – '.$dmy($value['to'] ?? '')]],
            'text' => [[null, $this->label.': '.trim((string) $value)]],
            'flag' => [[null, $this->label.': نعم']],
            default => array_map(fn ($v) => [(string) $v, $this->label.': '.($this->options[$v] ?? $v)], array_values($value)),
        };
    }
}
