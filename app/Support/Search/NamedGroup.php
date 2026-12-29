<?php

namespace App\Support\Search;

use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A search group whose rows come from several tables that have a name (GEN-01): stock and catalogue. The tables are read as
 * one UNION ALL, and a row's id is «table id × number of tables + place of the table», so one number still names one record.
 */
abstract class NamedGroup implements SearchGroup
{
    /** @var array<class-string<Model>, string> model => the route of its form, in the order the rows show */
    protected const KINDS = [];

    public function visibleTo(User $user): bool
    {
        return true;
    }

    public function matching(string $folded, string $digits, string $raw): Builder
    {
        $like = ArabicText::contains($folded);
        $count = count(static::KINDS);
        $union = null;
        foreach (array_keys(static::KINDS) as $place => $class) {
            $part = $class::query()->toBase()->where('name_search', 'like', $like)
                ->selectRaw("id * {$count} + {$place} AS id, name, {$place} AS place");
            $union = $union ? $union->unionAll($part) : $part;
        }

        return (new SearchRow)->newQuery()->fromSub($union ?? DB::query(), 'rows_found')->orderBy('place')->orderBy('name')->orderBy('id');
    }

    public function find(int $id): ?Model
    {
        $class = array_keys(static::KINDS)[$id % count(static::KINDS)];
        $record = $class::find(intdiv($id, count(static::KINDS)));
        if ($record === null) {
            return null;
        }
        $row = new SearchRow;
        $row->forceFill(['id' => $id, 'name' => $record->name]);

        return $row;
    }

    public function url(Model $record): string
    {
        $count = count(static::KINDS);

        return route(array_values(static::KINDS)[$record->id % $count], intdiv($record->id, $count));
    }

    public function label(Model $record): string
    {
        return (string) $record->name;
    }
}
