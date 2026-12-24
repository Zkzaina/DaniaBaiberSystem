<?php

namespace App\Support\Search;

use App\Models\Customer;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * «العملاء»: by name and phone (FSD GEN-01, BR-101). A row shows the name and the number; it opens the
 * customer file CUS-03 (review change), «قيد البناء» until US-020 builds it.
 */
final class CustomerGroup implements SearchGroup
{
    public function key(): string
    {
        return 'customer';
    }

    public function title(): string
    {
        return 'العملاء';
    }

    public function listScreen(): string
    {
        return 'CUS-01';
    }

    public function visibleTo(User $user): bool
    {
        return true;
    }

    public function matching(string $folded, string $digits, string $raw): Builder
    {
        return Customer::query()
            ->where(function (Builder $q) use ($folded, $digits) {
                $q->where('name_search', 'like', ArabicText::contains($folded));
                if (strlen($digits) >= 3) {
                    $q->orWhere('phone', 'like', ArabicText::contains($digits));
                }
            })
            ->orderBy('name')->orderBy('id');
    }

    public function find(int $id): ?Model
    {
        return Customer::find($id);
    }

    public function url(Model $record): string
    {
        return route('cus03', $record);
    }

    public function label(Model $record): string
    {
        return (string) $record->name;
    }
}
