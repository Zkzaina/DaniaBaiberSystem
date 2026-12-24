<?php

namespace App\Support\Search;

use App\Models\Supplier;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * «الموردون» (FSD GEN-01, US-031): by name and phone number, as the prototype. A row shows the name and the
 * number; it opens the supplier statement SUP-03 («قيد البناء» until US-032).
 */
final class SupplierGroup implements SearchGroup
{
    public function key(): string
    {
        return 'supplier';
    }

    public function title(): string
    {
        return 'الموردون';
    }

    public function listScreen(): string
    {
        return 'SUP-01';
    }

    public function visibleTo(User $user): bool
    {
        return true;
    }

    public function matching(string $folded, string $digits, string $raw): Builder
    {
        $like = ArabicText::contains($folded);

        return Supplier::query()
            ->where(function (Builder $q) use ($like, $digits) {
                $q->where('name_search', 'like', $like);
                if (strlen($digits) >= 3) {
                    $q->orWhere('phone', 'like', ArabicText::contains($digits));
                }
            })
            ->orderBy('name')->orderBy('id');
    }

    public function find(int $id): ?Model
    {
        return Supplier::find($id);
    }

    public function url(Model $record): string
    {
        return route('sup03', $record);
    }

    public function label(Model $record): string
    {
        return (string) $record->name;
    }
}
