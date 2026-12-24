<?php

namespace App\Support\Search;

use App\Models\Freelancer;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * «الفري لانسرز» (FSD GEN-01, US-021): by name, WhatsApp number and role, as the prototype. A row shows the name,
 * the roles and the number; it opens the freelancer file FRL-03 («قيد البناء» until US-022).
 */
final class FreelancerGroup implements SearchGroup
{
    public function key(): string
    {
        return 'freelancer';
    }

    public function title(): string
    {
        return 'الفري لانسرز';
    }

    public function listScreen(): string
    {
        return 'FRL-01';
    }

    public function visibleTo(User $user): bool
    {
        return true;
    }

    public function matching(string $folded, string $digits, string $raw): Builder
    {
        $like = ArabicText::contains($folded);

        return Freelancer::query()->with('roles')
            ->where(function (Builder $q) use ($like, $digits) {
                $q->where('name_search', 'like', $like)
                    ->orWhereHas('roles', fn (Builder $r) => $r->whereRaw(ArabicText::sqlExpression('name').' LIKE ?', [$like]));
                if (strlen($digits) >= 3) {
                    $q->orWhere('whatsapp', 'like', ArabicText::contains($digits));
                }
            })
            ->orderBy('name')->orderBy('id');
    }

    public function find(int $id): ?Model
    {
        return Freelancer::find($id);
    }

    public function url(Model $record): string
    {
        return route('frl03', $record);
    }

    public function label(Model $record): string
    {
        return (string) $record->name;
    }
}
