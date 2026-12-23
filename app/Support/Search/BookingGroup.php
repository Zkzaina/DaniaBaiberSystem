<?php

namespace App\Support\Search;

use App\Models\Booking;
use App\Models\User;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * «الحجوزات»: by number, customer name and phone, and venue (FSD GEN-01). SA, AD and EM see the bookings
 * of both branches (BR-003). A row shows the number, the customer, the date and the status; never a price.
 */
final class BookingGroup implements SearchGroup
{
    public function key(): string
    {
        return 'booking';
    }

    public function title(): string
    {
        return 'الحجوزات';
    }

    public function listScreen(): string
    {
        return 'BKG-01';
    }

    public function visibleTo(User $user): bool
    {
        return true;
    }

    public function matching(string $folded, string $digits, string $raw): Builder
    {
        $like = ArabicText::contains($folded);

        return Booking::query()
            ->with('customer:id,name,phone')
            ->where(function (Builder $q) use ($raw, $like, $digits) {
                $q->where('number', 'like', ArabicText::contains(preg_replace('/\s+/u', '', $raw)))
                    ->orWhere('venue_search', 'like', $like)
                    ->orWhereHas('customer', function (Builder $c) use ($like, $digits) {
                        $c->where('name_search', 'like', $like);
                        if (strlen($digits) >= 3) {
                            $c->orWhere('phone', 'like', ArabicText::contains($digits));
                        }
                    });
            })
            ->orderByDesc('starts_at')->orderByDesc('id');
    }

    public function find(int $id): ?Model
    {
        return Booking::find($id);
    }

    public function url(Model $record): string
    {
        return route('bkg07', $record);
    }

    public function label(Model $record): string
    {
        return $record->number;
    }
}
