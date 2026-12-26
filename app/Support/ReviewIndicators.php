<?php

namespace App\Support;

/**
 * US-070 · the figures of REV-01's indicator strip (FSD §9 KPI-12, KPI-13; team review 22-12-2026).
 *
 * - The average is the sum of stars ÷ count, rounded to one decimal place in PHP, and «—» with no reviews.
 * - The distribution shows 5 to 1 stars with count and percentage (rounded to a whole percent).
 * - The review rate follows the prototype: reviews ÷ N-12 messages sent, over everything (no filters), and «—» when
 *   no N-12 was sent. The FSD asks for the list's filters; the difference is reported in the PR.
 */
final class ReviewIndicators
{
    /**
     * @param  array<int, int>  $counts  stars (5 to 1) => reviews with that many stars
     * @return array{count: int, average: ?string, distribution: array<int, array{count: int, pct: int}>}
     */
    public static function of(array $counts): array
    {
        $count = array_sum($counts);
        $sum = 0;
        $distribution = [];

        foreach (range(5, 1) as $star) {
            $n = (int) ($counts[$star] ?? 0);
            $sum += $star * $n;
            $distribution[$star] = ['count' => $n, 'pct' => $count > 0 ? (int) round($n * 100 / $count) : 0];
        }

        return [
            'count' => $count,
            'average' => $count > 0 ? number_format(round($sum / $count, 1), 1, '.', '') : null,
            'distribution' => $distribution,
        ];
    }

    /** KPI-13 in whole percent: reviews ÷ N-12 sent; null («—») when no link was sent. */
    public static function rate(int $reviews, int $sent): ?int
    {
        return $sent > 0 ? (int) round($reviews * 100 / $sent) : null;
    }

    /** Five stars with the filled ones first, e.g. «★★★★☆» for 4. The number is always shown beside it too (NFR-14). */
    public static function stars(int $stars): string
    {
        $stars = max(0, min(5, $stars));

        return str_repeat('★', $stars).str_repeat('☆', 5 - $stars);
    }
}
