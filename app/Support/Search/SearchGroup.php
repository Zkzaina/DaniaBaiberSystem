<?php

namespace App\Support\Search;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One group of GEN-01 results (FSD GEN-01 «النتائج»). Freelancers, suppliers, stock and the catalogue add
 * their group to GlobalSearch::GROUPS when their stories build those tables (US-021, US-031, US-023…).
 */
interface SearchGroup
{
    /** The key used in the results and in «آخر ما فتحتِه». */
    public function key(): string;

    /** The group title (prototype). */
    public function title(): string;

    /** The list screen «عرض الكل» opens with ?q= (GEN-01 #3). */
    public function listScreen(): string;

    /** Whether the signed-in user may see this group (results respect permissions, FSD §3). */
    public function visibleTo(User $user): bool;

    /**
     * The records that match: $folded is the text after ArabicText::normalize, $digits the phone digits
     * without a leading 0, $raw the text as typed.
     */
    public function matching(string $folded, string $digits, string $raw): Builder;

    /** The record a result row opens, or null when it was deleted meanwhile (E-904). */
    public function find(int $id): ?Model;

    /** The screen a result row opens (GEN-01 #2). */
    public function url(Model $record): string;

    /** The text kept in «آخر ما فتحتِه». */
    public function label(Model $record): string;
}
