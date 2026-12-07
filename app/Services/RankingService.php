<?php

namespace App\Services;

/** Competition ranking: ties share a rank and the next rank is skipped (1, 2, 2, 4). */
class RankingService
{
    /**
     * @param  array<int|string, float|null>  $totals  keyed by student id; null = nothing to rank
     * @return array<int|string, int|null>
     */
    public function rank(array $totals): array
    {
        $ranks = array_fill_keys(array_keys($totals), null);

        $scored = array_map(
            fn ($t) => (int) round($t * 100), // compare in hundredths to avoid float noise
            array_filter($totals, fn ($t) => $t !== null),
        );
        arsort($scored);

        $position = 0;
        $rank = 0;
        $previous = null;

        foreach ($scored as $id => $total) {
            $position++;

            if ($total !== $previous) {
                $rank = $position;
                $previous = $total;
            }

            $ranks[$id] = $rank;
        }

        return $ranks;
    }
}
